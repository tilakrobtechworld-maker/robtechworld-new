<?php

return [
    // Blog listing page size when the Settings value is not set.
    'posts_per_page' => (int) env('BLOG_POSTS_PER_PAGE', 9),

    // Media uploads: max size in kilobytes (5 MB) and allowed extensions.
    'media_max_kb' => 5120,
    'media_extensions' => ['jpg', 'jpeg', 'png', 'webp'],

    // Shown on blog cards / single pages when a post has no featured image.
    'fallback_image' => '/images/blog/Rob-tech-world-blog.png',

    'default_author' => env('BLOG_DEFAULT_AUTHOR', 'Rob Tech World Team'),
];
