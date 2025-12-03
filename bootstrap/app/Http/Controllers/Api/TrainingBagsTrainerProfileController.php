<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TrainingBagsTrainerProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class TrainingBagsTrainerProfileController extends Controller
{
    /**
     * Display a listing of the training bag trainer profiles.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        $profiles = TrainingBagsTrainerProfile::with(['user', 'category'])->get();
        return response()->json([
            'status' => true,
            'message' => 'Training bag trainer profiles retrieved successfully.',
            'data' => $profiles
        ]);
    }

    /**
     * Store a newly created training bag trainer profile in storage.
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
        'price' => ['nullable', 'numeric', 'min:0'],
        'category_id' => ['nullable', 'exists:sub_categories,id'],
        'name' => ['nullable', 'string', 'max:255'],
        'commercial_register' => ['nullable', 'file', 'mimes:jpeg,png,jpg,gif,svg,pdf', 'max:5000'],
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

    $data = $request->except(['application_form', 'cv', 'profile_picture', 'commercial_register']);

    if ($request->hasFile('application_form')) {
        $data['application_form'] = $request->file('application_form')->store('training_bags/trainers/forms', 'public');
    }

    if ($request->hasFile('cv')) {
        $data['cv'] = $request->file('cv')->store('training_bags/trainers/cvs', 'public');
    }

    if ($request->hasFile('profile_picture')) {
        $data['profile_picture'] = $request->file('profile_picture')->store('training_bags/trainers/pictures', 'public');
    }

    if ($request->hasFile('commercial_register')) {
        $data['commercial_register'] = $request->file('commercial_register')->store('training_bags/trainers/commercial_registers', 'public');
    }

    $profile = TrainingBagsTrainerProfile::create($data);

    // ✅ تحديث حالة المستخدم إلى "تحت الملاحظة"
    $user = \App\Models\User::find($request->user_id);
    if ($user) {
        $user->status = 'Under_review';
        $user->save();
    }

    return response()->json([
        'status' => true,
        'message' => 'لقد أكملت عملية التسجيل بنجاح، وسيتم إرسال الرد سواء بالموافقة أو عدمها قريبًا على البريد الإلكتروني الخاص بك. | You have successfully completed the registration. A response (approval or rejection) will be sent to your email soon.',
        'data' => $profile
    ], 201);
}

    

    /**
     * Display the specified training bag trainer profile.
     *
     * @param  \App\Models\TrainingBagsTrainerProfile  $trainingBagsTrainerProfile
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(TrainingBagsTrainerProfile $trainingBagsTrainerProfile)
    {
        $trainingBagsTrainerProfile->load(['user', 'category']);
        return response()->json([
            'status' => true,
            'message' => 'Training bag trainer profile retrieved successfully.',
            'data' => $trainingBagsTrainerProfile
        ]);
    }

    /**
     * Update the specified training bag trainer profile in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\TrainingBagsTrainerProfile  $trainingBagsTrainerProfile
     * @return \Illuminate\Http\JsonResponse
     */
public function update(Request $request, TrainingBagsTrainerProfile $trainingBagsTrainerProfile)
{
    $validator = Validator::make($request->all(), [
        'application_form' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5000'],
        'cv' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5000'],
        'price' => ['nullable', 'numeric', 'min:0'],
        'category_id' => ['nullable', 'exists:sub_categories,id'],
        'name' => ['nullable', 'string', 'max:255'],
        'commercial_register' => ['nullable', 'file', 'mimes:jpeg,png,jpg,gif,svg,pdf', 'max:5000'],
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

    $data = [];

    if ($request->has('price')) {
        $data['price'] = $request->input('price');
    }

    if ($request->has('category_id')) {
        $data['category_id'] = $request->input('category_id');
    }

    if ($request->has('name')) {
        $data['name'] = $request->input('name');
    }

    if ($request->has('rating')) {
        $data['rating'] = $request->input('rating');
    }

    if ($request->hasFile('application_form')) {
        if ($trainingBagsTrainerProfile->application_form) {
            Storage::disk('public')->delete($trainingBagsTrainerProfile->application_form);
        }
        $data['application_form'] = $request->file('application_form')->store('training_bags/trainers/forms', 'public');
    }

    if ($request->hasFile('cv')) {
        if ($trainingBagsTrainerProfile->cv) {
            Storage::disk('public')->delete($trainingBagsTrainerProfile->cv);
        }
        $data['cv'] = $request->file('cv')->store('training_bags/trainers/cvs', 'public');
    }

    if ($request->hasFile('profile_picture')) {
        if ($trainingBagsTrainerProfile->profile_picture) {
            Storage::disk('public')->delete($trainingBagsTrainerProfile->profile_picture);
        }
        $data['profile_picture'] = $request->file('profile_picture')->store('training_bags/trainers/pictures', 'public');
    }

    if ($request->hasFile('commercial_register')) {
        if ($trainingBagsTrainerProfile->commercial_register) {
            Storage::disk('public')->delete($trainingBagsTrainerProfile->commercial_register);
        }
        $data['commercial_register'] = $request->file('commercial_register')->store('training_bags/trainers/commercial_registers', 'public');
    }

    $trainingBagsTrainerProfile->update($data);

    return response()->json([
        'status' => true,
        'message' => 'تم تحديث ملف المدرب بنجاح.',
        'data' => $trainingBagsTrainerProfile->fresh()
    ]);
}


    /**
     * Remove the specified training bag trainer profile from storage.
     *
     * @param  \App\Models\TrainingBagsTrainerProfile  $trainingBagsTrainerProfile
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(TrainingBagsTrainerProfile $trainingBagsTrainerProfile)
    {
        if ($trainingBagsTrainerProfile->application_form) {
            Storage::disk('public')->delete($trainingBagsTrainerProfile->application_form);
        }
        if ($trainingBagsTrainerProfile->cv) {
            Storage::disk('public')->delete($trainingBagsTrainerProfile->cv);
        }
        if ($trainingBagsTrainerProfile->profile_picture) {
            Storage::disk('public')->delete($trainingBagsTrainerProfile->profile_picture);
        }

        $trainingBagsTrainerProfile->delete();

        return response()->json([
            'status' => true,
            'message' => 'Training bag trainer profile deleted successfully.'
        ], 200);
    }
}
