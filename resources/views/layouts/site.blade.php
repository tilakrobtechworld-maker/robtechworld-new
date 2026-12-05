<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>@yield('title', 'Rob Tech World')</title>
  <meta name="description" content="@yield('meta_description', 'Rob Tech World is a leading web designing, web development, and digital marketing company in India serving startups and enterprises across India, USA, Canada, UK, Australia, and UAE.')" />
  @yield('head')
  <link rel="icon" type="image/webp" href="/images/robtech-logo.webp" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="/styles.css" />
  @stack('styles')
</head>
<body>
  @include('layouts.partials.site-header')

  @yield('content')

  @include('layouts.partials.site-contact')
  @include('layouts.partials.site-footer')

  <script src="/script.js"></script>
  @stack('scripts')
</body>
</html>
