@extends('layouts.app')

@section('title', 'Permission Catalogue')

@section('content')
<x-page-header
    pretitle="Analytics & Access"
    title="Permission Catalogue"
    subtitle="Every permission that can be assigned to a role, grouped by module."
    :count="collect($permissions)->flatten()->count()"
    :breadcrumbs="[['label' => 'Roles & Permissions', 'href' => route('roles.index')], ['label' => 'Permissions']]"
/>

<div class="row g-3">
    @foreach($permissions as $module => $perms)
        <div class="col-12 col-lg-6">
            <x-card :noPadding="true">
                <div class="px-3 py-2 border-bottom">
                    <span class="fw-semibold small text-uppercase" style="letter-spacing:0.04em;">{{ $module }}</span>
                    <span class="text-muted small ms-2">{{ count($perms) }}</span>
                </div>
                <ul class="list-unstyled mb-0 px-3 py-2">
                    @foreach($perms->sortBy('name') as $permission)
                        <li class="py-1">
                            <span class="font-mono-code" style="font-size:0.8rem;">{{ $permission->name }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-card>
        </div>
    @endforeach
</div>
@endsection
