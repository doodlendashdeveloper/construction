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

    // Move an already-active stage to 95% → construction phase =
    // (100+60+95+0)/4 = 63.75 → site = round((100+100+100+63.75+0+0)/6) = 61.
    // (finishing cannot be used here — it is sequence-locked behind the
    // incomplete mep_services/civil_flooring stages.)
    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => 'civil_flooring',
        'status' => 'in_progress',
        'progress' => 95,
    ])->assertRedirect(route('stages.index'));

    expect((int) $site->fresh()->progress)->toBe(61);
});

test('stage sequence is enforced for every role including directors and admins', function (): void {
    $director = lifecycleUser('sana.iqbal@odconstruction.local');
    $admin = lifecycleUser('admin@mail.com');

    // Handover is last in the lifecycle — earlier construction stages are
    // still incomplete on seeded site 1, so even privileged roles are blocked.
    $this->actingAs($director);

    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => 'handover',
        'status' => 'in_progress',
        'progress' => 5,
    ])->assertSessionHas('error');

    expect(SiteStage::where('site_id', 1)->where('stage', 'handover')->value('status'))
        ->toBe('not_started');

    // Admin is blocked the same way — finishing cannot start while earlier
    // construction stages remain incomplete.
    $this->actingAs($admin);

    $this->post(route('stages.update'), [
        'site_id' => 1,
        'stage' => 'finishing',
        'status' => 'in_progress',
        'progress' => 5,
    ])->assertSessionHas('error');

    expect(SiteStage::where('site_id', 1)->where('stage', 'finishing')->value('status'))
        ->toBe('not_started');
});

