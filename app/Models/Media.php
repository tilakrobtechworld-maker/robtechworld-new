<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    protected $fillable = [
        'user_id', 'file_name', 'file_path', 'disk', 'mime', 'size', 'width', 'height', 'alt_text',
    ];

    protected $casts = [
        'size' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Public URL for this file, whatever disk it lives on. */
    public function url(): string
    {
        if ($this->disk === 'site') {
            return asset('/'.ltrim($this->file_path, '/'));
        }

        return Storage::disk('public')->url($this->file_path);
    }

    public function deleteFile(): void
    {
        if ($this->disk === 'public') {
            Storage::disk('public')->delete($this->file_path);
        }
        // "site" files are the legacy public/images files shared with the static
        // site — deleting the media *record* must never delete those files.
    }

    public function humanSize(): string
    {
        if (! $this->size) {
            return '—';
        }
        $units = ['B', 'KB', 'MB'];
        $size = (float) $this->size;
        $i = 0;
        while ($size >= 1024 && $i < count($units) - 1) {
            $size /= 1024;
            $i++;
        }

        return round($size, 1).' '.$units[$i];
    }
}
