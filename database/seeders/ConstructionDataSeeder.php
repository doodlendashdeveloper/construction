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
 * Seeds the construction operations module with demo data that mirrors the
 * previous static preview fixtures (projects, sites, stages, timelines,
 * daily logs, media, requests, demands, utilizations and users).
 */
class ConstructionDataSeeder extends Seeder
{
    private const TINY_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        $admin = User::where('email', 'admin@mail.com')->first();

        $hod = $this->user('Engr. Farhan Ali', 'farhan.ali@odconstruction.local', 'ERP-USR-102', '+92 321 4455667', 'Head of Department', 'Engineering & Approvals', 'HOD', true, true);
        $hod->update(['is_protected' => true]);
        $director = $this->user('Sana Iqbal', 'sana.iqbal@odconstruction.local', 'ERP-USR-101', '+92 300 4455667', 'Project Director', 'Project Leadership', 'Project Director', true, true);
        $architect = $this->user('Usman Tariq', 'usman.t@odconstruction.local', 'ERP-USR-130', '+92 333 6677889', 'Senior Architect', 'Design', 'Architect', true, false);
        $pm = $this->user('Asma Noor', 'asma.noor@odconstruction.local', 'ERP-USR-110', '+92 321 9900112', 'Project Manager', 'Project Management', 'Project Manager', true, false);
        $tariq = $this->user('Tariq Mahmood', 'tariq.m@odconstruction.local', 'ERP-USR-118', '+92 301 7788990', 'Site Manager', 'Site Operations', 'Site Manager', true, false);
        $bilal = $this->user('Bilal Qureshi', 'bilal.q@odconstruction.local', 'ERP-USR-125', '+92 333 9988776', 'Site Manager', 'Site Operations', 'Site Manager', true, false);
        $imran = $this->user('Imran Khalid', 'imran.k@odconstruction.local', 'ERP-USR-140', '+92 345 5544332', 'Site Manager', 'Field Supervision', 'Site Manager', false, false);

        if ($admin !== null) {
            $admin->update([
                'erp_user_id' => 'ERP-USR-001',
                'role' => 'Administrator',
                'status' => 'active',
                'is_protected' => true,
                'phone' => '+92 300 1112233',
                'title' => 'System Administrator',
                'department' => 'IT & Administration',
            ]);
        }

        [$p1, $p2, $p3, $p4] = $this->projects($admin?->id);

        [$s1, $s2, $s3, $s4, $s5, $s6, $s7, $s8] = $this->sites($p1, $p2, $p3, $p4, $tariq, $bilal);

        $this->assignUsers($hod, $director, $architect, $pm, $tariq, $bilal, $imran, [$p1, $p2, $p3, $p4], [$s1, $s2, $s3, $s4, $s5, $s6, $s7, $s8]);