test('locked stages are flagged for every role in the stage matrix', function (): void {
    $admin = lifecycleUser('admin@mail.com');

    $response = $this->actingAs($admin)->get(route('stages.index'));

    $response->assertOk();
    $cards = collect($response->viewData('siteStageCards'));
    $site1 = $cards->firstWhere('site_id', 1);

    // finishing sits after incomplete mep_services/civil_flooring — locked.
    $finishing = collect($site1['stages'])->firstWhere('key', 'finishing');
    expect($finishing['sequence_locked'])->toBeTrue();

    // The currently-active stage is not locked.
    $mep = collect($site1['stages'])->firstWhere('key', 'mep_services');
    expect($mep['sequence_locked'])->toBeFalse();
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

test('quick update derives status and progress from remarks only', function (): void {
    $pm = lifecycleUser('asma.noor@odconstruction.local');
    $this->actingAs($pm);

    // mep_services is in_progress at 60% on seeded site 1 → +20% step.
    $this->post(route('stages.quick'), [
        'site_id' => 1,
        'stage' => 'mep_services',
        'action' => 'progress',
        'remarks' => 'Conduit layout completed on level 2.',
    ])->assertRedirect(route('stages.index'));

    $stage = SiteStage::where('site_id', 1)->where('stage', 'mep_services')->firstOrFail();
    expect($stage->status)->toBe('in_progress')
        ->and((int) $stage->progress)->toBe(80);

    // Submit for approval → under_review at 100%.
    $this->post(route('stages.quick'), [
        'site_id' => 1,
        'stage' => 'mep_services',
        'action' => 'submit',
        'remarks' => 'All MEP rough-in complete, ready for inspection.',
    ])->assertRedirect(route('stages.index'));

    $stage->refresh();
    expect($stage->status)->toBe('under_review')
        ->and((int) $stage->progress)->toBe(100);
});

test('quick approve completes a stage and quick return sends it back', function (): void {
    $director = lifecycleUser('sana.iqbal@odconstruction.local');
    $this->actingAs($director);

    SiteStage::where('site_id', 1)->where('stage', 'mep_services')
        ->update(['status' => 'under_review', 'progress' => 100]);

    // Approver cannot update construction stages? Director can — verify
    // the approve action lands on completed at 100%.
    $this->post(route('stages.quick'), [
        'site_id' => 1,
        'stage' => 'mep_services',
        'action' => 'approve',
        'remarks' => 'Verified on site — MEP works approved.',
    ])->assertRedirect(route('stages.index'));

    $stage = SiteStage::where('site_id', 1)->where('stage', 'mep_services')->firstOrFail();
    expect($stage->status)->toBe('completed')
        ->and((int) $stage->progress)->toBe(100)
        ->and($stage->completed_at)->not->toBeNull();

    // Return flow: reopen under_review, then send back to in_progress
    // keeping the recorded progress.
    SiteStage::where('site_id', 1)->where('stage', 'civil_flooring')
        ->update(['status' => 'under_review', 'progress' => 95]);

    $this->post(route('stages.quick'), [
        'site_id' => 1,
        'stage' => 'civil_flooring',
        'action' => 'return',
        'remarks' => 'Flooring defects found — rework required.',
    ])->assertRedirect(route('stages.index'));

    $returned = SiteStage::where('site_id', 1)->where('stage', 'civil_flooring')->firstOrFail();
    expect($returned->status)->toBe('in_progress')
        ->and((int) $returned->progress)->toBe(95);
});

test('quick start begins a not-started stage at ten percent', function (): void {
    $pm = lifecycleUser('asma.noor@odconstruction.local');
    $this->actingAs($pm);

    // Clear the earlier construction stages so finishing is the first
    // incomplete (unlocked) stage on site 1.
    SiteStage::where('site_id', 1)->whereIn('stage', ['mep_services', 'civil_flooring'])
        ->update(['status' => 'completed', 'progress' => 100]);

    $this->post(route('stages.quick'), [
        'site_id' => 1,
        'stage' => 'finishing',
        'action' => 'start',
        'remarks' => 'Finishing crew mobilized on site.',
    ])->assertRedirect(route('stages.index'));

    $stage = SiteStage::where('site_id', 1)->where('stage', 'finishing')->firstOrFail();
    expect($stage->status)->toBe('in_progress')
        ->and((int) $stage->progress)->toBe(10)
        ->and($stage->started_at)->not->toBeNull();
});

test('quick update requires remarks and rejects impossible actions', function (): void {
    $pm = lifecycleUser('asma.noor@odconstruction.local');
    $this->actingAs($pm);

    // Remarks are mandatory — the remark IS the update.
    $this->post(route('stages.quick'), [
        'site_id' => 1,
        'stage' => 'mep_services',
        'action' => 'progress',
    ])->assertSessionHasErrors('remarks');

    // Cannot submit a stage that was never started.
    $this->post(route('stages.quick'), [
        'site_id' => 1,
        'stage' => 'signage_branding',
        'action' => 'submit',
        'remarks' => 'Attempting to skip the lifecycle.',
    ])->assertSessionHas('error');

    expect(SiteStage::where('site_id', 1)->where('stage', 'signage_branding')->value('status'))
        ->toBe('not_started');
});

test('quick update enforces per-stage permissions', function (): void {
    $architect = lifecycleUser('usman.t@odconstruction.local');
    $this->actingAs($architect);

    // Architect can update design stages but cannot approve them.
    SiteStage::where('site_id', 1)->where('stage', '3d_design')
        ->update(['status' => 'under_review', 'progress' => 100]);

    $this->post(route('stages.quick'), [
        'site_id' => 1,
        'stage' => '3d_design',
        'action' => 'approve',
        'remarks' => 'Trying to self-approve.',
    ])->assertSessionHas('error');

    expect(SiteStage::where('site_id', 1)->where('stage', '3d_design')->value('status'))
        ->toBe('under_review');

    // Architect has no construction-stage permissions at all.
    $this->post(route('stages.quick'), [
        'site_id' => 1,
        'stage' => 'mep_services',
        'action' => 'progress',
        'remarks' => 'Out of scope for this role.',
    ])->assertSessionHas('error');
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
