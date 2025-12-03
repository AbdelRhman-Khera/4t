<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TrainingProvidersService;
use App\Models\TrainingProvidersProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;

class TrainingProvidersServiceController extends Controller
{
    /**
     * Display a listing of the training providers services.
     *
     * @return ->Illuminate->Http->JsonResponse
     */
    public function index()
    {
        // مفتاح الكاش للقائمة المجمعة
        $cacheKey = 'training_providers_services_grouped_all';

        $result = Cache::remember($cacheKey, now()->addHours(1), function () {
            // جلب جميع الخدمات مع مقدمي الخدمات والمستخدمين المرتبطين
            $services = TrainingProvidersService::with('trainingProviderProfile.user')->get();

            // تجميع الخدمات حسب معرف مقدم التدريب
            $grouped = $services->groupBy('training_provider_id');

            // تهيئة البيانات بالشكل المطلوب
            return $grouped->map(function ($group) {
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
        });

        return response()->json([
            'status' => true,
            'message' => 'Training providers services grouped successfully.',
            'data' => $result
        ]);
    }

    /**
     * Store a newly created training providers service in storage.
     *
     * @param  ->Illuminate->Http->Request  $request
     * @return ->Illuminate->Http->JsonResponse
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

        // مسح الكاش العام بعد إضافة خدمة جديدة
        Cache::forget('training_providers_services_grouped_all');
        // مسح الكاش الخاص بخدمات هذا البروفايل
        Cache::forget("training_provider_profile_services_{$request->training_provider_profile_id}");


        return response()->json([
            'status' => true,
            'message' => 'تم إنشاء خدمة مقدم التدريب بنجاح.',
            'data' => $service
        ], 201);
    }

    /**
     * Display the specified training providers service.
     *
     * @param  ->App->Models->TrainingProvidersService  $trainingProvidersService
     * @return ->Illuminate->Http->JsonResponse
     */
    public function show(TrainingProvidersService $trainingProvidersService)
    {
        $cacheKey = "training_provider_service_{$trainingProvidersService->id}";

        // جلب الخدمة مع العلاقات من الكاش أو قاعدة البيانات
        $serviceData = Cache::remember($cacheKey, now()->addHours(1), function () use ($trainingProvidersService) {
            return $trainingProvidersService->load('trainingProviderProfile.user');
        });

        return response()->json([
            'status' => true,
            'message' => 'Training provider service retrieved successfully.',
            'data' => $serviceData
        ]);
    }

    /**
     * Update the specified training providers service in storage.
     *
     * @param  ->Illuminate->Http->Request  $request
     * @param  ->App->Models->TrainingProvidersService  $trainingProvidersService
     * @return ->Illuminate->Http->JsonResponse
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
            // أضف الحقول التي يمكن تحديثها هنا إذا لم تكن موجودة في القواعد
            'description' => ['nullable', 'string'], // مثال
            'name' => ['nullable', 'string'], // مثال
            'date' => ['nullable', 'date'], // مثال
            'time' => ['nullable', 'date_format:H:i'], // مثال
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422); // يجب أن يكون 422 لخطأ التحقق
        }

        $oldProfileId = $trainingProvidersService->training_provider_profile_id; // حفظ الـ ID القديم للبروفايل

        $trainingProvidersService->update($request->all());

        // مسح الكاش بعد تحديث الخدمة
        Cache::forget('training_providers_services_grouped_all'); // الكاش العام المجمع
        Cache::forget("training_provider_service_{$trainingProvidersService->id}"); // الكاش الخاص بالخدمة

        // إذا تغير معرف البروفايل، امسح الكاش للبروفايل القديم والجديد
        if ($request->filled('training_provider_profile_id') && $request->training_provider_profile_id != $oldProfileId) {
            Cache::forget("training_provider_profile_services_{$oldProfileId}");
            Cache::forget("training_provider_profile_services_{$request->training_provider_profile_id}");
        } elseif ($oldProfileId) { // إذا لم يتغير الـ ID ولكن البروفايل كان موجوداً مسبقاً
             Cache::forget("training_provider_profile_services_{$oldProfileId}");
        }


        return response()->json([
            'status' => true,
            'message' => 'Training provider service updated successfully.',
            'data' => $trainingProvidersService
        ]);
    }

    public function getByProfileId($id)
    {
        $cacheKey = "training_provider_profile_services_{$id}";

        $services = Cache::remember($cacheKey, now()->addHours(1), function () use ($id) {
            return TrainingProvidersService::with('trainingProviderProfile.user')
                ->where('training_provider_profile_id', $id)
                ->get();
        });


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
     * @param  ->App->Models->TrainingProvidersService  $trainingProvidersService
     * @return ->Illuminate->Http->JsonResponse
     */
    public function destroy(TrainingProvidersService $trainingProvidersService)
    {
        $serviceId = $trainingProvidersService->id; // حفظ الـ ID قبل الحذف
        $profileId = $trainingProvidersService->training_provider_profile_id; // حفظ ID البروفايل قبل الحذف


        $trainingProvidersService->delete();

        // مسح الكاش بعد حذف الخدمة
        Cache::forget('training_providers_services_grouped_all'); // الكاش العام المجمع
        Cache::forget("training_provider_service_{$serviceId}"); // الكاش الخاص بالخدمة
        if ($profileId) {
            Cache::forget("training_provider_profile_services_{$profileId}"); // الكاش الخاص بخدمات البروفايل
        }


        return response()->json([
            'status' => true,
            'message' => 'Training provider service deleted successfully.'
        ], 200);
    }
}
