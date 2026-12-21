<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Site;
use App\Models\User;
use App\Support\MediaStore;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Render users and site access assignments.
     */
    public function index(Request $request): View
    {
        abort_unless($request->user()->isManagement(), 403);

        return view('users.index', [
            'users' => User::with('projects', 'authorizedSites')->orderBy('name')->get(),
            'sites' => Site::with('project')->orderBy('name')->get(),
            'roles' => Role::orderBy('name')->pluck('name'),
        ]);
    }

    /**
     * Render user creation form.
     */
    public function create(Request $request): View
    {
        abort_unless($request->user()->isAdministrator(), 403);

        return view('users.create', [
            'projects' => Project::orderBy('name')->get(),
            'sites' => Site::with('project')->orderBy('name')->get(),
            'roles' => Role::orderBy('name')->pluck('name'),
        ]);
    }

    /**
     * Store a new operational user.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdministrator(), 403);

        $validator = Validator::make($request->all(), $this->rules(true));

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        try {
            $user = DB::transaction(function () use ($validated, $request): User {
                $user = User::create([
                    'name' => trim($validated['fname'].' '.$validated['lname']),
                    'email' => $validated['email'],
                    'password' => $validated['password'],
                    'email_verified_at' => ($validated['email_verified_at'] ?? 'No') === 'Yes' ? now() : null,
                    'gender' => $validated['gender'] ?? null,
                    'title' => $validated['title'] ?? null,
                    'department' => $validated['department'] ?? null,
                    'city' => $validated['city'] ?? null,
                    'postal_code' => $validated['postal_code'] ?? null,
                    'phone' => $validated['phone'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'about' => $validated['about'] ?? null,
                    'role' => $validated['role'],
                    'status' => 'active',
                    'edit_permission' => $request->boolean('edit_permission'),
                    'delete_permission' => $request->boolean('delete_permission'),
                    'avatar' => MediaStore::avatarDataUri($request->file('img')),
                ]);

                $user->assignErpUserId();

                $user->projects()->sync($validated['project_ids'] ?? []);
                $user->authorizedSites()->sync($validated['site_ids'] ?? []);

                return $user;
            });

            return redirect()
                ->route('users.index')
                ->with('success', "User {$user->name} created successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Render single user detail page.
     */
    public function show(Request $request, int $id): View
    {
        abort_unless($request->user()->isManagement(), 403);

        $user = User::with('projects', 'authorizedSites')->findOrFail($id);

        return view('users.show', [
            'user' => $user,
        ]);
    }

    /**
     * Render user edit form.
     */
    public function edit(Request $request, int $id): View
    {
        abort_unless($request->user()->isAdministrator(), 403);

        $user = User::with('projects', 'authorizedSites')->findOrFail($id);

        return view('users.edit', [
            'user' => $user,
            'projects' => Project::orderBy('name')->get(),
            'sites' => Site::with('project')->orderBy('name')->get(),
            'roles' => Role::orderBy('name')->pluck('name'),
        ]);
    }

    /**
     * Update an existing user and their project/site assignments.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->isAdministrator(), 403);

        $user = User::findOrFail($id);

        $validator = Validator::make($request->all(), $this->rules(false, $user->id));

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        if ($user->is_protected && $validated['role'] !== $user->role) {
            return back()->with('error', 'Protected system account roles cannot be downgraded here.');
        }

        try {
            DB::transaction(function () use ($user, $validated, $request): void {
                $user->update([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'title' => $validated['title'] ?? null,
                    'department' => $validated['department'] ?? null,
                    'role' => $validated['role'],
                    'status' => $validated['status'] ?? $user->status,
                    'edit_permission' => $request->boolean('edit_permission'),
                    'delete_permission' => $request->boolean('delete_permission'),
                ]);

                $user->projects()->sync($validated['project_ids'] ?? []);
                $user->authorizedSites()->sync($validated['site_ids'] ?? []);
            });

            return redirect()
                ->route('users.index')
                ->with('success', "User {$validated['name']} updated successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Delete a user after authorization, protected-account, and self-deletion checks.
     */
    public function destroy(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->isAdministrator(), 403);

        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            return redirect()
                ->route('users.index')
                ->with('error', 'You cannot delete your own active account.');
        }

        if ($user->is_protected) {
            return redirect()
                ->route('users.index')
                ->with('error', 'Protected system accounts cannot be deleted.');
        }

        try {
            $name = $user->name;
            $user->delete();

            return redirect()
                ->route('users.index')
                ->with('success', "User {$name} has been removed.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Sign in as another user (admin only) so their exact view and
     * permissions can be reviewed. The original admin id is kept in the
     * session so they can return with one click.
     */
    public function impersonate(Request $request, int $id): RedirectResponse
    {
        $admin = $request->user();
        abort_unless($admin->isAdministrator(), 403);

        if ($admin->id === $id) {
            return redirect()
                ->route('users.index')
                ->with('error', 'You are already signed in as this account.');
        }

        $target = User::findOrFail($id);

        if ($target->status === 'suspended') {
            return redirect()
                ->route('users.index')
                ->with('error', "Cannot sign in as {$target->name} — the account is suspended.");
        }

        $request->session()->put('impersonator_id', $request->session()->get('impersonator_id', $admin->id));
        $request->session()->put('impersonator_name', $request->session()->get('impersonator_name', $admin->name));

        Auth::login($target);
        $request->session()->regenerate();

        return redirect()
            ->route('dashboard')
            ->with('success', "You are now viewing the system as {$target->name} ({$target->role}). Use “Return to {$admin->name}” to switch back.");
    }

    /**
     * Return to the administrator account that started impersonating.
     */
    public function leaveImpersonation(Request $request): RedirectResponse
    {
        $impersonatorId = $request->session()->pull('impersonator_id');
        $request->session()->pull('impersonator_name');
        $admin = $impersonatorId ? User::find($impersonatorId) : null;

        if (! $admin) {
            return redirect()->route('dashboard');
        }

        Auth::login($admin);
        $request->session()->regenerate();

        return redirect()
            ->route('users.index')
            ->with('success', "You are back in your administrator account ({$admin->name}).");
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(bool $creating, ?int $ignoreId = null): array
    {
        $rules = $creating ? [
            'fname' => ['required', 'string', 'max:100'],
            'lname' => ['required', 'string', 'max:100'],
            'email_verified_at' => ['required', 'string', 'in:Yes,No'],
            'gender' => ['required', 'string', 'in:male,female,others'],
            'city' => ['nullable', 'string', 'max:100'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ] : [
            'name' => ['required', 'string', 'max:120'],
        ];

        $rules += [
            'email' => ['required', 'email', 'max:190', 'unique:users,email'.($ignoreId ? ",{$ignoreId}" : '')],
            'phone' => ['nullable', 'string', 'max:30'],
            'title' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'about' => ['nullable', 'string', 'max:2000'],
            'role' => ['required', 'string', Rule::exists('roles', 'name')],
            'status' => ['nullable', 'string', 'in:active,suspended'],
            'project_ids' => ['nullable', 'array'],
            'project_ids.*' => ['integer', 'exists:projects,id'],
            'site_ids' => ['nullable', 'array'],
            'site_ids.*' => ['integer', 'exists:sites,id'],
        ];

        if ($creating) {
            $rules['img'] = ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:2048'];
        }

        return $rules;
    }
}
