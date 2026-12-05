<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Blog;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total' => Blog::count(),
            'published' => Blog::visible()->count(),
            'draft' => Blog::draft()->count(),
            'scheduled' => Blog::scheduled()->count(),
        ];

        $recent = Blog::query()->with('category')
            ->latest('updated_at')->limit(5)->get();

        return view('admin.dashboard', compact('stats', 'recent'));
    }
}
