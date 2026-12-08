<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        $settings = [
            'blog_page_title' => SiteSetting::getValue('blog_page_title', 'Blogs & Insights | Rob Tech World — SEO, Web Design & Digital Growth'),
            'blog_page_meta_description' => SiteSetting::getValue('blog_page_meta_description', 'Read digital strategy articles, technical SEO guides, Google algorithm updates, and conversion UX insights from Rob Tech World.'),
            'blog_hero_heading' => SiteSetting::getValue('blog_hero_heading', 'Digital Growth Insights & Playbooks'),
            'blogs_per_page' => SiteSetting::getValue('blogs_per_page', '12'),
            'default_author_name' => SiteSetting::getValue('default_author_name', 'Rob Tech World Team'),
            'site_canonical_domain' => SiteSetting::getValue('site_canonical_domain', config('app.url', 'https://robtechworld.com')),
            'default_robots_index' => SiteSetting::getValue('default_robots_index', '1'),
        ];

        return view('admin.settings.index', [
            'settings' => $settings,
            'user' => Auth::user(),
        ]);
    }

    public function updateSite(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'blog_page_title' => ['required', 'string', 'max:255'],
            'blog_page_meta_description' => ['required', 'string', 'max:500'],
            'blog_hero_heading' => ['required', 'string', 'max:200'],
            'blogs_per_page' => ['required', 'integer', 'min:3', 'max:60'],
            'default_author_name' => ['required', 'string', 'max:150'],
            'site_canonical_domain' => ['required', 'url', 'max:255'],
            'default_robots_index' => ['nullable', 'boolean'],
        ]);

        $validated['site_canonical_domain'] = rtrim($validated['site_canonical_domain'], '/');
        $validated['default_robots_index'] = $request->boolean('default_robots_index') ? '1' : '0';

        SiteSetting::setValues($validated);

        return back()->with('success', 'Blog & SEO settings saved successfully.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => [
                'required',
                'string',
                'max:60',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'email' => [
                'required',
                'email',
                'max:180',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ]);

        $user->update($validated);

        return back()->with('success', 'Admin profile updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Admin password updated securely.');
    }
}