        $this->stagesAndHistory([$s1, $s2, $s3, $s4, $s5, $s6, $s7, $s8], $tariq, $hod);
        $this->timelines([$s1, $s2, $s3, $s4]);
        $this->dailyLogsAndMedia([$s1, $s2], $tariq, $bilal);
        $this->requests([$s1, $s2, $s3, $s5], $tariq, $bilal, $pm);
        $this->demandsAndUtilizations([$p1, $p2, $p3, $p4], [$s1, $s2, $s3, $s4, $s5, $s6, $s7, $s8], $pm, $tariq);
    }

    private function user(string $name, string $email, string $erpId, string $phone, string $title, string $department, string $role, bool $edit, bool $delete): User
    {
        return User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'erp_user_id' => $erpId,
                'phone' => $phone,
                'title' => $title,
                'department' => $department,
                'role' => $role,
                'status' => 'active',
                'edit_permission' => $edit,
                'delete_permission' => $delete,
            ]
        );
    }

    /**
     * @return array<int, Project>
     */
    private function projects(?int $userId): array
    {
        $defs = [
            ['PRO-LHR-012', 'Lahore Civic Complex', 'Punjab Infrastructure Authority', 'government', 'Lahore', 'Active', 85000000, '2026-01-15', '2027-06-30'],
            ['PRO-LHR-014', 'Gulberg Commercial Plaza', 'City Developers (Pvt) Ltd', 'private', 'Lahore', 'Active', 45000000, '2026-03-01', '2027-03-01'],
            ['PRO-ISB-003', 'Capital Heights Tower', 'Capital Development Authority', 'semi-government', 'Islamabad', 'Active', 38000000, '2026-02-10', '2027-01-20'],
            ['PRO-LHR-021', 'Ravi Industrial Logistics Hub', 'Ravi Industrial Estate (Pvt) Ltd', 'private', 'Lahore', 'On Hold', 17000000, '2026-05-01', '2027-05-01'],
        ];

        return collect($defs)->map(function (array $d, int $i) use ($userId): Project {
            [$code, $name, $client, $dept, $city, $statusLabel, $budget, $start, $end] = $d;

            return Project::updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'client' => $client,
                    'department' => $dept,
                    'city' => $city,
                    'district' => $city.' District',
                    'area' => ['4.8 Acres', '2.1 Acres', '1.6 Acres', '12 Acres'][$i],
                    'address' => $city.', Pakistan',
                    'start_date' => $start,
                    'end_date' => $end,
                    'budget' => $budget,
                    'expenses' => round($budget * [0.42, 0.31, 0.18, 0.05][$i], 2),
                    'payments' => round($budget * [0.35, 0.22, 0.10, 0.02][$i], 2),
                    'status' => match ($statusLabel) {
                        'Active' => 'active', 'On Hold' => 'on-hold', default => 'planned'
                    },
                    'description' => "{$name} — {$client} contract package.",
                    'user_id' => $userId,
                ]
            );
        })->all();
    }

    /**
     * @return array<int, Site>
     */
    private function sites(Project $p1, Project $p2, Project $p3, Project $p4, User $tariq, User $bilal): array
    {
        $defs = [
            [$p1, 'SITE-LHR-01', 'Site Alpha — Main Structural Block', 'Gulberg III, Main Boulevard', 'Lahore', $tariq->id, 72, 'active'],
            [$p2, 'SITE-LHR-02', 'Commercial Tower B — Podium', 'DHA Phase 5, Main Market Road', 'Lahore', $bilal->id, 48, 'active'],
            [$p4, 'SITE-LHR-04', 'Logistics Hub — East Wing', 'Ravi Industrial Estate, East Wing', 'Lahore', null, 22, 'active'],
            [$p2, 'SITE-LHR-05', 'Sector 9 Utility Substation', 'Sector 9, F-10/4', 'Islamabad', null, 92, 'completed'],
            [$p1, 'SITE-LHR-03', 'Riverside Retaining Wall', 'Ravi Riverfront, Block C', 'Lahore', $tariq->id, 35, 'active'],
            [$p2, 'SITE-LHR-07', 'Tower C — Core & Shell', 'Gulberg III, Tower C Plot', 'Lahore', null, 15, 'active'],
            [$p2, 'SITE-LHR-06', 'Site Gamma — North Utility Block', 'DHA Phase 6, North Block', 'Lahore', $bilal->id, 60, 'active'],
            [$p3, 'SITE-ISB-01', 'Capital Heights — Podium', 'G-11/4, Islamabad', 'Islamabad', null, 5, 'active'],
        ];

        return collect($defs)->map(function (array $d, int $i): Site {
            [$project, $code, $name, $location, $city, $managerId, $progress, $status] = $d;

            $site = Site::updateOrCreate(
                ['code' => $code],
                [
                    'project_id' => $project->id,
                    'name' => $name,
                    'location' => $location,
                    'city' => $city,
                    'manager_id' => $managerId,
                    'budget' => round(((float) $project->budget) / 3, 2),
                    'progress' => $progress,
                    'status' => $status,
                ]
            );

            $site->ensureStages();

            return $site;
        })->all();
    }

    /**
     * @param  array<int, Project>  $projects
     * @param  array<int, Site>  $sites
     */
    private function assignUsers(User $hod, User $director, User $architect, User $pm, User $tariq, User $bilal, User $imran, array $projects, array $sites): void
    {
        $hod->projects()->sync(collect($projects)->pluck('id'));
        $hod->authorizedSites()->sync(collect($sites)->pluck('id'));

        $director->projects()->sync(collect($projects)->pluck('id'));
        $director->authorizedSites()->sync(collect($sites)->pluck('id'));

        // Architect: assigned to project 1 and its design-stage sites.
        $architect->projects()->sync([$projects[0]->id]);
        $architect->authorizedSites()->sync([$sites[0]->id, $sites[4]->id]);

        // PM: assigned to projects 1 and 2 (all their sites visible).
        $pm->projects()->sync([$projects[0]->id, $projects[1]->id]);

        $tariq->projects()->sync([$projects[0]->id]);
        $tariq->authorizedSites()->sync([$sites[0]->id, $sites[4]->id]);

        $bilal->projects()->sync([$projects[1]->id]);
        $bilal->authorizedSites()->sync([$sites[1]->id, $sites[6]->id]);

        $imran->projects()->sync([$projects[0]->id]);
        $imran->authorizedSites()->sync([$sites[0]->id]);
    }

    /**
     * @param  array<int, Site>  $sites
     */
    private function stagesAndHistory(array $sites, User $tariq, User $hod): void
    {
        // States follow configured stage order:
        // 2d_design, 3d_design, boq, dismantling, mep_services,
        // civil_flooring, finishing, signage_branding, handover
        // Missing trailing entries default to not_started.
        $matrix = [
            [$sites[0], [['completed', 100], ['completed', 100], ['completed', 100], ['completed', 100], ['in_progress', 60], ['in_progress', 45], ['not_started', 0]]],
            [$sites[1], [['completed', 100], ['completed', 100], ['in_progress', 48], ['not_started', 0]]],
            [$sites[2], [['completed', 100], ['in_progress', 22], ['not_started', 0], ['not_started', 0]]],
            [$sites[3], array_fill(0, 9, ['completed', 100])],
            [$sites[4], [['in_progress', 35], ['not_started', 0], ['not_started', 0], ['not_started', 0]]],
            [$sites[5], [['in_progress', 15], ['not_started', 0], ['not_started', 0], ['not_started', 0]]],
            [$sites[6], [['completed', 100], ['completed', 100], ['completed', 100], ['completed', 100], ['in_progress', 55], ['not_started', 0]]],
            [$sites[7], [['in_progress', 5], ['not_started', 0], ['not_started', 0], ['not_started', 0]]],
        ];

        foreach ($matrix as [$site, $stageStates]) {
            $i = 0;
            foreach (SiteStage::configuredStages() as $key => $meta) {
                [$status, $progress] = $stageStates[$i] ?? ['not_started', 0];
                $i++;

                SiteStage::updateOrCreate(
                    ['site_id' => $site->id, 'stage' => $key],
                    [
                        'label' => $meta['label'],
                        'stage_order' => $meta['order'],
                        'status' => $status,
                        'progress' => $progress,
                        'completed_at' => $status === 'completed' ? now()->subDays(20 - $i * 5)->toDateString() : null,
                    ]
                );
            }
        }

        foreach ([$sites[0], $sites[2], $sites[6]] as $site) {
            $active = $site->stages()->where('stage', 'finishing')->first()
                ?? $site->stages()->where('stage', 'mep_services')->first()
                ?? $site->stages()->where('stage', '3d_design')->first()
                ?? $site->stages()->first();

            StageHistory::create([
                'site_id' => $site->id,
                'site_stage_id' => $active?->id,
                'stage_label' => $active?->label ?? 'Stage',
                'from_status' => 'in_progress',
                'to_status' => $active?->status ?? 'in_progress',
                'from_progress' => max(0, ($active?->progress ?? 10) - 10),
                'to_progress' => $active?->progress ?? 10,
                'user_id' => $tariq->id,
                'actor' => $tariq->name.' (Site Manager)',
                'remarks' => 'Weekly progress verification completed.',
                'created_at' => now()->subDays(3),
            ]);
        }

        StageHistory::create([
            'site_id' => $sites[1]->id,
            'site_stage_id' => $sites[1]->stages()->where('stage', 'boq')->value('id'),
            'stage_label' => 'Bill of Quantities (BOQ)',
            'from_status' => 'under_review',
            'to_status' => 'in_progress',
            'from_progress' => 40,
            'to_progress' => 48,
            'user_id' => $hod->id,
            'actor' => $hod->name.' (HOD)',
            'remarks' => 'BOQ revision approved after rate clarification.',
            'created_at' => now()->subDays(1),
        ]);
    }

    /**
     * @param  array<int, Site>  $sites
     */
    private function timelines(array $sites): void
    {
        $defs = [
            [$sites[0], 'Superstructure Frame (Floors 1–5)', '2026-10-01', '2026-12-10', '2026-10-03', null, '2026-12-18', 72, 'Tower crane maintenance window & rebar delivery delay.'],
            [$sites[1], 'Podium Retaining Wall & Raft', '2026-10-15', '2026-12-28', '2026-10-15', null, '2026-12-26', 58, null],
            [$sites[2], 'BOQ Finalization & Tender Sign-off', '2026-11-05', '2026-11-30', '2026-11-08', null, '2026-12-09', 80, 'Awaiting revised structural steel unit rates.'],
            [$sites[3], 'Civil Shell & Earthing Grid', '2026-08-10', '2026-11-20', '2026-08-10', '2026-11-18', '2026-11-18', 100, 'Completed ahead of schedule.'],
        ];

        foreach ($defs as [$site, $phase, $aStart, $aEnd, $actStart, $actEnd, $forecast, $progress, $reason]) {
            PhaseTimeline::updateOrCreate(
                ['site_id' => $site->id, 'phase_name' => $phase],
                [
                    'approved_start_date' => $aStart,
                    'approved_end_date' => $aEnd,
                    'actual_start_date' => $actStart,
                    'actual_end_date' => $actEnd,
                    'forecast_end_date' => $forecast,
                    'progress' => $progress,
                    'variance_reason' => $reason,
                ]
            );
        }
    }

    /**
     * @param  array<int, Site>  $sites
     */
    private function dailyLogsAndMedia(array $sites, User $tariq, User $bilal): void
    {
        [$s1, $s2] = $sites;

        $logs = [
            [
                'site' => $s1, 'user' => $tariq, 'title' => '4th Floor Slab Concrete Pour & Curing Setup',
                'summary' => 'Completed 118 m3 ready-mix concrete pour for North-East slab bay. Vibrator compaction verified and curing bunds laid.',
                'date' => now()->subDays(2)->toDateString(), 'time' => '17:45', 'workers' => 44, 'supervisor' => 'Imran Khalid',
                'media' => [
                    ['slab_pour_grid_b4.jpg', 'photo', 'image/jpeg', 1800000],
                    ['pump_boom_walkthrough.mp4', 'video', 'video/mp4', 14200000],
                    ['curing_bunds_overview.jpg', 'photo', 'image/jpeg', 950000],
                ],
            ],
            [
                'site' => $s2, 'user' => $bilal, 'title' => 'Basement Retaining Wall Shuttering & Waterproofing',
                'summary' => 'Erected steel formwork along Grid C1–C8 (32 linear meters) and applied crystalline waterproofing membrane on cured section.',
                'date' => now()->subDays(2)->toDateString(), 'time' => '16:50', 'workers' => 31, 'supervisor' => 'Nadeem Akram',
                'media' => [
                    ['retaining_wall_c1_c8.png', 'photo', 'image/png', 2100000],
                    ['waterproofing_membrane_roll.jpg', 'photo', 'image/jpeg', 1200000],
                ],
            ],
            [
                'site' => $s1, 'user' => $tariq, 'title' => 'Column Rebar Tying — Grid A4 to A9',
                'summary' => 'Completed 16mm and 20mm deformed bar cages for 12 perimeter columns; MEP sleeve clearance inspected.',
                'date' => now()->subDays(3)->toDateString(), 'time' => '18:05', 'workers' => 38, 'supervisor' => 'Imran Khalid',
                'media' => [
                    ['column_cage_a4.jpg', 'photo', 'image/jpeg', 1600000],
                    ['rebar_delivery_challan.pdf', 'pdf', 'application/pdf', 420000],
                ],
            ],
        ];

        foreach ($logs as $def) {
            $log = DailyLog::updateOrCreate(
                ['site_id' => $def['site']->id, 'title' => $def['title']],
                [
                    'user_id' => $def['user']->id,
                    'work_summary' => $def['summary'],
                    'report_date' => $def['date'],
                    'submitted_at' => $def['time'],
                    'worker_count' => $def['workers'],
                    'supervisor_name' => $def['supervisor'],
                ]
            );

            foreach ($def['media'] as [$filename, $type, $mime, $size]) {
                MediaAttachment::updateOrCreate(
                    ['daily_log_id' => $log->id, 'filename' => $filename],
                    [
                        'site_id' => $def['site']->id,
                        'user_id' => $def['user']->id,
                        'mime_type' => $mime,
                        'media_type' => $type,
                        'size_bytes' => $size,
                        'data' => $type === 'video' ? null : self::TINY_PNG,
                        'created_at' => Carbon::parse($def['date'].' '.$def['time']),
                    ]
                );
            }
        }
    }

    /**
     * @param  array<int, Site>  $sites
     */
    private function requests(array $sites, User $tariq, User $bilal, User $pm): void
    {
        [$s1, $s2, $s3, $s5] = $sites;

        $defs = [
            [$s1, 'Equipment', 'Additional Concrete Pump Allocation for Slab Pour', 'high', 'pending', $tariq, null, null, 'Need pump truck for 6th floor pour on 14 Dec; current unit booked until 20 Dec.'],
            [$s3, 'Safety', 'Scaffold Netting Replacement — East Wing', 'urgent', 'pending', $bilal, null, null, 'Wind damage to safety netting on levels 3–4; replacement nets required before next shift.'],
            [$s2, 'Manpower', 'Additional MEP Fitters for Podium MEP Rough-in', 'medium', 'approved', $bilal, $pm, 'Approved — mobilize 6 fitters from 16 Dec.', 'Current crew of 4 insufficient for concurrent podiuum MEP rough-in schedule.'],
            [$s5, 'Technical RFI', 'Clarification on Retaining Wall Drainage Detail', 'low', 'rejected', $tariq, $pm, 'Rejected — refer to structural drawing S-204 rev C for drainage falls.', 'Please confirm drainage fall direction at grid line W3 per approved BOQ.'],
        ];

        foreach ($defs as $i => [$site, $category, $title, $priority, $status, $requester, $reviewer, $remarks, $desc]) {
            SiteRequest::updateOrCreate(
                ['code' => 'REQ-'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT)],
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
                    'reviewed_at' => $status === 'pending' ? null : now()->subDays(1),
                    'submitted_at' => now()->subDays(2 + $i),
                ]
            );
        }
    }

    /**
     * @param  array<int, Project>  $projects
     * @param  array<int, Site>  $sites
     */
    private function demandsAndUtilizations(array $projects, array $sites, User $pm, User $tariq): void
    {
        $heads = [
            'Ready-Mix Concrete' => ['vendor' => 'Fecto Readymix (Pvt) Ltd', 'rate' => 18500, 'unit' => 'm3'],
            'Rebar Steel' => ['vendor' => 'Pakistan Steel Mills', 'rate' => 265000, 'unit' => 'MT'],
            'Formwork & Labor' => ['vendor' => 'BuildSafe Formwork Co.', 'rate' => 42000, 'unit' => 'job'],
            'MEP & Fixtures' => ['vendor' => 'ElectroMech Supplies', 'rate' => 98000, 'unit' => 'lot'],
        ];

        $demandDefs = [
            // [projectIdx, siteIdx, monthsAgo, amount, approved?, status]
            [0, 0, 5, 4800000, 4800000, 'closed'],
            [0, 0, 4, 6200000, 6200000, 'approved'],
            [1, 1, 4, 3900000, 3900000, 'approved'],
            [0, 4, 3, 2750000, 2750000, 'approved'],
            [1, 6, 2, 5100000, null, 'pending'],
            [3, 2, 2, 1900000, null, 'pending'],
            [2, 7, 1, 1450000, null, 'pending'],
            [0, 0, 1, 3500000, 3500000, 'approved'],
            [1, 1, 1, 2800000, 2800000, 'approved'],
        ];

        $demands = [];

        foreach ($demandDefs as $i => [$pIdx, $sIdx, $monthsAgo, $amount, $approved, $status]) {
            $project = $projects[$pIdx];
            $site = $sites[$sIdx];
            $date = now()->subMonths($monthsAgo)->startOfMonth()->addDays($i % 20);

            $demand = Demand::updateOrCreate(
                ['code' => 'DEM-'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT)],
                [
                    'project_id' => $project->id,
                    'site_id' => $site->id,
                    'date' => $date->toDateString(),
                    'amount' => $amount,
                    'approved_amount' => $approved,
                    'wallet_amount' => $approved !== null ? round($approved * 0.1, 2) : 0,
                    'payment_mode' => $status === 'pending' ? null : 'Bank Transfer',
                    'description' => "Monthly material & labor demand for {$site->name} — {$project->name}.",
                    'status' => $status,
                    'created_by_user_id' => $tariq->id,
                    'approved_by_user_id' => $status === 'pending' ? null : $pm->id,
                    'approved_at' => $status === 'pending' ? null : $date->copy()->addDays(2),
                ]
            );

            // Two line items per demand split across heads.
            $split = [array_key_first($heads), array_key_last($heads)];
            foreach ($split as $h => $headName) {
                $meta = $heads[$headName];
                $qty = max(1, (int) round($amount * (0.6 - $h * 0.2) / $meta['rate']));

                DemandItem::updateOrCreate(
                    ['demand_id' => $demand->id, 'head' => $headName],
                    [
                        'vendor' => $meta['vendor'],
                        'rate' => $meta['rate'],
                        'quantity' => $qty,
                        'amount' => $qty * $meta['rate'],
                    ]
                );
            }

            $demands[] = $demand;
        }

        // Utilizations against approved demands.
        $utilDefs = [
            [1, 4, 3, 2600000, 'approved'],
            [2, 3, 3, 1750000, 'approved'],
            [3, 4, 2, 1980000, 'approved'],
            [4, 0, 2, 3400000, 'approved'],
            [7, 4, 1, 1620000, 'approved'],
            [8, 5, 1, 890000, 'pending'],
        ];

        foreach ($utilDefs as $i => [$dIdx, $headIdx, $monthsAgo, $amount, $status]) {
            $demand = $demands[$dIdx] ?? null;

            if ($demand === null) {
                continue;
            }

            $headName = array_keys($heads)[$headIdx % count($heads)];
            $meta = $heads[$headName];
            $qty = max(1, (int) round($amount / $meta['rate']));
            $date = now()->subMonths($monthsAgo)->startOfMonth()->addDays(5 + $i * 3);

            $utilization = Utilization::updateOrCreate(
                ['code' => 'UTL-'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT)],
                [
                    'demand_id' => $demand->id,
                    'project_id' => $demand->project_id,
                    'site_id' => $demand->site_id,
                    'user_id' => $tariq->id,
                    'total_amount' => $amount,
                    'date' => $date->toDateString(),
                    'description' => "Site drawdown against {$demand->code} — {$headName}.",
                    'status' => $status,
                    'approved_by_user_id' => $status === 'pending' ? null : $pm->id,
                    'approved_at' => $status === 'pending' ? null : $date->copy()->addDays(1),
                ]
            );

            UtilizationItem::updateOrCreate(
                ['utilization_id' => $utilization->id, 'head' => $headName],
                [
                    'demand_item_id' => $demand->items()->where('head', $headName)->value('id'),
                    'vendor' => $meta['vendor'],
                    'date' => $date->toDateString(),
                    'rate' => $meta['rate'],
                    'quantity' => $qty,
                    'amount' => $amount,
                    'description' => "Induction & placement — {$headName}.",
                ]
            );
        }
    }
}
