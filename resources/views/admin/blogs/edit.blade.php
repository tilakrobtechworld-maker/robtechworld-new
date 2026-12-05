@extends('layouts.admin')

@section('title', 'Edit Blog')
@section('page_title', 'Edit Blog')

@section('content')
  <p style="margin-top:0;">
    <a href="/admin/blogs">&larr; All Blogs</a>
    @if ($blog->isVisible())
      &nbsp;·&nbsp; <a href="{{ $blog->url() }}" target="_blank" rel="noopener">View live post ↗</a>
    @endif
  </p>
  @include('admin.blogs._form')
@endsection
