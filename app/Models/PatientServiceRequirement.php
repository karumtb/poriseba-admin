<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PatientServiceRequirement extends Model
{
    protected $table = 'patient_service_requirements';

    protected $fillable = [
        'patient_id',

        // Service Requirement
        'care_type',
        'care_start_date',
        'duration',
        'duration_unit',
        'duty_hours',
        'service_category',
        'service_location',
        'service_location_area',
        'service_city',
        'caregiver_gender',

        // Service Details
        'service_details',
        'expected_fee_range',
        'additional_facilities',
        'preferred_language',
        'preferred_religion',
        'status',
    ];

    protected $casts = [
        'care_start_date' => 'date',
        'additional_facilities' => 'array',
        'duration' => 'integer',
    ];

    /**
     * Requirement belongs to a patient.
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function preferred_religion(): BelongsTo
    {
        return $this->belongsTo(
            Religion::class,
            'preferred_religion',
            'id'
        );
    }
    public function preferred_area(): BelongsTo
    {
        return $this->belongsTo(
            Area::class,
            'service_location_area',
            'id'
        );
    }
    public function preferred_language(): BelongsTo
    {
        return $this->belongsTo(
            Language::class,
            'preferred_language',
            'id'
        );
    }
    public function service_category(): BelongsTo
    {
        return $this->belongsTo(
            Designation::class,
            'service_category',
            'id'
        );
    }

    /**
     * Requirement can have multiple caregiver assignments.
     */
    public function caregiverAssignments(): HasMany
    {
        return $this->hasMany(
            PatientCaregiver::class,
            'service_requirement_id'
        );
    }
    public function careTypeMaster(): BelongsTo
    {
        return $this->belongsTo(
            CareType::class,
            'care_type',
            'id'
        );
    }

    public function dutyHoursMaster(): BelongsTo
    {
        return $this->belongsTo(
            DutyHour::class,
            'duty_hours',
            'id'
        );
    }

    public function serviceCategoryMaster(): BelongsTo
    {
        return $this->belongsTo(
            Designation::class,
            'service_category',
            'id'
        );
    }
}
