<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TrainersProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage; // Don't forget to import Storage

class TrainersProfileController extends Controller
{
    /**
     * Display a listing of the trainers profiles.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        $trainers = TrainersProfile::with(['user', 'category'])->get();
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
        'application_form' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5000'],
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

    if ($request->hasFile('application_form')) {
        $data['application_form'] = $request->file('application_form')->store('trainers/forms', 'public');
    }
    if ($request->hasFile('cv')) {
        $data['cv'] = $request->file('cv')->store('trainers/cvs', 'public');
    }
    if ($request->hasFile('profile_picture')) {
        $data['profile_picture'] = $request->file('profile_picture')->store('trainers/pictures', 'public');
    }

    $trainersProfile = TrainersProfile::create($data);

    // 👇 تحديث حالة المستخدم إلى "تحت الملاحظة"
    $user = \App\Models\User::find($request->user_id);
    if ($user) {
        $user->status = 'Under_review';
        $user->save();
    }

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
        $trainersProfile->load(['user', 'category']);
        return response()->json([
            'status' => true,
            'message' => 'Trainer profile retrieved successfully.',
            'data' => $trainersProfile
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
        'application_form' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5000'],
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
    $data = array_filter($data, function ($value) {
        return $value !== null;
    });

    // تحديث الملفات إذا تم إرسالها
    if ($request->hasFile('application_form')) {
        if ($trainersProfile->application_form) {
            Storage::disk('public')->delete($trainersProfile->application_form);
        }
        $data['application_form'] = $request->file('application_form')->store('trainers/forms', 'public');
    }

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
    }

    $trainersProfile->update($data);

    // تحديث البيانات بعد الحفظ
    $trainersProfile->refresh();
    $trainersProfile->load(['user', 'category']);

    // تجهيز روابط كاملة للملفات
    $trainersProfile->profile_picture = $trainersProfile->profile_picture 
        ? url('storage/' . $trainersProfile->profile_picture) : null;

    $trainersProfile->cv = $trainersProfile->cv 
        ? url('storage/' . $trainersProfile->cv) : null;

    $trainersProfile->application_form = $trainersProfile->application_form 
        ? url('storage/' . $trainersProfile->application_form) : null;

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
        if ($trainersProfile->application_form) {
            Storage::disk('public')->delete($trainersProfile->application_form);
        }
        if ($trainersProfile->cv) {
            Storage::disk('public')->delete($trainersProfile->cv);
        }
        if ($trainersProfile->profile_picture) {
            Storage::disk('public')->delete($trainersProfile->profile_picture);
        }

        $trainersProfile->delete();

        return response()->json([
            'status' => true,
            'message' => 'Trainer profile deleted successfully.'
        ], 200);
    }
}
