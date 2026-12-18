@extends('layouts.app')

@section('title', 'Edit Site Request — ' . $requestItem['code'])

@section('content')
<x-page-header
    pretitle="Planning & Workflow"
    :title="'Edit ' . $requestItem['code']"
    subtitle="Update the request specification. Attachments are managed from the media gallery."
    :breadcrumbs="[
        ['label' => 'Site Requests', 'url' => route('requests.index')],
        ['label' => $requestItem['code'], 'url' => route('requests.show', $requestItem['id'])],
        ['label' => 'Edit']
    ]"
/>

<form action="{{ route('requests.update', $requestItem['id']) }}" method="post" data-loading-form>
    @csrf
    @method('PUT')
    <div class="row g-3">
        <div class="col-12 col-lg-8">
            <x-card title="Request Specification" class="mb-3">
                <div class="od-form-section">
                    <h3>Request Information</h3>
                    <span class="text-muted small">Routed to Project Manager</span>
                </div>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="req_site" class="form-label required">Construction Site</label>
                        @php
                            $selSiteId = old('site_id', $requestItem->site_id);
                            $selSite = $selSiteId ? collect($sites)->firstWhere('id', (int) $selSiteId) : null;
                        @endphp
                        <select id="req_site" name="site_id" class="form-select" data-remote="sites" required>
                            <option value="">Select site...</option>
                            @if($selSite)
                                <option value="{{ $selSite['id'] }}" selected>{{ $selSite['code'] }} — {{ $selSite['name'] }}</option>
                            @endif
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="req_category" class="form-label required">Category</label>
                        <select id="req_category" name="category" class="form-select" required>
                            @foreach(\App\Models\Setting::list('requests.categories') as $category)
                                <option value="{{ $category }}" @selected(old('category', $requestItem->getRawOriginal('category')) === $category)>{{ $category }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-8">
                        <label for="req_title" class="form-label required">Request Title</label>
                        <input id="req_title" type="text" name="title" class="form-control" maxlength="190" value="{{ old('title', $requestItem->getRawOriginal('title')) }}" required>
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="req_priority" class="form-label">Priority</label>
                        <select id="req_priority" name="priority" class="form-select" required>
                            @foreach(\App\Models\Setting::list('requests.priorities') as $value)
                                <option value="{{ $value }}" @selected(old('priority', $requestItem->getRawOriginal('priority')) === $value)>{{ \Illuminate\Support\Str::headline($value) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label for="req_desc" class="form-label required">Description &amp; Justification</label>
                        <textarea id="req_desc" name="description" rows="5" class="form-control" maxlength="10000" required>{{ old('description', $requestItem->getRawOriginal('description')) }}</textarea>
                    </div>
                </div>
            </x-card>

            <x-card title="Supporting Attachments" subtitle="Existing attachments ({{ $requestItem->mediaAttachments->count() ?? $requestItem->mediaAttachments()->count() }}) are managed from the media gallery.">
                <a href="{{ route('media.index') }}" class="btn btn-sm btn-light border">
                    <i class="bi bi-images"></i> Open Media Gallery
                </a>
            </x-card>
        </div>

        <div class="col-12 col-lg-4">
            <x-card title="Approval Routing">
                <p class="small text-secondary mb-3">
                    This request remains <strong>Pending</strong> and will be routed to the designated <strong>Project Manager</strong> for approval or rejection with remarks.
                </p>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary" data-loading-text="Saving Changes...">
                        <i class="bi bi-check-lg"></i> Save Changes
                    </button>
                    <a href="{{ route('requests.show', $requestItem['id']) }}" class="btn btn-light border">Cancel</a>
                </div>
            </x-card>
        </div>
    </div>
</form>
@endsection
