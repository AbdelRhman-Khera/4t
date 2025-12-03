<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TrainingProvidersService;
use App\Models\TrainingProvidersProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class TrainingProvidersServiceController extends Controller
{
    /**
     * Display a listing of the training providers services.
     *
     * @return \Illuminate\Http\JsonResponse
     */
public function index()
{
    // Get all services with their provider and user
    $services = TrainingProvidersService::with('trainingProviderProfile.user')->get();

    // Group by training provider ID
    $grouped = $services->groupBy('training_provider_id');

    $result = $grouped->map(function ($group) {
        $provider = $group->first()->trainingProviderProfile;
        return [
            'id' => $provider->id,
            'company_name' => $provider->company_name,
            'user' => [
                'id' => $provider->user->id,
                'name' => $provider->user->name,
                'email' => $provider->user->email,
                'phone' => $provider->user->phone,
            ],
            'services' => $group->map(function ($service) {
                return [
                    'id' => $service->id,
                    'description' => $service->description,
                    'date' => $service->date,
                    'time' => $service->time,
                    'name' => $service->name,
                ];
            })->values()
        ];
    })->values();

    return response()->json([
        'status' => true,
        'message' => 'Training providers services grouped successfully.',
        'data' => $result
    ]);
}

    /**
     * Store a newly created training providers service in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
public function store(Request $request)
{
    $validator = Validator::make($request->all(), [
        'training_provider_profile_id' => ['required', 'exists:training_providers_profiles,id'],
        'course_categories' => ['nullable', 'array'],
        'course_categories.*.name' => ['required_with:course_categories', 'string'],
        'course_categories.*.price' => ['required_with:course_categories', 'numeric', 'min:0'],
        'course_items' => ['nullable', 'array'],
        'course_items.*.name' => ['required_with:course_items', 'string'],
        'course_items.*.date' => ['nullable', 'date'],
        'course_items.*.attendance' => ['nullable', 'in:online,offline'],
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => false,
            'message' => 'حدث خطأ في التحقق من البيانات.',
            'errors' => $validator->errors()
        ], 422);
    }

    // التحقق من أن المستخدم المرتبط بـ training_provider_profile حالته approved
    $providerProfile = TrainingProvidersProfile::with('user')->find($request->training_provider_profile_id);
    if (!$providerProfile || !$providerProfile->user || $providerProfile->user->status !== 'approved') {
        return response()->json([
            'status' => false,
    'message' => 'المدرب لم يدفع الاشتراك أو لم يقم بتجديده في الموعد، الرجاء تجديد الاشتراك.'
        ], 200);
    }

    $service = TrainingProvidersService::create($request->all());

    return response()->json([
        'status' => true,
        'message' => 'تم إنشاء خدمة مقدم التدريب بنجاح.',
        'data' => $service
    ], 201);
}
    /**
     * Display the specified training providers service.
     *
     * @param  \App\Models\TrainingProvidersService  $trainingProvidersService
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(TrainingProvidersService $trainingProvidersService)
    {
        $trainingProvidersService->load('trainingProviderProfile.user');
        return response()->json([
            'status' => true,
            'message' => 'Training provider service retrieved successfully.',
            'data' => $trainingProvidersService
        ]);
    }

    /**
     * Update the specified training providers service in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\TrainingProvidersService  $trainingProvidersService
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, TrainingProvidersService $trainingProvidersService)
    {
        $validator = Validator::make($request->all(), [
            'training_provider_profile_id' => ['required', 'exists:training_providers_profiles,id'],
            'course_categories' => ['nullable', 'array'],
            'course_categories.*.name' => ['required_with:course_categories', 'string'],
            'course_categories.*.price' => ['required_with:course_categories', 'numeric', 'min:0'],
            'course_items' => ['nullable', 'array'],
            'course_items.*.name' => ['required_with:course_items', 'string'],
            'course_items.*.date' => ['nullable', 'date'],
            'course_items.*.attendance' => ['nullable', 'in:online,offline'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 200);
        }

        $trainingProvidersService->update($request->all());

        return response()->json([
            'status' => true,
            'message' => 'Training provider service updated successfully.',
            'data' => $trainingProvidersService
        ]);
    }
    
public function getByProfileId($id)
{
    $services = TrainingProvidersService::with('trainingProviderProfile.user')
        ->where('training_provider_profile_id', $id)
        ->get();

    if ($services->isEmpty()) {
        return response()->json([
            'status' => false,
            'message' => 'لا توجد خدمات لهذا البروفايل.',
            'data' => []
        ], 200);
    }

    return response()->json([
        'status' => true,
        'message' => 'تم جلب خدمات البروفايل بنجاح.',
        'data' => $services
    ]);
}



    /**
     * Remove the specified training providers service from storage.
     *
     * @param  \App\Models\TrainingProvidersService  $trainingProvidersService
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(TrainingProvidersService $trainingProvidersService)
    {
        $trainingProvidersService->delete();

        return response()->json([
            'status' => true,
            'message' => 'Training provider service deleted successfully.'
        ], 200);
    }
}
