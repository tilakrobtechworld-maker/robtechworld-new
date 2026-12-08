<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SiteSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        try {
            $all = Cache::remember('rtw_site_settings', 3600, function () {
                return static::pluck('value', 'key')->toArray();
            });

            return array_key_exists($key, $all) ? $all[$key] : $default;
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function setValues(array $pairs): void
    {
        foreach ($pairs as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('rtw_site_settings');
    }
}
