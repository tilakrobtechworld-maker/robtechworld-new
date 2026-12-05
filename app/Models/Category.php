<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'sort_order'];

    public function blogs(): HasMany
    {
        return $this->hasMany(Blog::class);
    }

    /** CSS colour class used by the original blogs.html cards. */
    public function cssClass(): string
    {
        return $this->slug === 'updates' ? 'cat-red' : 'cat-blue';
    }
}
