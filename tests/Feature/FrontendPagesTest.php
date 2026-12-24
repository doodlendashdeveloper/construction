<?php

use App\Models\Demand;
use App\Models\MediaAttachment;
use App\Models\PhaseTimeline;
use App\Models\Project;
use App\Models\Setting;
use App\Models\Site;
use App\Models\SiteRequest;
use App\Models\SiteStage;
use App\Models\User;
use App\Models\Utilization;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\ConstructionDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed([
        AdminUserSeeder::class,
        ConstructionDataSeeder::class,
    ]);

    $this->actingAs(User::where('email', 'admin@mail.com')->firstOrFail());
});

test('login page renders for guests', function (): void {
    auth()->logout();

    $this->get('/')
        ->assertOk()
        ->assertSee('Sign In to Workspace', false);
});

test('all frontend module routes render successfully', function (string $uri, string $expectedText): void {
    $response = $this->get($uri);

    $response->assertStatus(200);
    $response->assertSee($expectedText, false);
})->with([
    'dashboard' => ['/dashboard', 'Executive Operations Dashboard'],
    'sites index' => ['/sites', 'Construction Sites'],
    'sites show' => ['/sites/1', 'Construction Stage Progression'],
    'daily logs index' => ['/daily-logs', 'Daily Progress Logs'],
    'daily logs create' => ['/daily-logs/create', 'Submit Daily Progress Log'],
    'daily logs show' => ['/daily-logs/1', 'Attached Site Media'],
    'daily logs edit' => ['/daily-logs/1/edit', 'Edit Daily Progress Log'],
    'media gallery' => ['/media', 'Site Media Gallery'],
    'construction stages' => ['/stages', 'Stage Transition History'],
    'phase timelines' => ['/timelines', 'Phase Timelines'],
    'timelines create' => ['/timelines/create', 'New Phase Timeline'],
    'timelines edit' => ['/timelines/1/edit', 'Edit'],
    'site requests index' => ['/requests', 'Site Requests'],
    'site requests create' => ['/requests/create', 'Create Site Request'],
    'site requests show' => ['/requests/1', 'Review Decision Panel'],
    'demands index' => ['/demands', 'Construction Demands'],
    'demands create' => ['/demands/create', 'New Construction Demand'],
    'demands show' => ['/demands/1', 'Demand Line Items'],
    'demands edit' => ['/demands/1/edit', 'Edit Demand'],
    'utilizations index' => ['/utilizations', 'Resource &amp; Fund Utilizations'],
    'utilizations create' => ['/utilizations/create', 'New Resource Utilization'],
    'utilizations show' => ['/utilizations/1', 'Utilized Resource Line Items'],
    'utilizations edit' => ['/utilizations/1/edit', 'Edit Utilization'],
    'operational reports' => ['/reports', 'Operational Reports &amp; Analytics'],
    'projects index' => ['/projects', 'Construction Projects'],
    'projects create' => ['/projects/create', 'Create Construction Project'],
    'projects show' => ['/projects/1', 'Project Sites'],
    'projects edit' => ['/projects/1/edit', 'Edit'],
    'profile settings' => ['/profile', 'Profile Settings'],
    'users & access' => ['/users', 'Users &amp; Site Access Control'],
    'users create' => ['/users/create', 'Create New User'],
    'users show' => ['/users/1', 'Permissions &amp; Site Assignments'],
    'users edit' => ['/users/1/edit', 'Edit User'],
    'approval queue' => ['/approvals', 'Approval Queue'],
    'approval history' => ['/approvals/history', 'Approval History'],
    'site documents' => ['/documents', 'Site Documents'],
    'site edit' => ['/sites/1/edit', 'Edit'],
    'system settings' => ['/settings', 'System Settings'],
]);

test('guests are redirected to login for module pages', function (): void {
    auth()->logout();

    $this->get('/projects')->assertRedirect(route('login'));
    $this->get('/users')->assertRedirect(route('login'));
});

test('system settings are administrator only', function (): void {
    $siteManager = User::where('email', 'tariq.m@odconstruction.local')->firstOrFail();
    $this->actingAs($siteManager);

    $this->get('/settings')->assertForbidden();
    $this->put('/settings', ['settings' => ['general.company_name' => 'Nope']])->assertForbidden();
});

