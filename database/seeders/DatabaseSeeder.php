<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Setting;
use App\Models\User;
use App\Services\StaticBlogImporter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Categories that existed on the original blogs.html filter tabs.
        foreach ([
            ['name' => 'SEO', 'slug' => 'seo', 'sort_order' => 1],
            ['name' => 'Latest Updates', 'slug' => 'updates', 'sort_order' => 2],
            ['name' => 'Development', 'slug' => 'development', 'sort_order' => 3],
        ] as $category) {
            Category::firstOrCreate(['slug' => $category['slug']], $category);
        }

        // Editable defaults shown in Admin > Settings.
        Setting::setValue('site_name', Setting::getValue('site_name') ?? 'Rob Tech World');
        Setting::setValue('site_url', Setting::getValue('site_url') ?? rtrim((string) config('app.url'), '/'));
        Setting::setValue('default_author', Setting::getValue('default_author') ?? config('blog.default_author'));
        Setting::setValue('posts_per_page', Setting::getValue('posts_per_page') ?? (string) config('blog.posts_per_page', 9));

        // Initial admin account — only when ADMIN_* is set in .env (see .env.example).
        // Otherwise create one with: php artisan admin:create
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');
        if ($email && $password) {
            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => env('ADMIN_NAME', 'Administrator'),
                    'username' => Str::slug(Str::before($email, '@')) ?: null,
                    'password' => Hash::make($password),
                ]
            );
            $this->command?->info("Admin user ready: {$user->email}");
        } else {
            $this->command?->warn('ADMIN_EMAIL / ADMIN_PASSWORD not set — no admin created. Run: php artisan admin:create');
        }

        // Migrate the existing static blog posts (idempotent, by slug).
        $importer = new StaticBlogImporter();
        if (is_dir($importer->legacyDir())) {
            $result = $importer->import();
            $this->command?->info("Static blogs imported/updated: {$result['imported']} (skipped {$result['skipped']}).");
        }
    }
}
