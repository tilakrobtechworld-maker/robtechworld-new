<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex,nofollow" />
  <title>@yield('title', 'Blog Admin') | Rob Tech World</title>
  <link rel="icon" type="image/webp" href="/images/robtech-logo.webp" />
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="/admin-assets/admin.css" />
  @stack('styles')
</head>
<body>
<div class="admin-shell">
  <aside class="admin-sidebar">
    <div class="admin-brand">
      <img src="/images/robtech-logo.webp" alt="Rob Tech World" />
      <small>Blog Admin Panel</small>
    </div>
    <nav class="admin-nav" aria-label="Admin">
      <a href="/admin/dashboard" class="{{ request()->is('admin/dashboard') ? 'active' : '' }}"><span class="nav-ico">▦</span> Dashboard</a>
      <a href="/admin/blogs" class="{{ request()->is('admin/blogs') ? 'active' : '' }}"><span class="nav-ico">☰</span> All Blogs</a>
      <a href="/admin/blogs/create" class="{{ request()->is('admin/blogs/create') ? 'active' : '' }}"><span class="nav-ico">＋</span> Add New Blog</a>
      <a href="/admin/categories" class="{{ request()->is('admin/categories*') ? 'active' : '' }}"><span class="nav-ico">❖</span> Categories</a>
      <a href="/admin/media" class="{{ request()->is('admin/media*') ? 'active' : '' }}"><span class="nav-ico">▣</span> Media Library</a>
      <a href="/admin/settings" class="{{ request()->is('admin/settings*') ? 'active' : '' }}"><span class="nav-ico">⚙</span> Settings</a>
      <a href="/blogs"><span class="nav-ico">↗</span> View Website</a>
    </nav>
    <div class="admin-sidebar-foot">
      Logged in as<br /><strong style="color:#fff;">{{ auth()->user()?->name }}</strong>
      <form method="POST" action="/admin/logout" style="margin-top:8px;">
        @csrf
        <button type="submit">Logout →</button>
      </form>
    </div>
  </aside>

  <div class="admin-main">
    <header class="admin-topbar">
      <h1>@yield('page_title', 'Dashboard')</h1>
      <span class="who">{{ auth()->user()?->email }}</span>
    </header>

    <main class="admin-content">
      @if (session('success'))
        <div class="flash flash-success">{{ session('success') }}</div>
      @endif
      @if ($errors->any())
        <div class="flash flash-error">
          <strong>Please fix the following:</strong>
          <ul style="margin:8px 0 0;padding-left:18px;">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
          </ul>
        </div>
      @endif

      @yield('content')
    </main>
  </div>
</div>

<script src="/admin-assets/admin.js"></script>
@stack('scripts')
</body>
</html>