test('administrator can update system settings', function (): void {
    $this->put('/settings', [
        'settings' => [
            'general.company_name' => 'OD Construction (Test)',
            'general.font_family' => 'Poppins',
            'general.theme_mode' => 'dark',
            'theme.primary_color' => '#123456',
            'request_categories' => "Equipment\nSafety\nCustom Category",
            'notifications.email_alerts' => '1',
            'uploads.max_files' => '5',
        ],
        'stage_phases' => [
            [
                'key' => 'design',
                'label' => 'Design',
                'gate' => '0',
                'stages' => [
                    ['key' => 'design', 'label' => 'Design'],
                ],
            ],
            [
                'key' => 'build',
                'label' => 'Build',
                'gate' => '1',
                'stages' => [
                    ['key' => 'build', 'label' => 'Build', 'requires' => ['remarks']],
                ],
            ],
        ],
    ])->assertRedirect(route('settings.index'))
        ->assertSessionHas('success');

    expect(Setting::get('general.company_name'))->toBe('OD Construction (Test)');
    expect(Setting::get('general.font_family'))->toBe('Poppins');
    expect(Setting::get('general.theme_mode'))->toBe('dark');
    expect(Setting::get('theme.primary_color'))->toBe('#123456');
    expect(Setting::list('requests.categories'))->toContain('Custom Category');
    expect(Setting::get('notifications.email_alerts'))->toBeTrue();
    expect(Setting::get('uploads.max_files'))->toBe(5);
    expect(SiteStage::configuredStages())->toHaveKeys(['design', 'build']);
    expect(SiteStage::configuredPhases())->toHaveCount(2);
    expect(SiteStage::requirementsForStage('build'))->toBe(['remarks']);
});

test('administrator can reset theme settings to defaults', function (): void {
    Setting::put('theme.primary_color', '#123456');
    Setting::put('theme.dark_sidebar_bg', '#abcdef');
    Setting::put('general.font_family', 'Poppins');
    Setting::put('general.theme_mode', 'dark');
    Setting::put('general.company_name', 'Custom Name');
    Setting::put('general.brand_mark', 'CN');
    Setting::put('general.tagline', 'Custom Tagline');

    $this->post(route('settings.reset-theme'))
        ->assertRedirect(route('settings.index', ['tab' => 'theme']))
        ->assertSessionHas('success');

    expect(Setting::get('theme.primary_color'))->toBe('#4f46e5');
    expect(Setting::get('theme.dark_sidebar_bg'))->toBe('#0d1526');
    expect(Setting::get('general.font_family'))->toBe('Inter');
    expect(Setting::get('general.theme_mode'))->toBe('system');
    expect(Setting::get('general.company_name'))->toBe('Construction');
    expect(Setting::get('general.brand_mark'))->toBe('C');
    expect(Setting::get('general.tagline'))->toBe('Operations Suite');
});

test('maintenance mode blocks non-admin users only', function (): void {
    Setting::put('maintenance.enabled', true);
    Setting::put('maintenance.message', 'Back soon.');

    // Administrator retains access
    $this->get('/dashboard')->assertOk();

    // Site Manager is blocked
    $siteManager = User::where('email', 'tariq.m@odconstruction.local')->firstOrFail();
    $this->actingAs($siteManager);
    $this->get('/dashboard')->assertStatus(503)->assertSee('Back soon.');

    // Guests can still reach login
    auth()->logout();
    $this->get('/')->assertOk();

    Setting::put('maintenance.enabled', false);
});

test('profile information and password endpoints validate and succeed', function (): void {
    $this->put(route('profile.update'), [
        'name' => 'Updated Operations Lead',
        'phone' => '+92 300 9998887',
    ])->assertRedirect(route('profile.show'))
        ->assertSessionHas('success');

    $this->put(route('profile.password'), [
        'current_password' => 'wrong-password',
        'password' => 'new-secure-password',
        'password_confirmation' => 'new-secure-password',
    ])->assertSessionHasErrors(['current_password']);

    $this->put(route('profile.password'), [
        'current_password' => 'Admin@123',
        'password' => 'short',
        'password_confirmation' => 'mismatch',
    ])->assertSessionHasErrors(['password']);

    $this->put(route('profile.password'), [
        'current_password' => 'Admin@123',
        'password' => 'new-secure-password',
        'password_confirmation' => 'new-secure-password',
    ])->assertRedirect(route('profile.show'))
        ->assertSessionHas('success');
});

