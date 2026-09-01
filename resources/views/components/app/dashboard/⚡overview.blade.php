<?php

use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.app')] class extends Component
{
    //
};
?>

<div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
    <x-ui.kpi-card :label="__('app.kpi_leads')" value="0" :trend="'+0%'" />
    <x-ui.kpi-card :label="__('app.kpi_conversations')" value="0" />
    <x-ui.kpi-card :label="__('app.kpi_orders')" value="0" />
    <x-ui.kpi-card :label="__('app.kpi_revenue')" value="0 EGP" />
</div>
