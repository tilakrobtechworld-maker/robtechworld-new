<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Tag extends Model
{
    protected $fillable = [
        'name',
        'slug',
    ];

    public function blogs(): BelongsToMany
    {
        return $this->belongsToMany(Blog::class, 'blog_tag');
    }

    public static function findOrCreateFromString(?string $tagsInput): array
    {
        if (! $tagsInput) {
            return [];
        }

        $names = collect(explode(',', $tagsInput))
            ->map(fn ($t) => trim($t))
            ->filter()
            ->unique(fn ($t) => mb_strtolower($t));

        $ids = [];
        foreach ($names as $name) {
            $slug = Str::slug($name);
            if (! $slug) {
                continue;
            }
            $tag = static::firstOrCreate(
                ['slug' => $slug],
                ['name' => $name]
            );
            $ids[] = $tag->id;
        }

        return $ids;
    }
}
