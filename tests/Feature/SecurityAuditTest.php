<?php

use App\Models\Site;
use App\Models\SiteRequest;
use App\Models\User;
use App\Support\MediaStore;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\ConstructionDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed([
        AdminUserSeeder::class,
        ConstructionDataSeeder::class,
    ]);
});

function auditPm(): User
{
    return User::where('email', 'asma.noor@odconstruction.local')->firstOrFail();
}

test('artisan helper routes are not exposed over http', function (string $uri): void {
    $this->actingAs(User::where('email', 'admin@mail.com')->firstOrFail())
        ->get($uri)
        ->assertNotFound();
})->with([
    '/run-migrations',
    '/run-seeders',
    '/optimize-app',
    '/storage-link',
]);

test('project manager cannot review a request outside their site scope', function (): void {
    $pm = auditPm();
    $outOfScopeSite = Site::whereHas('project', fn ($q) => $q->where('code', 'PRO-ISB-003'))->firstOrFail();

    $request = SiteRequest::create([
        'site_id' => $outOfScopeSite->id,
        'requested_by_user_id' => User::where('email', 'tariq.m@odconstruction.local')->value('id'),
        'code' => 'REQ-AUDIT-001',
        'category' => 'Safety',
        'title' => 'Out-of-scope review attempt',
        'priority' => 'medium',
        'description' => 'PM must not review requests on sites they cannot access.',
        'status' => 'pending',
    ]);

    $this->actingAs($pm)
        ->post(route('requests.review', $request->id), [
            'decision' => 'approved',
            'hod_remarks' => 'Attempted cross-site approval.',
        ])
        ->assertForbidden();

    expect($request->fresh()->status)->toBe('pending');
});

test('approval queue hides pending items outside the user site scope', function (): void {
    $pm = auditPm();
    $outOfScopeSite = Site::whereHas('project', fn ($q) => $q->where('code', 'PRO-ISB-003'))->firstOrFail();

    SiteRequest::create([
        'site_id' => $outOfScopeSite->id,
        'requested_by_user_id' => User::where('email', 'tariq.m@odconstruction.local')->value('id'),
        'code' => 'REQ-AUDIT-002',
        'category' => 'Safety',
        'title' => 'HiddenFromPmQueueTitle',
        'priority' => 'medium',
        'description' => 'Should not appear in the PM approval queue.',
        'status' => 'pending',
    ]);

    $this->actingAs($pm)
        ->get('/approvals')
        ->assertOk()
        ->assertDontSee('HiddenFromPmQueueTitle');
});

test('media store rejects non-media mime types smuggled via declared type', function (): void {
    $payload = base64_encode('<html><script>alert(1)</script></html>');

    expect(MediaStore::process("data:text/html;base64,{$payload}", 'pdf', 'evil.pdf'))->toBeNull()
        ->and(MediaStore::process("data:text/html;base64,{$payload}", 'video', 'evil.mp4'))->toBeNull()
        ->and(MediaStore::process('data:application/pdf;base64,'.base64_encode('%PDF-1.4 fake'), 'pdf', 'doc.pdf'))->not->toBeNull();
});

test('login endpoint is rate limited', function (): void {
    for ($i = 0; $i < 5; $i++) {
        $this->post('/redirect/login', [
            'email' => 'nobody@example.com',
            'password' => 'wrong-password',
        ]);
    }

    $this->post('/redirect/login', [
        'email' => 'nobody@example.com',
        'password' => 'wrong-password',
    ])->assertStatus(429);
});

test('clearing a site manager revokes their site-only access grant', function (): void {
    $pm = auditPm();
    $sm = User::where('email', 'tariq.m@odconstruction.local')->firstOrFail();
    $site = Site::whereHas('project', fn ($q) => $q->where('code', 'PRO-LHR-012'))->firstOrFail();

    // PM assigns the SM as primary manager on an in-scope site
    $this->actingAs($pm)
        ->post(route('projects.sites.assign-manager', [$site->project_id, $site->id]), [
            'manager_id' => $sm->id,
        ])
        ->assertRedirect();

    expect($site->fresh()->assignees()->where('users.id', $sm->id)->exists())->toBeTrue();

    // Clearing the manager removes the SM-only pivot grant
    $this->actingAs($pm)
        ->post(route('projects.sites.assign-manager', [$site->project_id, $site->id]), [
            'manager_id' => null,
        ])
        ->assertRedirect();

    expect($site->fresh()->manager_id)->toBeNull()
        ->and($site->fresh()->assignees()->where('users.id', $sm->id)->exists())->toBeFalse();
});
