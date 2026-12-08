<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex, nofollow" />
  <title>Forgot Password — Rob Tech World Blog CMS</title>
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
      border-top: 4px solid #d9232e;
      padding: 36px 32px;
      box-shadow: 0 24px 56px rgba(11, 19, 36, 0.08);
    }
    h1 { font-family: 'Bricolage Grotesque', sans-serif; font-size: 1.45rem; margin: 16px 0 8px; }
    p { color: #64748b; font-size: 0.9rem; margin: 0 0 22px; line-height: 1.55; }
    label { display: block; font-size: 0.84rem; font-weight: 700; margin-bottom: 6px; }
    input[type="email"] {
      width: 100%;
      padding: 11px 14px;
      border-radius: 10px;
      border: 1px solid #cbd5e1;
      font-size: 0.94rem;
      margin-bottom: 18px;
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
    .alert { padding: 11px 14px; border-radius: 10px; font-size: 0.85rem; font-weight: 600; margin-bottom: 18px; }
    .alert-ok { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
    .alert-err { background: #fff1f2; color: #9f1239; border: 1px solid #fecdd3; }
    .back { display: block; text-align: center; margin-top: 18px; font-size: 0.85rem; color: #1e54a3; text-decoration: none; font-weight: 700; }
  </style>
</head>
<body>
  <div class="auth-card">
    <img src="/images/robtech-logo.webp" alt="Rob Tech World" height="38" />
    <h1>Reset Admin Password</h1>
    <p>Enter your administrator email address and we will send you a secure 60-minute password reset link.</p>

    @if(session('status'))
      <div class="alert alert-ok">{{ session('status') }}</div>
    @endif
    @if($errors->any())
      <div class="alert alert-err">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('admin.password.email') }}">
      @csrf
      <label for="email">Administrator Email</label>
      <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus placeholder="robin@robtechworld.com" />
      <button type="submit" class="btn-submit">Send Password Reset Link</button>
    </form>

    <a href="{{ route('admin.login') }}" class="back">&larr; Back to Login</a>
  </div>
</body>
</html>
