<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Canonical roles and their explicit permission assignments.
     *
     * @var array<string, list<string>>
     */
    private const CANONICAL_ROLE_PERMISSIONS = [
        'SRV Engineer' => [
            'dashboard.view',
            'kanban.view',
            'users.manage',
            'audit.view',
            'reports.view',
            'items.view',
            'items.create',
            'items.update',
            'stock-in.view',
            'stock-in.create',
            'stock-in.post',
            'stock-out.view',
            'stock-out.create',
            'stock-out.post',
            'requests.create',
            'requests.review',
            'requests.approve',
            'allocations.create',
            'damages.create',
            'damages.inspect',
            'damages.scrap',
            'adjustments.create',
            'adjustments.approve',
            'stock-opname.perform',
            'work-orders.view',
            'work-orders.create',
            'work-orders.assign',
            'work-orders.execute',
            'work-orders.manage',
            'work-orders.delete',
            'work-orders.restore',
            'replacement.request',
            'replacement.approve',
            'assets.view',
            'assets.manage',
            'incidents.view',
            'incidents.create',
            'incidents.update',
            'incidents.escalate-to-cm',
            'shift-handovers.view',
            'shift-handovers.create',
            'shift-handovers.submit',
            'shift-handovers.accept',
            'shift-handovers.view-all',
            'shift-handovers.correct',
            'shift-handovers.delete',
            'incident-reports.view',
            'incident-reports.generate',
            'shifts.view',
            'shifts.manage',
            'readiness-checks.view',
            'readiness-checks.create',
            'readiness-checks.verify',
            'pm-schedules.view',
            'pm-schedules.manage',
            'technician-tickets.view',
            'technician-tickets.create',
            'technician-tickets.close',
            'technician-tickets.execute',
            'technician-tickets.assign',
            'technician-tickets.reopen',
            'technician-tickets.delete',
            'technician-tickets.restore',
            'technician-tickets.manage',
            'inventory-ledger.view',
            'maintenance-reports.view',
            'footage-requests.view',
            'footage-requests.create',
            'footage-requests.verify',
            'footage-requests.approve',
            'footage-requests.process',
            'footage-requests.deliver',
            'footage-requests.download',
            'room-access.view',
            'room-access.create',
            'room-access.verify-host',
            'room-access.review-security',
            'room-access.approve',
            'room-access.manage-visits',
            'room-access.authorize-walkin',
            'room-access.reports',
        ],
        'Technician' => [
            'dashboard.view',
            'work-orders.view',
            'work-orders.execute',
            'pm-schedules.view',
            'technician-tickets.view',
            'technician-tickets.create',
            'technician-tickets.execute',
            'technician-tickets.close',
            'replacement.request',
            'damages.create',
            'assets.view',
            'items.view',
            'incidents.view',
            'readiness-checks.view',
            'maintenance-reports.view',
        ],
        'Operator CCTV' => [
            'dashboard.view',
            'shifts.view',
            'shift-handovers.view',
            'shift-handovers.create',
            'shift-handovers.submit',
            'shift-handovers.accept',
            'readiness-checks.view',
            'readiness-checks.create',
            'readiness-checks.verify',
            'incidents.view',
            'incidents.create',
            'incidents.update',
            'incidents.escalate-to-cm',
            'incident-reports.view',
            'incident-reports.generate',
            'technician-tickets.view',
            'technician-tickets.create',
            'assets.view',
            'work-orders.view',
            'footage-requests.view',
            'footage-requests.create',
            'footage-requests.verify',
            'footage-requests.approve',
            'footage-requests.process',
            'footage-requests.deliver',
            'footage-requests.download',
            'room-access.view',
            'room-access.create',
            'room-access.verify-host',
            'room-access.review-security',
            'room-access.approve',
            'room-access.manage-visits',
            'room-access.authorize-walkin',
            'room-access.reports',
        ],
        'Viewer/Reporter' => [
            'dashboard.view',
            'reports.view',
            'audit.view',
            'work-orders.view',
            'incidents.view',
            'incident-reports.view',
            'shifts.view',
            'readiness-checks.view',
            'pm-schedules.view',
            'technician-tickets.view',
            'maintenance-reports.view',
            'footage-requests.view',
            'room-access.view',
            'room-access.reports',
        ],
    ];

    /**
     * Backward-compatibility aliases for legacy role names.
     *
     * @var array<string, string>
     */
    private const ROLE_ALIASES = [
        'Supervisor' => 'SRV Engineer',
        'Admin' => 'SRV Engineer',
        'Administrator' => 'SRV Engineer',
        'Engineer' => 'SRV Engineer',
        'Surveillance Engineer' => 'SRV Engineer',
        'Executive Security' => 'SRV Engineer',
        'Operator' => 'Operator CCTV',
        'Warehouse' => 'SRV Engineer',
        'Inventory/Warehouse' => 'SRV Engineer',
        'Viewer / Management' => 'Viewer/Reporter',
    ];

    /**
     * Full catalog of defined permissions.
     *
     * @var list<string>
     */
    private const PERMISSIONS = [
        'dashboard.view',
        'kanban.view',
        'items.view',
        'items.create',
        'items.update',
        'stock-in.view',
        'stock-in.create',
        'stock-in.post',
        'stock-out.view',
        'stock-out.create',
        'stock-out.post',
        'requests.create',
        'requests.review',
        'requests.approve',
        'allocations.create',
        'damages.create',
        'damages.inspect',
        'damages.scrap',
        'adjustments.create',
        'adjustments.approve',
        'stock-opname.perform',
        'reports.view',
        'users.manage',
        'audit.view',
        'work-orders.view',
        'work-orders.create',
        'work-orders.assign',
        'work-orders.execute',
        'work-orders.manage',
        'work-orders.delete',
        'work-orders.restore',
        'replacement.request',
        'replacement.approve',
        'assets.view',
        'assets.manage',
        'incidents.view',
        'incidents.create',
        'incidents.update',
        'incidents.escalate-to-cm',
        'shift-handovers.view',
        'shift-handovers.create',
        'shift-handovers.submit',
        'shift-handovers.accept',
        'shift-handovers.view-all',
        'shift-handovers.correct',
        'shift-handovers.delete',
        'incident-reports.view',
        'incident-reports.generate',
        'shifts.view',
        'shifts.manage',
        'readiness-checks.view',
        'readiness-checks.create',
        'readiness-checks.verify',
        'pm-schedules.view',
        'pm-schedules.manage',
        'technician-tickets.view',
        'technician-tickets.create',
        'technician-tickets.close',
        'technician-tickets.execute',
        'technician-tickets.assign',
        'technician-tickets.reopen',
        'technician-tickets.delete',
        'technician-tickets.restore',
        'technician-tickets.manage',
        'inventory-ledger.view',
        'maintenance-reports.view',
        'footage-requests.view',
        'footage-requests.create',
        'footage-requests.verify',
        'footage-requests.approve',
        'footage-requests.process',
        'footage-requests.deliver',
        'footage-requests.download',
        'room-access.view',
        'room-access.create',
        'room-access.verify-host',
        'room-access.review-security',
        'room-access.approve',
        'room-access.manage-visits',
        'room-access.authorize-walkin',
        'room-access.reports',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        // Seed canonical roles
        foreach (self::CANONICAL_ROLE_PERMISSIONS as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($permissions);
        }

        // Seed legacy alias roles with matching permissions to preserve backward compatibility
        foreach (self::ROLE_ALIASES as $aliasName => $canonicalTarget) {
            $aliasRole = Role::findOrCreate($aliasName, 'web');
            $aliasRole->syncPermissions(self::CANONICAL_ROLE_PERMISSIONS[$canonicalTarget]);
        }
    }
}
