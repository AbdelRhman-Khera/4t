<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TrainingProvidersProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class TrainingProvidersProfileController extends Controller
{
    /**
     * Display a listing of the training providers profiles.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        $profiles = TrainingProvidersProfile::with('user')->get();
        return response()->json([
            'status' => true,
            'message' => 'Training providers profiles retrieved successfully.',
            'data' => $profiles
        ]);
    }

    /**
     * Store a newly created training providers profile in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
public function store(Request $request)
{
    $validator = Validator::make($request->all(), [
        'user_id' => ['required', 'exists:users,id'],
        'company_name' => ['required', 'string', 'max:255'],
        'commercial_register' => ['nullable', 'file', 'mimes:jpeg,png,jpg,gif,svg,pdf', 'max:2048'],
        'fields_available' => ['nullable', 'array'],
        'fields_available.*' => ['string', 'max:255'],
        'rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
        'profile_picture' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
      'training_field' => ['nullable', 'string'],
'training_mode'  => ['nullable', 'in:online,offline'],

    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => false,
            'message' => 'Validation error',
            'errors' => $validator->errors()
        ], 422);
    }

    $data = $request->except(['profile_picture', 'commercial_register']);

    if ($request->hasFile('profile_picture')) {
        $data['profile_picture'] = $request->file('profile_picture')->store('training_providers/pictures', 'public');
    }

    if ($request->hasFile('commercial_register')) {
        $data['commercial_register'] = $request->file('commercial_register')->store('training_providers/commercial_registers', 'public');
    }

    $profile = TrainingProvidersProfile::create($data);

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
     * Display the specified training providers profile.
     *
     * @param  \App\Models\TrainingProvidersProfile  $trainingProvidersProfile
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(TrainingProvidersProfile $trainingProvidersProfile)
    {
        $trainingProvidersProfile->load('user');
        return response()->json([
            'status' => true,
            'message' => 'Training provider profile retrieved successfully.',
            'data' => $trainingProvidersProfile
        ]);
    }

    /**
     * Update the specified training providers profile in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\TrainingProvidersProfile  $trainingProvidersProfile
     * @return \Illuminate\Http\JsonResponse
     */
public function update(Request $request, $id)
{
    $trainingProvidersProfile = \App\Models\TrainingProvidersProfile::find($id);

    if (!$trainingProvidersProfile) {
        return response()->json([
            'status' => false,
            'message' => 'الملف غير موجود.'
        ], 404);
    }

    $validator = Validator::make($request->all(), [
        'company_name' => ['sometimes', 'string', 'max:255'],
        'commercial_register' => ['nullable', 'file', 'mimes:jpeg,png,jpg,gif,svg,pdf', 'max:2048'],
        'fields_available' => ['nullable', 'array'],
        'fields_available.*' => ['string', 'max:255'],
        'rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
        'profile_picture' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
      'training_field' => ['nullable', 'string'],
'training_mode'  => ['nullable', 'in:online,offline'],

    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => false,
            'message' => 'Validation error',
            'errors' => $validator->errors()
        ], 422);
    }

    $data = [];

    if ($request->has('company_name')) {
        $data['company_name'] = $request->input('company_name');
    }

    if ($request->has('fields_available')) {
        $data['fields_available'] = $request->input('fields_available');
    }

    if ($request->has('rating')) {
        $data['rating'] = $request->input('rating');
    }

    if ($request->hasFile('profile_picture')) {
        if ($trainingProvidersProfile->profile_picture) {
            Storage::disk('public')->delete($trainingProvidersProfile->profile_picture);
        }
        $data['profile_picture'] = $request->file('profile_picture')->store('training_providers/pictures', 'public');
    }

    if ($request->hasFile('commercial_register')) {
        if ($trainingProvidersProfile->commercial_register) {
            Storage::disk('public')->delete($trainingProvidersProfile->commercial_register);
        }
        $data['commercial_register'] = $request->file('commercial_register')->store('training_providers/commercial_registers', 'public');
    }

  if ($request->has('training_field')) {
    $data['training_field'] = $request->input('training_field');
}

if ($request->has('training_mode')) {
    $data['training_mode'] = $request->input('training_mode');
}
    $trainingProvidersProfile->update($data);

    return response()->json([
        'status' => true,
        'message' => 'تم تحديث الملف بنجاح.',
        'data' => $trainingProvidersProfile->fresh()
    ]);
}



    /**
     * Remove the specified training providers profile from storage.
     *
     * @param  \App\Models\TrainingProvidersProfile  $trainingProvidersProfile
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(TrainingProvidersProfile $trainingProvidersProfile)
    {
        if ($trainingProvidersProfile->profile_picture) {
            Storage::disk('public')->delete($trainingProvidersProfile->profile_picture);
        }

        if ($trainingProvidersProfile->commercial_register) {
            Storage::disk('public')->delete($trainingProvidersProfile->commercial_register);
        }
        $trainingProvidersProfile->delete();

        return response()->json([
            'status' => true,
            'message' => 'Training provider profile deleted successfully.'
        ], 200);
    }
}
