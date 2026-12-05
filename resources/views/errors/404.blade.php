@extends('layouts.site')

@section('title', 'Page Not Found | Rob Tech World')

@section('content')
<main>
  <section class="page-hero blogs-hero">
    <div class="container">
      <div class="blogs-hero-inner" data-reveal="up">
        <span class="section-eyebrow">404 Error</span>
        <h1 class="page-hero-title">This page could not be found</h1>
        <p class="lead-text blogs-hero-lead">The page you are looking for may have moved or no longer exists.</p>
        <a href="/index.html" class="btn btn-primary">Go to Homepage &rarr;</a>
        <a href="/blogs" class="btn btn-outline">View Blogs</a>
      </div>
    </div>
  </section>
</main>
@endsection
