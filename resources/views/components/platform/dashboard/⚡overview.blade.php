<?php

use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.platform')] class extends Component
{
    //
};
?>

<div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
    <x-ui.kpi-card :label="__('app.kpi_tenants')" value="0" />
    <x-ui.kpi-card :label="__('app.kpi_active_subscriptions')" value="0" />
    <x-ui.kpi-card :label="__('app.kpi_mrr')" value="0 EGP" />
    <x-ui.kpi-card :label="__('app.kpi_failed_jobs')" value="0" />
</div>
