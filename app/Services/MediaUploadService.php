<?php

namespace App\Services;

use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaUploadService
{
    /**
     * Store an uploaded image in Laravel public storage with an SEO-friendly filename
     * and register it in the `media` library table.
     */
    public function uploadImage(UploadedFile $file, ?string $altText = null, ?int $userId = null, string $folder = 'blogs'): Media
    {
        $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $seoBase = Str::slug($originalName) ?: 'rob-tech-world-blog-image';
        $seoBase = Str::limit($seoBase, 80, '');

        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $ext = 'jpg';
        }

        $subDir = trim($folder, '/') . '/' . now()->format('Y/m');
        $filename = "{$seoBase}.{$ext}";
        $counter = 2;

        while (Storage::disk('public')->exists("{$subDir}/{$filename}")) {
            $filename = "{$seoBase}-{$counter}.{$ext}";
            $counter++;
        }

        $storedPath = $file->storeAs($subDir, $filename, 'public');

        $width = null;
        $height = null;
        try {
            $fullPath = Storage::disk('public')->path($storedPath);
            $dimensions = @getimagesize($fullPath);
            if (is_array($dimensions)) {
                $width = $dimensions[0] ?? null;
                $height = $dimensions[1] ?? null;
            }
        } catch (\Throwable) {
            // Ignore dimension read failure
        }

        $humanTitle = Str::headline($seoBase);

        return Media::create([
            'filename' => $filename,
            'original_name' => $file->getClientOriginalName(),
            'file_path' => $storedPath,
            'disk' => 'public',
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize() ?: 0,
            'width' => $width,
            'height' => $height,
            'alt_text' => $altText ?: $humanTitle,
            'title' => $humanTitle,
            'uploaded_by' => $userId,
        ]);
    }
}
