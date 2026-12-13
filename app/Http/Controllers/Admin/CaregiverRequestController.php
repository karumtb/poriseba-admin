<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CaregiverRequest;
use App\Models\Patient;
use App\Models\PatientServiceRequirement;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class CaregiverRequestController extends Controller
{
    /**
     * List enrolments
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        $query = CaregiverRequest::query()->with(['care_type', 'duty_hour', 'area']);
        $perPage = $request->input('per_page', 10);

        $search = trim($request->input('keyword', ''));


        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->orWhere('name', 'like', "%{$search}%");
            });
        }
        if (!empty($request->preferred_pincode)) {
            $query->where('preferred_pincode', $request->preferred_pincode);
        }
        if (!empty($request->care_type_id)) {
            $query->where('care_type_id', $request->care_type_id);
        }

        if (!empty($request->duty_hours_id)) {
            $query->where('duty_hours_id', $request->duty_hours_id);
        }

        $caregiver_requests = $query->latest()->paginate($perPage);

        return response()->json([
            'status' => true,
            'data' => $caregiver_requests,
        ]);
    }

    public function approveCaregiverRequest(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|integer|exists:caregiver_requests,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $id = $request->id;

        try {

            $result = DB::transaction(function () use ($id) {

                // Fetch caregiver request with row locking
                $caregiverRequest = CaregiverRequest::lockForUpdate()
                    ->findOrFail($id);

                // Convert requested date
                $whenNeed = trim($caregiverRequest->when_need ?? '');

                $careStartDate = null;

                if (strtolower($whenNeed) === 'immediately') {
                    $careStartDate = now()->toDateString();
                } elseif (
                    !empty($whenNeed) &&
                    strtotime($whenNeed) !== false
                ) {
                    $careStartDate = date('Y-m-d', strtotime($whenNeed));
                }

                // Create Patient
                $patient = Patient::create([
                    'patient_name' => $caregiverRequest->name,
                    'primary_diagnosis' => $caregiverRequest->primary_medical_condition,
                    'phone_number' => $caregiverRequest->phone_number,
                    'gender' => $caregiverRequest->gender,
                    'pin_code' => $caregiverRequest->pin_code,
                ]);

                $patient->patient_code = 'PT-' .
                    now()->format('Y') . '-' .
                    str_pad(
                        $patient->id,
                        6,
                        '0',
                        STR_PAD_LEFT
                    );

                $patient->save();

                // Create Patient Service Requirement
                $serviceRequirement = PatientServiceRequirement::create([
                    'patient_id' => $patient->id,

                    'care_type' => $caregiverRequest->care_type_id,
                    'duty_hours' => $caregiverRequest->duty_hours_id,

                    'care_start_date' => $careStartDate,

                    'service_location_area' => $caregiverRequest->area_id,

                    'expected_fee_range' => $caregiverRequest->budget_range,

                    'service_details' => $caregiverRequest->additional_detail,
                ]);

                // Update current service requirement
                $patient->update([
                    'current_service_requirement_id' => $serviceRequirement->id,
                ]);

                // Delete original request after successful creation
                $caregiverRequest->delete();

                return [
                    'patient_id' => $patient->id,
                    'service_requirement_id' => $serviceRequirement->id,
                ];
            });

            return response()->json([
                'status' => true,
                'message' => 'Caregiver request approved successfully.',
                'data' => $result,
            ], 200);
        } catch (\Throwable $e) {

            Log::error('Caregiver Request Approval Failed', [
                'request_id' => $id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'Unable to approve caregiver request.',
            ], 500);
        }
    }
}
