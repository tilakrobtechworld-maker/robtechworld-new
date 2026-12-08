<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Services\MediaUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class MediaController extends Controller
{
    public function __construct(private readonly MediaUploadService $mediaService)
    {
    }

    public function index(Request $request): View|JsonResponse
    {
        $query = Media::query();

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('filename', 'like', "%{$search}%")
                    ->orWhere('alt_text', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%");
            });
        }

        $mediaItems = $query->orderByDesc('created_at')->paginate(24)->withQueryString();

        if ($request->expectsJson() || $request->query('format') === 'json') {
            return response()->json([
                'items' => $mediaItems->map(fn (Media $m) => [
                    'id' => $m->id,
                    'filename' => $m->filename,
                    'file_path' => $m->file_path,
                    'url' => $m->url,
                    'alt_text' => $m->alt_text,
                    'title' => $m->title,
                    'dimensions' => ($m->width && $m->height) ? "{$m->width}×{$m->height}" : null,
                    'size' => $m->formatted_size,
                ]),
                'has_more' => $mediaItems->hasMorePages(),
                'next_page' => $mediaItems->currentPage() + 1,
            ]);
        }

        return view('admin.media.index', compact('mediaItems'));
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        // Support both TinyMCE's `file` field and standard `image` / `images[]` uploads
        if ($request->hasFile('file')) {
            $request->validate([
                'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
                'alt_text' => ['nullable', 'string', 'max:255'],
            ]);

            $media = $this->mediaService->uploadImage(
                $request->file('file'),
                $request->input('alt_text'),
                Auth::id(),
                'blogs/content'
            );

            return response()->json([
                'location' => $media->url,
                'id' => $media->id,
                'url' => $media->url,
                'file_path' => $media->file_path,
                'alt_text' => $media->alt_text,
                'filename' => $media->filename,
            ]);
        }

        $validated = $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'alt_text' => ['nullable', 'string', 'max:255'],
        ]);

        $media = $this->mediaService->uploadImage(
            $request->file('image'),
            $validated['alt_text'] ?? null,
            Auth::id(),
            'blogs/library'
        );

        if ($request->expectsJson()) {
            return response()->json([
                'location' => $media->url,
                'id' => $media->id,
                'url' => $media->url,
                'file_path' => $media->file_path,
                'alt_text' => $media->alt_text,
                'filename' => $media->filename,
                'size' => $media->formatted_size,
            ]);
        }

        return redirect()->route('admin.media.index')
            ->with('success', "Image \"{$media->filename}\" uploaded to Media Library.");
    }

    public function update(Request $request, Media $medium): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'alt_text' => ['nullable', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:255'],
        ]);

        $medium->update($validated);

        if ($request->expectsJson()) {
            return response()->json(['status' => 'updated', 'media' => $medium]);
        }

        return back()->with('success', "Media details updated for \"{$medium->filename}\".");
    }

    public function destroy(Media $medium): RedirectResponse
    {
        // Only delete physical file if uploaded into storage/app/public (never delete original repo images in public/images!)
        if ($medium->disk === 'public' && ! str_starts_with($medium->file_path, 'images/')) {
            Storage::disk('public')->delete($medium->file_path);
        }

        $name = $medium->filename;
        $medium->delete();

        return back()->with('success', "Media item \"{$name}\" removed from library.");
    }
}
