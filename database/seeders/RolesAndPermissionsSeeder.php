<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class RolesAndPermissionsSeeder extends Seeder
{
    public const ROLE_OWNER = 'owner';

    public const PERMISSIONS = [
        'contacts.view',
        'contacts.create',
        'contacts.update',
        'contacts.delete',
        'leads.view',
        'leads.create',
        'leads.update',
        'leads.delete',
        'leads.assign',
        'conversations.view',
        'conversations.reply',
        'conversations.assign',
        'conversations.close',
        'orders.view',
        'orders.create',
        'orders.update',
        'orders.cancel',
        'products.view',
        'products.create',
        'products.update',
        'products.delete',
        'reports.view',
        'users.manage',
        'settings.manage',
        'billing.manage',
    ];

    public function run(): void
    {
        foreach (self::PERMISSIONS as $permission) {
            Permission::query()->firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }
    }
}