test('user edit and delete enforce protected and self-account safeguards', function (): void {
    $admin = User::where('email', 'admin@mail.com')->firstOrFail();
    $hod = User::where('email', 'farhan.ali@odconstruction.local')->firstOrFail();
    $tariq = User::where('email', 'tariq.m@odconstruction.local')->firstOrFail();
    $bilal = User::where('email', 'bilal.q@odconstruction.local')->firstOrFail();

    $this->put(route('users.update', $tariq->id), [
        'name' => 'Tariq Mahmood',
        'email' => 'tariq.m@odconstruction.local',
        'role' => 'Site Manager',
        'status' => 'active',
    ])->assertRedirect(route('users.index'))
        ->assertSessionHas('success');

    // Protected account role cannot be downgraded
    $this->put(route('users.update', $hod->id), [
        'name' => 'Engr. Farhan Ali',
        'email' => 'farhan.ali@odconstruction.local',
        'role' => 'Site Manager',
        'status' => 'active',
    ])->assertSessionHas('error');

    // Cannot delete own active account (admin)
    $this->delete(route('users.destroy', $admin->id))
        ->assertRedirect(route('users.index'))
        ->assertSessionHas('error');

    // Cannot delete protected system account (hod)
    $this->delete(route('users.destroy', $hod->id))
        ->assertRedirect(route('users.index'))
        ->assertSessionHas('error');

    // Can delete standard user
    $this->delete(route('users.destroy', $bilal->id))
        ->assertRedirect(route('users.index'))
        ->assertSessionHas('success');
});

test('admin can reset another user password via user update', function (): void {
    $tariq = User::where('email', 'tariq.m@odconstruction.local')->firstOrFail();

    $this->put(route('users.update', $tariq->id), [
        'name' => $tariq->name,
        'email' => $tariq->email,
        'role' => $tariq->role,
        'status' => $tariq->status,
        'password' => 'NewSecurePass123',
        'password_confirmation' => 'NewSecurePass123',
    ])->assertRedirect(route('users.index'))
        ->assertSessionHas('success');

    $this->assertTrue(Hash::check('NewSecurePass123', $tariq->fresh()->password));
});

test('blank password keeps existing user password unchanged', function (): void {
    $tariq = User::where('email', 'tariq.m@odconstruction.local')->firstOrFail();
    $originalHash = $tariq->password;

    $this->put(route('users.update', $tariq->id), [
        'name' => $tariq->name,
        'email' => $tariq->email,
        'role' => $tariq->role,
        'status' => $tariq->status,
    ])->assertRedirect(route('users.index'))
        ->assertSessionHas('success');

    $this->assertSame($originalHash, $tariq->fresh()->password);
});

test('user password confirmation must match when resetting password', function (): void {
    $tariq = User::where('email', 'tariq.m@odconstruction.local')->firstOrFail();
    $originalHash = $tariq->password;

    $this->put(route('users.update', $tariq->id), [
        'name' => $tariq->name,
        'email' => $tariq->email,
        'role' => $tariq->role,
        'status' => $tariq->status,
        'password' => 'NewSecurePass123',
        'password_confirmation' => 'DifferentPass456',
    ])->assertSessionHasErrors('password');

    $this->assertSame($originalHash, $tariq->fresh()->password);
});

