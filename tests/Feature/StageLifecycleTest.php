<?php

use App\Models\Site;
use App\Models\SiteStage;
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

function lifecycleUser(string $email): User
{
    return User::where('email', $email)->firstOrFail();
}

/**
 * @return array<int, array<string, string>>
 */
function lifecycleFilePayload(): array
{
    return [[
        'data' => 'data:application/pdf;base64,'.base64_encode('%PDF-1.4 deliverable'),
        'type' => 'pdf',
        'name' => 'deliverable.pdf',
        'mime' => 'application/pdf',
    ]];
}

test('phase gate blocks construction stages until earlier phases complete', function (): void {
    $pm = lifecycleUser('asma.noor@odconstruction.local');
    $this->actingAs($pm);

    // Complete the construction predecessors so only the phase gate varies.
    SiteStage::where('site_id', 1)->whereIn('stage', ['mep_services', 'civil_flooring'])
        ->update(['status' => 'completed', 'progress' => 100]);

    // Re-open BOQ so the Cost Planning gate is no longer satisfied.
    SiteStage::where('site_id', 1)->where('stage', 'boq')
        ->update(['status' => 'in_progress', 'progress' => 60]);

    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => 'finishing',
        'status' => 'in_progress',
        'progress' => 10,
    ])->assertSessionHas('error');

    // The gated stage was not touched.
    expect(SiteStage::where('site_id', 1)->where('stage', 'finishing')->value('status'))
        ->toBe('not_started');

    // Once BOQ is approved again the gate opens.
    SiteStage::where('site_id', 1)->where('stage', 'boq')
        ->update(['status' => 'completed', 'progress' => 100]);

    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => 'finishing',
        'status' => 'in_progress',
        'progress' => 10,
    ])->assertRedirect(route('stages.index'));
});

test('stages cannot start until every earlier stage is completed', function (): void {
    $pm = lifecycleUser('asma.noor@odconstruction.local');
    $this->actingAs($pm);

    // finishing is last in the lifecycle; mep_services and civil_flooring
    // are still incomplete on seeded site 1, so it cannot start.
    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => 'finishing',
        'status' => 'in_progress',
        'progress' => 10,
    ])->assertSessionHas('error');

    expect(SiteStage::where('site_id', 1)->where('stage', 'finishing')->value('status'))
        ->toBe('not_started');

    // Complete the remaining construction stages, then finishing may start.
    SiteStage::where('site_id', 1)->whereIn('stage', ['mep_services', 'civil_flooring'])
        ->update(['status' => 'completed', 'progress' => 100]);

    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => 'finishing',
        'status' => 'in_progress',
        'progress' => 10,
    ])->assertRedirect(route('stages.index'));

    // An already-active stage keeps moving: civil_flooring is left
    // incomplete, but finishing is in progress so the sequence does not
    // apply and earlier phases are still complete for the phase gate.
    SiteStage::where('site_id', 1)->where('stage', 'civil_flooring')
        ->update(['status' => 'in_progress', 'progress' => 80]);

    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => 'finishing',
        'status' => 'under_review',
        'progress' => 80,
    ])->assertRedirect(route('stages.index'));
});

test('stage requirements demand remarks and file on review transitions', function (): void {
    $architect = lifecycleUser('usman.t@odconstruction.local');
    $this->actingAs($architect);

    // Missing both remarks and file.
    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => '3d_design',
        'status' => 'under_review',
        'progress' => 80,
    ])->assertSessionHas('error');

    // Remarks alone is not enough — the stage requires a file too.
    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => '3d_design',
        'status' => 'under_review',
        'progress' => 80,
        'remarks' => '3D model issued.',
    ])->assertSessionHas('error');

    // Both satisfied → accepted, and the file lands on the stage record.
    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => '3d_design',
        'status' => 'under_review',
        'progress' => 80,
        'remarks' => '3D model issued for review.',
        'deliverables' => lifecycleFilePayload(),
    ])->assertRedirect(route('stages.index'));

    $stage = SiteStage::where('site_id', 1)->where('stage', '3d_design')->firstOrFail();

    $this->assertDatabaseHas('media_attachments', [
        'site_id' => 1,
        'site_stage_id' => $stage->id,
    ]);
});

test('stage update does not flash binary deliverables into session old input', function (): void {
    $architect = lifecycleUser('usman.t@odconstruction.local');
    $this->actingAs($architect);

    $payload = str_repeat('A', 2 * 1024 * 1024);
    $response = $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => '3d_design',
        'status' => 'under_review',
        'progress' => 80,
        'deliverables' => [[
            'data' => 'data:image/png;base64,'.$payload,
            'type' => 'image',
            'name' => 'large.png',
            'mime' => 'image/png',
        ]],
    ]);

    $response->assertRedirect();
    expect(session('_old_input.deliverables'))->toBeNull();
    expect(session('_old_input.stage'))->toBe('3d_design');
});

test('in_progress transitions do not require deliverables', function (): void {
    $pm = lifecycleUser('asma.noor@odconstruction.local');
    $this->actingAs($pm);

    // Construction sub-stages have no requirements configured.
    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => 'civil_flooring',
        'status' => 'in_progress',
        'progress' => 20,
    ])->assertRedirect(route('stages.index'));
});

test('site progress rolls up as the average of phase progresses', function (): void {
    $admin = lifecycleUser('admin@mail.com');
    $this->actingAs($admin);

    // Site 1 seeded state: design=100, boq=100, construction=(100+60+45+0)/4=51.25,
    // signage=0, handover=0 → site = round((100+100+51.25+0+0)/5) = 50.
    $site = Site::findOrFail(1);
    $site->recalculateProgress();
    expect((int) $site->fresh()->progress)->toBe(50);

    // Move finishing to 50% → construction phase = (100+60+45+50)/4 = 63.75
    // → site = round((100+100+63.75+0+0)/5) = 53.
    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => 'finishing',
        'status' => 'in_progress',
        'progress' => 50,
    ])->assertRedirect(route('stages.index'));

    expect((int) $site->fresh()->progress)->toBe(53);
});

test('directors and admins can override phase gates', function (): void {
    $director = lifecycleUser('sana.iqbal@odconstruction.local');

    expect($director->canOverrideGates())->toBeTrue();
    expect(lifecycleUser('asma.noor@odconstruction.local')->canOverrideGates())->toBeFalse();

    // Handover is gated behind every earlier phase — incomplete on site 1,
    // but the Director's gate-override lets the update through.
    $this->actingAs($director);

    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => 'handover',
        'status' => 'in_progress',
        'progress' => 5,
    ])->assertRedirect(route('stages.index'));

    expect(SiteStage::where('site_id', 1)->where('stage', 'handover')->value('status'))
        ->toBe('in_progress');
});

test('pm approves signage and handover phases', function (): void {
    $pm = lifecycleUser('asma.noor@odconstruction.local');

    expect($pm->canUpdateStage('signage_branding'))->toBeTrue();
    expect($pm->canApproveStage('signage_branding'))->toBeTrue();
    expect($pm->canUpdateStage('handover'))->toBeTrue();
    expect($pm->canApproveStage('handover'))->toBeTrue();

    // ...but not design stages.
    expect($pm->canUpdateStage('2d_design'))->toBeFalse();
});
