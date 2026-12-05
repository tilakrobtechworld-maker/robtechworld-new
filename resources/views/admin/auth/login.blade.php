<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex,nofollow" />
  <title>Admin Login | Rob Tech World</title>
  <link rel="icon" type="image/webp" href="/images/robtech-logo.webp" />
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="/admin-assets/admin.css" />
</head>
<body>
  <div class="login-wrap">
    <div class="login-card">
      <img class="logo" src="/images/robtech-logo.webp" alt="Rob Tech World" />
      <h1>Blog Admin Login</h1>
      <p class="sub">Sign in to manage website blogs</p>

      @if (session('success'))
        <div class="flash flash-success">{{ session('success') }}</div>
      @endif
      @if ($errors->any())
        <div class="flash flash-error">{{ $errors->first() }}</div>
      @endif

      <form method="POST" action="/admin/login">
        @csrf
        <div class="field">
          <label for="login">Email or Username</label>
          <input type="text" id="login" name="login" value="{{ old('login') }}" required autofocus autocomplete="username" placeholder="admin@robtechworld.com" />
        </div>
        <div class="field">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" required autocomplete="current-password" />
        </div>
        <label class="checkline">
          <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }} /> Remember me
        </label>
        <button type="submit" class="btn btn-red" style="width:100%;justify-content:center;padding:13px;">Log In →</button>
      </form>
      <p style="text-align:center;margin:18px 0 0;"><a href="/index.html" style="font-weight:700;font-size:.88rem;">← Back to website</a></p>
    </div>
  </div>
</body>
</html>
