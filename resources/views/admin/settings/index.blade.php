@extends('layouts.admin')

@section('title', 'Settings')
@section('page_title', 'Settings')

@section('content')
  <div class="card" style="max-width:760px;">
    <h2>Website Settings</h2>
    <form method="POST" action="/admin/settings">
      @csrf
      @method('PUT')

      <div class="field">
        <label for="site_name">Site Name</label>
        <input type="text" id="site_name" name="site_name" value="{{ old('site_name', $settings['site_name']) }}" required />
      </div>
      <div class="field">
        <label for="site_url">Site URL</label>
        <input type="url" id="site_url" name="site_url" value="{{ old('site_url', $settings['site_url']) }}" placeholder="https://robtechworld.com" />
        <div class="hint">Used as the base for canonical / sitemap URLs. Keep in sync with APP_URL in .env.</div>
      </div>
      <div class="field">
        <label for="default_author">Default Author Name</label>
        <input type="text" id="default_author" name="default_author" value="{{ old('default_author', $settings['default_author']) }}" required />
        <div class="hint">Pre-filled in the Author field of new blog posts.</div>
      </div>
      <div class="field">
        <label for="posts_per_page">Blogs Per Page (listing)</label>
        <input type="number" id="posts_per_page" name="posts_per_page" min="1" max="50" value="{{ old('posts_per_page', $settings['posts_per_page']) }}" style="max-width:160px;" required />
      </div>

      <button class="btn btn-primary" type="submit">Save Settings</button>
    </form>
  </div>

  <div class="card" style="max-width:760px;">
    <h2>Server &amp; Security</h2>
    <p style="color:var(--muted);font-weight:600;line-height:1.7;margin:0;">
      Admin accounts are created on the server with <code>php artisan admin:create</code> and stored with hashed passwords.
      The <code>.env</code> file (database credentials, app key) must never be committed to Git or exposed publicly —
      the included <code>.htaccess</code> rules block web access to it and to application folders.
      See <code>DEPLOYMENT.md</code> in the repository for the full production checklist.
    </p>
  </div>
@endsection
