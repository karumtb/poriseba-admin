<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DutyHour extends Model
{
    use HasFactory, SoftDeletes;
    // Automatically include profile_preview_url in arrays/JSON responses
    // 1. Disable automatic snake_case conversion for appends
    public static $snakeAttributes = false;
    protected $fillable = [
        'name',




    ];
}
