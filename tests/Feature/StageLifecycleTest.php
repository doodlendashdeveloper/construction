<?php

use App\Models\MediaAttachment;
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

test('phase gate blocks construction stages until earlier phases complete', function (): void {
    $pm = lifecycleUser('asma.noor@odconstruction.local');
    $this->actingAs($pm);

    // Complete the construction predecessors and the IFC release so only
    // the phase gate varies.
    SiteStage::where('site_id', 1)->whereIn('stage', ['mep_services', 'civil_flooring', 'ifc'])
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

    // Complete the remaining earlier stages (IFC release + construction),
    // then finishing may start.
    SiteStage::where('site_id', 1)->whereIn('stage', ['mep_services', 'civil_flooring', 'ifc'])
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

test('stage requirements demand remarks on review transitions', function (): void {
    $architect = lifecycleUser('usman.t@odconstruction.local');
    $this->actingAs($architect);

    // Missing remarks → rejected.
    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => '3d_design',
        'status' => 'under_review',
        'progress' => 80,
    ])->assertSessionHas('error');

    // Remarks supplied → accepted; the stage lands in awaiting approval.
    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => '3d_design',
        'status' => 'under_review',
        'progress' => 80,
        'remarks' => '3D model issued for review.',
    ])->assertRedirect(route('stages.index'));

    expect(SiteStage::where('site_id', 1)->where('stage', '3d_design')->value('status'))
        ->toBe('under_review');
});

test('legacy deliverable payloads are ignored on stage update', function (): void {
    $architect = lifecycleUser('usman.t@odconstruction.local');
    $this->actingAs($architect);

    $payload = str_repeat('A', 2 * 1024 * 1024);
    $response = $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => '3d_design',
        'status' => 'under_review',
        'progress' => 80,
        'remarks' => '3D model issued for review.',
        'deliverables' => [[
            'data' => 'data:image/png;base64,'.$payload,
            'type' => 'image',
            'name' => 'large.png',
            'mime' => 'image/png',
        ]],
    ]);

    $response->assertRedirect(route('stages.index'));

    $stage = SiteStage::where('site_id', 1)->where('stage', '3d_design')->firstOrFail();
    expect(MediaAttachment::where('site_stage_id', $stage->id)->count())->toBe(0);
});

test('in_progress transitions do not require remarks', function (): void {
    $pm = lifecycleUser('asma.noor@odconstruction.local');
    $this->actingAs($pm);

    // Construction is gated behind the IFC phase — mark it released first.
    SiteStage::where('site_id', 1)->where('stage', 'ifc')
        ->update(['status' => 'completed', 'progress' => 100]);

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

    // Site 1 seeded state: design=100, boq=100, ifc=100,
    // construction=(100+60+45+0)/4=51.25, signage=0, handover=0
    // → site = round((100+100+100+51.25+0+0)/6) = 59.
    $site = Site::findOrFail(1);
    $site->ensureStages();
    $site->recalculateProgress();
    expect((int) $site->fresh()->progress)->toBe(59);

    // Move finishing to 50% → construction phase = (100+60+45+50)/4 = 63.75
    // → site = round((100+100+100+63.75+0+0)/6) = 61.
    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => 'finishing',
        'status' => 'in_progress',
        'progress' => 50,
    ])->assertRedirect(route('stages.index'));

    expect((int) $site->fresh()->progress)->toBe(61);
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

test('lifecycle includes ifc and as-built stages in sequence', function (): void {
    $keys = array_keys(SiteStage::configuredStages());

    expect($keys)->toContain('ifc')
        ->toContain('asbuilt')
        ->and(array_search('asbuilt', $keys, true))->toBeLessThan(array_search('2d_design', $keys, true))
        ->and(array_search('ifc', $keys, true))->toBeGreaterThan(array_search('3d_design', $keys, true))
        ->and(array_search('ifc', $keys, true))->toBeLessThan(array_search('boq', $keys, true))
        ->and(array_search('ifc', $keys, true))->toBeLessThan(array_search('dismantling', $keys, true))
        ->and(array_search('asbuilt', $keys, true))->toBeLessThan(array_search('handover', $keys, true));
});
