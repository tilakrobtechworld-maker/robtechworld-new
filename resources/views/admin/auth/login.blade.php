<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex, nofollow" />
  <title>Admin Login — Rob Tech World Blog CMS</title>
  <link rel="icon" type="image/png" href="/images/favicon.png" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600..800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0;
      min-height: 100vh;
      font-family: 'Manrope', system-ui, sans-serif;
      background:
        radial-gradient(circle at 12% 18%, rgba(30, 84, 163, 0.16) 0%, transparent 45%),
        radial-gradient(circle at 88% 82%, rgba(217, 35, 46, 0.12) 0%, transparent 45%),
        #f4f7fb;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 24px;
      color: #0b1324;
    }
    .auth-card {
      width: 100%;
      max-width: 440px;
      background: #ffffff;
      border-radius: 20px;
      border: 1px solid #e2e8f0;
      border-top: 4px solid #1e54a3;
      padding: 36px 32px;
      box-shadow: 0 24px 56px rgba(11, 19, 36, 0.09);
    }
    .auth-logo {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
    }
    .auth-logo img { height: 42px; width: auto; }
    .auth-badge {
      font-size: 0.72rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      background: #eef4fc;
      color: #1e54a3;
      padding: 5px 11px;
      border-radius: 999px;
    }
    h1 {
      font-family: 'Bricolage Grotesque', sans-serif;
      font-size: 1.55rem;
      margin: 0 0 6px;
      letter-spacing: -0.02em;
    }
    .sub {
      color: #64748b;
      font-size: 0.9rem;
      margin: 0 0 24px;
    }
    .field { margin-bottom: 18px; }
    label {
      display: block;
      font-size: 0.84rem;
      font-weight: 700;
      margin-bottom: 6px;
    }
    input[type="text"], input[type="password"], input[type="email"] {
      width: 100%;
      padding: 11px 14px;
      border-radius: 10px;
      border: 1px solid #cbd5e1;
      font-size: 0.94rem;
      font-family: inherit;
    }
    input:focus {
      outline: none;
      border-color: #1e54a3;
      box-shadow: 0 0 0 3px rgba(30, 84, 163, 0.12);
    }
    .row-between {
      display: flex;
      align-items: center;
      justify-content: space-between;
      font-size: 0.84rem;
      margin-bottom: 20px;
    }
    .row-between a {
      color: #1e54a3;
      font-weight: 700;
      text-decoration: none;
    }
    .btn-submit {
      width: 100%;
      padding: 12px 18px;
      border-radius: 11px;
      border: 0;
      background: #1e54a3;
      color: #ffffff;
      font-weight: 800;
      font-size: 0.95rem;
      cursor: pointer;
      font-family: inherit;
      box-shadow: 0 10px 24px rgba(30, 84, 163, 0.25);
      transition: background 0.18s ease;
    }
    .btn-submit:hover { background: #153c78; }
    .alert {
      padding: 11px 14px;
      border-radius: 10px;
      font-size: 0.85rem;
      font-weight: 600;
      margin-bottom: 18px;
    }
    .alert-err { background: #fff1f2; color: #9f1239; border: 1px solid #fecdd3; }
    .alert-ok { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
    .back-site {
      display: block;
      text-align: center;
      margin-top: 20px;
      font-size: 0.84rem;
      color: #64748b;
      text-decoration: none;
      font-weight: 600;
    }
    .back-site:hover { color: #1e54a3; }
  </style>
</head>
<body>
  <div class="auth-card">
    <div class="auth-logo">
      <a href="/index.html"><img src="/images/robtech-logo.webp" alt="Rob Tech World" /></a>
      <span class="auth-badge">Blog CMS</span>
    </div>
    <h1>Admin Sign In</h1>
    <p class="sub">Sign in with your administrator email or username to manage Rob Tech World blogs.</p>

    @if(session('status'))
      <div class="alert alert-ok">{{ session('status') }}</div>
    @endif

    @if($errors->any())
      <div class="alert alert-err">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('admin.login.submit') }}">
      @csrf
      <div class="field">
        <label for="login">Email or Username</label>
        <input type="text" id="login" name="login" value="{{ old('login') }}" required autofocus placeholder="robin@robtechworld.com or admin" />
      </div>
      <div class="field">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;" />
      </div>
      <div class="row-between">
        <label style="display:inline-flex;align-items:center;gap:6px;margin:0;font-weight:600;cursor:pointer;">
          <input type="checkbox" name="remember" value="1" /> Remember me
        </label>
        <a href="{{ route('admin.password.request') }}">Forgot password?</a>
      </div>
      <button type="submit" class="btn-submit">Sign In to Dashboard &rarr;</button>
    </form>

    <a href="/blogs.html" class="back-site">&larr; Return to Rob Tech World Website</a>
  </div>
</body>
</html>
