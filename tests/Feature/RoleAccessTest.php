<?php

use App\Models\DailyLog;
use App\Models\Demand;
use App\Models\MediaAttachment;
use App\Models\Project;
use App\Models\Site;
use App\Models\SiteRequest;
use App\Models\SiteStage;
use App\Models\User;
use App\Models\Utilization;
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

function roleUser(string $email): User
{
    return User::where('email', $email)->firstOrFail();
}

test('site manager dashboard is role-scoped', function (): void {
    $this->actingAs(roleUser('tariq.m@odconstruction.local'))
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('Site Operations Dashboard')
        ->assertSee('My Workload');
});

test('site manager accesses demands, utilizations, requests and daily logs only', function (): void {
    $sm = roleUser('tariq.m@odconstruction.local');
    $this->actingAs($sm);

    // Allowed modules
    $this->get('/dashboard')->assertOk();
    $this->get('/demands')->assertOk();
    $this->get('/utilizations')->assertOk();
    $this->get('/requests')->assertOk();
    $this->get('/daily-logs')->assertOk();
    $this->get('/daily-logs/create')->assertOk();

    // Everything else is forbidden (including ledgers)
    foreach (['/sites', '/projects', '/media', '/documents', '/stages', '/timelines', '/reports', '/approvals', '/users', '/settings', '/export/daily-logs', '/demands/ledger', '/utilizations/ledger'] as $uri) {
        $this->get($uri)->assertForbidden();
    }
});

test('site manager is blocked from management modules', function (string $uri): void {
    $this->actingAs(roleUser('tariq.m@odconstruction.local'))
        ->get($uri)
        ->assertForbidden();
})->with([
    'settings' => '/settings',
    'users' => '/users',
    'reports' => '/reports',
    'approvals queue' => '/approvals',
    'csv export' => '/export/daily-logs',
    'pdf report' => '/reports/pdf',
]);

test('site manager cannot submit a request for an unauthorized site', function (): void {
    $this->actingAs(roleUser('tariq.m@odconstruction.local'))
        ->post(route('requests.store'), [
            'site_id' => 2,
            'category' => 'Equipment',
            'title' => 'Out-of-scope request',
            'priority' => 'high',
            'description' => 'Attempting to submit for a site the manager cannot access.',
        ]);

    $this->assertDatabaseMissing('site_requests', ['title' => 'Out-of-scope request']);
});

test('site manager cannot read another site\'s daily log', function (): void {
    $logOnSiteTwo = DailyLog::where('site_id', 2)->firstOrFail();

    $this->actingAs(roleUser('tariq.m@odconstruction.local'))
        ->get(route('daily-logs.show', $logOnSiteTwo->id))
        ->assertForbidden();
});

test('site manager cannot fetch media outside their sites', function (): void {
    $attachment = MediaAttachment::where('site_id', 2)->firstOrFail();

    $this->actingAs(roleUser('tariq.m@odconstruction.local'))
        ->get(route('media.file', $attachment->id))
        ->assertForbidden();
});

test('hod sees all sites and approvals but not admin modules', function (): void {
    $this->actingAs(roleUser('farhan.ali@odconstruction.local'))
        ->get('/sites')
        ->assertOk()
        ->assertSee('Site Alpha')
        ->assertSee('Commercial Tower B')
        ->assertSee('Capital Heights');

    $this->actingAs(roleUser('farhan.ali@odconstruction.local'))
        ->get('/approvals')
        ->assertOk();

    $this->actingAs(roleUser('farhan.ali@odconstruction.local'))
        ->get('/reports')
        ->assertOk();

    $this->actingAs(roleUser('farhan.ali@odconstruction.local'))
        ->get('/settings')
        ->assertForbidden();

    $this->actingAs(roleUser('farhan.ali@odconstruction.local'))
        ->get('/users')
        ->assertForbidden();
});

