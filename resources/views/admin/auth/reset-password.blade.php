<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex, nofollow" />
  <title>Set New Password — Rob Tech World Blog CMS</title>
  <link rel="icon" type="image/png" href="/images/favicon.png" />
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600..800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0;
      min-height: 100vh;
      font-family: 'Manrope', system-ui, sans-serif;
      background: #f4f7fb;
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
      box-shadow: 0 24px 56px rgba(11, 19, 36, 0.08);
    }
    h1 { font-family: 'Bricolage Grotesque', sans-serif; font-size: 1.45rem; margin: 16px 0 18px; }
    label { display: block; font-size: 0.84rem; font-weight: 700; margin-bottom: 6px; }
    input {
      width: 100%;
      padding: 11px 14px;
      border-radius: 10px;
      border: 1px solid #cbd5e1;
      font-size: 0.94rem;
      margin-bottom: 16px;
      font-family: inherit;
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
    }
    .alert-err { padding: 11px 14px; border-radius: 10px; font-size: 0.85rem; font-weight: 600; margin-bottom: 18px; background: #fff1f2; color: #9f1239; border: 1px solid #fecdd3; }
  </style>
</head>
<body>
  <div class="auth-card">
    <img src="/images/robtech-logo.webp" alt="Rob Tech World" height="38" />
    <h1>Choose a New Password</h1>

    @if($errors->any())
      <div class="alert-err">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('admin.password.update') }}">
      @csrf
      <input type="hidden" name="token" value="{{ $token }}" />
      <label for="email">Administrator Email</label>
      <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required />

      <label for="password">New Password (min 8 characters)</label>
      <input type="password" id="password" name="password" required autofocus />

      <label for="password_confirmation">Confirm New Password</label>
      <input type="password" id="password_confirmation" name="password_confirmation" required />

      <button type="submit" class="btn-submit">Update Password &rarr;</button>
    </form>
  </div>
</body>
</html>
