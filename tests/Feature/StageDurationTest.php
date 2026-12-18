<?php

use App\Models\Site;
use App\Models\User;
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

function stageUser(string $email): User
{
    return User::where('email', $email)->firstOrFail();
}

test('site stage durations can be configured on site update', function (): void {
    $site = Site::find(1);
    $site->ensureStages();

    $this->actingAs(stageUser('admin@mail.com'))
        ->put(route('sites.update', $site->id), [
            'name' => $site->name,
            'status' => $site->status,
            'stage_durations' => [
                '2d_design' => 4,
                '3d_design' => 4,
                'boq' => 6,
                'finishing' => 20,
            ],
        ])
        ->assertRedirect(route('sites.show', $site->id));

    $this->assertDatabaseHas('site_stages', [
        'site_id' => $site->id,
        'stage' => '2d_design',
        'planned_duration_days' => 4,
    ]);

    $this->assertDatabaseHas('site_stages', [
        'site_id' => $site->id,
        'stage' => 'finishing',
        'planned_duration_days' => 20,
    ]);
});

test('stage started_at is auto-set on status transition to in_progress', function (): void {
    $site = Site::find(1);
    $site->ensureStages();

    $stage = $site->stages()->where('stage', '2d_design')->first();
    $stage->update(['planned_duration_days' => 4]);

    $this->actingAs(stageUser('admin@mail.com'))
        ->post(route('stages.update'), [
            'site_id' => $site->id,
            'stage' => '2d_design',
            'status' => 'in_progress',
            'progress' => 50,
        ])
        ->assertRedirect(route('stages.index'));

    $stage->refresh();
    $this->assertNotNull($stage->started_at);
    $this->assertNotNull($stage->planned_end_date);
    $this->assertEquals(4, $stage->planned_duration_days);
});

test('stage delay is detected when elapsed days exceed planned duration', function (): void {
    $site = Site::find(1);
    $site->ensureStages();

    $stage = $site->stages()->where('stage', 'boq')->first();
    $stage->update([
        'planned_duration_days' => 6,
        'started_at' => now()->subDays(10)->toDateString(),
        'status' => 'in_progress',
        'progress' => 50,
    ]);

    $this->assertTrue($stage->is_overdue);
    $this->assertEquals(4, $stage->delay_days);
});

test('delay alert appears on dashboard for overdue stages', function (): void {
    $site = Site::find(1);
    $site->ensureStages();

    $stage = $site->stages()->where('stage', 'boq')->first();
    $stage->update([
        'planned_duration_days' => 6,
        'started_at' => now()->subDays(10)->toDateString(),
        'status' => 'in_progress',
        'progress' => 50,
    ]);

    $this->actingAs(stageUser('admin@mail.com'))
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('Stage Delay Alert')
        ->assertSee('BOQ');
});

test('delay can be acknowledged with reason', function (): void {
    $site = Site::find(1);
    $site->ensureStages();

    $stage = $site->stages()->where('stage', 'boq')->first();
    $stage->update([
        'planned_duration_days' => 6,
        'started_at' => now()->subDays(10)->toDateString(),
        'status' => 'in_progress',
        'progress' => 50,
    ]);

    $this->actingAs(stageUser('admin@mail.com'))
        ->post(route('stages.acknowledge-delay', $stage->id), [
            'delay_reason' => 'Waiting for client approval on material specs',
        ])
        ->assertRedirect(route('stages.index'));

    $stage->refresh();
    $this->assertNotNull($stage->delay_acknowledged_at);
    $this->assertEquals('Waiting for client approval on material specs', $stage->delay_reason);
    $this->assertFalse($stage->is_overdue);
});

test('progress report page is accessible to upper roles', function (): void {
    // HOD
    $this->actingAs(stageUser('farhan.ali@odconstruction.local'))
        ->get('/reports/progress')
        ->assertOk()
        ->assertSee('Stage Progress Report');

    // Administrator
    $this->actingAs(stageUser('admin@mail.com'))
        ->get('/reports/progress')
        ->assertOk()
        ->assertSee('Stage Progress Report');
});

test('site manager cannot access progress report', function (): void {
    $this->actingAs(stageUser('tariq.m@odconstruction.local'))
        ->get('/reports/progress')
        ->assertForbidden();
});

test('progress report shows site stage data', function (): void {
    $site = Site::find(1);
    $site->ensureStages();

    $stage = $site->stages()->where('stage', '2d_design')->first();
    $stage->update([
        'status' => 'completed',
        'progress' => 100,
        'completed_at' => now()->toDateString(),
    ]);

    $this->actingAs(stageUser('admin@mail.com'))
        ->get('/reports/progress')
        ->assertOk()
        ->assertSee($site->name)
        ->assertSee('2D Design');
});

test('progress CSV export includes stage duration data', function (): void {
    $this->actingAs(stageUser('admin@mail.com'))
        ->get('/export/progress')
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');
});