test('project manager is isolated to assigned sites', function (): void {
    $pm = User::factory()->create([
        'name' => 'Test PM',
        'email' => 'pm.test@odconstruction.local',
        'role' => 'Project Manager',
        'status' => 'active',
    ]);
    $pm->authorizedSites()->sync([1]);

    $this->actingAs($pm)
        ->get('/projects')
        ->assertOk()
        ->assertSee('Lahore Civic Complex')
        ->assertDontSee('Gulberg Commercial Plaza');

    $this->actingAs($pm)
        ->get('/sites/1')
        ->assertOk();

    $this->actingAs($pm)
        ->get('/sites/2')
        ->assertForbidden();

    $this->actingAs($pm)
        ->get('/settings')
        ->assertForbidden();
});

test('project manager approves operational records for any site', function (): void {
    $pm = User::factory()->create([
        'name' => 'Test PM 2',
        'email' => 'pm.test2@odconstruction.local',
        'role' => 'Project Manager',
        'status' => 'active',
    ]);
    $pm->authorizedSites()->sync([1]);

    $request = SiteRequest::create([
        'site_id' => 1,
        'requested_by_user_id' => roleUser('tariq.m@odconstruction.local')->id,
        'code' => 'REQ-TEST-001',
        'category' => 'Safety',
        'title' => 'PM approval attempt',
        'priority' => 'medium',
        'description' => 'Reviewed by the project manager.',
        'status' => 'pending',
    ]);

    $this->actingAs($pm)
        ->post(route('requests.review', $request->id), [
            'decision' => 'approved',
            'hod_remarks' => 'Approved by PM.',
        ])
        ->assertRedirect(route('requests.show', $request->id));

    expect($request->fresh()->status)->toBe('approved');
});

test('project manager cannot approve a request they submitted', function (): void {
    $pm = User::factory()->create([
        'name' => 'Test PM 3',
        'email' => 'pm.test3@odconstruction.local',
        'role' => 'Project Manager',
        'status' => 'active',
    ]);

    $request = SiteRequest::create([
        'site_id' => 1,
        'requested_by_user_id' => $pm->id,
        'code' => 'REQ-TEST-002',
        'category' => 'Safety',
        'title' => 'Self-review attempt',
        'priority' => 'medium',
        'description' => 'PM cannot review own request.',
        'status' => 'pending',
    ]);

    $this->actingAs($pm)
        ->post(route('requests.review', $request->id), [
            'decision' => 'approved',
            'hod_remarks' => 'Self approval.',
        ])
        ->assertSessionHas('error');

    expect($request->fresh()->status)->toBe('pending');
});

test('admin retains full access', function (): void {
    $this->actingAs(roleUser('admin@mail.com'))
        ->get('/settings')
        ->assertOk();

    $this->actingAs(roleUser('admin@mail.com'))
        ->get('/users')
        ->assertOk();

    $this->actingAs(roleUser('admin@mail.com'))
        ->get('/sites/2')
        ->assertOk();
});

test('upper roles can access ledgers', function (): void {
    // HOD
    $this->actingAs(roleUser('farhan.ali@odconstruction.local'))
        ->get('/demands/ledger')
        ->assertOk();

    $this->actingAs(roleUser('farhan.ali@odconstruction.local'))
        ->get('/utilizations/ledger')
        ->assertOk();

    // Administrator
    $this->actingAs(roleUser('admin@mail.com'))
        ->get('/demands/ledger')
        ->assertOk();

    $this->actingAs(roleUser('admin@mail.com'))
        ->get('/utilizations/ledger')
        ->assertOk();
});

test('progress report is accessible to upper roles only', function (): void {
    // HOD
    $this->actingAs(roleUser('farhan.ali@odconstruction.local'))
        ->get('/reports/progress')
        ->assertOk();

    // Administrator
    $this->actingAs(roleUser('admin@mail.com'))
        ->get('/reports/progress')
        ->assertOk();

    // Site Manager - forbidden
    $this->actingAs(roleUser('tariq.m@odconstruction.local'))
        ->get('/reports/progress')
        ->assertForbidden();
});

test('architect accesses design modules only on assigned sites', function (): void {
    $architect = roleUser('usman.t@odconstruction.local');
    $this->actingAs($architect);

    // Allowed modules
    $this->get('/dashboard')->assertOk();
    $this->get('/projects')->assertOk();
    $this->get('/sites')->assertOk();
    $this->get('/stages')->assertOk();
    $this->get('/media')->assertOk();
    $this->get('/documents')->assertOk();
    $this->get('/daily-logs')->assertOk();

    // Forbidden modules
    foreach (['/demands', '/utilizations', '/requests', '/timelines', '/reports', '/approvals', '/users', '/settings', '/export/sites'] as $uri) {
        $this->get($uri)->assertForbidden();
    }
});

