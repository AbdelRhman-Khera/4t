<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OtherService;
use Illuminate\Http\Request;
use App\Models\OtherServiceProvider;
use Illuminate\Support\Facades\Validator;

class OtherServiceController extends Controller
{
    /**
     * Display a listing of the other services.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        $services = OtherService::with('otherServiceProvider.user')->get();
        return response()->json([
            'status' => true,
            'message' => 'Other services retrieved successfully.',
            'data' => $services
        ]);
    }

    /**
     * Store a newly created other service in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
public function store(Request $request)
{
    $validator = Validator::make($request->all(), [
        'other_service_provider_id' => ['required', 'exists:other_service_providers,id'],
        'description' => ['nullable', 'string'],
        'name' => ['nullable', 'string'],
        'price' => ['required', 'numeric', 'min:0'],
        'date' => ['nullable', 'date', 'after_or_equal:today'],
        'time' => ['nullable', 'date_format:H:i'],
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => false,
            'message' => 'حدث خطأ في التحقق من البيانات.',
            'errors' => $validator->errors()
        ], 422);
    }

    // جلب مزود الخدمة
    $provider = OtherServiceProvider::with('user')->find($request->other_service_provider_id);

    // تحقق من وجوده و أن المستخدم التابع له approved
    if (!$provider || !$provider->user || $provider->user->status !== 'approved') {
        return response()->json([
            'status' => false,
     'message' => 'المدرب لم يدفع الاشتراك أو لم يقم بتجديده في الموعد، الرجاء تجديد الاشتراك.'
        ], 403);
    }

    $service = OtherService::create($request->all());

    return response()->json([
        'status' => true,
        'message' => 'تم إنشاء الخدمة بنجاح.',
        'data' => $service
    ], 201);
}

    /**
     * Display the specified other service.
     *
     * @param  \App\Models\OtherService  $otherService
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(OtherService $otherService)
    {
        $otherService->load('otherServiceProvider.user');
        return response()->json([
            'status' => true,
            'message' => 'Other service retrieved successfully.',
            'data' => $otherService
        ]);
    }

    /**
     * Update the specified other service in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\OtherService  $otherService
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, OtherService $otherService)
    {
        $validator = Validator::make($request->all(), [
            'other_service_provider_id' => ['required', 'exists:other_service_providers,id'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'date' => ['nullable', 'date', 'after_or_equal:today'],
            'time' => ['nullable', 'date_format:H:i'],
            'name' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $otherService->update($request->all());

        return response()->json([
            'status' => true,
            'message' => 'Other service updated successfully.',
            'data' => $otherService
        ]);
    }

    /**
     * Remove the specified other service from storage.
     *
     * @param  \App\Models\OtherService  $otherService
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(OtherService $otherService)
    {
        $otherService->delete();

        return response()->json([
            'status' => true,
            'message' => 'Other service deleted successfully.'
        ], 200);
    }
    

public function getServicesByProvider($providerId)
{
    $services = OtherService::where('other_service_provider_id', $providerId)
        ->with('otherServiceProvider.user')
        ->get();

    if ($services->isEmpty()) {
        return response()->json([
            'status' => false,
            'message' => 'لا توجد خدمات لهذا المزود.',
            'data' => []
        ], 404);
    }

    return response()->json([
        'status' => true,
        'message' => 'تم جلب الخدمات بنجاح.',
        'data' => $services
    ]);
}



}
