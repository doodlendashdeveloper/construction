<?php

namespace Database\Seeders;

use App\Models\DailyLog;
use App\Models\Demand;
use App\Models\DemandItem;
use App\Models\MediaAttachment;
use App\Models\PhaseTimeline;
use App\Models\Project;
use App\Models\Site;
use App\Models\SiteRequest;
use App\Models\SiteStage;
use App\Models\StageHistory;
use App\Models\User;
use App\Models\Utilization;
use App\Models\UtilizationItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

/**
 * Seeds demo data mirroring the client's "2026 Design-Timeline-Tracker (HOS OD)"
 * Excel workbook: one program project, ~19 retail sites, per-site design-phase
 * timelines, stage statuses, daily logs, requests, demands and utilizations.
 *
 * Run with: php artisan db:seed --class=HosOdTrackerSeeder
 */
class HosOdTrackerSeeder extends Seeder
{
    private const TINY_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    public function run(): void
    {
        $admin = User::where('email', 'admin@mail.com')->first()
            ?? $this->user('Administrator', 'admin@mail.com', 'Administrator');
        $hod = User::where('email', 'farhan.ali@odconstruction.local')->first()
            ?? $this->user('Engr. Farhan Ali', 'farhan.ali@odconstruction.local', 'HOD');
        $managerA = User::where('email', 'tariq.m@odconstruction.local')->first()
            ?? $this->user('Tariq Mahmood', 'tariq.m@odconstruction.local', 'Site Manager');
        $managerB = User::where('email', 'bilal.q@odconstruction.local')->first()
            ?? $this->user('Bilal Qureshi', 'bilal.q@odconstruction.local', 'Site Manager');
        $supervisor = User::where('email', 'imran.k@odconstruction.local')->first()
            ?? $this->user('Imran Khalid', 'imran.k@odconstruction.local', 'Site Manager');

        $project = $this->project($admin);
        $this->assignUsers($hod, $managerA, $managerB, $supervisor, $project);

        $sites = $this->sites($project, $managerA, $managerB, $supervisor);
        $this->stagesAndTimelines($sites);
        $this->dailyLogs($sites, $managerA, $managerB, $supervisor);
        $this->requests($sites, $managerA, $managerB, $hod);
        [$demands, $utilizations] = $this->demandsAndUtilizations($project, $sites, $hod, $managerA);
        $this->stageHistories($sites, $managerA, $hod);
    }

