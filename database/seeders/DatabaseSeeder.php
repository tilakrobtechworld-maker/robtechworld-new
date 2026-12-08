<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the Rob Tech World Blog CMS database by migrating all existing static HTML blog articles.
     * Note: Admin accounts are created securely via `php artisan cms:create-admin` (no hardcoded passwords).
     */
    public function run(): void
    {
        Artisan::call('blogs:migrate-static');
    }
}
