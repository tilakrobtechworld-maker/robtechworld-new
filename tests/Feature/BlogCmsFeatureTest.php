<?php

namespace Tests\Feature;

use App\Models\Blog;
use App\Models\Category;
use App\Models\Media;
use App\Models\SlugRedirect;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BlogCmsFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Robin Singh',
            'username' => 'robinadmin',
            'email' => 'robin@robtechworld.com',
            'role' => 'admin',
            'password' => Hash::make('StrongTestPass!2026'),
        ]);
    }

    public function test_unauthenticated_users_cannot_access_admin_routes(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/blogs')->assertRedirect('/admin/login');
        $this->get('/admin/blogs/create')->assertRedirect('/admin/login');
        $this->get('/admin/categories')->assertRedirect('/admin/login');
        $this->get('/admin/media')->assertRedirect('/admin/login');
        $this->get('/admin/settings')->assertRedirect('/admin/login');
    }

    public function test_admin_can_login_with_email_or_username_and_logout(): void
    {
        $admin = $this->createAdmin();

        // Login with username
        $res = $this->post('/admin/login', [
            'login' => 'robinadmin',
            'password' => 'StrongTestPass!2026',
        ]);
        $res->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);

        // Logout
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();

        // Login with email
        $this->post('/admin/login', [
            'login' => 'robin@robtechworld.com',
            'password' => 'StrongTestPass!2026',
        ])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_blog_crud_seo_tags_xss_sanitization_and_visibility_rules(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        $cat = Category::create([
            'name' => 'SEO',
            'slug' => 'seo',
            'badge_color' => 'blue',
        ]);

        // 1. Create a Published Blog with Featured Image, Tags, and SEO fields + malicious script injection attempt
        $realJpgBytes = file_get_contents(public_path('images/blog/Fast-URL-Indexer-to-Accelerate-Rankings.jpg'));
        $img = UploadedFile::fake()->createWithContent('Rob Tech SEO Guide 2026.jpg', $realJpgBytes);

        $response = $this->actingAs($admin)->post('/admin/blogs', [
            'title' => 'Ultimate Laravel SEO Guide for 2026',
            'slug' => '',
            'excerpt' => 'How to build fast, crawlable, structured websites.',
            'content' => '<h1>Wrong H1</h1><h2>Technical SEO Pillars</h2><p>Clean content here.</p><script>alert("xss")</script><img src="images/blog/backlink-audit.png" onclick="evil()">',
            'author_name' => 'Robin Singh',
            'category_id' => $cat->id,
            'tags' => 'Technical SEO, Laravel, Core Web Vitals',
            'featured_image_file' => $img,
            'image_alt' => 'Laravel SEO Guide Cover',
            'meta_title' => 'Ultimate Laravel SEO Guide (2026) | Rob Tech World',
            'meta_description' => 'Complete technical SEO checklist and structured data guide.',
            'focus_keyword' => 'laravel seo guide',
            'robots_index' => '1',
            'og_title' => 'OG Laravel SEO Guide',
            'twitter_title' => 'TW Laravel SEO Guide',
            'publish_mode' => 'publish_now',
            'is_featured' => '1',
        ]);

        $response->assertSessionHasNoErrors();
        $blog = Blog::where('slug', 'ultimate-laravel-seo-guide-for-2026')->firstOrFail();
        $response->assertRedirect(route('admin.blogs.edit', $blog));

        // Verify XSS stripped and accidental H1 converted to H2 for proper heading hierarchy
        $this->assertStringNotContainsString('<script>', $blog->content);
        $this->assertStringNotContainsString('onclick', $blog->content);
        $this->assertStringNotContainsString('<h1', $blog->content);
        $this->assertStringContainsString('<h2>Wrong H1</h2>', $blog->content);
        $this->assertStringContainsString('loading="lazy"', $blog->content);

        // Verify SEO-friendly image filename stored in public disk & registered in Media Library
        Storage::disk('public')->assertExists($blog->featured_image);
        $this->assertStringContainsString('rob-tech-seo-guide-2026.jpg', $blog->featured_image);
        $this->assertEquals(1, Media::count());
        $this->assertEquals(3, $blog->tags()->count());

        // 2. Verify Public Listing (`/blogs.html`) and Individual Detail Page (`/blogs/{slug}`)
        $this->get('/blogs.html')
            ->assertOk()
            ->assertSee('Ultimate Laravel SEO Guide for 2026');

        $detail = $this->get('/blogs/ultimate-laravel-seo-guide-for-2026');
        $detail->assertOk()
            ->assertSee('<title>Ultimate Laravel SEO Guide (2026) | Rob Tech World</title>', false)
            ->assertSee('property="og:title" content="OG Laravel SEO Guide"', false)
            ->assertSee('name="twitter:title" content="TW Laravel SEO Guide"', false)
            ->assertSee('"@type":"BlogPosting"', false)
            ->assertSee('"@type":"BreadcrumbList"', false);

        // 3. Draft Blog must NEVER appear publicly (returns 404 on detail & hidden from listing/sitemap)
        $draft = Blog::create([
            'title' => 'Secret Draft Post',
            'slug' => 'secret-draft-post',
            'content' => '<p>Draft body</p>',
            'category_id' => $cat->id,
            'status' => 'draft',
        ]);

        $this->get('/blogs.html')->assertDontSee('Secret Draft Post');
        $this->get('/blogs/secret-draft-post')->assertNotFound();
        $this->get('/sitemap-blogs.xml')->assertOk()
            ->assertSee('/blogs/ultimate-laravel-seo-guide-for-2026')
            ->assertDontSee('/blogs/secret-draft-post');

        // Admin CAN preview draft
        $this->actingAs($admin)->get(route('admin.blogs.preview', $draft))
            ->assertOk()
            ->assertSee('ADMIN PREVIEW MODE')
            ->assertSee('Secret Draft Post');

        // 4. Scheduled Blog must NOT appear before time, and MUST appear once time arrives
        $scheduled = Blog::create([
            'title' => 'Future Scheduled Post',
            'slug' => 'future-scheduled-post',
            'content' => '<p>Future content</p>',
            'category_id' => $cat->id,
            'status' => 'scheduled',
            'published_at' => now()->addHours(3),
        ]);

        $this->get('/blogs.html')->assertDontSee('Future Scheduled Post');
        $this->get('/blogs/future-scheduled-post')->assertNotFound();

        // Move scheduled time into the past and run scheduler command
        $scheduled->update(['published_at' => now()->subMinutes(2)]);
        Artisan::call('blogs:publish-scheduled');
        $this->assertEquals('published', $scheduled->fresh()->status);
        $this->get('/blogs/future-scheduled-post')->assertOk()->assertSee('Future Scheduled Post');

        // 5. Changing published blog slug creates automatic 301 redirect
        $this->actingAs($admin)->put(route('admin.blogs.update', $blog), [
            'title' => 'Ultimate Laravel SEO Guide for 2026',
            'slug' => 'laravel-seo-guide-updated',
            'content' => $blog->content,
            'author_name' => 'Robin Singh',
            'category_id' => $cat->id,
            'publish_mode' => 'publish_now',
        ]);

        $this->assertTrue(SlugRedirect::where('old_slug', 'ultimate-laravel-seo-guide-for-2026')->exists());
        $this->get('/blogs/ultimate-laravel-seo-guide-for-2026')
            ->assertRedirect('/blogs/laravel-seo-guide-updated')
            ->assertStatus(301);

        // Legacy .html URL also 301 redirects cleanly
        $this->get('/blogs/laravel-seo-guide-updated.html')
            ->assertRedirect('/blogs/laravel-seo-guide-updated')
            ->assertStatus(301);
    }

    public function test_category_deletion_protection_and_reassignment(): void
    {
        $admin = $this->createAdmin();
        $catA = Category::create(['name' => 'SEO', 'slug' => 'seo']);
        $catB = Category::create(['name' => 'Development', 'slug' => 'development']);

        Blog::create([
            'title' => 'Dependent Published Blog',
            'slug' => 'dependent-published-blog',
            'content' => '<p>Content</p>',
            'category_id' => $catA->id,
            'status' => 'published',
            'published_at' => now(),
        ]);

        // Attempt delete without reassignment -> blocked!
        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $catA))
            ->assertSessionHasErrors('delete_category');
        $this->assertDatabaseHas('categories', ['id' => $catA->id]);

        // Delete WITH reassignment -> succeeds & reassigns blog!
        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $catA), [
                'reassign_category_id' => $catB->id,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('categories', ['id' => $catA->id]);
        $this->assertEquals($catB->id, Blog::first()->category_id);
    }
}
