<?php

namespace App\Http\Controllers;

use App\Support\DailyReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class DailyReportController extends Controller
{
    /**
     * Render the consolidated end-of-day report dashboard.
     */
    public function index(Request $request): View
    {
        $validated = $this->validatedFilters($request);
        $report = DailyReport::build(
            $request->user(),
            Carbon::parse($validated['date']),
            $validated['project_id'] ?? null,
            $validated['site_id'] ?? null,
            $validated['status'] ?? null,
        );

        return view('reports.daily', [
            'report' => $report,
            'filters' => $validated,
            'projects' => $request->user()->visibleProjects(),
            'sites' => $request->user()->visibleSites(),
        ]);
    }

    /**
     * Download the same report as a PDF document.
     */
    public function pdf(Request $request): Response
    {
        $validated = $this->validatedFilters($request);
        $date = Carbon::parse($validated['date']);

        $report = DailyReport::build(
            $request->user(),
            $date,
            $validated['project_id'] ?? null,
            $validated['site_id'] ?? null,
            $validated['status'] ?? null,
        );

        $report['photos'] = DailyReport::pdfPhotos($report['siteRows'], $date);

        $pdf = Pdf::loadView('reports.daily-pdf', ['report' => $report])
            ->setPaper('a4', 'landscape')
            ->setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => false]);

        return $pdf->download('daily-report-'.$date->format('Y-m-d').'.pdf');
    }

    /**
     * Validate and normalize the report filters.
     *
     * @return array{date: string, project_id: int|null, site_id: int|null, status: string|null}
     */
    private function validatedFilters(Request $request): array
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
            'project_id' => ['nullable', 'integer'],
            'site_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(['verified', 'submitted', 'returned', 'draft', 'missing'])],
        ]);

        // A project/site outside the user's scope yields an empty report —
        // never an error, matching the read-only nature of reporting.
        return [
            'date' => $validated['date'] ?? now()->toDateString(),
            'project_id' => $validated['project_id'] ?? null,
            'site_id' => $validated['site_id'] ?? null,
            'status' => $validated['status'] ?? null,
        ];
    }
}
