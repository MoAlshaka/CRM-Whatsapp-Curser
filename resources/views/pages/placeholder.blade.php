@extends('layouts.app')

@section('content')
    <div class="crm-card">
        <h3 class="text-lg font-semibold text-text-primary">{{ $title ?? 'Coming soon' }}</h3>
        <p class="mt-2 text-text-secondary">{{ __('app.dashboard_subtitle') }}</p>
    </div>
@endsection
