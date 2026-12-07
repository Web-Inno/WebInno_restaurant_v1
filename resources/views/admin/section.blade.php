@extends('admin.layouts.app')

@section('title', $sectionTitle . ' | Admin Panel')
@section('page-title', $sectionTitle)
@section('page-subtitle', $sectionDescription)

@section('content')
    <section class="rounded-xl border border-slate-200 bg-white p-6">
        <h2 class="text-lg font-semibold">{{ $sectionTitle }} management</h2>
        <p class="mt-2 text-sm text-slate-600">{{ $sectionDescription }}</p>

        <h3 class="mt-6 font-medium">Planned actions</h3>
        <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-slate-600">
            @foreach ($resourceActions as $action)
                <li>{{ $action }}</li>
            @endforeach
        </ul>

        <p class="mt-6 text-sm text-slate-500">CRUD interface placeholder. This section will connect to <code>{{ $resourcePath }}</code>.</p>
    </section>
@endsection
