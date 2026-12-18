@extends('layouts.app')

@section('title', 'Search')

@section('content')
@php
    $groups = [
        'sites' => ['label' => 'Sites', 'icon' => 'bi-buildings', 'route' => fn ($item) => route('sites.show', $item->id), 'title' => fn ($item) => $item->name, 'meta' => fn ($item) => $item->code.' · '.($item->city ?? '—').' · '.$item->project?->name],
        'projects' => ['label' => 'Projects', 'icon' => 'bi-folder2-open', 'route' => fn ($item) => route('projects.show', $item->id), 'title' => fn ($item) => $item->name, 'meta' => fn ($item) => $item->code.($item->client ? ' · '.$item->client : '')],
        'demands' => ['label' => 'Demands', 'icon' => 'bi-receipt-cutoff', 'route' => fn ($item) => route('demands.show', $item->id), 'title' => fn ($item) => $item->code.' — '.($item->description ?: 'Demand'), 'meta' => fn ($item) => ($item->site_name ?? '—').' · '.$item->status],
        'utilizations' => ['label' => 'Utilizations', 'icon' => 'bi-clipboard2-data', 'route' => fn ($item) => route('utilizations.show', $item->id), 'title' => fn ($item) => $item->code.' — '.($item->description ?: 'Utilization'), 'meta' => fn ($item) => ($item->site_name ?? '—').' · '.$item->status],
        'requests' => ['label' => 'Site Requests', 'icon' => 'bi-inbox', 'route' => fn ($item) => route('requests.show', $item->id), 'title' => fn ($item) => $item->code.' — '.$item->title, 'meta' => fn ($item) => ($item->site_name ?? '—').' · '.$item->category],
        'logs' => ['label' => 'Daily Logs', 'icon' => 'bi-journal-check', 'route' => fn ($item) => route('daily-logs.show', $item->id), 'title' => fn ($item) => $item->title, 'meta' => fn ($item) => ($item->site?->name ?? '—').' · '.optional($item->report_date)->format('M d, Y')],
    ];
@endphp

<x-page-header
    pretitle="Global Search"
    :title="$query !== '' ? 'Results for \"'.$query.'\"' : 'Search'"
    :subtitle="$total . ' result' . ($total === 1 ? '' : 's') . ' across sites, projects, demands, utilizations, requests, and logs.'"
    :breadcrumbs="[['label' => 'Search']]"
>
    <x-slot:actions>
        <form action="{{ route('search') }}" method="get" class="d-flex gap-2">
            <input type="search" name="q" class="form-control" value="{{ $query }}" placeholder="Search again..." style="max-width: 280px;">
            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
        </form>
    </x-slot:actions>
</x-page-header>

@if($query === '')
    <x-card>
        <x-empty-state icon="bi-search" title="Start typing to search" description="Use the search box above to find sites, projects, demands, utilizations, requests, and daily logs." />
    </x-card>
@elseif($total === 0)
    <x-card>
        <x-empty-state icon="bi-search" title="No results found" description="Nothing matched \"{{ $query }}\". Try a different keyword or code (e.g. DEM-001, REQ-002, site name)." />
    </x-card>
@else
    <div class="row g-3">
        @foreach($groups as $key => $group)
            @php $items = $results[$key] ?? collect(); @endphp
            @if($items->isNotEmpty())
                <div class="col-12 col-lg-6">
                    <x-card :title="$group['label']" :subtitle="$items->count() . ' match' . ($items->count() === 1 ? '' : 'es')" :noPadding="true">
                        <div class="list-group list-group-flush">
                            @foreach($items as $item)
                                <a href="{{ $group['route']($item) }}" class="list-group-item list-group-item-action px-3 py-2 d-flex align-items-center gap-3">
                                    <span class="od-stat-icon tone-primary flex-shrink-0" style="width: 34px; height: 34px;"><i class="bi {{ $group['icon'] }}"></i></span>
                                    <span class="min-w-0">
                                        <span class="d-block fw-semibold small text-truncate">{{ $group['title']($item) }}</span>
                                        <span class="d-block text-muted" style="font-size: 0.72rem;">{{ $group['meta']($item) }}</span>
                                    </span>
                                    <i class="bi bi-chevron-right ms-auto text-muted flex-shrink-0"></i>
                                </a>
                            @endforeach
                        </div>
                    </x-card>
                </div>
            @endif
        @endforeach
    </div>
@endif
@endsection
