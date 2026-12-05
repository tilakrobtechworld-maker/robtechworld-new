<?php

namespace Tests\Feature;

use App\Models\Blog;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'email' => 'admin@robtechworld.com',
            'username' => 'admin',
            'password' => bcrypt('secret-password'),
        ]);
        $this->category = Category::create(['name' => 'SEO', 'slug' => 'seo']);
    }

    private function makeBlog(array $overrides = []): Blog
    {
        return Blog::create(array_merge([
            'user_id' => $this->admin->id,
            'category_id' => $this->category->id,
            'title' => 'A Published Post',
            'slug' => 'a-published-post',
            'excerpt' => 'Excerpt text.',
            'content' => '<p>Body copy.</p>',
            'author_name' => 'Rob Tech World Team',
            'status' => 'published',
            'published_at' => now()->subDay(),
        ], $overrides));
    }

    public function test_guest_is_redirected_from_admin_to_login(): void
    {
        $this->get('/admin/blogs')->assertRedirect('/admin/login');
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
    }

    public function test_admin_can_login_with_email_or_username_and_logout(): void
    {
        $this->post('/admin/login', ['login' => 'admin@robtechworld.com', 'password' => 'secret-password'])
            ->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($this->admin);

        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_published_blog_appears_on_listing_and_single_page(): void
    {
        $this->makeBlog();

        $this->get('/blogs')->assertOk()->assertSee('A Published Post');
        $this->get('/blogs/a-published-post')->assertOk()
            ->assertSee('Body copy.', false)
            ->assertSee('application/ld+json', false);
        $this->get('/sitemap.xml')->assertOk()->assertSee('/blogs/a-published-post', false);
    }

    public function test_draft_and_future_scheduled_blogs_are_never_public(): void
    {
        $this->makeBlog(['title' => 'Draft Post', 'slug' => 'draft-post', 'status' => 'draft', 'published_at' => null]);
        $this->makeBlog(['title' => 'Future Post', 'slug' => 'future-post', 'status' => 'scheduled', 'published_at' => now()->addWeek()]);

        $this->get('/blogs/draft-post')->assertNotFound();
        $this->get('/blogs/future-post')->assertNotFound();
        $this->get('/blogs')->assertDontSee('Draft Post')->assertDontSee('Future Post');
    }

    public function test_legacy_urls_redirect_to_pretty_urls(): void
    {
        $this->makeBlog();

        $this->get('/blogs.html')->assertRedirect('/blogs');
        $this->get('/blogs/a-published-post.html')->assertRedirect('/blogs/a-published-post');
    }

    public function test_admin_can_create_and_publish_a_blog_with_tags_and_seo(): void
    {
        $this->actingAs($this->admin);

        $this->post('/admin/blogs', [
            'title' => 'Created Via Admin',
            'slug' => '',
            'excerpt' => 'Short.',
            'content' => '<p>Created body.</p><script>alert(1)</script>',
            'author_name' => 'Rob Tech World Team',
            'category_id' => $this->category->id,
            'tags' => 'testing, dynamic',
            'action' => 'publish',
            'robots' => 'index,follow',
            'meta_title' => 'Created Via Admin | Rob Tech World',
            'meta_description' => 'Meta description here.',
        ])->assertRedirect();

        $blog = Blog::where('slug', 'created-via-admin')->firstOrFail();
        $this->assertTrue($blog->isVisible());
        $this->assertSame(['dynamic', 'testing'], $blog->tags->pluck('slug')->sort()->values()->all());
        $this->assertStringNotContainsString('<script', $blog->content);
        $this->assertStringContainsString('<p>Created body.</p>', $blog->content);

        $this->get('/blogs/created-via-admin')->assertOk()->assertSee('Created body.', false);
    }

    public function test_changing_a_published_slug_redirects_the_old_url(): void
    {
        $blog = $this->makeBlog();
        $this->actingAs($this->admin);

        $this->put('/admin/blogs/'.$blog->id, [
            'title' => 'A Published Post',
            'slug' => 'renamed-post',
            'content' => '<p>Body copy.</p>',
            'author_name' => 'Rob Tech World Team',
            'category_id' => $this->category->id,
            'action' => 'publish',
            'robots' => 'index,follow',
        ])->assertRedirect();

        $this->get('/blogs/a-published-post')->assertRedirect('/blogs/renamed-post');
        $this->get('/blogs/renamed-post')->assertOk();
    }

    public function test_admin_can_schedule_a_blog(): void
    {
        $this->actingAs($this->admin);

        $this->post('/admin/blogs', [
            'title' => 'Scheduled Post',
            'slug' => 'scheduled-post',
            'content' => '<p>Later.</p>',
            'author_name' => 'Rob Tech World Team',
            'category_id' => $this->category->id,
            'tags' => '',
            'action' => 'schedule',
            'scheduled_at' => now()->addDays(3)->format('Y-m-d\TH:i'),
            'robots' => 'index,follow',
        ])->assertRedirect();

        $blog = Blog::where('slug', 'scheduled-post')->firstOrFail();
        $this->assertSame('scheduled', $blog->status);
        $this->get('/blogs/scheduled-post')->assertNotFound();
    }

    public function test_category_filter_on_the_listing_page(): void
    {
        $other = Category::create(['name' => 'Development', 'slug' => 'development']);
        $this->makeBlog();
        $this->makeBlog(['title' => 'Dev Post', 'slug' => 'dev-post', 'category_id' => $other->id]);

        $this->get('/blogs?category=development')->assertOk()
            ->assertSee('Dev Post')->assertDontSee('A Published Post');
    }

    public function test_html_sanitizer_preserves_markup_and_youtube_embeds(): void
    {
        $clean = \App\Support\HtmlSanitizer::clean(
            '<h2>Heading</h2><p>Some <strong>bold</strong> text.</p>'
            .'<script>alert(1)</script>'
            .'<p onclick="evil()">Para</p>'
            .'<a href="javascript:evil()">bad link</a>'
            .'<iframe src="https://www.youtube.com/embed/abc123" width="560" height="315" allowfullscreen></iframe>'
            .'<iframe src="https://evil.example/track"></iframe>'
        );

        $this->assertStringContainsString('<h2>Heading</h2>', $clean);
        $this->assertStringContainsString('<strong>bold</strong>', $clean);
        $this->assertStringContainsString('https://www.youtube.com/embed/abc123', $clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('evil.example', $clean);
    }

    public function test_dashboard_shows_counts(): void
    {
        $this->makeBlog();
        $this->makeBlog(['title' => 'Draft Post', 'slug' => 'draft-post', 'status' => 'draft', 'published_at' => null]);

        $this->actingAs($this->admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Total Blogs')
            ->assertSee('Published')
            ->assertSee('Drafts');
    }
}
