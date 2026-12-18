@extends('layouts.app')

@section('title', 'Create Site Request')

@section('content')
<x-page-header
    pretitle="Planning & Workflow"
    title="Create Site Request"
    subtitle="Submit a categorized operational request with supporting documentation for PM review."
    :breadcrumbs="[
        ['label' => 'Site Requests', 'url' => route('requests.index')],
        ['label' => 'New Request']
    ]"
/>

<form action="{{ route('requests.store') }}" method="post" data-loading-form>
    @csrf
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
                            $selSiteId = old('site_id', request('site_id'));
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
                            <option value="">Select category...</option>
                            @foreach(\App\Models\Setting::list('requests.categories') as $category)
                                <option value="{{ $category }}">{{ $category }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-8">
                        <label for="req_title" class="form-label required">Request Title</label>
                        <input id="req_title" type="text" name="title" class="form-control" maxlength="190" placeholder="e.g., Additional Concrete Pump Allocation for Slab Pour" required>
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="req_priority" class="form-label">Priority</label>
                        <select id="req_priority" name="priority" class="form-select" required>
                            @foreach(\App\Models\Setting::list('requests.priorities') as $priority)
                                <option value="{{ $priority }}" @selected($priority === 'medium')>{{ \Illuminate\Support\Str::headline($priority) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label for="req_desc" class="form-label required">Description &amp; Justification</label>
                        <textarea id="req_desc" name="description" rows="5" class="form-control" maxlength="10000" placeholder="Detail operational scope, quantities, schedule impact, and site requirements..." required></textarea>
                    </div>
                </div>
            </x-card>

            {{-- Supporting Attachments Dropzone --}}
            <x-card title="Supporting Attachments" subtitle="Supports PDF, JPG, PNG, WEBP (max 5 MB images, 10 MB PDF).">
                <div data-media-uploader @foreach(\App\Support\UploadPolicy::dataAttributes() as $attr => $val) {{ $attr }}="{{ $val }}" @endforeach>
                    <div class="alert alert-danger py-2 small d-none" data-upload-error></div>

                    <div class="od-dropzone mb-3" data-dropzone>
                        <i class="bi bi-cloud-arrow-up fs-2 text-primary d-block mb-1"></i>
                        <div class="fw-semibold">Tap to select attachments or drag &amp; drop</div>
                        <div class="text-muted small">Attach drawings, vendor quotes, or inspection photos with live previews</div>
                        <input id="req_attachments" type="file" class="d-none" data-file-input multiple accept="application/pdf,image/jpeg,image/png,image/webp">
                    </div>

                    <div class="row g-2" data-preview-grid></div>
                    <div data-payload-inputs></div>
                </div>
            </x-card>
        </div>

        <div class="col-12 col-lg-4">
            <x-card title="Approval Routing">
                <p class="small text-secondary mb-3">
                    Submitted requests are timestamped automatically and routed to the designated <strong>Project Manager</strong> for approval or rejection with remarks.
                </p>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary" data-loading-text="Submitting...">
                        <i class="bi bi-send"></i> Submit Site Request
                    </button>
                    <a href="{{ route('requests.index') }}" class="btn btn-light border">Cancel</a>
                </div>
            </x-card>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script type="module" src="{{ asset('assets/js/media-uploader.js') }}"></script>
@endpush
