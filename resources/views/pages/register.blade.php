@extends('layouts.guest')

@section('content')
    <div class="flex min-h-screen items-center justify-center p-4">
        <div class="crm-card w-full max-w-md text-center">
            <h2 class="text-lg font-semibold text-text-primary">{{ __('auth.register_free') }}</h2>
            <p class="mt-2 text-text-secondary">{{ __('auth.login_coming_soon') }}</p>
            <a href="{{ route('login') }}" class="mt-4 inline-block text-primary hover:text-primary-hover">{{ __('auth.login') }}</a>
        </div>
    </div>
@endsection
