<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['name' => 'Manage Organization', 'slug' => 'manage_organization', 'description' => 'Full control over organization'],
            ['name' => 'Manage Users', 'slug' => 'manage_users', 'description' => 'Add, edit, delete organization users'],
            ['name' => 'View Properties', 'slug' => 'view_properties', 'description' => 'View property listings'],
            ['name' => 'Manage Properties', 'slug' => 'manage_properties', 'description' => 'Create, edit, delete properties'],
            ['name' => 'View Services', 'slug' => 'view_services', 'description' => 'View service listings'],
            ['name' => 'Manage Services', 'slug' => 'manage_services', 'description' => 'Create, edit, delete services'],
            ['name' => 'Create Orders', 'slug' => 'create_orders', 'description' => 'Create purchase orders'],
            ['name' => 'View Orders', 'slug' => 'view_orders', 'description' => 'View order history'],
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['slug' => $perm['slug']], $perm);
        }

        $ownerRole = Role::firstOrCreate(
            ['slug' => 'owner'],
            ['name' => 'Organization Owner', 'description' => 'Full control over organization']
        );
        $ownerRole->permissions()->sync(Permission::all()->pluck('id'));

        $vendorRole = Role::firstOrCreate(
            ['slug' => 'vendor'],
            ['name' => 'Vendor', 'description' => 'Service provider']
        );
        $vendorRole->permissions()->sync(
            Permission::whereIn('slug', ['view_services', 'manage_services', 'view_orders'])->pluck('id')
        );

        $sellerRole = Role::firstOrCreate(
            ['slug' => 'seller'],
            ['name' => 'Seller', 'description' => 'Property seller']
        );
        $sellerRole->permissions()->sync(
            Permission::whereIn('slug', ['view_properties', 'manage_properties', 'view_orders'])->pluck('id')
        );

        $buyerRole = Role::firstOrCreate(
            ['slug' => 'buyer'],
            ['name' => 'Buyer', 'description' => 'Property buyer']
        );
        $buyerRole->permissions()->sync(
            Permission::whereIn('slug', ['view_properties', 'view_services', 'create_orders'])->pluck('id')
        );
    }
}
