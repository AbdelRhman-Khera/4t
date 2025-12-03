<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OtherServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use App\Models\PreviousProject; // Import PreviousProject model

class OtherServiceProviderController extends Controller
{
    /**
     * Display a listing of the other service providers.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        $providers = OtherServiceProvider::with(['user', 'category', 'previousProjects'])->get();
        return response()->json([
            'status' => true,
            'message' => 'Other service providers retrieved successfully.',
            'data' => $providers
        ]);
    }

    /**
     * Store a newly created other service provider in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
public function store(Request $request)
{
    $validator = Validator::make($request->all(), [
        'user_id' => ['required', 'exists:users,id'],
        'company_name' => ['required', 'string', 'max:255'],
        'commercial_register' => ['nullable', 'file', 'mimes:pdf,jpeg,png,jpg,gif,svg', 'max:5000'],
        'price' => ['nullable', 'numeric', 'min:0'],
        'category_id' => ['nullable', 'exists:sub_categories,id'],
        'application_form' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5000'],
        'cv' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5000'],
        'address' => ['nullable', 'string', 'max:255'],
        'profile_picture' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
        'rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
        'prev_projects' => ['nullable', 'array'],
        'prev_projects.*' => ['image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => false,
            'message' => 'Validation error',
            'errors' => $validator->errors()
        ], 422);
    }

    $data = $request->except(['application_form', 'cv', 'profile_picture', 'prev_projects', 'commercial_register']);

    if ($request->hasFile('application_form')) {
        $data['application_form'] = $request->file('application_form')->store('other_service_providers/forms', 'public');
    }
    if ($request->hasFile('cv')) {
        $data['cv'] = $request->file('cv')->store('other_service_providers/cvs', 'public');
    }
    if ($request->hasFile('profile_picture')) {
        $data['profile_picture'] = $request->file('profile_picture')->store('other_service_providers/pictures', 'public');
    }
    if ($request->hasFile('commercial_register')) {
        $data['commercial_register'] = $request->file('commercial_register')->store('other_service_providers/commercial_registers', 'public');
    }

    $provider = OtherServiceProvider::create($data);

    if ($request->hasFile('prev_projects')) {
        foreach ($request->file('prev_projects') as $image) {
            $imagePath = $image->store('other_service_providers/previous_projects', 'public');
            $provider->previousProjects()->create(['image' => $imagePath]);
        }
    }

    // 👇 تحديث حالة المستخدم إلى "Under_review"
    $user = \App\Models\User::find($request->user_id);
    if ($user) {
        $user->status = 'Under_review';
        $user->save();
    }

    $provider->load('previousProjects');

    return response()->json([
        'status' => true,
        'message' => 'لقد أكملت عملية التسجيل بنجاح، وسيتم إرسال الرد سواء بالموافقة أو عدمها قريبًا على البريد الإلكتروني الخاص بك. | You have successfully completed the registration. A response (approval or rejection) will be sent to your email soon.',
        'data' => $provider
    ], 201);
}

    /**
     * Display the specified other service provider.
     *
     * @param  \App\Models\OtherServiceProvider  $otherServiceProvider
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(OtherServiceProvider $otherServiceProvider)
    {
        $otherServiceProvider->load(['user', 'category', 'previousProjects']);
        return response()->json([
            'status' => true,
            'message' => 'Other service provider retrieved successfully.',
            'data' => $otherServiceProvider
        ]);
    }

public function update(Request $request, OtherServiceProvider $otherServiceProvider)
{
    $validator = Validator::make($request->all(), [
        'user_id' => ['sometimes', 'exists:users,id'],
        'company_name' => ['sometimes', 'string', 'max:255'],
        'commercial_register' => ['sometimes', 'file', 'mimes:pdf,jpeg,png,jpg,gif,svg', 'max:5000'],
        'price' => ['sometimes', 'numeric', 'min:0'],
        'category_id' => ['sometimes', 'exists:sub_categories,id'],
        'application_form' => ['sometimes', 'file', 'mimes:pdf,doc,docx', 'max:5000'],
        'cv' => ['sometimes', 'file', 'mimes:pdf,doc,docx', 'max:5000'],
        'address' => ['sometimes', 'string', 'max:255'],
        'profile_picture' => ['sometimes', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
        'rating' => ['sometimes', 'numeric', 'min:0', 'max:5'],
        'prev_projects' => ['sometimes', 'array'],
        'prev_projects.*' => ['image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => false,
            'message' => 'Validation error',
            'errors' => $validator->errors()
        ], 422);
    }

    $data = $request->except([
        'application_form', 'cv', 'profile_picture',
        'prev_projects', 'commercial_register'
    ]);

    // application form
    if ($request->hasFile('application_form')) {
        if ($otherServiceProvider->application_form) {
            Storage::disk('public')->delete($otherServiceProvider->application_form);
        }
        $data['application_form'] = $request->file('application_form')->store('other_service_providers/forms', 'public');
    }

    // CV
    if ($request->hasFile('cv')) {
        if ($otherServiceProvider->cv) {
            Storage::disk('public')->delete($otherServiceProvider->cv);
        }
        $data['cv'] = $request->file('cv')->store('other_service_providers/cvs', 'public');
    }

    // profile picture
    if ($request->hasFile('profile_picture')) {
        if ($otherServiceProvider->profile_picture) {
            Storage::disk('public')->delete($otherServiceProvider->profile_picture);
        }
        $data['profile_picture'] = $request->file('profile_picture')->store('other_service_providers/pictures', 'public');
    } elseif ($request->filled('profile_picture') && $request->input('profile_picture') === 'undefined') {
        unset($data['profile_picture']); // تجاهل الحقل
    }

    // commercial register
    if ($request->hasFile('commercial_register')) {
        if ($otherServiceProvider->commercial_register) {
            Storage::disk('public')->delete($otherServiceProvider->commercial_register);
        }
        $data['commercial_register'] = $request->file('commercial_register')->store('other_service_providers/commercial_registers', 'public');
    }

    $otherServiceProvider->update($data);

    // رفع المشاريع السابقة الجديدة
    if ($request->hasFile('prev_projects')) {
        foreach ($request->file('prev_projects') as $image) {
            $imagePath = $image->store('other_service_providers/previous_projects', 'public');
            \App\Models\PreviousProject::create([
                'image' => $imagePath,
                'other_service_provider_id' => $otherServiceProvider->id,
            ]);
        }
    }

    // إعادة تحميل البيانات بالعلاقات
    $provider = OtherServiceProvider::with(['user', 'category', 'previousProjects'])->find($otherServiceProvider->id);

    // تحويل روابط الملفات إلى URLs كاملة
    $provider->profile_picture = $provider->profile_picture ? url('public/storage/' . $provider->profile_picture) : null;
    $provider->cv = $provider->cv ? url('public/storage/' . $provider->cv) : null;
    $provider->application_form = $provider->application_form ? url('public/storage/' . $provider->application_form) : null;
    $provider->commercial_register = $provider->commercial_register ? url('public/storage/' . $provider->commercial_register) : null;

    foreach ($provider->previousProjects as $project) {
        $project->image = url('public/storage/' . $project->image);
    }

    return response()->json([
        'status' => true,
        'message' => 'تم تحديث بيانات مقدم الخدمة بنجاح.',
        'data' => $provider
    ]);
}



  
   
    public function destroy(OtherServiceProvider $otherServiceProvider)
    {
        // Delete associated files
        if ($otherServiceProvider->application_form) {
            Storage::disk('public')->delete($otherServiceProvider->application_form);
        }
        if ($otherServiceProvider->cv) {
            Storage::disk('public')->delete($otherServiceProvider->cv);
        }
        if ($otherServiceProvider->profile_picture) {
            Storage::disk('public')->delete($otherServiceProvider->profile_picture);
        }

        // Delete previous project images
        foreach ($otherServiceProvider->previousProjects as $project) {
            Storage::disk('public')->delete($project->image);
            $project->delete(); // Also delete the record from DB
        }

        $otherServiceProvider->delete();

        return response()->json([
            'status' => true,
            'message' => 'Other service provider deleted successfully.'
        ], 200);
    }

    /**
     * Remove a specific previous project image.
     *
     * @param  int  $id The ID of the previous project image.
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroyPreviousProject($id)
    {
        $previousProject = PreviousProject::find($id);

        if (!$previousProject) {
            return response()->json([
                'status' => false,
                'message' => 'Previous project not found.'
            ], 404);
        }

        Storage::disk('public')->delete($previousProject->image);
        $previousProject->delete();

        return response()->json([
            'status' => true,
            'message' => 'Previous project image deleted successfully.'
        ], 200);
    }
}
