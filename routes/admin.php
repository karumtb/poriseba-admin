<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\MasterController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\EnrolmentController;
use App\Http\Controllers\Admin\SubscriptionPlanController;
use App\Http\Controllers\Admin\DesignationController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PatientController;
use App\Http\Controllers\Admin\CaregiverRequestController;

use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);
Route::middleware('auth:sanctum')->group(function () {

    // Admin only
    Route::middleware('admin')->group(function () {
        Route::prefix('vendor')->group(function () {
            Route::post('/save', [UserController::class, 'save']);
            Route::post('/listing', [UserController::class, 'listing']);
            Route::post('/view', [UserController::class, 'view']);
            Route::post('/remove', [UserController::class, 'delete']);
            Route::post('/search', [UserController::class, 'search']);
            Route::post('/status/toggle', [UserController::class, 'toogleStatus']);
        });
        Route::prefix('patients')->group(function () {

            // Add Patient
            Route::post('/save', [PatientController::class, 'store']);
            Route::post('/index', [PatientController::class, 'index']);
            Route::post('/view', [PatientController::class, 'view']);
            Route::post('/available-caregiver', [PatientController::class, 'available_caregiver']);
            Route::post('/hire-caregiver', [PatientController::class, 'hireCaregiver']);
            Route::post('/caregiver/assignment-history', [PatientController::class, 'assignmentHistory']);

            // Get Patient Details for Edit

            // Update Patient
        });
        Route::post('/subscription-plan/save', [SubscriptionPlanController::class, 'save']);
        Route::post('/subscription-plan/index', [SubscriptionPlanController::class, 'index']);
        Route::post('/subscription-plan/status/toggle', [SubscriptionPlanController::class, 'toogleStatus']);
        Route::post('/subscription-plan/remove', [SubscriptionPlanController::class, 'destroy']);
        Route::post('/placement-request', [EnrolmentController::class, 'placement_request']);
        Route::post('/masters', [MasterController::class, 'index']);
        Route::post('/master/store', [MasterController::class, 'store']);
        Route::post('/designation/save', [DesignationController::class, 'save']);
    });
    // Hospital Role Restricted Routes
    Route::middleware('role:admin')->group(function () {
        Route::post('/enrolment/bulk-approve', [EnrolmentController::class, 'bulkApprove']);
        Route::post('/hiring-request/approve', [EnrolmentController::class, 'bulkApproveHiring']);
        Route::post('/enrolment/release', [EnrolmentController::class, 'releaseEnrolment']);
        Route::post('/caregiver/requests', [CaregiverRequestController::class, 'index']);
        Route::post('/caregiver/requests/approve', [CaregiverRequestController::class, 'approveCaregiverRequest']);
    });

    Route::middleware('role:admin,vendor,hospital')->group(function () {
        Route::post('/enrolment/listing', [EnrolmentController::class, 'index']);
        Route::post('/designation/listing', [DesignationController::class, 'listing']);
        Route::post('/enrolment/view', [EnrolmentController::class, 'view']);
    });
    Route::middleware('role:admin,vendor')->group(function () {
        Route::post('/enrolment/save', [EnrolmentController::class, 'save']);
        Route::post('/enrolment/remove', [EnrolmentController::class, 'destroy']);
        Route::post('/enrolment/status/toggle', [EnrolmentController::class, 'toogleStatus']);
    });
    Route::middleware('role:hospital')->group(function () {
        Route::post('/enrolment/hiring', [EnrolmentController::class, 'bulkHiringRequest']);
    });

    // Authenticated users

    Route::post('/dashboard', [DashboardController::class, 'index']);

    Route::post('/update-profile', [AuthController::class, 'updateProfile']);
    Route::post('/change-password', [AuthController::class, 'changePassword']);
});
