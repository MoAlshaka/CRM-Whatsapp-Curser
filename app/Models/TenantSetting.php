<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantSetting extends Model
{
    protected $fillable = [
        'tenant_id',
        'timezone',
        'locale',
        'currency',
        'currency_decimal_places',
        'tax_enabled',
        'tax_rate',
        'tax_inclusive',
        'default_shipping_fee',
        'auto_create_contact',
        'auto_create_lead',
        'default_pipeline_id',
        'business_hours_enabled',
        'business_hours',
        'outside_hours_auto_reply',
        'messaging_window_warning_hours',
        'allow_negative_stock',
        'order_number_prefix',
        'company_display_name',
        'logo_path',
    ];

    protected function casts(): array
    {
        return [
            'tax_enabled' => 'boolean',
            'tax_rate' => 'decimal:2',
            'tax_inclusive' => 'boolean',
            'default_shipping_fee' => 'decimal:2',
            'auto_create_contact' => 'boolean',
            'auto_create_lead' => 'boolean',
            'business_hours_enabled' => 'boolean',
            'business_hours' => 'array',
            'allow_negative_stock' => 'boolean',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
