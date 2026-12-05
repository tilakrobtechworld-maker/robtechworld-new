<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaController extends Controller
{
    private function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.config('blog.media_max_kb', 5120)],
        ];
    }

    public function index(Request $request)
    {
        $media = Media::query()
            ->when($request->query('q'), fn ($query, $q) => $query->where(fn ($w) => $w
                ->where('file_name', 'like', "%{$q}%")
                ->orWhere('alt_text', 'like', "%{$q}%")))
            ->latest()->paginate(24)->withQueryString();

        return view('admin.media.index', compact('media'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:'.config('blog.media_max_kb', 5120)],
            'alt_text' => ['nullable', 'string', 'max:255'],
        ], [
            'files.*.mimes' => 'Only JPG, JPEG, PNG or WebP images are allowed.',
            'files.*.max' => 'Each image must be 5 MB or smaller.',
        ]);

        foreach ($request->file('files') as $file) {
            $this->storeFile($file, $request->user()->id, $request->input('alt_text'));
        }

        return back()->with('success', 'Image(s) uploaded to the media library.');
    }

    public function update(Request $request, Media $media)
    {
        $data = $request->validate(['alt_text' => ['nullable', 'string', 'max:255']]);
        $media->update($data);

        // Keep the featured-image alt in sync if this file is a post's featured image.
        Blog::query()->where('featured_image', $media->file_path)
            ->orWhere('featured_image', $media->url())
            ->orWhere('featured_image', '/'.$media->file_path)
            ->update(['featured_image_alt' => $data['alt_text']]);

        return back()->with('success', 'Alt text updated.');
    }

    public function replace(Request $request, Media $media)
    {
        $request->validate($this->rules(), [
            'file.mimes' => 'Only JPG, JPEG, PNG or WebP images are allowed.',
            'file.max' => 'The image must be 5 MB or smaller.',
        ]);

        $file = $request->file('file');
        $oldPath = $media->file_path;
        $oldDisk = $media->disk;

        $stored = $this->storeFile($file, $request->user()->id, $media->alt_text, $media);
        if ($oldDisk === 'public' && $oldPath !== $stored->file_path) {
            Storage::disk('public')->delete($oldPath);
        }

        return back()->with('success', 'Image replaced.');
    }

    public function destroy(Media $media)
    {
        $inUse = Blog::query()
            ->where('featured_image', $media->file_path)
            ->orWhere('featured_image', '/'.$media->file_path)
            ->orWhere('featured_image', $media->url())
            ->count();

        if ($inUse > 0) {
            return back()->withErrors(['media' => 'This image is the featured image of a blog post. Remove it from the post first.']);
        }

        $media->deleteFile();
        $media->delete();

        return back()->with('success', 'Image deleted.');
    }

    /** TinyMCE image upload endpoint — returns the {location} JSON it expects. */
    public function tinymceUpload(Request $request)
    {
        $request->validate($this->rules(), [
            'file.mimes' => 'Only JPG, JPEG, PNG or WebP images are allowed.',
            'file.max' => 'The image must be 5 MB or smaller.',
        ]);

        $media = $this->storeFile($request->file('file'), $request->user()->id, $request->input('alt'));

        return response()->json(['location' => $media->url()]);
    }

    private function storeFile($file, ?int $userId, ?string $altText, ?Media $existing = null): Media
    {
        $directory = 'media/'.now()->format('Y/m');
        $base = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'image';
        $name = $base.'-'.Str::random(8).'.'.strtolower($file->getClientOriginalExtension() ?: $file->extension());
        $path = $file->storeAs($directory, $name, 'public');

        $size = [$file->getSize() ?: null];
        $imageSize = @getimagesize($file->getRealPath()) ?: [null, null];

        $data = [
            'user_id' => $userId,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'disk' => 'public',
            'mime' => $file->getMimeType(),
            'size' => $size[0],
            'width' => $imageSize[0],
            'height' => $imageSize[1],
            'alt_text' => $altText,
        ];

        if ($existing) {
            $existing->update($data);

            return $existing;
        }

        return Media::create($data);
    }
}