test('project creation accepts empty fields and stores project with sites', function (): void {
    // Every field is optional — a bare submission still creates a project.
    $this->post(route('projects.store'), [])
        ->assertRedirect(route('projects.index'))
        ->assertSessionHas('success');

    expect(Project::latest('id')->firstOrFail()->name)->toBeNull();

    $this->post(route('projects.store'), [
        'name' => 'Test Civic Tower',
        'client' => 'Test Authority',
        'city' => 'Lahore',
        'start_date' => '2026-01-01',
        'department' => 'government',
        'status' => 'planned',
        'budget' => 1000000,
        'sites' => [
            ['name' => 'Test Site A', 'location' => 'Block 5'],
        ],
    ])->assertRedirect(route('projects.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('projects', ['name' => 'Test Civic Tower']);

    $site = Site::where('name', 'Test Site A')->firstOrFail();
    expect($site->code)->toStartWith('LAH-');
});

test('site request store validates required fields and creates request', function (): void {
    $this->post(route('requests.store'), [
        'site_id' => 1,
        'category' => 'Equipment',
        'title' => 'Need crane for lift',
        'priority' => 'high',
    ])->assertSessionHasErrors(['description']);

    $this->post(route('requests.store'), [
        'site_id' => 1,
        'category' => 'Equipment',
        'title' => 'Need crane for lift',
        'priority' => 'high',
        'description' => 'Mobile crane required for MEP lift on 3rd floor.',
    ])->assertRedirect();

    $this->assertDatabaseHas('site_requests', ['title' => 'Need crane for lift', 'status' => 'pending']);
});

test('site request review approves with remarks', function (): void {
    $this->post(route('requests.store'), [
        'site_id' => 1,
        'category' => 'Safety',
        'title' => 'Harness audit required',
        'priority' => 'urgent',
        'description' => 'Fall-arrest harness inspection overdue for tower crew.',
    ]);

    $request = SiteRequest::where('title', 'Harness audit required')->firstOrFail();

    $this->actingAs(User::where('email', 'asma.noor@odconstruction.local')->firstOrFail());

    $this->post(route('requests.review', $request->id), [
        'decision' => 'approved',
        'hod_remarks' => 'Approved — schedule audit within 48 hours.',
    ])->assertRedirect(route('requests.show', $request->id))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('site_requests', [
        'id' => $request->id,
        'status' => 'approved',
    ]);
});

test('site request edit update and delete pending request', function (): void {
    $this->post(route('requests.store'), [
        'site_id' => 1,
        'category' => 'Manpower',
        'title' => 'Extra electricians needed',
        'priority' => 'medium',
        'description' => 'Need 4 additional electricians for facade works.',
    ]);

    $request = SiteRequest::where('title', 'Extra electricians needed')->firstOrFail();

    $this->put(route('requests.update', $request->id), [
        'site_id' => 1,
        'category' => 'Manpower',
        'title' => 'Extra electricians needed — updated',
        'priority' => 'high',
        'description' => 'Need 6 additional electricians for facade works.',
    ])->assertRedirect(route('requests.show', $request->id))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('site_requests', ['id' => $request->id, 'title' => 'Extra electricians needed — updated']);

    $this->delete(route('requests.destroy', $request->id))
        ->assertRedirect(route('requests.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('site_requests', ['id' => $request->id]);
});

test('project update and delete', function (): void {
    $this->put(route('projects.update', 1), [
        'name' => 'Lahore Civic Complex — Phase 2',
        'client' => 'Punjab Infrastructure Authority',
        'city' => 'Lahore',
        'start_date' => '2026-01-01',
        'department' => 'government',
        'status' => 'active',
        'budget' => 50000000,
    ])->assertRedirect(route('projects.show', 1))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('projects', ['id' => 1, 'name' => 'Lahore Civic Complex — Phase 2']);

    $this->delete(route('projects.destroy', 1))
        ->assertRedirect(route('projects.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('projects', ['id' => 1]);
});

test('daily log update and delete', function (): void {
    $this->put(route('daily-logs.update', 1), [
        'site_id' => 1,
        'report_date' => '2026-01-15',
        'title' => 'Updated Foundation Report',
        'supervisor_name' => 'Engr. Updated',
        'worker_count' => 45,
        'work_summary' => 'Updated summary of works.',
    ])->assertRedirect(route('daily-logs.show', 1))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('daily_logs', ['id' => 1, 'title' => 'Updated Foundation Report']);

    $this->delete(route('daily-logs.destroy', 1))
        ->assertRedirect(route('daily-logs.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('daily_logs', ['id' => 1]);
});

test('media attachment can be deleted', function (): void {
    $media = MediaAttachment::firstOrFail();

    $this->delete(route('media.destroy', $media->id))
        ->assertRedirect(route('media.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('media_attachments', ['id' => $media->id]);
});

test('video media uploads store raw base64 payload', function (): void {
    $payload = base64_encode("\x00\x00\x00\x18ftypmp42".str_repeat('x', 2048));

    $this->post(route('media.store'), [
        'site_id' => 1,
        'media_base64' => [
            [
                'data' => 'data:video/mp4;base64,'.$payload,
                'type' => 'video',
                'name' => 'site-walkthrough.mp4',
                'mime' => 'video/mp4',
            ],
        ],
    ])->assertRedirect(route('media.index'))
        ->assertSessionHas('success');

    $attachment = MediaAttachment::where('filename', 'site-walkthrough.mp4')->firstOrFail();

    expect($attachment->media_type)->toBe('video')
        ->and($attachment->mime_type)->toBe('video/mp4')
        ->and($attachment->data)->toBe($payload);

    $this->get(route('media.download', $attachment->id))
        ->assertOk()
        ->assertHeader('content-type', 'video/mp4')
        ->assertHeader('content-disposition', 'attachment; filename="site-walkthrough.mp4"');

    $this->get(route('media.file', $attachment->id))
        ->assertOk()
        ->assertHeader('content-type', 'video/mp4')
        ->assertHeader('content-disposition', 'inline; filename="site-walkthrough.mp4"');
});

test('media gallery excludes pdf documents', function (): void {
    $pdf = MediaAttachment::create([
        'site_id' => 1,
        'user_id' => auth()->id(),
        'filename' => 'structural-drawings.pdf',
        'mime_type' => 'application/pdf',
        'media_type' => 'pdf',
        'size_bytes' => 1024,
        'data' => base64_encode('%PDF-1.4 fake'),
    ]);

    $photo = MediaAttachment::create([
        'site_id' => 1,
        'user_id' => auth()->id(),
        'filename' => 'site-photo.jpg',
        'mime_type' => 'image/jpeg',
        'media_type' => 'photo',
        'size_bytes' => 2048,
        'data' => base64_encode('fake-image'),
    ]);

    $this->get(route('media.index'))
        ->assertOk()
        ->assertViewHas('mediaItems', function ($items) use ($pdf, $photo): bool {
            $ids = $items->modelKeys();

            return ! in_array($pdf->id, $ids, true) && in_array($photo->id, $ids, true);
        });
});

test('demand create update and delete with line items', function (): void {
    $this->post(route('demands.store'), [
        'site_id' => 1,
        'date' => '2026-02-01',
        'amount' => 100000,
        'payment_mode' => 'Bank Transfer',
        'description' => 'Cement and steel demand',
        'status' => 'pending',
        'items' => [
            ['head' => 'Cement', 'vendor' => 'Maple', 'rate' => 1200, 'quantity' => 50],
            ['head' => 'Steel', 'vendor' => null, 'rate' => 2000, 'quantity' => 20],
        ],
    ])->assertRedirect();

    $demand = Demand::where('description', 'Cement and steel demand')->firstOrFail();

    expect($demand->code)->toStartWith('DEM-');
    expect((float) $demand->amount)->toBe(100000.0); // 50*1200 + 20*2000
    expect($demand->items)->toHaveCount(2);
    expect($demand->project_id)->toBe(Site::findOrFail(1)->project_id);

    $this->put(route('demands.update', $demand->id), [
        'site_id' => 1,
        'date' => '2026-02-02',
        'amount' => 50000,
        'status' => 'approved',
        'items' => [
            ['head' => 'Cement', 'vendor' => 'Maple', 'rate' => 1000, 'quantity' => 50],
        ],
    ])->assertRedirect(route('demands.show', $demand->id))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('demands', ['id' => $demand->id, 'status' => 'approved']);
    expect($demand->fresh()->items)->toHaveCount(1);
    expect($demand->fresh()->approved_by_user_id)->not->toBeNull();

    $this->delete(route('demands.destroy', $demand->id))
        ->assertRedirect(route('demands.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('demands', ['id' => $demand->id]);
    $this->assertDatabaseMissing('demand_items', ['demand_id' => $demand->id]);
});

test('utilization create update and delete with line items', function (): void {
    $demand = Demand::where('status', 'approved')->first()
        ?? Demand::firstOrFail();

    $this->post(route('utilizations.store'), [
        'demand_id' => $demand->id,
        'date' => '2026-02-05',
        'total_amount' => 30000,
        'description' => 'First utilization tranche',
        'status' => 'pending',
        'items' => [
            ['head' => 'Cement', 'vendor' => 'Maple', 'rate' => 1000, 'quantity' => 30],
        ],
    ])->assertRedirect();

    $utilization = Utilization::where('description', 'First utilization tranche')->firstOrFail();

    expect($utilization->code)->toStartWith('UTL-');
    expect((float) $utilization->total_amount)->toBe(30000.0);
    expect($utilization->site_id)->toBe($demand->site_id);
    expect($utilization->items)->toHaveCount(1);

    $this->put(route('utilizations.update', $utilization->id), [
        'demand_id' => $demand->id,
        'date' => '2026-02-06',
        'total_amount' => 15000,
        'status' => 'approved',
        'items' => [],
    ])->assertRedirect(route('utilizations.show', $utilization->id))
        ->assertSessionHas('success');

    $fresh = $utilization->fresh();
    expect($fresh->status)->toBe('approved');
    expect($fresh->total_amount)->toEqual('15000.00');

    $this->delete(route('utilizations.destroy', $utilization->id))
        ->assertRedirect(route('utilizations.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('utilizations', ['id' => $utilization->id]);
});

test('site manager can create demand and utilization without submitting status', function (): void {
    $siteManager = User::where('email', 'tariq.m@odconstruction.local')->firstOrFail();
    $this->actingAs($siteManager);

    // SM form hides status/payment fields entirely — none are submitted
    $this->post(route('demands.store'), [
        'site_id' => 1,
        'date' => '2026-12-14',
        'amount' => 50000,
        'description' => 'SM demand without status field',
        'items' => [
            ['head' => 'Cement', 'vendor' => 'Maple', 'rate' => 1000, 'quantity' => 50],
        ],
    ])->assertSessionDoesntHaveErrors();

    $demand = Demand::where('description', 'SM demand without status field')->firstOrFail();
    expect($demand->status)->toBe('pending');
    expect($demand->approved_amount)->toBeNull();
    expect((float) $demand->wallet_amount)->toBe(0.0);
    expect($demand->payment_mode)->toBeNull();

    $approvedDemand = Demand::create([
        'code' => 'DEM-TEST-01',
        'project_id' => $demand->project_id,
        'site_id' => 1,
        'date' => '2026-12-01',
        'amount' => 100000,
        'approved_amount' => 100000,
        'status' => 'approved',
        'created_by_user_id' => $siteManager->id,
    ]);

    $this->post(route('utilizations.store'), [
        'demand_id' => $approvedDemand->id,
        'date' => '2026-12-14',
        'total_amount' => 10000,
        'description' => 'SM utilization without status field',
        'items' => [
            ['head' => 'Cement', 'vendor' => 'Maple', 'rate' => 1000, 'quantity' => 10],
        ],
    ])->assertSessionDoesntHaveErrors();

    $utilization = Utilization::where('description', 'SM utilization without status field')->firstOrFail();
    expect($utilization->status)->toBe('pending');
});

test('phase timeline create update and delete', function (): void {
    $this->post(route('timelines.store'), [
        'site_id' => 1,
        'phase_name' => 'MEP First Fix',
    ])->assertSessionHasErrors(['progress']);

    $this->post(route('timelines.store'), [
        'site_id' => 1,
        'phase_name' => 'MEP First Fix',
        'approved_start_date' => '2026-03-01',
        'approved_end_date' => '2026-04-15',
        'progress' => 20,
        'variance_reason' => 'Awaiting conduit delivery.',
    ])->assertRedirect(route('timelines.index'))
        ->assertSessionHas('success');

    $phase = PhaseTimeline::where('phase_name', 'MEP First Fix')->firstOrFail();
    expect($phase->site_id)->toBe(1);

    $this->put(route('timelines.update', $phase->id), [
        'site_id' => 1,
        'phase_name' => 'MEP First Fix',
        'approved_start_date' => '2026-03-01',
        'approved_end_date' => '2026-04-10',
        'actual_start_date' => '2026-03-02',
        'forecast_end_date' => '2026-04-20',
        'progress' => 55,
    ])->assertRedirect(route('timelines.index'))
        ->assertSessionHas('success');

    expect($phase->fresh()->progress)->toBe(55);

    $this->delete(route('timelines.destroy', $phase->id))
        ->assertRedirect(route('timelines.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('phase_timelines', ['id' => $phase->id]);
});

test('construction phase stage update auto-syncs phase timeline', function (): void {
    // Remove any seeded Construction Execution phase rows for site 1 to isolate the auto-create.
    PhaseTimeline::where('site_id', 1)->where('phase_name', 'Construction Execution')->delete();

    // civil_flooring is already active on seeded site 1 — finishing is
    // sequence-locked behind incomplete construction stages.
    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => 'civil_flooring',
        'status' => 'in_progress',
        'progress' => 40,
    ])->assertRedirect();

    $phase = PhaseTimeline::where('site_id', 1)->where('phase_name', 'Construction Execution')->first();

    expect($phase)->not->toBeNull()
        ->and($phase->actual_start_date)->not->toBeNull()
        ->and($phase->approved_start_date)->toBeNull();

    // Complete the remaining construction-phase stages so the phase closes.
    SiteStage::where('site_id', 1)
        ->whereIn('stage', ['mep_services', 'finishing'])
        ->update(['status' => 'completed', 'progress' => 100, 'completed_at' => now()->toDateString()]);

    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => 'civil_flooring',
        'status' => 'completed',
        'progress' => 100,
    ])->assertRedirect();

    $phase->refresh();
    expect($phase->progress)->toBe(100)
        ->and($phase->actual_end_date)->not->toBeNull();
});
