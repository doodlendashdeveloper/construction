@extends('layouts.app')

@section('title', 'Daily Progress Logs')

@section('content')
<x-page-header
    pretitle="Site Operations"
    title="Daily Progress Logs"
    subtitle="Historical site progress submissions with workforce counts, supervisor attribution, and field media."
    :count="count($logs)"
    :breadcrumbs="[['label' => 'Daily Progress Logs']]"
>
    <x-slot:actions>
        @if(auth()->user()->canAccessModule('export.'))
            <a href="{{ route('export.csv', 'daily-logs') }}" class="btn btn-light border">
                <i class="bi bi-download"></i> CSV
            </a>
        @endif
        @if(auth()->user()->canSubmitDailyLogs())
            <a href="{{ route('daily-logs.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Submit Daily Report
            </a>
        @endif
    </x-slot:actions>
</x-page-header>

<x-card :noPadding="true">
    <x-table-toolbar tableSelector="#dailyLogsTable" searchPlaceholder="Search report title, site, supervisor, work summary..." :summary="count($logs) . ' reports'">
        <x-slot:filters>
            <select class="form-select form-select-sm w-auto" data-filter-select="site" data-od-select2 aria-label="Filter by site">
                <option value="">All Sites</option>
                @foreach($siteOptions as $siteName)
                    <option value="{{ $siteName }}">{{ $siteName }}</option>
                @endforeach
            </select>
        </x-slot:filters>
    </x-table-toolbar>

    <div class="od-table-wrap">
        <table id="dailyLogsTable" class="table od-table" data-sortable-table>
            <thead>
                <tr>
                    <th><button type="button" class="od-sort-btn" data-sort-col="0">Report Date <i class="bi bi-arrow-down-up small"></i></button></th>
                    <th>Report Title &amp; Summary</th>
                    <th>Site</th>
                    <th>Supervisor</th>
                    <th>Status</th>
                    <th><button type="button" class="od-sort-btn" data-sort-col="5">Workers <i class="bi bi-arrow-down-up small"></i></button></th>
                    <th>Media</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr data-filter-row
                        data-site="{{ $log['site_name'] }}"
                        data-search="{{ $log['title'] }} {{ $log['work_summary'] }} {{ $log['site_name'] }} {{ $log['supervisor_name'] }} {{ $log['reported_by'] }}">
                        <td data-sort-value="{{ $log['report_date'] }}" class="text-nowrap">
                            <div class="fw-semibold">{{ $log['report_date'] }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">Submitted {{ $log['submitted_at'] }}</div>
                        </td>
                        <td style="max-width: 340px;">
                            <a href="{{ route('daily-logs.show', $log['id']) }}" class="fw-semibold text-decoration-none text-dark">{{ $log['title'] }}</a>
                            <div class="text-muted small text-truncate">{{ $log['work_summary'] }}</div>
                        </td>
                        <td>
                            <div class="fw-medium">{{ $log['site_name'] }}</div>
                            <div class="text-muted small font-mono-code">{{ $log['site_code'] }}</div>
                        </td>
                        <td>
                            <div>{{ $log['supervisor_name'] }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">By {{ $log['reported_by'] }}</div>
                        </td>
                        <td><x-status-badge :status="$log['status']" /></td>
                        <td data-sort-value="{{ $log['worker_count'] }}" class="tabular-nums fw-semibold">{{ $log['worker_count'] }}</td>
                        <td>
                            <span class="od-badge od-badge-neutral">
                                <i class="bi bi-paperclip me-1"></i>{{ $log['attachments_count'] }}
                            </span>
                        </td>
                        <td class="text-end od-actions-cell">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('daily-logs.show', $log['id']) }}" class="btn btn-light border">View</a>
                                @if($log['status'] !== 'verified' && (auth()->id() === $log['user_id'] || auth()->user()->canVerifyDailyLogs()))
                                    <a href="{{ route('daily-logs.edit', $log['id']) }}" class="btn btn-light border" title="Edit Report">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('daily-logs.destroy', $log['id']) }}" method="post" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-light border text-danger" title="Delete Report"
                                            data-confirm="Delete daily report '{{ $log['title'] }}'? Its attachments will also be removed."
                                            data-confirm-title="Delete Report" data-confirm-label="Delete" data-confirm-tone="danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <x-empty-state icon="bi-journal-text" title="No progress logs found" description="Create a daily progress report for your assigned site." />
                        </td>
                    </tr>
                @endforelse
                <tr data-filter-empty class="d-none">
                    <td colspan="8">
                        <x-empty-state icon="bi-search" title="No matching reports" description="Adjust your search keyword or site filter." />
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</x-card>
@endsection
