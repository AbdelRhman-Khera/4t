<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OtherServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use App\Models\PreviousProject;
use Illuminate\Support\Facades\Cache; // إضافة الكاش

class OtherServiceProviderController extends Controller
{
    /**
     * Display a listing of the other service providers.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        // استخدام Cache::remember لجلب جميع مقدمي الخدمات من الكاش أو قاعدة البيانات
        $providers = Cache::remember('other_service_providers_all', now()->addHours(1), function () {
            return OtherServiceProvider::with(['user', 'category', 'previousProjects'])->get();
        });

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
            'application_form' => ['nullable', 'string', 'max:5000'], // ← نص بدل ملف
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

        $data = $request->except(['cv', 'profile_picture', 'prev_projects', 'commercial_register']);

        // CV
        if ($request->hasFile('cv')) {
            $data['cv'] = $request->file('cv')->store('other_service_providers/cvs', 'public');
        }

        // صورة البروفايل
        if ($request->hasFile('profile_picture')) {
            $data['profile_picture'] = $request->file('profile_picture')->store('other_service_providers/pictures', 'public');
        }

        // السجل التجاري
        if ($request->hasFile('commercial_register')) {
            $data['commercial_register'] = $request->file('commercial_register')->store('other_service_providers/commercial_registers', 'public');
        }

        $provider = OtherServiceProvider::create($data);

        // رفع المشاريع السابقة
        if ($request->hasFile('prev_projects')) {
            foreach ($request->file('prev_projects') as $image) {
                $imagePath = $image->store('other_service_providers/previous_projects', 'public');
                $provider->previousProjects()->create(['image' => $imagePath]);
            }
        }

        // تحديث حالة المستخدم
        $user = \App\Models\User::find($request->user_id);
        if ($user) {
            $user->status = 'Under_review';
            $user->save();
        }

        $provider->load('previousProjects');
        Cache::forget('other_service_providers_all');

        return response()->json([
            'status' => true,
            'message' => 'لقد أكملت عملية التسجيل بنجاح، وسيتم إرسال الرد سواء بالموافقة أو عدمها قريبًا على البريد الإلكتروني الخاص بك.',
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
        $cacheKey = "other_service_provider_{$otherServiceProvider->id}";

        // جلب مقدم الخدمة مع العلاقات من الكاش أو قاعدة البيانات
        $providerData = Cache::remember($cacheKey, now()->addHours(1), function () use ($otherServiceProvider) {
            return $otherServiceProvider->load(['user', 'category', 'previousProjects']);
        });

        return response()->json([
            'status' => true,
            'message' => 'Other service provider retrieved successfully.',
            'data' => $providerData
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
            'application_form' => ['sometimes', 'string', 'max:5000'], // ← نص بدل ملف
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

        $data = $request->except(['cv', 'profile_picture', 'prev_projects', 'commercial_register']);

        // CV
        if ($request->hasFile('cv')) {
            if ($otherServiceProvider->cv) {
                Storage::disk('public')->delete($otherServiceProvider->cv);
            }
            $data['cv'] = $request->file('cv')->store('other_service_providers/cvs', 'public');
        }

        // صورة البروفايل
        if ($request->hasFile('profile_picture')) {
            if ($otherServiceProvider->profile_picture) {
                Storage::disk('public')->delete($otherServiceProvider->profile_picture);
            }
            $data['profile_picture'] = $request->file('profile_picture')->store('other_service_providers/pictures', 'public');
        }

        // السجل التجاري
        if ($request->hasFile('commercial_register')) {
            if ($otherServiceProvider->commercial_register) {
                Storage::disk('public')->delete($otherServiceProvider->commercial_register);
            }
            $data['commercial_register'] = $request->file('commercial_register')->store('other_service_providers/commercial_registers', 'public');
        }

        $otherServiceProvider->update($data);

        // المشاريع السابقة
        if ($request->hasFile('prev_projects')) {
            foreach ($request->file('prev_projects') as $image) {
                $imagePath = $image->store('other_service_providers/previous_projects', 'public');
                PreviousProject::create([
                    'image' => $imagePath,
                    'other_service_provider_id' => $otherServiceProvider->id,
                ]);
            }
        }

        $provider = OtherServiceProvider::with(['user', 'category', 'previousProjects'])->find($otherServiceProvider->id);

        $provider->profile_picture = $provider->profile_picture ? url('public/storage/' . $provider->profile_picture) : null;
        $provider->cv = $provider->cv ? url('public/storage/' . $provider->cv) : null;
        $provider->commercial_register = $provider->commercial_register ? url('public/storage/' . $provider->commercial_register) : null;

        foreach ($provider->previousProjects as $project) {
            $project->image = url('public/storage/' . $project->image);
        }

        Cache::forget('other_service_providers_all');
        Cache::forget("other_service_provider_{$otherServiceProvider->id}");

        return response()->json([
            'status' => true,
            'message' => 'تم تحديث بيانات مقدم الخدمة بنجاح.',
            'data' => $provider
        ]);
    }


    public function destroy(OtherServiceProvider $otherServiceProvider)
    {
        $providerId = $otherServiceProvider->id; // حفظ الـ ID قبل الحذف

        // Delete associated files
      
        if ($otherServiceProvider->cv) {
            Storage::disk('public')->delete($otherServiceProvider->cv);
        }
        if ($otherServiceProvider->profile_picture) {
            Storage::disk('public')->delete($otherServiceProvider->profile_picture);
        }
        if ($otherServiceProvider->commercial_register) { // إضافة حذف السجل التجاري
            Storage::disk('public')->delete($otherServiceProvider->commercial_register);
        }

        // Delete previous project images
        foreach ($otherServiceProvider->previousProjects as $project) {
            Storage::disk('public')->delete($project->image);
            $project->delete(); // Also delete the record from DB
        }

        $otherServiceProvider->delete();

        // مسح الكاش الخاص بجميع مقدمي الخدمات والكاش الخاص بمقدم الخدمة الذي تم حذفه
        Cache::forget('other_service_providers_all');
        Cache::forget("other_service_provider_{$providerId}");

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

        // حفظ ID مقدم الخدمة المرتبط لمسح الكاش الخاص به
        $otherServiceProviderId = $previousProject->other_service_provider_id;

        Storage::disk('public')->delete($previousProject->image);
        $previousProject->delete();

        // مسح الكاش الخاص بمقدم الخدمة المرتبط (إذا تم عرضه مع المشاريع السابقة)
        // قد يكون من الضروري مسح الكاش العام أيضًا إذا كان يؤثر على قائمة شاملة
        Cache::forget("other_service_provider_{$otherServiceProviderId}");
        // Cache::forget('other_service_providers_all'); // يمكن تفعيله إذا كانت إزالة مشروع واحد تؤثر على القائمة العامة

        return response()->json([
            'status' => true,
            'message' => 'Previous project image deleted successfully.'
        ], 200);
    }
}
