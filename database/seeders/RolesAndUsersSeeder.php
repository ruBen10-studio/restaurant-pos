<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RolesAndUsersSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['name' => 'View Dashboard', 'slug' => 'dashboard.view', 'group' => 'dashboard'],
            ['name' => 'View Orders', 'slug' => 'orders.view', 'group' => 'orders'],
            ['name' => 'Update Orders', 'slug' => 'orders.update', 'group' => 'orders'],
            ['name' => 'Use Kitchen Display', 'slug' => 'kds.view', 'group' => 'kds'],
            ['name' => 'Manage Products', 'slug' => 'products.manage', 'group' => 'catalog'],
            ['name' => 'Manage Categories', 'slug' => 'categories.manage', 'group' => 'catalog'],
            ['name' => 'Manage Ingredients', 'slug' => 'ingredients.manage', 'group' => 'inventory'],
            ['name' => 'Manage Recipes', 'slug' => 'recipes.manage', 'group' => 'inventory'],
            ['name' => 'Manage Inventory', 'slug' => 'inventory.manage', 'group' => 'inventory'],
            ['name' => 'Manage Tables & QR', 'slug' => 'tables.manage', 'group' => 'tables'],
            ['name' => 'View Reports', 'slug' => 'reports.view', 'group' => 'reports'],
            ['name' => 'Manage Settings', 'slug' => 'settings.manage', 'group' => 'settings'],
            ['name' => 'Manage Users', 'slug' => 'users.manage', 'group' => 'users'],
        ];

        $permissionMap = [];
        foreach ($permissions as $perm) {
            $permissionMap[$perm['slug']] = Permission::firstOrCreate(['slug' => $perm['slug']], $perm)->id;
        }

        $adminRole = Role::firstOrCreate(
            ['slug' => 'admin'],
            ['name' => 'Administrator', 'description' => 'Full system access']
        );
        $adminRole->permissions()->sync(array_values($permissionMap));

        $managerRole = Role::firstOrCreate(
            ['slug' => 'manager'],
            ['name' => 'Manager', 'description' => 'Catalog, inventory, orders, and reports']
        );
        $managerRole->permissions()->sync([
            $permissionMap['dashboard.view'],
            $permissionMap['orders.view'],
            $permissionMap['orders.update'],
            $permissionMap['kds.view'],
            $permissionMap['products.manage'],
            $permissionMap['categories.manage'],
            $permissionMap['ingredients.manage'],
            $permissionMap['recipes.manage'],
            $permissionMap['inventory.manage'],
            $permissionMap['tables.manage'],
            $permissionMap['reports.view'],
        ]);

        $baristaRole = Role::firstOrCreate(
            ['slug' => 'barista'],
            ['name' => 'Barista / Kitchen', 'description' => 'Kitchen display and order preparation']
        );
        $baristaRole->permissions()->sync([
            $permissionMap['dashboard.view'],
            $permissionMap['orders.view'],
            $permissionMap['orders.update'],
            $permissionMap['kds.view'],
        ]);

        if (app()->isProduction()) {
            return;
        }

        $adminEmail = env('SEED_ADMIN_EMAIL', 'admin@roastandbean.local');
        $adminPassword = env('SEED_ADMIN_PASSWORD', 'Admin@12345!');
        $baristaEmail = env('SEED_BARISTA_EMAIL', 'barista@roastandbean.local');
        $baristaPassword = env('SEED_BARISTA_PASSWORD', 'Barista@12345!');

        User::firstOrCreate(
            ['email' => $adminEmail],
            [
                'name' => 'Shop Admin',
                'password' => Hash::make($adminPassword),
                'role_id' => $adminRole->id,
                'is_active' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => $baristaEmail],
            [
                'name' => 'Lead Barista',
                'password' => Hash::make($baristaPassword),
                'role_id' => $baristaRole->id,
                'is_active' => true,
            ]
        );
    }
}
