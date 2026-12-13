<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CaregiverRequest extends Model
{
    use HasFactory, SoftDeletes;
    // Automatically include profile_preview_url in arrays/JSON responses
    // 1. Disable automatic snake_case conversion for appends
    public static $snakeAttributes = false;
    protected $fillable = [
        'name',
        'phone_number',
        // Service Requirement
        'primary_medical_condition',
        'gender',
        'age_group',
        'care_type_id',
        'duty_hours_id',
        'when_need',
        'area_id',
        'budget_range',
        'additional_detail',
        'preferred_pincode'

    ];
    public function care_type()
    {
        return $this->belongsTo(CareType::class, 'care_type_id', 'id');
    }
    public function duty_hour()
    {
        return $this->belongsTo(DutyHour::class, 'duty_hours_id', 'id');
    }
    public function area()
    {
        return $this->belongsTo(Area::class, 'area_id', 'id');
    }
}
