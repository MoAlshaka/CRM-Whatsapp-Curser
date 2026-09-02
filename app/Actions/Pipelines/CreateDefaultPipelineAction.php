<?php

namespace App\Actions\Pipelines;

use App\Models\Pipeline;
use App\Models\PipelineStage;
use App\Models\Tenant;
use App\Models\TenantSetting;

final class CreateDefaultPipelineAction
{
    public function execute(Tenant $tenant): Pipeline
    {
        $pipeline = Pipeline::query()->create([
            'tenant_id' => $tenant->id,
            'name' => __('leads.default_pipeline'),
            'is_default' => true,
            'sort_order' => 1,
        ]);

        $stages = [
            ['name' => __('leads.stage_new'), 'sort_order' => 1, 'color' => '#64748b', 'probability' => 10],
            ['name' => __('leads.stage_contacted'), 'sort_order' => 2, 'color' => '#3b82f6', 'probability' => 25],
            ['name' => __('leads.stage_qualified'), 'sort_order' => 3, 'color' => '#8b5cf6', 'probability' => 50],
            ['name' => __('leads.stage_proposal'), 'sort_order' => 4, 'color' => '#f59e0b', 'probability' => 75],
            ['name' => __('leads.stage_won'), 'sort_order' => 5, 'color' => '#10b981', 'probability' => 100, 'is_won' => true],
            ['name' => __('leads.stage_lost'), 'sort_order' => 6, 'color' => '#ef4444', 'probability' => 0, 'is_lost' => true],
        ];

        foreach ($stages as $stage) {
            PipelineStage::query()->create([
                'pipeline_id' => $pipeline->id,
                'name' => $stage['name'],
                'sort_order' => $stage['sort_order'],
                'color' => $stage['color'],
                'probability' => $stage['probability'],
                'is_won' => $stage['is_won'] ?? false,
                'is_lost' => $stage['is_lost'] ?? false,
            ]);
        }

        TenantSetting::query()
            ->where('tenant_id', $tenant->id)
            ->update(['default_pipeline_id' => $pipeline->id]);

        return $pipeline->load('stages');
    }
}
