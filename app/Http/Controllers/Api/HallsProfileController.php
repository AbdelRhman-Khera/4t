<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HallProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use App\Models\User;
use App\Services\WhatsAppService;

class HallsProfileController extends Controller
{
    public function index()
    {
        $halls = HallProfile::with('user')->get();

        return response()->json([
            'status' => true,
            'message' => 'تم جلب ملفات القاعات بنجاح.',
            'data' => $halls
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => ['required', 'exists:users,id'],
            'license' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpeg,png', 'max:5000'],
            'profile_picture' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
            'city' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'price_per_day' => ['nullable', 'numeric', 'min:0'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'description' => ['nullable', 'string'],
              'coffee_break' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'خطأ في التحقق من البيانات.',
                'errors' => $validator->errors()
            ], 200);
        }

        $data = $request->except(['license', 'profile_picture']);

        if ($request->hasFile('license')) {
            $data['license'] = $request->file('license')->store('halls/licenses', 'public');
        }

        if ($request->hasFile('profile_picture')) {
            $data['profile_picture'] = $request->file('profile_picture')->store('halls/pictures', 'public');
        }

        $profile = HallProfile::create($data);

        // تحديث حالة المستخدم
        $user = User::find($request->user_id);
        if ($user) {
            $user->status = 'Under_review';
            $user->save();
        }

        return response()->json([
            'status' => true,
    'message' => '"✅ لقد أكملت عملية التسجيل بنجاح، وسيتم إرسال الرد سواء بالموافقة أو عدمها قريبًا على رقم الواتساب الخاص بك. شكرًا لك!";',
            'data' => $profile
        ], 201);
    }

    public function show(HallProfile $hallProfile)
    {
        $hallProfile->load('user');

        return response()->json([
            'status' => true,
            'message' => 'تم جلب الملف بنجاح.',
            'data' => $hallProfile
        ]);
    }

public function update(Request $request, HallProfile $hallProfile)
{
    $validator = Validator::make($request->all(), [
        'license' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpeg,png', 'max:5000'],
        'profile_picture' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
        'city' => ['nullable', 'string', 'max:255'],
        'address' => ['nullable', 'string', 'max:255'],
        'price_per_day' => ['nullable', 'numeric', 'min:0'],
        'capacity' => ['nullable', 'integer', 'min:1'],
        'description' => ['nullable', 'string'],
        'coffee_break' => ['nullable', 'boolean'],
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => false,
            'message' => 'خطأ في التحقق من البيانات.',
            'errors' => $validator->errors()
        ], 200);
    }

    $data = array_filter($request->except(['license', 'profile_picture']), function ($value) {
        return $value !== null;
    });

    if ($request->hasFile('license')) {
        if ($hallProfile->license) {
            Storage::disk('public')->delete($hallProfile->license);
        }
        $data['license'] = $request->file('license')->store('halls/licenses', 'public');
    }

    if ($request->hasFile('profile_picture')) {
        if ($hallProfile->profile_picture) {
            Storage::disk('public')->delete($hallProfile->profile_picture);
        }
        $data['profile_picture'] = $request->file('profile_picture')->store('halls/pictures', 'public');
    }

    $hallProfile->update($data);

    // تجهيز روابط الصور في الرد بدون كلمة public
    $hallProfile->license = $hallProfile->license 
        ? url('storage/' . str_replace('public/', '', $hallProfile->license)) : null;

    $hallProfile->profile_picture = $hallProfile->profile_picture 
        ? url('storage/' . str_replace('public/', '', $hallProfile->profile_picture)) : null;

    return response()->json([
        'status' => true,
        'message' => 'تم تحديث الملف بنجاح.',
        'data' => $hallProfile
    ]);
}


    public function destroy(HallProfile $hallProfile)
    {
        if ($hallProfile->license) {
            Storage::disk('public')->delete($hallProfile->license);
        }

        if ($hallProfile->profile_picture) {
            Storage::disk('public')->delete($hallProfile->profile_picture);
        }

        $hallProfile->delete();

        return response()->json([
            'status' => true,
            'message' => 'تم حذف الملف بنجاح.'
        ]);
    }
    
    
public function halls($profileId)
{
    // تحميل القاعات مع المستخدم والحجوزات المرتبطة بكل قاعة
    $profile = HallProfile::with(['halls.user', 'halls.reservations'])->find($profileId);

    if (!$profile) {
        return response()->json([
            'status' => false,
            'message' => 'ملف القاعة غير موجود.'
        ], 200);
    }

    // دمج كل الحجوزات من القاعات التابعة للبروفايل
    $allReservations = $profile->halls->flatMap(function ($hall) {
        return $hall->reservations;
    });

    return response()->json([
        'status' => true,
        'message' => 'تم جلب القاعات والحجوزات الخاصة بالبروفايل.',
        'data' => [
            'profile' => $profile,
            'halls' => $profile->halls,
            'reservations' => $allReservations,
        ]
    ]);
}



}
