<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TrainersProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache; 

class TrainersProfileController extends Controller
{
    /**
     * Display a listing of the trainers profiles.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        // استخدام Cache::remember لجلب جميع بروفايلات المدربين من الكاش أو قاعدة البيانات
        $trainers = Cache::remember('trainers_profiles_all', now()->addHours(1), function () {
            return TrainersProfile::with(['user', 'category'])->get();
        });

        return response()->json([
            'status' => true,
            'message' => 'Trainers profiles retrieved successfully.',
            'data' => $trainers
        ]);
    }

    /**
     * Store a newly created trainers profile in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => ['required', 'exists:users,id'],
            'application_form' => ['nullable', 'string'],
            'cv' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5000'],
            'category_id' => ['nullable', 'exists:sub_categories,id'],
            'training_fields' => ['nullable', 'array'],
            'training_fields.*' => ['string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'price_per_day' => ['nullable', 'numeric', 'min:0'],
            'profile_picture' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
            'rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $request->except(['application_form', 'cv', 'profile_picture']);

        if ($request->filled('application_form')) {
    $data['application_form'] = $request->application_form;
}

        if ($request->hasFile('cv')) {
            $data['cv'] = $request->file('cv')->store('trainers/cvs', 'public');
        }
        if ($request->hasFile('profile_picture')) {
            $data['profile_picture'] = $request->file('profile_picture')->store('trainers/pictures', 'public');
        }

        $trainersProfile = TrainersProfile::create($data);

        // تحديث حالة المستخدم إلى "تحت الملاحظة"
        $user = \App\Models\User::find($request->user_id);
        if ($user) {
            $user->status = 'Under_review';
            $user->save();
        }

        // مسح الكاش الخاص بجميع بروفايلات المدربين بعد إضافة بروفايل جديد
        Cache::forget('trainers_profiles_all');

        return response()->json([
            'status' => true,
            'message' => 'لقد أكملت عملية التسجيل بنجاح، وسيتم إرسال الرد سواء بالموافقة أو عدمها قريبًا على البريد الإلكتروني الخاص بك. | You have successfully completed the registration. A response (approval or rejection) will be sent to your email soon.',
            'data' => $trainersProfile
        ], 201);
    }


    /**
     * Display the specified trainers profile.
     *
     * @param  \App\Models\TrainersProfile  $trainersProfile
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(TrainersProfile $trainersProfile)
    {
        $cacheKey = "trainer_profile_{$trainersProfile->id}";

        // جلب بروفايل المدرب مع العلاقات من الكاش أو قاعدة البيانات
        $trainerProfileData = Cache::remember($cacheKey, now()->addHours(1), function () use ($trainersProfile) {
            return $trainersProfile->load(['user', 'category']);
        });

        return response()->json([
            'status' => true,
            'message' => 'Trainer profile retrieved successfully.',
            'data' => $trainerProfileData
        ]);
    }

    /**
     * Update the specified trainers profile in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\TrainersProfile  $trainersProfile
     * @return \Illuminate\Http\JsonResponse
     */
   public function update(Request $request, TrainersProfile $trainersProfile)
{
    $validator = Validator::make($request->all(), [
        'application_form' => ['nullable', 'string'],
        'cv' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5000'],
        'category_id' => ['nullable', 'exists:sub_categories,id'],
        'training_fields' => ['nullable', 'array'],
        'training_fields.*' => ['string', 'max:255'],
        'city' => ['nullable', 'string', 'max:255'],
        'price_per_day' => ['nullable', 'numeric', 'min:0'],
        'profile_picture' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
        'rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => false,
            'message' => 'Validation error',
            'errors' => $validator->errors()
        ], 422);
    }

    $data = $request->except(['cv', 'profile_picture']);

    // Filter out null values to avoid overwriting existing data with nulls,
    // unless the key is explicitly present in the request (e.g., to clear a field).
    $data = array_filter($data, function ($value, $key) use ($request) {
        return $value !== null || $request->has($key);
    }, ARRAY_FILTER_USE_BOTH);

    // Handle file uploads for CV and profile picture
    if ($request->hasFile('cv')) {
        if ($trainersProfile->cv) {
            Storage::disk('public')->delete($trainersProfile->cv);
        }
        $data['cv'] = $request->file('cv')->store('trainers/cvs', 'public');
    }

    if ($request->hasFile('profile_picture')) {
        if ($trainersProfile->profile_picture) {
            Storage::disk('public')->delete($trainersProfile->profile_picture);
        }
        $data['profile_picture'] = $request->file('profile_picture')->store('trainers/pictures', 'public');
    } elseif ($request->filled('profile_picture') && $request->input('profile_picture') === 'undefined') {
        // If 'undefined' is sent for the profile picture, it means the client doesn't want to change it.
        unset($data['profile_picture']);
    }

    // Update the profile with the new data
    $trainersProfile->update($data);

    // Refresh the model and load relationships
    $trainersProfile->refresh();
    $trainersProfile->load(['user', 'category']);

    // Prepare full URLs for files (it's better to use an accessor in the model for this)
    $trainersProfile->profile_picture = $trainersProfile->profile_picture
        ? url('storage/' . $trainersProfile->profile_picture) : null;

    $trainersProfile->cv = $trainersProfile->cv
        ? url('storage/' . $trainersProfile->cv) : null;

    // application_form is now a string and does not require a URL
    // You can remove this line as it will be stored directly as text
    // $trainersProfile->application_form = $trainersProfile->application_form
    //     ? url('storage/' . $trainersProfile->application_form) : null;

    // Clear the cache for all trainer profiles and the updated profile
    Cache::forget('trainers_profiles_all');
    Cache::forget("trainer_profile_{$trainersProfile->id}");

    return response()->json([
        'status' => true,
        'message' => 'تم تحديث البروفايل بنجاح.',
        'data' => $trainersProfile
    ]);
}
    /**
     * Remove the specified trainers profile from storage.
     *
     * @param  \App\Models\TrainersProfile  $trainersProfile
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(TrainersProfile $trainersProfile)
    {
        $trainerProfileId = $trainersProfile->id; // حفظ الـ ID قبل الحذف

        // حذف الملفات المرتبطة
     
        if ($trainersProfile->cv) {
            Storage::disk('public')->delete($trainersProfile->cv);
        }
        if ($trainersProfile->profile_picture) {
            Storage::disk('public')->delete($trainersProfile->profile_picture);
        }

        $trainersProfile->delete();

        // مسح الكاش الخاص بجميع بروفايلات المدربين والكاش الخاص بالبروفايل المحذوف
        Cache::forget('trainers_profiles_all');
        Cache::forget("trainer_profile_{$trainerProfileId}");

        return response()->json([
            'status' => true,
            'message' => 'Trainer profile deleted successfully.'
        ], 200);
    }
}