test('architect can update design stages but not approve them', function (): void {
    $architect = roleUser('usman.t@odconstruction.local');
    $this->actingAs($architect);

    // Architect submits 2D design for review on assigned site 1
    // (design stages require remarks on review)
    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => '2d_design',
        'status' => 'under_review',
        'progress' => 90,
        'remarks' => '2D floor plans issued for review.',
    ])->assertRedirect(route('stages.index'));

    // Architect cannot approve their own submission
    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => '2d_design',
        'status' => 'approved',
        'progress' => 100,
        'remarks' => 'Attempted self-approval.',
    ])->assertSessionHas('error');

    // Architect cannot touch BOQ or construction stages
    foreach (['boq', 'finishing'] as $stage) {
        $this->post(route('stages.update'), [
            'site_id' => 1,
            'stage' => $stage,
            'status' => 'in_progress',
            'progress' => 10,
        ])->assertSessionHas('error');
    }
});

test('project director approves design stages and sees all sites', function (): void {
    $director = roleUser('sana.iqbal@odconstruction.local');
    $this->actingAs($director);

    $this->get('/sites')->assertOk()->assertSee('Site Alpha');
    $this->get('/projects')->assertOk();
    $this->get('/settings')->assertForbidden();
    $this->get('/users')->assertForbidden();

    // Director approves the architect's 2D submission
    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => '2d_design',
        'status' => 'approved',
        'progress' => 100,
        'remarks' => 'Design approved for construction.',
    ])->assertRedirect(route('stages.index'));

    // Director cannot approve BOQ — that is the HOD's role
    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => 'boq',
        'status' => 'approved',
        'progress' => 100,
    ])->assertSessionHas('error');

    // Phase gates apply to every role: BOQ stays gated until the design
    // phase stages are fully completed (approved alone does not unlock).
    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => 'boq',
        'status' => 'in_progress',
        'progress' => 40,
    ])->assertSessionHas('error');

    // With the design phase completed, the Director can update BOQ
    // progress through non-approval statuses.
    SiteStage::where('site_id', 1)
        ->whereIn('stage', ['asbuilt', '2d_design', '3d_design'])
        ->update(['status' => 'completed', 'progress' => 100]);

    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => 'boq',
        'status' => 'in_progress',
        'progress' => 40,
    ])->assertRedirect(route('stages.index'));
});

test('hod approves boq stage but not operational records', function (): void {
    $hod = roleUser('farhan.ali@odconstruction.local');
    $this->actingAs($hod);

    // HOD can move BOQ through non-approval statuses (design phase already
    // completed on seeded site 1)
    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => 'boq',
        'status' => 'in_progress',
        'progress' => 40,
    ])->assertRedirect(route('stages.index'));

    // HOD approves BOQ
    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => 'boq',
        'status' => 'approved',
        'progress' => 100,
        'remarks' => 'BOQ rates verified.',
    ])->assertRedirect(route('stages.index'));

    // HOD cannot approve design stages (Director's job)
    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => '3d_design',
        'status' => 'approved',
        'progress' => 100,
    ])->assertSessionHas('error');

    // HOD's only stage power is BOQ (update + approve) — no rights on
    // stages outside the configured lifecycle ('custom' bucket).
    $this->assertTrue($hod->canUpdateStage('boq'));
    $this->assertTrue($hod->canApproveStage('boq'));
    $this->assertFalse($hod->canUpdateStage('custom_stage'));
    $this->assertFalse($hod->canApproveStage('custom_stage'));

    // HOD cannot review site requests anymore
    $request = SiteRequest::create([
        'site_id' => 1,
        'requested_by_user_id' => roleUser('tariq.m@odconstruction.local')->id,
        'code' => 'REQ-TEST-003',
        'category' => 'Safety',
        'title' => 'HOD review attempt',
        'priority' => 'medium',
        'description' => 'HOD no longer approves operational records.',
        'status' => 'pending',
    ]);

    $this->post(route('requests.review', $request->id), [
        'decision' => 'approved',
        'hod_remarks' => 'Attempted HOD approval.',
    ])->assertForbidden();
});

