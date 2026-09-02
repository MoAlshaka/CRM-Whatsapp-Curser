<?php

namespace App\Support;

final class TenantRoleCatalog
{
    public const OWNER = 'owner';

    public const ADMIN = 'admin';

    public const SALES_AGENT = 'sales_agent';

    public const VIEWER = 'viewer';

    /** @return array<string, array<int, string>> */
    public static function definitions(): array
    {
        return [
            self::ADMIN => [
                'contacts.view', 'contacts.create', 'contacts.update', 'contacts.delete',
                'leads.view', 'leads.create', 'leads.update', 'leads.delete', 'leads.assign',
                'conversations.view', 'conversations.reply', 'conversations.assign', 'conversations.close',
                'orders.view', 'orders.create', 'orders.update', 'orders.cancel',
                'products.view', 'products.create', 'products.update', 'products.delete',
                'reports.view', 'users.manage', 'settings.manage',
            ],
            self::SALES_AGENT => [
                'contacts.view', 'contacts.create', 'contacts.update',
                'leads.view', 'leads.create', 'leads.update', 'leads.assign',
                'conversations.view', 'conversations.reply', 'conversations.assign',
                'orders.view', 'orders.create', 'orders.update',
                'products.view', 'reports.view',
            ],
            self::VIEWER => [
                'contacts.view', 'leads.view', 'conversations.view',
                'orders.view', 'products.view', 'reports.view',
            ],
        ];
    }

    /** @return array<int, string> */
    public static function assignableRoles(): array
    {
        return [self::ADMIN, self::SALES_AGENT, self::VIEWER];
    }
}
