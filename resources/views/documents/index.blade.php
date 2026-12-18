@extends('layouts.app')

@section('title', 'Site Documents')

@section('content')
<x-page-header
    pretitle="Site Operations"
    title="Site Documents"
    subtitle="PDF documents and drawings attached to sites, daily logs, and requests."
    :count="count($documents)"
    :breadcrumbs="[['label' => 'Documents']]"
>
    <x-slot:actions>
        <a href="{{ route('media.index') }}" class="btn btn-light border">
            <i class="bi bi-images"></i> Media Gallery
        </a>
    </x-slot:actions>
</x-page-header>

<x-card :noPadding="true">
    <x-table-toolbar tableSelector="#documentsTable" searchPlaceholder="Search filename, site, uploader..." :summary="count($documents) . ' documents'">
        <x-slot:filters>
            <form method="get" action="{{ route('documents.index') }}" class="d-flex gap-2">
                @php $selDocSiteId = request('site_id'); $selDocSite = $selDocSiteId ? $sites->firstWhere('id', (int) $selDocSiteId) : null; @endphp
                <select name="site_id" class="form-select form-select-sm w-auto" data-remote="sites" onchange="this.form.submit()" aria-label="Filter by site">
                    <option value="">All Sites</option>
                    @if($selDocSite)
                        <option value="{{ $selDocSite->id }}" selected>{{ $selDocSite->name }}</option>
                    @endif
                </select>
            </form>
        </x-slot:filters>
    </x-table-toolbar>

    <div class="od-table-wrap">
        <table id="documentsTable" class="table od-table" data-sortable-table data-paginate>
            <thead>
                <tr>
                    <th>Document</th>
                    <th>Site</th>
                    <th>Linked To</th>
                    <th>Uploaded By</th>
                    <th>Date</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($documents as $doc)
                    <tr>
                        <td>
                            @if($doc->media_type === 'pdf')
                                <i class="bi bi-file-earmark-pdf text-danger me-1"></i>
                            @else
                                <i class="bi bi-file-earmark-text text-secondary me-1"></i>
                            @endif
                            <span class="fw-semibold">{{ $doc->filename }}</span>
                        </td>
                        <td>{{ $doc->site?->name ?? '—' }}</td>
                        <td class="small text-muted">
                            @if($doc->daily_log_id)
                                Daily Log #{{ $doc->daily_log_id }}
                            @elseif($doc->site_request_id)
                                Request
                            @elseif($doc->site_stage_id)
                                Stage: {{ $doc->siteStage?->label ?? 'Deliverable' }}
                            @else
                                Site upload
                            @endif
                        </td>
                        <td>{{ $doc->user?->name ?? '—' }}</td>
                        <td class="text-nowrap small text-muted">{{ $doc->created_at?->format('M d, Y') }}</td>
                        <td class="text-end od-actions-cell">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('media.file', $doc->id) }}" target="_blank" class="btn btn-light border" title="Preview">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="{{ route('media.download', $doc->id) }}" class="btn btn-light border" title="Download" download>
                                    <i class="bi bi-download"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <x-empty-state icon="bi-file-earmark-text" title="No documents found" description="PDF documents uploaded to sites will appear here." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-card>
@endsection
