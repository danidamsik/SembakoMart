<?php

namespace App\Models;

use App\Support\AppSettings;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
        'description',
    ];

    protected static function booted(): void
    {
        static::saved(function (): void {
            AppSettings::flush();
        });

        static::deleted(function (): void {
            AppSettings::flush();
        });
    }
}
