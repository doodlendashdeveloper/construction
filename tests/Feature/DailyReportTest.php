<?php

use App\Models\DailyLog;
use App\Models\Site;
use App\Models\SiteRequest;
use App\Models\StageHistory;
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

function dailyReportUser(string $email): User
{
    return User::where('email', $email)->firstOrFail();
}

test('admin sees every site with correct coverage and missing reports', function (): void {
    $admin = dailyReportUser('admin@mail.com');
    $totalSites = Site::count();

    // One submitted report for today on site 1; every other site is missing.
    DailyLog::create([
        'site_id' => 1,
        'user_id' => $admin->id,
        'title' => 'Today works',
        'work_summary' => 'Block work and MEP rough-in.',
        'report_date' => now()->toDateString(),
        'submitted_at' => now(),
        'worker_count' => 24,
        'supervisor_name' => 'Site Supervisor',
        'status' => 'submitted',
    ]);

    $response = $this->actingAs($admin)->get(route('reports.daily'));

    $response->assertOk();
    $response->assertSee('Daily Site Report');
    expect($response->viewData('report')['summary']['sites'])->toBe($totalSites)
        ->and($response->viewData('report')['summary']['received'])->toBe(1)
        ->and($response->viewData('report')['summary']['missing'])->toBe($totalSites - 1)
        ->and($response->viewData('report')['missing'])->toHaveCount($totalSites - 1);
});

test('project and status filters narrow the report scope', function (): void {
    $admin = dailyReportUser('admin@mail.com');
    $project = Site::findOrFail(1)->project;

    DailyLog::create([
        'site_id' => 1,
        'user_id' => $admin->id,
        'title' => 'Verified report',
        'report_date' => now()->toDateString(),
        'submitted_at' => now(),
        'worker_count' => 10,
        'supervisor_name' => 'Site Supervisor',
        'work_summary' => 'Slab pour completed.',
        'status' => 'verified',
    ]);

    $response = $this->actingAs($admin)->get(route('reports.daily', [
        'project_id' => $project->id,
        'status' => 'verified',
    ]));

    $response->assertOk();
    $report = $response->viewData('report');
    expect($report['siteRows'])->toHaveCount(1)
        ->and($report['siteRows']->first()['site']->id)->toBe(1)
        ->and($report['summary']['received'])->toBe(1);
});

test('historical date uses that day\'s records only', function (): void {
    $admin = dailyReportUser('admin@mail.com');

    DailyLog::create([
        'site_id' => 1,
        'user_id' => $admin->id,
        'title' => 'Old report',
        'work_summary' => 'Yesterday only.',
        'report_date' => now()->subDay()->toDateString(),
        'submitted_at' => now()->subDay(),
        'worker_count' => 5,
        'supervisor_name' => 'Site Supervisor',
        'work_summary' => 'Old work.',
        'status' => 'verified',
    ]);

    $report = $this->actingAs($admin)->get(route('reports.daily', ['date' => now()->subDay()->toDateString()]))
        ->assertOk()
        ->viewData('report');

    expect($report['summary']['received'])->toBeGreaterThanOrEqual(1)
        ->and($report['siteRows']->firstWhere('site.id', 1)['report_status'])->toBe('verified');
});

test('pm only sees sites inside their visible projects', function (): void {
    $pm = dailyReportUser('asma.noor@odconstruction.local');
    $visibleIds = $pm->visibleSites()->modelKeys();

    $response = $this->actingAs($pm)->get(route('reports.daily'));

    $response->assertOk();
    $report = $response->viewData('report');
    expect($report['summary']['sites'])->toBe(count($visibleIds))
        ->and($report['siteRows']->pluck('site.id')->unique()->sort()->values()->all())
        ->toBe(collect($visibleIds)->sort()->values()->all());
});

test('site manager cannot access the daily report', function (): void {
    $sm = dailyReportUser('tariq.m@odconstruction.local');

    $this->actingAs($sm)->get(route('reports.daily'))->assertForbidden();
});

test('stage histories feed the consolidated activity and site changes', function (): void {
    $admin = dailyReportUser('admin@mail.com');
    $stage = Site::findOrFail(1)->stages()->where('stage', 'mep_services')->firstOrFail();

    StageHistory::create([
        'site_id' => 1,
        'site_stage_id' => $stage->id,
        'stage_label' => $stage->label,
        'from_status' => 'in_progress',
        'to_status' => 'in_progress',
        'from_progress' => 40,
        'to_progress' => 55,
        'user_id' => $admin->id,
        'actor' => $admin->name,
        'remarks' => 'Conduit laying progressed.',
        'is_delay_alert' => false,
        'created_at' => now(),
    ]);

    $report = $this->actingAs($admin)->get(route('reports.daily'))->viewData('report');

    expect($report['stageActivity'])->not->toBeEmpty()
        ->and($report['stageActivity']->first()['stage'])->toBe($stage->label)
        ->and($report['summary']['stage_activities'])->toBeGreaterThanOrEqual(1);

    $row = $report['siteRows']->firstWhere('site.id', 1);
    expect($row['stage_changes'])->toHaveCount(1)
        ->and($row['stage_changes']->first()['delta'])->toBe(15);
});

test('requests and demands raised on the date appear in the report', function (): void {
    $admin = dailyReportUser('admin@mail.com');
    $site = Site::findOrFail(1);

    SiteRequest::create([
        'site_id' => $site->id,
        'code' => 'REQ-T-001',
        'category' => 'Equipment',
        'title' => 'Need generator for night pour',
        'description' => 'Generator required for night concrete pour.',
        'priority' => 'high',
        'status' => 'pending',
        'requested_by_user_id' => $admin->id,
        'submitted_at' => now(),
    ]);

    $report = $this->actingAs($admin)->get(route('reports.daily'))->viewData('report');

    expect($report['requests']->contains('title', 'Need generator for night pour'))->toBeTrue()
        ->and($report['attention']->contains(fn (array $i): bool => str_contains($i['detail'], 'generator')))->toBeTrue();
});

test('pdf endpoint returns a generated document', function (): void {
    $admin = dailyReportUser('admin@mail.com');

    $response = $this->actingAs($admin)->get(route('reports.daily.pdf'));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf')
        ->and($response->getContent())->toStartWith('%PDF');
});

test('daily report csv export returns site rows', function (): void {
    $admin = dailyReportUser('admin@mail.com');

    $response = $this->actingAs($admin)->get(route('export.csv', ['type' => 'daily-report']));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('text/csv');
});
