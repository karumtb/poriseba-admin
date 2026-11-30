<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use App\Models\Religion;
use App\Models\Area;
use App\Models\Language;
use App\Models\Designation;
use Illuminate\Http\Request;

use App\Models\CareType;
use App\Models\DutyHour;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

class MasterController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => true,
            'data' => [
                'religions' => Religion::select('id', 'name')
                    ->orderBy('id')
                    ->get(),

                'areas' => Area::select('id', 'name')
                    ->orderBy('name')
                    ->get(),

                'languages' => Language::select('id', 'name')
                    ->orderBy('name')
                    ->get(),
                'designations' => Designation::select('id', 'name')
                    ->orderBy('name')
                    ->get(),
                'care_types' => CareType::select('id', 'name')
                    ->orderBy('name')
                    ->get(),
                'duty_hours' => DutyHour::select('id', 'name')
                    ->orderBy('name')
                    ->get(),
            ]
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'type' => 'required|string|in:care_type,duty_hour,designation',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Map type to model
        $models = [
            'care_type' => CareType::class,
            'duty_hour' => DutyHour::class,
            'designation' => Designation::class,
        ];

        $model = $models[$request->type];

        // Check duplicate name
        $exists = $model::where('name', $request->name)->exists();

        if ($exists) {
            return response()->json([
                'status' => false,
                'message' => 'This name already exists.'
            ], 409);
        }

        $record = $model::create([
            'name' => $request->name
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Master data added successfully',
            'data' => $record
        ], 201);
    }
}