    private function user(string $name, string $email, string $role): User
    {
        return User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'role' => $role,
                'status' => 'active',
                'edit_permission' => true,
                'delete_permission' => $role === 'Administrator',
            ]
        );
    }

    private function project(User $admin): Project
    {
        return Project::updateOrCreate(
            ['code' => 'PRO-HOS-2026'],
            [
                'name' => 'HOS OD Design Program 2026',
                'client' => 'HOS / OD Retail',
                'department' => 'private',
                'city' => 'Multiple',
                'district' => 'Multi-City',
                'area' => '19 retail locations',
                'address' => 'Lahore, Karachi, Multan, Gujranwala, Sargodha, Bahawalpur',
                'start_date' => '2026-08-01',
                'end_date' => '2027-03-31',
                'budget' => 185000000,
                'expenses' => 62400000,
                'payments' => 41800000,
                'status' => 'active',
                'description' => '2026 design-update and revision program for Loop/OD retail sites, tracked from the client Excel design-timeline tracker.',
                'user_id' => $admin->id,
            ]
        );
    }

    private function assignUsers(User $hod, User $managerA, User $managerB, User $supervisor, Project $project): void
    {
        $hod->projects()->syncWithoutDetaching([$project->id]);
        $managerA->projects()->syncWithoutDetaching([$project->id]);
        $managerB->projects()->syncWithoutDetaching([$project->id]);
        $supervisor->projects()->syncWithoutDetaching([$project->id]);
    }

    /**
     * @return array<int, Site>
     */
    private function sites(Project $project, User $managerA, User $managerB, User $supervisor): array
    {
        // [name, location, city, sqft, architect, item, revision, priority, start, due, completed, status, notes, signage]
        $rows = [
            ['Loop Z Block', 'DHA Phase 5, Lahore', 'Lahore', 3368, 'HOS', 'IFC received', 'R1', 'Normal', 46300, 46340, null, 'in_progress', null, null],
            ['Loop Gulshan', 'Gulshan-e-Iqbal, Karachi', 'Karachi', 671, 'startitects', '2D under design with changes', 'R1', 'Normal', 46302, null, null, 'on_hold', '2D design 1 and asbuilt', null],
            ['Loop X OD KDA', 'KDA Scheme 33, Karachi', 'Karachi', 831, 'HOS', 'BOQ MADE and submitted', 'R3', 'Normal', 46263, 46310, 46310, 'done', 'Layouting change and IFC finalizing', 'in making'],
            ['Loop Clifton', 'Clifton Block 5, Karachi', 'Karachi', 1517, 'HOS', 'BOQ received', 'R3', 'Normal', null, null, null, 'done', 'In construction phase', 'provided to brand team'],
            ['Loop Hueser', 'Heuser College, Karachi', 'Karachi', 145, 'HOS', 'BOQ received', 'R2', 'Normal', 46226, 46311, null, 'done', 'Counter layout change', null],
            ['Loop SMCHS', 'Sindhi Muslim Housing Society, Karachi', 'Karachi', 2918, 'HOS', '2D submitted, waiting on line marking', 'R4', 'Urgent', 46324, 46341, null, 'in_progress', null, null],
            ['Loop Garden', 'Garden East, Karachi', 'Karachi', 832.57, 'HOS', 'IFC received', 'R1', 'Normal', 46316, 46342, null, 'in_progress', null, null],
            ['Loop Bahria Karachi', 'Bahria Town, Karachi', 'Karachi', 730, 'HOS', 'BOQ received', 'R9', 'Normal', 46294, 46315, 46325, 'done', 'Submitted then stairs change, in construction phase', 'size provided'],
            ['OD Multan', 'Avenza Mall, Multan', 'Multan', 2242, 'HOS', 'BOQ MADE and submitted', 'R2', 'Normal', 46310, 46325, 46325, 'done', null, null],
            ['OD Khadda', 'Khadda Market, Karachi', 'Karachi', 203, 'HOS', 'BOQ MADE and submitted', 'R0', 'Normal', 46276, 46299, 46299, 'done', 'Counter layout finalised and ground working on mezzanine', null],
            ['OD Hybrid Mall', 'Gujranwala, Punjab', 'Gujranwala', 1200, 'HOS', 'BOQ received', 'R0', 'Normal', 46321, 46337, 46325, 'done', null, null],
            ['Loop Jami Phase 2', 'Jami Commercial, Karachi', 'Karachi', 883, 'HOS', 'BOQ received', 'R3', 'Normal', 46317, 46341, null, 'in_progress', null, null],
            ['Loop Sargodha', 'Sargodha, Punjab', 'Sargodha', 3331, 'HOS', 'IFC received', 'R0', 'Normal', 46322, 46340, null, 'in_progress', null, null],
            ['Loop Maskan Gulshan', 'Gulshan, Karachi', 'Karachi', null, 'startitects', '2D working on counters', 'R0', 'stopped', null, null, null, 'location_changed', null, null],
            ['OD Garden', 'Garden West, Karachi', 'Karachi', null, 'HOS', 'IFC received', 'R0', 'Normal', null, null, null, 'in_process', null, null],
            ['Loop North Nazimabad', 'Nazimabad Block H, Karachi', 'Karachi', null, 'HOS', 'IFC received', 'R0', 'Normal', 46340, 46356, null, 'in_progress', null, null],
            ['OD Gujranwala', 'Gujranwala, Punjab', 'Gujranwala', null, 'HOS', 'BOQ received', null, 'Urgent', null, null, null, 'not_started', null, null],
            ['Loop Cant Lahore', 'Cantt Area, Lahore', 'Lahore', null, 'HOS', '2D, kitchen counter', null, 'Normal', null, null, null, 'not_started', null, null],
            ['Loop Bahawalpur', 'Bahawalpur, Punjab', 'Bahawalpur', null, 'HOS', 'In construction stage', null, 'Normal', null, null, null, 'in_construction', null, 'sizes provided'],
        ];

        $sites = [];

        foreach ($rows as $i => [$name, $location, $city, $sqft, $architect, $item, $revision, $priority, $start, $due, $completed, $status, $notes, $signage]) {
            $manager = $i % 2 === 0 ? $managerA : $managerB;
            $supervisorId = $i % 3 === 0 ? $supervisor->id : null;

            $siteStatus = match ($status) {
                'done', 'in_construction' => 'active',
                'on_hold', 'location_changed' => 'on-hold',
                'not_started' => 'planned',
                default => 'active',
            };

            $site = Site::updateOrCreate(
                ['code' => 'SITE-HOS-'.str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT)],
                [
                    'project_id' => $project->id,
                    'name' => $name.' — '.$city,
                    'location' => $location,
                    'city' => $city,
                    'manager_id' => $manager->id,
                    'supervisor_id' => $supervisorId,
                    'start_date' => $start !== null ? $this->excelDate($start)->toDateString() : null,
                    'budget' => $sqft !== null ? round(((float) $sqft) * 14500, 2) : 750000,
                    'progress' => match ($status) {
                        'done' => 100, 'in_construction' => 65, 'in_progress', 'in_process' => 45, 'on_hold' => 20, default => 5,
                    },
                    'status' => $siteStatus,
                    'description' => trim('Design tracker row #'.($i + 1)." — {$item}".($revision ? ", revision {$revision}" : '').'. Architect: '.($architect ?? 'TBD').'. Sq ft: '.($sqft ?? 'TBD').'. Priority: '.$priority.'.'.($notes ? ' Notes: '.$notes : '').($signage ? ' Branding signage: '.$signage.'.' : '')),
                ]
            );

            $site->ensureStages();
            $sites[] = $site;
        }

        // Stash tracker metadata on each site for stage/timeline seeding.
        foreach ($sites as $i => $site) {
            $site->setRelation('tracker', $rows[$i]);
        }

        return $sites;
    }

    private function excelDate(int|string $serial): Carbon
    {
        return Carbon::create(1899, 12, 30)->addDays((int) $serial);
    }

    /**
     * @param  array<int, Site>  $sites
     */
    private function stagesAndTimelines(array $sites): void
    {
        foreach ($sites as $site) {
            [$name, $location, $city, $sqft, $architect, $item, $revision, $priority, $start, $due, $completed, $status, $notes, $signage] = $site->tracker;

            // Map tracker status onto the site's lifecycle stages.
            [$twoD, $threeD, $boq, $construction] = match ($status) {
                'done' => ['completed', 'completed', 'completed', 'in_progress'],
                'in_construction' => ['completed', 'completed', 'completed', 'in_progress'],
                'in_progress', 'in_process' => ['completed', 'completed', 'in_progress', 'not_started'],
                'on_hold', 'location_changed' => ['completed', 'on_hold', 'on_hold', 'not_started'],
                default => ['in_progress', 'not_started', 'not_started', 'not_started'],
            };

            // The tracker only distinguishes "construction" as a whole — apply
            // that state to every stage inside the Construction Execution phase.
            $constructionStages = collect(SiteStage::configuredPhases())
                ->firstWhere('key', 'construction');
            $constructionKeys = $constructionStages
                ? array_column($constructionStages['stages'], 'key')
                : ['finishing'];

            $stageStates = [
                '2d_design' => [$twoD, $twoD === 'completed' ? 100 : ($twoD === 'on_hold' ? 30 : 60)],
                '3d_design' => [$threeD, $threeD === 'completed' ? 100 : ($threeD === 'on_hold' ? 20 : 40)],
                'boq' => [$boq, $boq === 'completed' ? 100 : ($boq === 'in_progress' ? 55 : ($boq === 'on_hold' ? 15 : 0))],
            ];

            foreach ($constructionKeys as $constructionKey) {
                $stageStates[$constructionKey] = [$construction, $construction === 'completed' ? 100 : ($construction === 'in_progress' ? 35 : 0)];
            }

            $order = 1;
            foreach (SiteStage::configuredStages() as $key => $meta) {
                [$st, $prog] = $stageStates[$key] ?? ['not_started', 0];
                SiteStage::updateOrCreate(
                    ['site_id' => $site->id, 'stage' => $key],
                    [
                        'label' => $meta['label'],
                        'stage_order' => $order++,
                        'status' => $st,
                        'progress' => $prog,
                        'completed_at' => $st === 'completed' ? now()->subDays(30 - $order * 4)->toDateString() : null,
                    ]
                );
            }

            // Design-phase timeline row from the Excel "Design Update / Item".
            $boqStage = $site->stages()->where('stage', 'boq')->first();
            $is2d = str_contains(strtolower((string) $item), '2d');
            $linkedStage = $is2d
                ? $site->stages()->where('stage', '2d_design')->first()
                : $boqStage;

            $progress = match ($status) {
                'done' => 100, 'in_construction' => 90, 'in_progress', 'in_process' => 55,
                'on_hold', 'location_changed' => 25, default => 10,
            };

            $variance = collect([
                $revision ? "Revision {$revision}" : null,
                $architect ? "Architect: {$architect}" : null,
                $priority !== 'Normal' ? "Priority: {$priority}" : null,
                $notes,
                $signage ? "Branding signage: {$signage}" : null,
            ])->filter()->implode(' | ') ?: null;

            PhaseTimeline::updateOrCreate(
                ['site_id' => $site->id, 'phase_name' => 'Design Update — '.trim((string) $item)],
                [
                    'site_stage_id' => $linkedStage?->id,
                    'approved_start_date' => $start !== null ? $this->excelDate($start)->toDateString() : null,
                    'approved_end_date' => $due !== null ? $this->excelDate($due)->toDateString() : null,
                    'actual_start_date' => $start !== null ? $this->excelDate($start)->toDateString() : null,
                    'actual_end_date' => $completed !== null ? $this->excelDate($completed)->toDateString() : null,
                    'forecast_end_date' => $due !== null ? $this->excelDate($due)->toDateString() : null,
                    'progress' => $progress,
                    'variance_reason' => $variance,
                ]
            );
        }
    }

    /**
     * @param  array<int, Site>  $sites
     */
    private function dailyLogs(array $sites, User $managerA, User $managerB, User $supervisor): void
    {
        // Pick a spread of sites for each workflow status.
        $defs = [
            [$sites[0], $managerA, 'Site walkthrough & signage layout marking', 'Completed line marking and storefront graphic layout for Loop Z Block; 4 crew members on scaffolding.', 2, 'submitted', null, null],
            [$sites[2], $managerB, 'BOQ handover & counter fabrication check', 'Received BOQ package and verified counter fabrication drawings against R3 markup.', 3, 'verified', $managerA, 'Verified against approved BOQ revision.'],
            [$sites[5], $managerA, 'Line marking rework — SMCHS elevation', 'Re-surveyed entrance elevation after client location change; updated marking tape layout.', 1, 'returned', null, 'Worker count missing and photos unclear — resubmit with clearer site photos.'],
            [$sites[7], $managerB, 'Stairs change implementation — Bahria', 'Executed revised stair detail per client request; concrete poured and cured.', 4, 'verified', $managerA, 'Verified on site.'],
            [$sites[10], $managerA, 'Mezzanine ground works — OD Khadda', 'Completed ground floor leveling and starter bars for mezzanine slab.', 5, 'submitted', null, null],
            [$sites[15], $managerB, 'IFC document review — North Nazimabad', 'Reviewed IFC drawings package and logged discrepancies for architect follow-up.', 6, 'draft', null, null],
        ];

        foreach ($defs as [$site, $user, $title, $summary, $daysAgo, $status, $verifier, $remarks]) {
            $log = DailyLog::updateOrCreate(
                ['site_id' => $site->id, 'title' => $title],
                [
                    'user_id' => $user->id,
                    'work_summary' => $summary,
                    'report_date' => now()->subDays($daysAgo)->toDateString(),
                    'submitted_at' => now()->subDays($daysAgo)->setTime(17, 30)->toTimeString(),
                    'worker_count' => 8 + ($daysAgo * 3),
                    'supervisor_name' => $supervisor->name,
                    'status' => $status,
                    'verified_by_user_id' => $verifier?->id,
                    'verified_at' => in_array($status, ['verified', 'returned'], true) ? now()->subDays($daysAgo - 1) : null,
                    'review_remarks' => $remarks,
                ]
            );

            if (in_array($status, ['submitted', 'verified'], true)) {
                MediaAttachment::updateOrCreate(
                    ['daily_log_id' => $log->id, 'filename' => 'site_photo_'.$site->id.'.jpg'],
                    [
                        'site_id' => $site->id,
                        'user_id' => $user->id,
                        'mime_type' => 'image/jpeg',
                        'media_type' => 'photo',
                        'size_bytes' => 1450000,
                        'data' => self::TINY_PNG,
                    ]
                );
            }
        }
    }

    /**
     * @param  array<int, Site>  $sites
     */
    private function requests(array $sites, User $managerA, User $managerB, User $hod): void
    {
        $defs = [
            [$sites[0], 'Equipment', 'Additional measuring tape & laser level kit', 'medium', 'pending', $managerA, null, null, 'Current kit worn out; needed for accurate line marking on large elevation.'],
            [$sites[5], 'Safety', 'Scaffold inspection overdue — SMCHS', 'urgent', 'pending', $managerA, null, null, 'Scaffold at elevation 2 has not been inspected this week; work paused until certified.'],
            [$sites[2], 'Technical RFI', 'Clarification on counter layout revision R3', 'high', 'approved', $managerB, $hod, 'Approved — forward marked-up drawing to architect HOS for confirmation.', 'Need confirmation whether counter layout change affects MEP routing.'],
            [$sites[8], 'Manpower', 'Additional crew for Avenza Mall fit-out', 'medium', 'rejected', $managerA, $hod, 'Rejected — current crew sufficient; revisit if BOQ scope expands.', 'Requesting 4 additional fit-out workers for Multan site.'],
            [$sites[11], 'Equipment', 'Generator rental for Jami Phase 2', 'low', 'pending', $managerB, null, null, 'Power supply unstable at Jami Commercial; need 20kVA generator for 2 weeks.'],
        ];

        foreach ($defs as $i => [$site, $category, $title, $priority, $status, $requester, $reviewer, $remarks, $desc]) {
            SiteRequest::updateOrCreate(
                ['code' => 'REQ-HOS-'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT)],
                [
                    'site_id' => $site->id,
                    'category' => $category,
                    'title' => $title,
                    'description' => $desc,
                    'priority' => $priority,
                    'status' => $status,
                    'requested_by_user_id' => $requester->id,
                    'reviewed_by_user_id' => $reviewer?->id,
                    'review_remarks' => $remarks,
                    'reviewed_at' => $status === 'pending' ? null : now()->subDays(2),
                    'submitted_at' => now()->subDays(3 + $i),
                ]
            );
        }
    }

    /**
     * @param  array<int, Site>  $sites
     * @return array{0: array<int, Demand>, 1: array<int, Utilization>}
     */
    private function demandsAndUtilizations(Project $project, array $sites, User $hod, User $manager): array
    {
        $heads = [
            'Signage & Graphics' => ['vendor' => 'SpeedPrint Signage (Pvt) Ltd', 'rate' => 45000],
            'Counter Fabrication' => ['vendor' => 'Finewood Interiors', 'rate' => 380000],
            'Civil & Flooring' => ['vendor' => 'CityLine Interiors', 'rate' => 220000],
            'MEP & Fit-out' => ['vendor' => 'ElectroMech Supplies', 'rate' => 150000],
        ];

        $demandDefs = [
            // [siteIdx, monthsAgo, amount, approved?, status]
            [0, 4, 1850000, 1850000, 'closed'],
            [2, 3, 2400000, 2400000, 'approved'],
            [8, 2, 3100000, null, 'pending'],
            [5, 2, 1650000, 1650000, 'approved'],
            [11, 1, 980000, null, 'pending'],
            [15, 1, 720000, null, 'pending'],
        ];

        $demands = [];
        $headKeys = array_keys($heads);

        foreach ($demandDefs as $i => [$sIdx, $monthsAgo, $amount, $approved, $status]) {
            $site = $sites[$sIdx];
            $date = now()->subMonths($monthsAgo)->startOfMonth()->addDays(4 + $i * 3);
            $headName = $headKeys[$i % count($headKeys)];
            $meta = $heads[$headName];
            $qty = max(1, (int) round($amount / $meta['rate']));

            $demand = Demand::updateOrCreate(
                ['code' => 'DEM-HOS-'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT)],
                [
                    'project_id' => $project->id,
                    'site_id' => $site->id,
                    'date' => $date->toDateString(),
                    'amount' => $amount,
                    'approved_amount' => $approved,
                    'wallet_amount' => $approved !== null ? round($approved * 0.1, 2) : 0,
                    'payment_mode' => $status === 'pending' ? null : 'Bank Transfer',
                    'description' => "Design-phase demand for {$site->name} — {$headName} scope per tracker.",
                    'status' => $status,
                    'created_by_user_id' => $manager->id,
                    'approved_by_user_id' => $status === 'pending' ? null : $hod->id,
                    'approved_at' => $status === 'pending' ? null : $date->copy()->addDays(2),
                ]
            );

            DemandItem::updateOrCreate(
                ['demand_id' => $demand->id, 'head' => $headName],
                [
                    'vendor' => $meta['vendor'],
                    'rate' => $meta['rate'],
                    'quantity' => $qty,
                    'amount' => $qty * $meta['rate'],
                ]
            );

            $demands[] = $demand;
        }

        $utilDefs = [
            [1, 2, 'approved'],
            [3, 3, 'approved'],
            [0, 1, 'approved'],
        ];

        $utils = [];

        foreach ($utilDefs as $i => [$dIdx, $headIdx, $status]) {
            $demand = $demands[$dIdx] ?? null;

            if ($demand === null) {
                continue;
            }

            $headName = $headKeys[$headIdx % count($headKeys)];
            $meta = $heads[$headName];
            $item = $demand->items()->where('head', $headName)->first()
                ?? $demand->items()->first();
            $qty = $item ? max(1, (int) $item->quantity) : 1;
            $amount = $qty * $meta['rate'];
            $date = now()->subMonths(1)->startOfMonth()->addDays(6 + $i * 4);

            $utilization = Utilization::updateOrCreate(
                ['code' => 'UTL-HOS-'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT)],
                [
                    'demand_id' => $demand->id,
                    'project_id' => $project->id,
                    'site_id' => $demand->site_id,
                    'user_id' => $manager->id,
                    'total_amount' => $amount,
                    'date' => $date->toDateString(),
                    'description' => "Site drawdown against {$demand->code} — {$headName}.",
                    'status' => $status,
                    'approved_by_user_id' => $hod->id,
                    'approved_at' => $date->copy()->addDay(),
                ]
            );

            UtilizationItem::updateOrCreate(
                ['utilization_id' => $utilization->id, 'head' => $headName],
                [
                    'demand_item_id' => $item?->id,
                    'vendor' => $meta['vendor'],
                    'date' => $date->toDateString(),
                    'rate' => $meta['rate'],
                    'quantity' => $qty,
                    'amount' => $amount,
                    'description' => "Partial drawdown for {$demand->site?->name}.",
                ]
            );

            $utils[] = $utilization;
        }

        return [$demands, $utils];
    }

    /**
     * @param  array<int, Site>  $sites
     */
    private function stageHistories(array $sites, User $manager, User $hod): void
    {
        foreach (array_slice($sites, 0, 6) as $i => $site) {
            $stage = $site->stages()->where('stage', 'boq')->first()
                ?? $site->stages()->first();

            if ($stage === null) {
                continue;
            }

            StageHistory::updateOrCreate(
                [
                    'site_id' => $site->id,
                    'site_stage_id' => $stage->id,
                    'created_at' => now()->subDays(5 + $i),
                ],
                [
                    'stage_label' => $stage->label,
                    'from_status' => 'under_review',
                    'to_status' => $stage->status,
                    'from_progress' => max(0, $stage->progress - 15),
                    'to_progress' => $stage->progress,
                    'user_id' => $i % 2 === 0 ? $manager->id : $hod->id,
                    'actor' => ($i % 2 === 0 ? $manager->name : $hod->name).' ('.($i % 2 === 0 ? 'Site Manager' : 'HOD').')',
                    'remarks' => 'Design tracker status synced — '.($site->tracker[11] ?? 'update').'.',
                ]
            );
        }
    }
}
