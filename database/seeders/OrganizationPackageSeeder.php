<?php

namespace Database\Seeders;

use App\Models\OrganizationPackage;
use Illuminate\Database\Seeder;

class OrganizationPackageSeeder extends Seeder
{
    public function run(): void
    {
        OrganizationPackage::updateOrCreate(
            ['name' => 'Free Plan'],
            [
                'price' => 0,
                'max_organizations' => 1,
                'features' => 'One Organization, Standard Dashboard',
            ]
        );

        OrganizationPackage::updateOrCreate(
            ['name' => 'Basic'],
            [
                'price' => 20.00,
                'max_organizations' => 2,
                'features' => 'Up to 2 Organizations, Standard Dashboard, Basic Analytics',
            ]
        );

        OrganizationPackage::updateOrCreate(
            ['name' => 'Standard'],
            [
                'price' => 50.00,
                'max_organizations' => 5,
                'features' => 'Up to 5 Organizations, Advanced Dashboard, Priority Support',
            ]
        );

        OrganizationPackage::updateOrCreate(
            ['name' => 'Premium'],
            [
                'price' => 100.00,
                'max_organizations' => 10,
                'features' => 'Up to 10 Organizations, Custom Branding, Dedicated Manager, API Access',
            ]
        );
    }
}
