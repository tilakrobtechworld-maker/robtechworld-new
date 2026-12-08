<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\Category;
use App\Models\Media;
use App\Models\Tag;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        // Promote any due scheduled blogs seamlessly
        Artisan::call('blogs:publish-scheduled');

        $totalPublished = Blog::publiclyVisible()->count();
        $totalDrafts = Blog::where('status', 'draft')->count();
        $totalScheduled = Blog::where('status', 'scheduled')->where('published_at', '>', now())->count();
        $totalCategories = Category::count();
        $totalMedia = Media::count();
        $totalTags = Tag::count();
        $totalViews = (int) Blog::sum('views_count');

        $recentPublished = Blog::with(['category', 'author'])
            ->publiclyVisible()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(7)
            ->get();

        $upcomingScheduled = Blog::with(['category'])
            ->where('status', 'scheduled')
            ->where('published_at', '>', now())
            ->orderBy('published_at')
            ->limit(5)
            ->get();

        $recentDrafts = Blog::with(['category'])
            ->where('status', 'draft')
            ->orderByDesc('updated_at')
            ->limit(5)
            ->get();

        $categoriesBreakdown = Category::withCount([
            'blogs as published_count' => fn ($q) => $q->publiclyVisible(),
            'blogs as total_count',
        ])->orderByDesc('published_count')->get();

        return view('admin.dashboard', compact(
            'totalPublished',
            'totalDrafts',
            'totalScheduled',
            'totalCategories',
            'totalMedia',
            'totalTags',
            'totalViews',
            'recentPublished',
            'upcomingScheduled',
            'recentDrafts',
            'categoriesBreakdown'
        ));
    }
}
