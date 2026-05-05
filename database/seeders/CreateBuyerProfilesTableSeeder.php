<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateBuyerProfilesTableSeeder extends Seeder
{
    public function run(): void
    {
        if (!Schema::connection('central')->hasTable('buyer_profiles')) {
            DB::connection('central')->statement(<<<SQL
            CREATE TABLE buyer_profiles (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT UNSIGNED NOT NULL,
                description LONGTEXT NULL,
                phone VARCHAR(20) NULL,
                address LONGTEXT NULL,
                status ENUM('active', 'inactive', 'pending') DEFAULT 'active',
                created_at TIMESTAMP NULL,
                updated_at TIMESTAMP NULL,
                CONSTRAINT buyer_profiles_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )
            SQL);

            echo "✓ buyer_profiles table created successfully!\n";
        } else {
            echo "✓ buyer_profiles table already exists.\n";
        }
    }
}
