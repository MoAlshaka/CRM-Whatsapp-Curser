<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.platform')] class extends Component
{
    use WithPagination;

    public function retry(string $uuid): void
    {
        Artisan::call('queue:retry', ['id' => [$uuid]]);
        $this->dispatch('notify', type: 'success', message: __('platform.job_retried'));
    }

    public function retryAll(): void
    {
        Artisan::call('queue:retry', ['id' => ['all']]);
        $this->dispatch('notify', type: 'success', message: __('platform.jobs_retried'));
    }

    public function forget(string $uuid): void
    {
        Artisan::call('queue:forget', ['id' => $uuid]);
        $this->dispatch('notify', type: 'success', message: __('platform.job_forgotten'));
    }

    public function with(): array
    {
        $jobs = DB::table('failed_jobs')
            ->orderByDesc('failed_at')
            ->paginate(20);

        return compact('jobs');
    }
};
?>

<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-text-primary">{{ __('platform.failed_jobs') }}</h2>
            <p class="text-sm text-text-secondary">{{ __('platform.failed_jobs_subtitle') }}</p>
        </div>
        @if ($jobs->total() > 0)
            <button type="button" wire:click="retryAll" class="crm-btn-secondary">{{ __('platform.retry_all') }}</button>
        @endif
    </div>

    <div class="crm-card overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-slate-700/50 text-text-secondary">
                    <th class="px-4 py-3 text-start">{{ __('platform.uuid') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('platform.queue') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('platform.exception') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('platform.failed_at') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('platform.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($jobs as $job)
                    <tr class="border-b border-slate-700/30" wire:key="job-{{ $job->uuid }}">
                        <td class="px-4 py-3 font-mono text-xs text-text-primary">{{ \Illuminate\Support\Str::limit($job->uuid, 16) }}</td>
                        <td class="px-4 py-3 text-text-secondary">{{ $job->queue }}</td>
                        <td class="px-4 py-3 max-w-md truncate text-text-muted" title="{{ $job->exception }}">{{ \Illuminate\Support\Str::limit($job->exception, 80) }}</td>
                        <td class="px-4 py-3 text-text-muted">{{ $job->failed_at }}</td>
                        <td class="px-4 py-3">
                            <div class="flex gap-2">
                                <button type="button" wire:click="retry('{{ $job->uuid }}')" class="inline-flex rounded-md p-1.5 text-primary hover:text-primary-hover" title="{{ __('platform.retry') }}" aria-label="{{ __('platform.retry') }}">
                                    <x-ui.action-icon name="retry" />
                                </button>
                                <button type="button" wire:click="forget('{{ $job->uuid }}')" class="inline-flex rounded-md p-1.5 text-red-400 hover:text-red-300" title="{{ __('platform.forget') }}" aria-label="{{ __('platform.forget') }}">
                                    <x-ui.action-icon name="delete" />
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-text-secondary">{{ __('platform.no_failed_jobs') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $jobs->links() }}</div>
</div>
