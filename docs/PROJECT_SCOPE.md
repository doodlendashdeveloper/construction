# Construction — Project Scope & User Workflows

> Internal construction-operations suite. Manages the **physical execution** of
> construction projects — sites, stages, schedules, daily logs, media evidence,
> and operational approvals — while all money movement and financial accounting
> are delegated to a separate ERP system.

## Roles

| Role | Who they are | What they care about |
|---|---|---|
| **Administrator** | System admin | Everything — the only role that creates user accounts, plus full access to all modules |
| **Project Director** | Top of the project hierarchy | Creates projects & sites, sees all sites, assigns the project team (Architect + PM), uploads the BOQ, approves 2D/3D design stages, approves construction |
| **Architect** | Design lead, assigned per site | Uploads 2D and 3D design files and moves those stages to `under_review` for Director approval |
| **HOD** | Head of Department | Approves the BOQ stage; org-wide read/oversight of sites, stages, reports |
| **Project Manager** | Runs assigned projects | Assigned by the Director — assigns sites to Site Managers, updates & approves the Construction-phase stages plus Signage/Handover, **approves/rejects all demands, utilizations and site requests**, verifies daily logs |
| **Site Manager** | Runs one or more assigned sites | Creates demands, utilizations, site requests (all `pending`) and daily logs; acknowledges stage delays on own sites |

Role checks are enforced server-side in `User` capability helpers
(`canAccessModule`, `canUpdateStage`, `canApproveStage`, `canApproveOperationally`,
`canSubmitOperational`, `canSubmitDailyLogs`, `canUploadMedia`, `canAssignTeam`,
`seesAllSites`) — see `app/Models/User.php` and `app/Support/ModuleAccess.php`.

### Roles & Permissions Administration

Access is data-driven via **spatie/laravel-permission** (same approach as the
WorkOS project):

- **40 permissions** in two groups — *Module Access* (route prefixes like
  `sites.`, `demands.ledger`, `reports.progress`) and *Capabilities*
  (`operational.approve`, `daily-logs.verify`, `stage.boq.approve`, …).
- **Administrator** (`/roles`, `/permissions` in the sidebar) can create
  custom roles, rename them, and tick any combination of permissions; the
  permission catalogue page lists everything assignable.
- The six built-in roles are seeded by `RolesAndPermissionsSeeder` with the
  matrix above. Their names are locked (users store the role as a string)
  and they can't be deleted, but **their permission sets are editable** —
  e.g. removing `stages.` from Architect immediately blocks that module.
- `Administrator` bypasses every permission check (super-admin), so its
  role shows "full access".
- Custom roles still get data scoping for free: users are assigned
  projects/sites as usual, and helpers like `seesAllSites()` follow the
  `sites.view-all` permission.

---

## The Flow — Start to Finish

### Phase 1 — Setup (Administrator / Project Director)

1. **Admin creates user accounts** (`/users`) — the only role that can
   - Name, email, phone, title, department, role, avatar.
   - Assign projects & sites the user can see.
   - System auto-generates `ERP-USR-###` codes.
   - Protected accounts can't be deleted or downgraded.

2. **Project Director creates a project** (`/projects/create`)
   - Fills tender details: client, city, department, start date, budget,
     deposit type, guarantees, stamp duty.
   - Adds one or more **sites** in the same form — each gets an auto
     `SITE-{CITY}-###` code.

3. **Director assigns the project team** (project page → team card, or site
   edit → assignees)
   - **Architect** → assigned sites for 2D/3D design upload & submission.
   - **Project Manager** → assigned projects; the PM then assigns sites to
     Site Managers (`manager_id` / site assignees).

4. **Every site automatically gets its configured lifecycle** — 5 phases /
   9 stages by default, editable in Settings (`stages.phases`):

   | Phase | Stages | Gate |
   |---|---|---|
   | Design & Engineering | 2D Design, 3D Design | none |
   | Cost Planning | Bill of Quantities (BOQ) | Design complete |
   | Construction Execution | Dismantling, Electrical/Plumbing/Mechanical, Civil Flooring, Finishing | BOQ approved |
   | Fit-Out & Branding | Signage & Branding | Construction complete |
   | Commissioning & Handover | Handover | all prior phases complete |

   - **Phase gates**: a gated phase's stages can't move forward until every
     stage in all earlier phases is `completed`. Director & Admin bypass via
     `stages.gate-override`.
   - **Stage requirements**: each stage can require `remarks` and/or a `file`
     deliverable — enforced when it moves to `under_review`/`approved`/
     `completed`. Files upload through the progress modal and attach to the
     stage via `media_attachments.site_stage_id`.
   - Site progress = equal-weight average of phase progresses (each phase =
     average of its stages); a matching `PhaseTimeline` row is auto-synced.
   - The Director sets **planned duration days** per stage on the site edit
     form for delay tracking. Stages removed from the config become hidden
     "orphans" — their history is preserved but they no longer drive progress.

