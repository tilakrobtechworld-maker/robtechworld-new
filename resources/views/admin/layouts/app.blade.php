<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <meta name="robots" content="noindex, nofollow" />
  <title>@yield('title', 'Admin Dashboard') — Rob Tech World CMS</title>
  <link rel="icon" type="image/png" href="/images/favicon.png" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600..800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <style>
    :root {
      --rtw-blue: #1e54a3;
      --rtw-blue-dark: #153c78;
      --rtw-blue-soft: #eef4fc;
      --rtw-red: #d9232e;
      --rtw-red-dark: #b81b25;
      --rtw-red-soft: #fff1f2;
      --rtw-navy: #0b1324;
      --rtw-slate: #1e293b;
      --rtw-muted: #64748b;
      --rtw-bg: #f4f7fb;
      --rtw-card: #ffffff;
      --rtw-border: #e2e8f0;
      --rtw-success: #059669;
      --rtw-success-soft: #ecfdf5;
      --rtw-warning: #d97706;
      --rtw-warning-soft: #fffbeb;
      --font-display: 'Bricolage Grotesque', system-ui, sans-serif;
      --font-body: 'Manrope', system-ui, sans-serif;
    }

    *, *::before, *::after { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: var(--font-body);
      background: var(--rtw-bg);
      color: var(--rtw-slate);
      font-size: 14.5px;
      line-height: 1.55;
      -webkit-font-smoothing: antialiased;
    }
    h1, h2, h3, h4, h5 {
      font-family: var(--font-display);
      color: var(--rtw-navy);
      margin: 0;
      letter-spacing: -0.02em;
    }
    a { color: inherit; text-decoration: none; }

    /* Layout Shell */
    .cms-shell {
      display: flex;
      min-height: 100vh;
    }

    /* Sidebar */
    .cms-sidebar {
      width: 264px;
      background: var(--rtw-navy);
      color: #cbd5e1;
      display: flex;
      flex-direction: column;
      position: fixed;
      inset: 0 auto 0 0;
      z-index: 1000;
      transition: transform 0.25s ease;
    }
    .cms-brand {
      padding: 20px 22px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.08);
      display: flex;
      align-items: center;
      gap: 12px;
      background: rgba(255, 255, 255, 0.02);
    }
    .cms-brand-logo-wrap {
      background: #ffffff;
      padding: 6px 10px;
      border-radius: 10px;
      display: inline-flex;
      align-items: center;
    }
    .cms-brand-logo-wrap img {
      height: 30px;
      width: auto;
      display: block;
    }
    .cms-brand-meta span {
      display: block;
      font-size: 0.7rem;
      font-weight: 800;
      letter-spacing: 0.09em;
      text-transform: uppercase;
      color: #93c5fd;
    }
    .cms-brand-meta strong {
      font-family: var(--font-display);
      color: #ffffff;
      font-size: 0.95rem;
    }

    .cms-nav {
      padding: 18px 14px;
      flex: 1;
      display: flex;
      flex-direction: column;
      gap: 4px;
      overflow-y: auto;
    }
    .cms-nav-label {
      font-size: 0.68rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.09em;
      color: #64748b;
      padding: 10px 12px 6px;
    }
    .cms-nav-link {
      display: flex;
      align-items: center;
      gap: 11px;
      padding: 11px 14px;
      border-radius: 10px;
      font-weight: 600;
      font-size: 0.9rem;
      color: #cbd5e1;
      transition: all 0.18s ease;
      border: 1px solid transparent;
      background: transparent;
      width: 100%;
      text-align: left;
      cursor: pointer;
      font-family: inherit;
    }
    .cms-nav-link svg {
      width: 18px;
      height: 18px;
      flex-shrink: 0;
      opacity: 0.85;
    }
    .cms-nav-link:hover {
      background: rgba(255, 255, 255, 0.06);
      color: #ffffff;
    }
    .cms-nav-link.active {
      background: linear-gradient(135deg, var(--rtw-blue) 0%, #2563eb 100%);
      color: #ffffff;
      box-shadow: 0 8px 20px rgba(30, 84, 163, 0.35);
    }
    .cms-nav-link.logout-btn {
      color: #fca5a5;
    }
    .cms-nav-link.logout-btn:hover {
      background: rgba(217, 35, 46, 0.16);
      color: #ffffff;
    }

    .cms-sidebar-footer {
      padding: 16px 18px;
      border-top: 1px solid rgba(255, 255, 255, 0.08);
      font-size: 0.8rem;
      color: #94a3b8;
    }
    .cms-user-pill {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .cms-avatar {
      width: 34px;
      height: 34px;
      border-radius: 50%;
      background: var(--rtw-red);
      color: #ffffff;
      font-weight: 800;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 0.85rem;
      flex-shrink: 0;
    }

    /* Main Content Area */
    .cms-main {
      flex: 1;
      margin-left: 264px;
      min-width: 0;
      display: flex;
      flex-direction: column;
    }

    .cms-topbar {
      height: 66px;
      background: #ffffff;
      border-bottom: 1px solid var(--rtw-border);
      padding: 0 28px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      position: sticky;
      top: 0;
      z-index: 900;
    }
    .cms-topbar-left {
      display: flex;
      align-items: center;
      gap: 14px;
    }
    .cms-burger {
      display: none;
      background: #f1f5f9;
      border: 1px solid var(--rtw-border);
      border-radius: 8px;
      padding: 7px 9px;
      cursor: pointer;
    }
    .cms-page-heading {
      font-size: 1.2rem;
      font-weight: 800;
    }
    .cms-topbar-right {
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .cms-content {
      padding: 28px;
      max-width: 1440px;
      width: 100%;
      margin: 0 auto;
    }

    /* Buttons */
    .btn-cms {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 7px;
      padding: 9px 16px;
      border-radius: 10px;
      font-weight: 700;
      font-size: 0.86rem;
      border: 1px solid transparent;
      cursor: pointer;
      transition: all 0.18s ease;
      font-family: inherit;
      white-space: nowrap;
    }
    .btn-cms-primary {
      background: var(--rtw-blue);
      color: #ffffff;
      box-shadow: 0 4px 12px rgba(30, 84, 163, 0.22);
    }
    .btn-cms-primary:hover { background: var(--rtw-blue-dark); }
    .btn-cms-accent {
      background: var(--rtw-red);
      color: #ffffff;
      box-shadow: 0 4px 12px rgba(217, 35, 46, 0.22);
    }
    .btn-cms-accent:hover { background: var(--rtw-red-dark); }
    .btn-cms-outline {
      background: #ffffff;
      border-color: #cbd5e1;
      color: var(--rtw-navy);
    }
    .btn-cms-outline:hover {
      border-color: var(--rtw-blue);
      color: var(--rtw-blue);
    }
    .btn-cms-danger {
      background: var(--rtw-red-soft);
      border-color: #fecdd3;
      color: var(--rtw-red);
    }
    .btn-cms-danger:hover {
      background: var(--rtw-red);
      color: #ffffff;
    }
    .btn-cms-sm {
      padding: 6px 11px;
      font-size: 0.78rem;
      border-radius: 8px;
    }

    /* Cards & Forms */
    .cms-card {
      background: var(--rtw-card);
      border: 1px solid var(--rtw-border);
      border-radius: 16px;
      box-shadow: 0 4px 18px rgba(15, 23, 42, 0.03);
      margin-bottom: 22px;
      overflow: hidden;
    }
    .cms-card-header {
      padding: 18px 22px;
      border-bottom: 1px solid var(--rtw-border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
    }
    .cms-card-header h2, .cms-card-header h3 {
      font-size: 1.05rem;
      font-weight: 800;
    }
    .cms-card-body {
      padding: 22px;
    }

    .form-field {
      margin-bottom: 18px;
    }
    .form-field:last-child { margin-bottom: 0; }
    .form-label {
      display: flex;
      align-items: center;
      justify-content: space-between;
      font-weight: 700;
      font-size: 0.84rem;
      color: var(--rtw-navy);
      margin-bottom: 6px;
    }
    .form-hint {
      font-size: 0.78rem;
      color: var(--rtw-muted);
      margin-top: 5px;
    }
    .form-control {
      width: 100%;
      padding: 10px 13px;
      border-radius: 10px;
      border: 1px solid #cbd5e1;
      background: #ffffff;
      font-family: inherit;
      font-size: 0.9rem;
      color: var(--rtw-navy);
      transition: border-color 0.16s ease, box-shadow 0.16s ease;
    }
    .form-control:focus {
      outline: none;
      border-color: var(--rtw-blue);
      box-shadow: 0 0 0 3px rgba(30, 84, 163, 0.12);
    }
    textarea.form-control {
      resize: vertical;
      min-height: 84px;
    }

    /* Status Badges */
    .badge-status {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      padding: 4px 10px;
      border-radius: 999px;
      font-size: 0.74rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.04em;
    }
    .badge-published { background: var(--rtw-success-soft); color: var(--rtw-success); }
    .badge-draft { background: #f1f5f9; color: #475569; }
    .badge-scheduled { background: var(--rtw-warning-soft); color: var(--rtw-warning); }
    .badge-featured { background: var(--rtw-red-soft); color: var(--rtw-red); }

    /* Alerts */
    .cms-alert {
      padding: 13px 18px;
      border-radius: 12px;
      margin-bottom: 20px;
      font-weight: 600;
      font-size: 0.88rem;
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 12px;
    }
    .cms-alert-success {
      background: var(--rtw-success-soft);
      border: 1px solid #a7f3d0;
      color: #065f46;
    }
    .cms-alert-error {
      background: var(--rtw-red-soft);
      border: 1px solid #fecdd3;
      color: #9f1239;
    }

    /* Tables */
    .cms-table-wrap {
      overflow-x: auto;
    }
    .cms-table {
      width: 100%;
      border-collapse: collapse;
      text-align: left;
    }
    .cms-table th {
      padding: 13px 16px;
      font-size: 0.75rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      color: var(--rtw-muted);
      background: #f8fafc;
      border-bottom: 1px solid var(--rtw-border);
      white-space: nowrap;
    }
    .cms-table td {
      padding: 14px 16px;
      border-bottom: 1px solid #f1f5f9;
      vertical-align: middle;
    }
    .cms-table tr:hover td {
      background: #fafcff;
    }

    /* Confirmation Modal */
    .cms-modal-backdrop {
      position: fixed;
      inset: 0;
      background: rgba(11, 19, 36, 0.55);
      backdrop-filter: blur(3px);
      display: none;
      align-items: center;
      justify-content: center;
      z-index: 2000;
      padding: 20px;
    }
    .cms-modal-backdrop.open { display: flex; }
    .cms-modal {
      background: #ffffff;
      border-radius: 18px;
      max-width: 460px;
      width: 100%;
      padding: 26px;
      box-shadow: 0 24px 60px rgba(11, 19, 36, 0.25);
    }

    .sidebar-overlay {
      display: none;
      position: fixed;
      inset: 0;
      background: rgba(11, 19, 36, 0.5);
      z-index: 990;
    }

    @media (max-width: 1024px) {
      .cms-sidebar { transform: translateX(-100%); }
      .cms-sidebar.open { transform: translateX(0); }
      .sidebar-overlay.open { display: block; }
      .cms-main { margin-left: 0; }
      .cms-burger { display: inline-flex; }
      .cms-content { padding: 18px; }
    }
  </style>
  @stack('styles')
</head>
<body>
  <div class="cms-shell">
    <!-- Sidebar Navigation (Exact 7 items required) -->
    <aside class="cms-sidebar" id="cmsSidebar">
      <div class="cms-brand">
        <a href="{{ route('admin.dashboard') }}" class="cms-brand-logo-wrap">
          <img src="/images/robtech-logo.webp" alt="Rob Tech World" />
        </a>
        <div class="cms-brand-meta">
          <span>Blog CMS</span>
          <strong>Admin Panel</strong>
        </div>
      </div>

      <nav class="cms-nav" aria-label="CMS Sidebar Navigation">
        <div class="cms-nav-label">Content Management</div>

        <a href="{{ route('admin.dashboard') }}" class="cms-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
          <span>1. Dashboard</span>
        </a>

        <a href="{{ route('admin.blogs.index') }}" class="cms-nav-link {{ (request()->routeIs('admin.blogs.index') || request()->routeIs('admin.blogs.edit')) ? 'active' : '' }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
          <span>2. All Blogs</span>
        </a>

        <a href="{{ route('admin.blogs.create') }}" class="cms-nav-link {{ request()->routeIs('admin.blogs.create') ? 'active' : '' }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
          <span>3. Add New Blog</span>
        </a>

        <a href="{{ route('admin.categories.index') }}" class="cms-nav-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
          <span>4. Categories</span>
        </a>

        <a href="{{ route('admin.media.index') }}" class="cms-nav-link {{ request()->routeIs('admin.media.*') ? 'active' : '' }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
          <span>5. Media Library</span>
        </a>

        <div class="cms-nav-label" style="margin-top:10px;">System</div>

        <a href="{{ route('admin.settings.index') }}" class="cms-nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
          <span>6. Settings</span>
        </a>

        <form method="POST" action="{{ route('admin.logout') }}" style="margin-top:4px;">
          @csrf
          <button type="submit" class="cms-nav-link logout-btn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            <span>7. Logout</span>
          </button>
        </form>
      </nav>

      <div class="cms-sidebar-footer">
        <div class="cms-user-pill">
          <div class="cms-avatar">{{ strtoupper(substr(auth()->user()?->name ?? 'A', 0, 1)) }}</div>
          <div style="min-width:0;">
            <div style="color:#ffffff;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ auth()->user()?->name }}</div>
            <div style="font-size:0.74rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ auth()->user()?->email }}</div>
          </div>
        </div>
      </div>
    </aside>
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Main Panel -->
    <div class="cms-main">
      <header class="cms-topbar">
        <div class="cms-topbar-left">
          <button type="button" class="cms-burger" id="cmsBurger" aria-label="Toggle Sidebar">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
          </button>
          <h1 class="cms-page-heading">@yield('heading', 'Dashboard')</h1>
        </div>
        <div class="cms-topbar-right">
          <a href="/blogs.html" target="_blank" class="btn-cms btn-cms-outline btn-cms-sm">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
            View Live Blogs
          </a>
          <a href="{{ route('admin.blogs.create') }}" class="btn-cms btn-cms-primary btn-cms-sm">
            + Add New Blog
          </a>
        </div>
      </header>

      <div class="cms-content">
        @if(session('success'))
          <div class="cms-alert cms-alert-success">
            <span>{{ session('success') }}</span>
          </div>
        @endif

        @if(session('status'))
          <div class="cms-alert cms-alert-success">
            <span>{{ session('status') }}</span>
          </div>
        @endif

        @if($errors->any())
          <div class="cms-alert cms-alert-error">
            <div>
              <strong>Please resolve the following:</strong>
              <ul style="margin:6px 0 0;padding-left:18px;">
                @foreach($errors->all() as $err)
                  <li>{{ $err }}</li>
                @endforeach
              </ul>
            </div>
          </div>
        @endif

        @yield('content')
      </div>
    </div>
  </div>

  <!-- Reusable Delete Confirmation Dialog -->
  <div class="cms-modal-backdrop" id="confirmDeleteModal" role="dialog" aria-modal="true">
    <div class="cms-modal">
      <h3 id="confirmDeleteTitle" style="font-size:1.18rem;margin-bottom:8px;">Confirm Deletion</h3>
      <p id="confirmDeleteMessage" style="color:#475569;margin:0 0 22px;font-size:0.92rem;">
        Are you sure you want to permanently delete this item? This action cannot be undone.
      </p>
      <div style="display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" class="btn-cms btn-cms-outline" id="cancelDeleteBtn">Cancel</button>
        <button type="button" class="btn-cms btn-cms-accent" id="confirmDeleteBtn">Yes, Delete</button>
      </div>
    </div>
  </div>

  <script>
    (() => {
      const burger = document.getElementById('cmsBurger');
      const sidebar = document.getElementById('cmsSidebar');
      const overlay = document.getElementById('sidebarOverlay');
      if (burger && sidebar && overlay) {
        burger.addEventListener('click', () => {
          sidebar.classList.toggle('open');
          overlay.classList.toggle('open');
        });
        overlay.addEventListener('click', () => {
          sidebar.classList.remove('open');
          overlay.classList.remove('open');
        });
      }

      // Reusable confirmation dialog for any form with data-confirm
      const modal = document.getElementById('confirmDeleteModal');
      const msgEl = document.getElementById('confirmDeleteMessage');
      const titleEl = document.getElementById('confirmDeleteTitle');
      const cancelBtn = document.getElementById('cancelDeleteBtn');
      const confirmBtn = document.getElementById('confirmDeleteBtn');
      let pendingForm = null;

      document.addEventListener('submit', (e) => {
        const form = e.target;
        if (form.dataset && form.dataset.confirm && !form.dataset.confirmed) {
          e.preventDefault();
          pendingForm = form;
          titleEl.textContent = form.dataset.confirmTitle || 'Confirm Deletion';
          msgEl.textContent = form.dataset.confirm;
          modal.classList.add('open');
        }
      });

      if (cancelBtn) {
        cancelBtn.addEventListener('click', () => {
          modal.classList.remove('open');
          pendingForm = null;
        });
      }
      if (confirmBtn) {
        confirmBtn.addEventListener('click', () => {
          if (pendingForm) {
            pendingForm.dataset.confirmed = 'true';
            pendingForm.submit();
          }
          modal.classList.remove('open');
        });
      }
    })();
  </script>
  @stack('scripts')
</body>
</html>