test('project manager runs construction stage and approves completion', function (): void {
    $pm = roleUser('asma.noor@odconstruction.local'); // seeded PM assigned to projects 1 & 2
    $this->actingAs($pm);

    // IFC release sits between BOQ and construction — mark it done so the
    // construction phase gate is satisfied (PM has no IFC stage permission).
    $site = Site::findOrFail(1);
    $site->ensureStages();
    SiteStage::where('site_id', 1)->where('stage', 'ifc')
        ->update(['status' => 'completed', 'progress' => 100]);

    // Stages must start in sequence — finishing is locked while earlier
    // construction stages (mep_services, civil_flooring) are incomplete.
    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => 'finishing',
        'status' => 'in_progress',
        'progress' => 50,
    ])->assertSessionHas('error');

    // Complete the remaining construction stages in lifecycle order.
    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => 'mep_services',
        'status' => 'completed',
        'progress' => 100,
    ])->assertRedirect(route('stages.index'));

    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => 'civil_flooring',
        'status' => 'completed',
        'progress' => 100,
    ])->assertRedirect(route('stages.index'));

    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => 'finishing',
        'status' => 'in_progress',
        'progress' => 50,
    ])->assertRedirect(route('stages.index'));

    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => 'finishing',
        'status' => 'completed',
        'progress' => 100,
    ])->assertRedirect(route('stages.index'));

    // PM cannot touch design stages
    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => '2d_design',
        'status' => 'in_progress',
        'progress' => 10,
    ])->assertSessionHas('error');
});

test('site manager can submit a daily log', function (): void {
    $sm = roleUser('tariq.m@odconstruction.local');
    $this->actingAs($sm);

    $this->post(route('daily-logs.store'), [
        'site_id' => 1,
        'report_date' => '2026-12-17',
        'title' => 'Slab pour day 3',
        'supervisor_name' => 'Imran Khalid',
        'worker_count' => 30,
        'work_summary' => 'Continued slab reinforcement and shuttering checks.',
    ])->assertSessionDoesntHaveErrors();

    $this->assertDatabaseHas('daily_logs', ['title' => 'Slab pour day 3', 'user_id' => $sm->id]);
});

test('site team sync assigns and removes architects and pms only', function (): void {
    $director = roleUser('sana.iqbal@odconstruction.local');
    $architect = roleUser('usman.t@odconstruction.local');
    $pm = roleUser('asma.noor@odconstruction.local');
    $sm = User::factory()->create([
        'name' => 'Fresh SM',
        'email' => 'fresh.sm@odconstruction.local',
        'role' => 'Site Manager',
        'status' => 'active',
    ]);

    $site = Site::findOrFail(3); // site 3 has no seeded team members

    // Director assigns architect + PM; SM id is ignored (not a team role)
    $this->actingAs($director)
        ->post(route('sites.team', $site->id), [
            'user_ids' => [$architect->id, $pm->id, $sm->id],
        ])
        ->assertRedirect(route('sites.show', $site->id));

    expect($site->assignees()->where('users.id', $architect->id)->exists())->toBeTrue()
        ->and($site->assignees()->where('users.id', $pm->id)->exists())->toBeTrue()
        ->and($site->assignees()->where('users.id', $sm->id)->exists())->toBeFalse();

    // Removing the PM detaches only team-role rows
    $this->actingAs($director)
        ->post(route('sites.team', $site->id), [
            'user_ids' => [$architect->id],
        ])
        ->assertRedirect(route('sites.show', $site->id));

    expect($site->assignees()->where('users.id', $pm->id)->exists())->toBeFalse()
        ->and($site->assignees()->where('users.id', $architect->id)->exists())->toBeTrue();
});

