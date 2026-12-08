@extends('admin.layouts.app')

@section('title', 'CMS Settings')
@section('heading', 'Settings & Security')

@push('styles')
<style>
  .settings-grid {
    display: grid;
    grid-template-columns: 1.2fr 1fr;
    gap: 24px;
    align-items: start;
  }
  @media (max-width: 1024px) {
    .settings-grid { grid-template-columns: 1fr; }
  }
</style>
@endpush

@section('content')
  <div class="settings-grid">
    <!-- Left: Blog Listing & Global SEO Settings -->
    <div class="cms-card">
      <div class="cms-card-header">
        <h2>Blog Listing &amp; Global SEO Defaults</h2>
      </div>
      <div class="cms-card-body">
        <form method="POST" action="{{ route('admin.settings.site') }}">
          @csrf
          @method('PUT')

          <div class="form-field">
            <label class="form-label" for="siteCanonical">Primary Production Domain</label>
            <input type="url" id="siteCanonical" name="site_canonical_domain" value="{{ old('site_canonical_domain', $settings['site_canonical_domain']) }}" class="form-control" required />
            <div class="form-hint">Example: <code>https://robtechworld.com</code></div>
          </div>

          <div class="form-field">
            <label class="form-label" for="blogHeroHeading">Blogs Page H1 Hero Heading</label>
            <input type="text" id="blogHeroHeading" name="blog_hero_heading" value="{{ old('blog_hero_heading', $settings['blog_hero_heading']) }}" class="form-control" required />
          </div>

          <div class="form-field">
            <label class="form-label" for="blogPageTitle">Blogs Listing Meta Title (<code>/blogs.html</code>)</label>
            <input type="text" id="blogPageTitle" name="blog_page_title" value="{{ old('blog_page_title', $settings['blog_page_title']) }}" class="form-control" required />
          </div>

          <div class="form-field">
            <label class="form-label" for="blogPageDesc">Blogs Listing Meta Description</label>
            <textarea id="blogPageDesc" name="blog_page_meta_description" rows="3" class="form-control" required>{{ old('blog_page_meta_description', $settings['blog_page_meta_description']) }}</textarea>
          </div>

          <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
            <div class="form-field">
              <label class="form-label" for="blogsPerPage">Blogs Per Page</label>
              <input type="number" id="blogsPerPage" name="blogs_per_page" min="3" max="60" value="{{ old('blogs_per_page', $settings['blogs_per_page']) }}" class="form-control" required />
            </div>

            <div class="form-field">
              <label class="form-label" for="defaultAuthor">Default Author Name</label>
              <input type="text" id="defaultAuthor" name="default_author_name" value="{{ old('default_author_name', $settings['default_author_name']) }}" class="form-control" required />
            </div>
          </div>

          <div class="form-field">
            <label style="display:flex;align-items:center;gap:8px;font-weight:700;cursor:pointer;">
              <input type="checkbox" name="default_robots_index" value="1" {{ $settings['default_robots_index'] === '1' ? 'checked' : '' }} />
              Allow search engine indexing by default on new blogs
            </label>
          </div>

          <button type="submit" class="btn-cms btn-cms-primary">Save Blog &amp; SEO Settings</button>
        </form>
      </div>
    </div>

    <!-- Right: Admin Account & Password Security -->
    <div>
      <div class="cms-card">
        <div class="cms-card-header">
          <h2>Administrator Profile</h2>
        </div>
        <div class="cms-card-body">
          <form method="POST" action="{{ route('admin.settings.profile') }}">
            @csrf
            @method('PUT')

            <div class="form-field">
              <label class="form-label" for="admName">Full Name</label>
              <input type="text" id="admName" name="name" value="{{ old('name', $user->name) }}" class="form-control" required />
            </div>

            <div class="form-field">
              <label class="form-label" for="admUsername">Username</label>
              <input type="text" id="admUsername" name="username" value="{{ old('username', $user->username) }}" class="form-control" required />
            </div>

            <div class="form-field">
              <label class="form-label" for="admEmail">Email Address</label>
              <input type="email" id="admEmail" name="email" value="{{ old('email', $user->email) }}" class="form-control" required />
            </div>

            <button type="submit" class="btn-cms btn-cms-primary">Update Profile</button>
          </form>
        </div>
      </div>

      <div class="cms-card">
        <div class="cms-card-header">
          <h2>Change Admin Password</h2>
        </div>
        <div class="cms-card-body">
          <form method="POST" action="{{ route('admin.settings.password') }}">
            @csrf
            @method('PUT')

            <div class="form-field">
              <label class="form-label" for="curPass">Current Password</label>
              <input type="password" id="curPass" name="current_password" class="form-control" required />
            </div>

            <div class="form-field">
              <label class="form-label" for="newPass">New Password (min 8 chars)</label>
              <input type="password" id="newPass" name="password" class="form-control" required />
            </div>

            <div class="form-field">
              <label class="form-label" for="confPass">Confirm New Password</label>
              <input type="password" id="confPass" name="password_confirmation" class="form-control" required />
            </div>

            <button type="submit" class="btn-cms btn-cms-accent">Update Password</button>
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection
