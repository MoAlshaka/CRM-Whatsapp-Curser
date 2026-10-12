<?php

namespace App\Support;

final class TenantRoleCatalog
{
    public const OWNER = 'owner';

    /** @return list<string> */
    public static function systemNames(): array
    {
        return [self::OWNER];
    }

    /** @return list<string> */
    public static function retiredNames(): array
    {
        return ['admin', 'sales_agent', 'viewer'];
    }

    /** @return array<string, array<int, string>> */
    public static function permissionGroups(): array
    {
        return [
            'dashboard' => ['dashboard.view'],
            'contacts' => ['contacts.view', 'contacts.create', 'contacts.update', 'contacts.delete'],
            'leads' => ['leads.view', 'leads.create', 'leads.update', 'leads.delete', 'leads.assign'],
            'conversations' => ['conversations.view', 'conversations.reply', 'conversations.assign', 'conversations.close'],
            'orders' => ['orders.view', 'orders.create', 'orders.update', 'orders.cancel', 'orders.change_status'],
            'products' => ['products.view', 'products.create', 'products.update', 'products.delete'],
            'team' => ['team.view', 'team.create', 'users.manage'],
            'roles' => ['roles.view', 'roles.create', 'roles.update', 'roles.delete'],
            'management' => ['reports.view', 'settings.manage', 'billing.manage', 'support.view', 'support.create'],
        ];
    }

    /** @return list<string> */
    public static function starterPermissions(): array
    {
        return [
            'dashboard.view',
            'contacts.view', 'contacts.create', 'contacts.update',
            'leads.view', 'leads.create', 'leads.update',
            'conversations.view', 'conversations.reply',
            'orders.view', 'orders.create', 'orders.update',
            'products.view',
            'support.view',
        ];
    }

    public static function isReservedName(string $name): bool
    {
        return in_array(mb_strtolower(trim($name)), self::systemNames(), true);
    }
}