test('site team membership grants architect site and project visibility', function (): void {
    $director = roleUser('sana.iqbal@odconstruction.local');
    $architect = roleUser('usman.t@odconstruction.local');
    $site = Site::findOrFail(3); // not assigned to the architect
    $project = $site->project;

    // Before team assignment the site and its project are forbidden
    $this->actingAs($architect)->get(route('sites.show', $site->id))->assertForbidden();
    $this->actingAs($architect)->get(route('projects.show', $project->id))->assertForbidden();

    // Director assigns the architect to the site team
    $this->actingAs($director)
        ->post(route('sites.team', $site->id), ['user_ids' => [$architect->id]])
        ->assertRedirect(route('sites.show', $site->id));

    // Architect now sees the site and its parent project — but only this site
    $this->actingAs($architect)
        ->get(route('sites.show', $site->id))
        ->assertOk()
        ->assertSee($site->name);

    $this->actingAs($architect)
        ->get(route('projects.show', $project->id))
        ->assertOk();

    expect($architect->fresh()->canAccessSite($site->id))->toBeTrue()
        ->and($architect->fresh()->visibleSites()->modelKeys())->toContain($site->id);
});

test('site assignee sync grants architect access and restricts pm to site managers', function (): void {
    $director = roleUser('sana.iqbal@odconstruction.local');
    $architect = roleUser('usman.t@odconstruction.local');
    $sm = roleUser('tariq.m@odconstruction.local');
    $site = Site::findOrFail(3); // site 3 is not assigned to the architect

    // Director assigns the architect to site 3
    $this->actingAs($director)
        ->put(route('sites.update', $site->id), [
            'name' => $site->name,
            'status' => $site->status,
            'assignee_ids' => [$architect->id, $sm->id],
        ])
        ->assertRedirect(route('sites.show', $site->id));

    expect($site->assignees()->where('users.id', $architect->id)->exists())->toBeTrue();

    $this->actingAs($architect)->get(route('sites.show', $site->id))->assertOk();
});

test('project manager assigns site managers to sites in their project', function (): void {
    $pm = roleUser('asma.noor@odconstruction.local'); // seeded PM on projects 1 & 2
    $sm = roleUser('tariq.m@odconstruction.local');
    $site = Site::findOrFail(1);

    $this->actingAs($pm)
        ->post(route('projects.sites.assign-manager', [$site->project_id, $site->id]), [
            'manager_id' => $sm->id,
        ])
        ->assertRedirect(route('projects.show', $site->project_id));

    expect($site->fresh()->manager_id)->toBe($sm->id)
        ->and($site->assignees()->where('users.id', $sm->id)->exists())->toBeTrue();

    // Clearing the assignment works too.
    $this->actingAs($pm)
        ->post(route('projects.sites.assign-manager', [$site->project_id, $site->id]), [
            'manager_id' => null,
        ])
        ->assertRedirect(route('projects.show', $site->project_id));

    expect($site->fresh()->manager_id)->toBeNull();
});

test('site manager assignment is blocked outside project access and for field roles', function (): void {
    $pm = roleUser('asma.noor@odconstruction.local');
    $sm = roleUser('tariq.m@odconstruction.local');
    $project = Project::findOrFail(3); // not assigned to the PM
    $site = $project->sites()->firstOrFail();

    // PM cannot touch sites of projects they cannot access.
    $this->actingAs($pm)
        ->post(route('projects.sites.assign-manager', [$project->id, $site->id]), [
            'manager_id' => $sm->id,
        ])
        ->assertForbidden();

    // Field roles cannot manage assignments at all.
    $this->actingAs($sm)
        ->post(route('projects.sites.assign-manager', [1, Site::findOrFail(1)->id]), [
            'manager_id' => $sm->id,
        ])
        ->assertForbidden();
});

