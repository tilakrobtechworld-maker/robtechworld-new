<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        $settings = [
            'site_name' => Setting::getValue('site_name', 'Rob Tech World'),
            'site_url' => Setting::getValue('site_url', rtrim((string) config('app.url'), '/')),
            'default_author' => Setting::getValue('default_author', config('blog.default_author')),
            'posts_per_page' => Setting::postsPerPage(),
        ];

        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:255'],
            'site_url' => ['nullable', 'url', 'max:255'],
            'default_author' => ['required', 'string', 'max:255'],
            'posts_per_page' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        foreach ($data as $key => $value) {
            Setting::setValue($key, $value !== null ? (string) $value : null);
        }

        return redirect('/admin/settings')->with('success', 'Settings saved.');
    }
}