### Phase 2 — Design Stages (Architect → Director)

5. **Architect uploads designs & submits stages** (`/media`, `/stages`)
   - Uploads 2D/3D design files on assigned sites.
   - Moves `2d_design` / `3d_design` stages to `under_review`.
   - **Project Director approves** those stages (per-stage gate in
     `StageController`).

6. **Director uploads the BOQ** and submits the `boq` stage →
   **HOD approves** the BOQ stage.

### Phase 3 — Execution (Site Manager / Project Manager)

7. **Site Manager submits daily progress** (`/daily-logs/create`)
   - Picks site, report date, title, supervisor name, worker count,
     work summary.
   - Attaches photos/videos/PDFs — client-side validates type & size
     (images ≤5MB, videos ≤25MB, PDFs ≤10MB), converts to base64.
   - Server compresses images (Intervention), stores payload in
     `media_attachments` linked to the log.
   - **PM/Admin verifies** the log afterwards.

8. **Site Manager raises a site request** (`/requests/create`)
   - Category (Equipment / Safety / Materials…), title, priority,
     description, optional photo/video evidence.
   - Gets auto `REQ-###` code, status = `pending`, appears in the PM
     approval queue and the sidebar notification badge.

9. **Site Manager raises a demand** (`/demands/create`)
   - Picks site (project derived automatically), demand date, amount.
   - Adds line items: head, vendor, rate, quantity — amounts computed
     server-side (`rate × qty`). Financial fields are hidden and forced
     empty — status is always `pending`.
   - Gets `DEM-###` code.

10. **Site Manager records a utilization** (`/utilizations/create`)
    - Picks an approved/closed demand → live preview card shows requested /
      approved / already-utilized / **remaining** balance + line items.
    - Adds utilization line items; total becomes the drawdown amount.
    - Gets `UTL-###` code; status forced `pending`.

11. **Project Manager runs the Construction phase**
    - Updates `dismantling` / `mep_services` / `civil_flooring` / `finishing`
      stages on assigned sites (gated on BOQ approval).
    - PM also owns Signage & Branding and Handover stages end-to-end.
    - When a phase's stages move, a `PhaseTimeline` row auto-syncs progress
      and actual start/end dates — no re-typing.
    - `sites.progress` (phase roll-up) and `projects.progress` update
      automatically.

12. **SM can acknowledge stage delays** on own sites (dashboard popup or
    `/stages`) — reason required; alert clears once acknowledged.

### Phase 4 — Review & Approval (Project Manager)

13. **PM approves all operational records**
    - Dashboard "Needs Attention" strip + notification bell surface
      pending requests, delayed phases, unapproved demands.
    - `/requests` → opens request → **Approve** or **Reject** with
      mandatory remarks → status locked, audit preserved.
    - `/demands` → approves demand → `approved_amount` recorded.
    - `/utilizations` → approves/rejects drawdowns against approved demands.
    - Utilizations against approved demands complete the evidence chain.

### Phase 5 — Oversight (Director / HOD / Administrator)

14. **Director / HOD / Admin monitor everything**
    - `/projects` → project → per-site progress + "Update Progress" modal.
    - `/sites/{id}` → stage stepper, phase timelines, daily logs, media.
    - `/timelines` → schedule variance report (delayed phases flagged).
    - `/media` → full gallery, preview lightbox, download, delete.
    - `/reports` → filtered operational analytics + print view.
    - `/stages` → full stage matrix + transition history audit.
    - `/reports/progress` → per-site stage health, delay days, CSV export.

---

## Out of Scope — ERP Boundary

Financial truth lives in the **Central ERP** (sidebar footer: *"Central ERP:
Deferred"*). This system produces operational records; it does not move money.

| Concern | Status |
|---|---|
| Payments, accounting, GL | Not handled — demands/utilizations are requests and evidence, not transactions |
| Budget enforcement / fund release | `approved_amount`, `wallet_amount` are reference fields only |
| Invoicing, payroll, procurement purchasing | Not handled |
| ERP user-master sync | `erp_user_id` stored as a label only; no integration |
| Central financial approval | Local approve/reject is operational sign-off only |

## Integration Seam

`demands` + `utilizations` (with `DEM-*` / `UTL-*` codes, amounts, and line
items) are the natural export surface for the financial ERP — authorized demand
records and utilization evidence. No API/export integration exists yet.

## Tech Stack

Laravel 12 · PHP 8.2 · MySQL · Bootstrap 5.3 · Blade components · vanilla JS
(`app.js`, `charts.js`, `media-uploader.js`) · Chart.js 4 · Intervention Image
(base64 media pipeline) · Pest (feature tests)