test('site manager can be assigned from the site page', function (): void {
    $pm = roleUser('asma.noor@odconstruction.local');
    $sm = roleUser('tariq.m@odconstruction.local');
    $site = Site::findOrFail(1);

    $this->actingAs($pm)
        ->post(route('sites.assign-manager', $site->id), [
            'manager_id' => $sm->id,
        ])
        ->assertRedirect(route('sites.show', $site->id));

    expect($site->fresh()->manager_id)->toBe($sm->id)
        ->and($site->assignees()->where('users.id', $sm->id)->exists())->toBeTrue();

    // Additional Site Managers get site access via the pivot; non-SM
    // roles in the list are ignored.
    $bilal = roleUser('bilal.q@odconstruction.local');
    $nonSm = User::factory()->create(['role' => 'HOD', 'email' => 'extra.hod@odconstruction.local']);

    $this->actingAs($pm)
        ->post(route('sites.assign-manager', $site->id), [
            'manager_id' => $sm->id,
            'additional_manager_ids' => [$bilal->id, $nonSm->id],
        ])
        ->assertRedirect(route('sites.show', $site->id));

    expect($site->assignees()->where('users.id', $bilal->id)->exists())->toBeTrue()
        ->and($site->assignees()->where('users.id', $nonSm->id)->exists())->toBeFalse();

    // Unchecking an additional manager removes their site access.
    $this->actingAs($pm)
        ->post(route('sites.assign-manager', $site->id), [
            'manager_id' => $sm->id,
            'additional_manager_ids' => [],
        ])
        ->assertRedirect(route('sites.show', $site->id));

    expect($site->assignees()->where('users.id', $bilal->id)->exists())->toBeFalse()
        ->and($site->fresh()->manager_id)->toBe($sm->id);

    // Field roles cannot assign managers.
    $this->actingAs($sm)
        ->post(route('sites.assign-manager', $site->id), [
            'manager_id' => $sm->id,
        ])
        ->assertForbidden();

    // Non-manager roles are rejected by validation.
    $architect = roleUser('usman.t@odconstruction.local');
    $this->actingAs($pm)
        ->post(route('sites.assign-manager', $site->id), [
            'manager_id' => $architect->id,
        ])
        ->assertSessionHasErrors('manager_id');
});

test('project manager can open demand edit for accessible sites', function (): void {
    $pm = roleUser('asma.noor@odconstruction.local');
    $demand = Demand::where('site_id', 1)->firstOrFail();

    $this->actingAs($pm)
        ->get(route('demands.edit', $demand->id))
        ->assertOk();

    $this->actingAs($pm)
        ->get(route('demands.index'))
        ->assertOk()
        ->assertSee('Edit Demand');
});

test('project manager approves and rejects demands from the detail page', function (): void {
    $pm = roleUser('asma.noor@odconstruction.local');
    $sm = roleUser('tariq.m@odconstruction.local');

    $demand = Demand::create([
        'code' => 'DEM-REV-01',
        'project_id' => 1,
        'site_id' => 1,
        'date' => '2026-12-20',
        'amount' => 50000,
        'status' => 'pending',
        'created_by_user_id' => $sm->id,
    ]);

    // Partial approval via the review panel.
    $this->actingAs($pm)
        ->post(route('demands.review', $demand->id), [
            'decision' => 'approved',
            'review_remarks' => 'Rates verified on site.',
            'approved_amount' => 40000,
        ])
        ->assertRedirect(route('demands.show', $demand->id));

    $demand->refresh();
    expect($demand->status)->toBe('approved')
        ->and((float) $demand->approved_amount)->toBe(40000.0)
        ->and($demand->approved_by_user_id)->toBe($pm->id)
        ->and($demand->review_remarks)->toBe('Rates verified on site.');

    // Rejection path.
    $rejected = Demand::create([
        'code' => 'DEM-REV-02',
        'project_id' => 1,
        'site_id' => 1,
        'date' => '2026-12-20',
        'amount' => 20000,
        'status' => 'pending',
        'created_by_user_id' => $sm->id,
    ]);

    $this->actingAs($pm)
        ->post(route('demands.review', $rejected->id), [
            'decision' => 'rejected',
            'review_remarks' => 'Duplicate of DEM-REV-01.',
        ])
        ->assertRedirect(route('demands.show', $rejected->id));

    expect($rejected->fresh()->status)->toBe('rejected')
        ->and($rejected->fresh()->review_remarks)->toBe('Duplicate of DEM-REV-01.');

    // A PM cannot review a demand they submitted themselves.
    $own = Demand::create([
        'code' => 'DEM-REV-03',
        'project_id' => 1,
        'site_id' => 1,
        'date' => '2026-12-20',
        'amount' => 10000,
        'status' => 'pending',
        'created_by_user_id' => $pm->id,
    ]);

    $this->actingAs($pm)
        ->post(route('demands.review', $own->id), [
            'decision' => 'approved',
            'review_remarks' => 'Self review attempt.',
        ])
        ->assertSessionHas('error');

    // Site Managers cannot review demands at all.
    $this->actingAs($sm)
        ->post(route('demands.review', $rejected->id), [
            'decision' => 'approved',
            'review_remarks' => 'SM review attempt.',
        ])
        ->assertForbidden();
});

test('project manager approves a pending utilization', function (): void {
    $pm = roleUser('asma.noor@odconstruction.local');
    $sm = roleUser('tariq.m@odconstruction.local');

    $utilization = Utilization::create([
        'code' => 'UTL-REV-01',
        'demand_id' => Demand::where('site_id', 1)->firstOrFail()->id,
        'project_id' => 1,
        'site_id' => 1,
        'user_id' => $sm->id,
        'total_amount' => 10000,
        'date' => '2026-12-20',
        'status' => 'pending',
    ]);

    $this->actingAs($pm)
        ->post(route('utilizations.review', $utilization->id), [
            'decision' => 'approved',
            'review_remarks' => 'Delivery challan verified.',
        ])
        ->assertRedirect(route('utilizations.show', $utilization->id));

    $utilization->refresh();
    expect($utilization->status)->toBe('approved')
        ->and($utilization->approved_by_user_id)->toBe($pm->id)
        ->and($utilization->review_remarks)->toBe('Delivery challan verified.');
});

test('hod and director can verify daily logs while site manager cannot', function (): void {
    $logs = DailyLog::where('status', 'submitted')->limit(2)->get();

    foreach ([['farhan.ali@odconstruction.local', $logs[0]], ['sana.iqbal@odconstruction.local', $logs[1]]] as [$email, $log]) {
        $this->actingAs(roleUser($email))
            ->post(route('daily-logs.verify', $log->id), ['review_remarks' => 'Verified on site.'])
            ->assertRedirect(route('daily-logs.show', $log->id));

        expect($log->fresh()->status)->toBe('verified');
    }

    // Site Managers submit logs but cannot verify them.
    $this->actingAs(roleUser('tariq.m@odconstruction.local'))
        ->post(route('daily-logs.verify', $logs[0]->id))
        ->assertForbidden();
});

test('admin can impersonate a user and return to their account', function (): void {
    $admin = roleUser('admin@mail.com');
    $sm = roleUser('tariq.m@odconstruction.local');

    $this->actingAs($admin)
        ->post(route('users.impersonate', $sm->id))
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($sm);
    expect(session('impersonator_id'))->toBe($admin->id);
    expect(session('impersonator_name'))->toBe($admin->name);

    $this->post(route('impersonation.leave'))
        ->assertRedirect(route('users.index'));

    $this->assertAuthenticatedAs($admin);
    expect(session('impersonator_id'))->toBeNull();
});

test('impersonation is blocked for non-admin roles and suspended targets', function (): void {
    $hod = roleUser('farhan.ali@odconstruction.local');
    $sm = roleUser('tariq.m@odconstruction.local');

    // HOD has user-management visibility but cannot impersonate.
    $this->actingAs($hod)
        ->post(route('users.impersonate', $sm->id))
        ->assertForbidden();

    $this->assertAuthenticatedAs($hod);

    // Admin cannot impersonate a suspended account.
    $admin = roleUser('admin@mail.com');
    $sm->update(['status' => 'suspended']);

    $this->actingAs($admin)
        ->post(route('users.impersonate', $sm->id))
        ->assertRedirect(route('users.index'));

    $this->assertAuthenticatedAs($admin);
});

test('site priority is validated and saved on site update', function (): void {
    $director = roleUser('sana.iqbal@odconstruction.local');
    $site = Site::findOrFail(1);

    $this->actingAs($director)
        ->put(route('sites.update', $site->id), [
            'name' => $site->name,
            'status' => $site->status,
            'priority' => 'urgent',
        ])
        ->assertRedirect(route('sites.show', $site->id));

    expect($site->fresh()->priority)->toBe('urgent');

    $this->actingAs($director)
        ->put(route('sites.update', $site->id), [
            'name' => $site->name,
            'status' => $site->status,
            'priority' => 'critical',
        ])
        ->assertSessionHasErrors('priority');
});
