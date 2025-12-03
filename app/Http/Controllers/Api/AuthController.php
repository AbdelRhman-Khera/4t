<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use App\Http\Resources\UserResource;
use App\Models\TrainersProfile;
use App\Models\TrainingBagsTrainerProfile;
use App\Models\TrainingProvidersProfile;
use App\Models\HallProfile;
use App\Models\OtherServiceProvider;
use App\Models\Payment;
use Illuminate\Support\Facades\Mail; 
use App\Mail\AccountApproved; 
use Illuminate\Support\Facades\Auth;
use App\Services\WhatsAppService; // استيراد خدمة الواتساب
use Exception; // استيراد كلاس Exception
use Illuminate\Support\Facades\Log; 
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Str;
use GuzzleHttp\Client;

class AuthController extends Controller
{
   

public function register(Request $request)
{
    $validator = Validator::make($request->all(), [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
         'IPN' => 'nullable|string|max:255',
 'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(8)
                    ->mixedCase()      // حروف صغيرة وكبيرة
                    ->letters()        // يحتوي على أحرف
                    ->numbers()        // يحتوي على أرقام
                    ->symbols()        // يحتوي على رموز خاصة
                    ->uncompromised()  // غير مكررة أو مسرّبة
            ],
           'phone' => [
    'required',
    'string',
    'max:20',
    'unique:users,phone',
    'regex:/^[0-9]{6,20}$/'  // مثال: 9665xxxxxxxx أو أي رقم يبدأ بأرقام بدون +
],

        'Registration_role' => ['nullable', 'string', 'max:200'],
        
    ], [
        'name.required' => 'الاسم مطلوب.',
        'name.string' => 'الاسم يجب أن يكون نصًا.',
        'name.max' => 'الاسم لا يجب أن يتجاوز 255 حرفًا.',
'phone.regex' => 'رقم الهاتف يجب أن يحتوي على رمز الدولة بدون علامة "+" ويكون أرقامًا فقط.',

        'email.required' => 'البريد الإلكتروني مطلوب.',
        'email.string' => 'البريد الإلكتروني يجب أن يكون نصًا.',
        'email.email' => 'صيغة البريد الإلكتروني غير صحيحة.',
        'email.max' => 'البريد الإلكتروني لا يجب أن يتجاوز 255 حرفًا.',
        'email.unique' => 'الايميل موجود بالفعل.',

        'password.required' => 'كلمة المرور مطلوبة.',
        'password.string' => 'كلمة المرور يجب أن تكون نصًا.',
        'password.min' => 'كلمة المرور يجب أن تكون 8 أحرف على الأقل.',
        'password.confirmed' => 'تأكيد كلمة المرور غير مطابق.',

        'phone.string' => 'رقم الهاتف يجب أن يكون نصًا.',
        'phone.max' => 'رقم الهاتف لا يجب أن يتجاوز 20 رقمًا.',
    ]);

    if ($validator->fails()) {
        // إرجاع أول رسالة خطأ فقط
        return response()->json([
            'error' => $validator->errors()->first()
        ], 422);
    }

    $user = User::create([
        'name' => $request->name,
        'email' => $request->email,
        'password' => Hash::make($request->password),
        'phone' => $request->phone,
         'Registration_role' => $request->Registration_role,
         'status' => 'pending',
             'IPN' => $request->IPN,

    ]);

    return response()->json([
        'status' => true,
        'message' => 'تم تسجيل المستخدم بنجاح.',
        'user' => $user,
    ], 201);
}

public function register_user(Request $request)
{
    $validator = Validator::make($request->all(), [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
 'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(8)
                    ->mixedCase()      // حروف صغيرة وكبيرة
                    ->letters()        // يحتوي على أحرف
                    ->numbers()        // يحتوي على أرقام
                    ->symbols()        // يحتوي على رموز خاصة
                    ->uncompromised()  // غير مكررة أو مسرّبة
            ],
        'phone' => [
    'required',
    'string',
    'max:20',
    'unique:users,phone',
    'regex:/^[0-9]{6,20}$/'  // مثال: 9665xxxxxxxx أو أي رقم يبدأ بأرقام بدون +
],

        'Registration_role' => ['nullable', 'string', 'max:200'],
    ], [
        'name.required' => 'الاسم مطلوب.',
        'name.string' => 'الاسم يجب أن يكون نصًا.',
        'name.max' => 'الاسم لا يجب أن يتجاوز 255 حرفًا.',
'phone.regex' => 'رقم الهاتف يجب أن يحتوي على رمز الدولة بدون علامة "+" ويكون أرقامًا فقط.',

        'email.required' => 'البريد الإلكتروني مطلوب.',
        'email.string' => 'البريد الإلكتروني يجب أن يكون نصًا.',
        'email.email' => 'صيغة البريد الإلكتروني غير صحيحة.',
        'email.max' => 'البريد الإلكتروني لا يجب أن يتجاوز 255 حرفًا.',
        'email.unique' => 'الايميل موجود بالفعل.',

        'password.required' => 'كلمة المرور مطلوبة.',
        'password.string' => 'كلمة المرور يجب أن تكون نصًا.',
        'password.min' => 'كلمة المرور يجب أن تكون 8 أحرف على الأقل.',
        'password.confirmed' => 'تأكيد كلمة المرور غير مطابق.',

        'phone.string' => 'رقم الهاتف يجب أن يكون نصًا.',
        'phone.max' => 'رقم الهاتف لا يجب أن يتجاوز 20 رقمًا.',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'error' => $validator->errors()->first()
        ], 422);
    }

    $user = User::create([
        'name' => $request->name,
        'email' => $request->email,
        'password' => Hash::make($request->password),
        'phone' => $request->phone,
        'Registration_role' => $request->Registration_role ?? 'normal user',
        'status' => 'normal user',
    ]);

    return response()->json([
        'status' => true,
        'message' => 'تم تسجيل المستخدم بنجاح.',
        'user' => $user,
    ], 201);
}


    /**
     * Handle user login.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
public function login(Request $request)
{
    $validator = Validator::make($request->all(), [
        'email' => ['required', 'string', 'email'],
        'password' => ['required', 'string'],
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => false,
            'message' => 'خطأ في التحقق من البيانات',
            'errors' => $validator->errors()
        ], 422);
    }

    $credentials = $request->only('email', 'password');

    if (!Auth::attempt($credentials)) {
        return response()->json([
            'status' => false,
            'message' => 'بيانات الاعتماد غير صحيحة'
        ], 401);
    }

    // جلب المستخدم مع علاقات البروفايل
    $user = \App\Models\User::with([
        'trainersProfile',
        'hallProfile',
        'trainingBagsTrainerProfile',
        'trainingProvidersProfile',
        'otherServiceProvider'
    ])->find(Auth::id());

    $notificationMessage = null;

    // السماح بالدخول ولكن مع إشعار للحالة غير approved
    if ($user->status !== 'approved' && !in_array($user->role, ['admin', 'user'])) {
        $notificationMessage = 'حالة حسابك هي "' . $user->status . '". يرجى التواصل مع فريق الدعم للمساعدة.';
    }

    // التحقق من انتهاء الاشتراك وتحديث الحالة
    if (!in_array($user->role, ['admin', 'user'])) {
        if (
            $user->status === 'approved' &&
            (
                $user->status_expires_at === null ||
                now()->greaterThan($user->status_expires_at)
            )
        ) {
            if ($notificationMessage === null) {
                $notificationMessage = 'انتهت صلاحية اشتراكك أو لم تشترك بعد. لتتمكن من استخدام النظام، يرجى تجديد اشتراكك.';
            } else {
                $notificationMessage .= ' انتهت صلاحية اشتراكك أيضًا. يرجى تجديده.';
            }

            $user->status = 'pending';
            $user->save();
        }
    }

    // إنشاء التوكن
    $token = $user->createToken('auth_token')->plainTextToken;

    // جلب الاشتراكات
   $subscriptions = $user->subscriptions()
    ->select('subscribable_type', 'subscribable_id')
    ->get()
    ->map(function ($subscription) {
        return [
            'subscribable_type' => $subscription->subscribable_type,
            'subscribable_id' => (string) $subscription->subscribable_id,
        ];
       });

    // تحديد نوع البروفايل وإرفاقه
    $profile = null;
    if ($user->trainersProfile) {
        $profile = ['type' => 'trainers_profile', 'data' => $user->trainersProfile];
    } elseif ($user->hallProfile) {
        $profile = ['type' => 'hall_profile', 'data' => $user->hallProfile];
    } elseif ($user->trainingBagsTrainerProfile) {
        $profile = ['type' => 'training_bags_trainer_profile', 'data' => $user->trainingBagsTrainerProfile];
    } elseif ($user->trainingProvidersProfile) {
        $profile = ['type' => 'training_providers_profile', 'data' => $user->trainingProvidersProfile];
    } elseif ($user->otherServiceProvider) {
        $profile = ['type' => 'other_service_provider', 'data' => $user->otherServiceProvider];
    }

    // بناء الاستجابة
    $response = [
        'status' => true,
        'message' => 'تم تسجيل الدخول بنجاح!',
        'user' => $user->only([
            'id', 'name', 'Registration_role', 'status', 'status_reason', 'email', 'email_verified_at',
            'phone', 'profile_picture', 'role', 'created_at', 'IPN', 'updated_at', 'status_expires_at'
        ]),
        'profile' => $profile,
        'token' => $token,
        'subscriptions' => $subscriptions,
    ];

    // إضافة رسالة تنبيه إن وجدت
    if ($notificationMessage) {
        $response['notification_message'] = $notificationMessage;
        $response['user_current_status'] = $user->status;
    }

    return response()->json($response, 200);
}



    /**
     * Handle user logout.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout()
    {
        // If using Laravel Sanctum, you can revoke the token here
        // auth()->user()->tokens()->delete();

        return response()->json([
            'status' => true,
            'message' => 'Logout successful!'
        ], 200); // OK
    }
    /**
     * Get the authenticated user.
     *
     * @return \Illuminate\Http\JsonResponse
     */
public function user()
{
    $user = auth()->user();

    if (!$user) {
        return response()->json([
            'status' => false,
            'message' => 'User not authenticated'
        ], 401);
    }

    // جلب الاشتراكات المرتبطة بالمستخدم
    $subscriptions = $user->subscriptions()
        ->select('subscribable_type', 'subscribable_id')
        ->get();

    return response()->json([
        'status' => true,
        'user' => $user,
        'subscriptions' => $subscriptions
    ], 200);
}

    /**
     * Update the authenticated user's profile.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
public function updateProfile(Request $request)
{
    $user = auth()->user();

    if (!$user) {
        return response()->json([
            'status' => false,
            'message' => 'User not authenticated'
        ], 401);
    }

    $validator = Validator::make($request->all(), [
        'name' => ['sometimes', 'string', 'max:255'],
        'email' => ['sometimes', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
        'phone' => ['nullable', 'string', 'max:20'],
        'profile_picture' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
        'IPN' => 'nullable|string|max:255',    

    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => false,
            'message' => 'Validation error',
            'errors' => $validator->errors()
        ], 422);
    }

   $user->fill($request->only('name', 'email', 'phone', 'IPN'));

    if ($request->hasFile('profile_picture')) {
        $image = $request->file('profile_picture');
        $imageName = time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
        $imagePath = $image->storeAs('users', $imageName, 'public');
        $user->profile_picture = 'storage/' . $imagePath;
    }

    $user->save();

    return response()->json([
        'status' => true,
        'message' => 'Profile updated successfully!',
        'user' => $user
    ], 200);
}

public function getAllUsers()
{
    $user = auth()->user();

    if (!$user || $user->role !== 'admin') {
        return response()->json([
            'status' => false,
            'message' => 'غير مصرح لك بالوصول'
        ], 403); // Forbidden
    }

    $users = \App\Models\User::all();

    return response()->json([
        'status' => true,
        'message' => 'تم جلب المستخدمين بنجاح',
        'users' => $users
    ], 200);
}


public function getUserById($id)
{
    $user = auth()->user();

    // تحقق إن الأدمن فقط هو اللي يقدر يشوف مستخدمين آخرين
    if (!$user || $user->role !== 'admin') {
        return response()->json([
            'status' => false,
            'message' => 'غير مصرح لك بالوصول'
        ], 403); // Forbidden
    }

    $targetUser = \App\Models\User::with([
        'trainersProfile',
        'hallProfile',
        'trainingBagsTrainerProfile',
        'trainingProvidersProfile',
        'otherServiceProvider'
    ])->find($id);

    if (!$targetUser) {
        return response()->json([
            'status' => false,
            'message' => 'المستخدم غير موجود'
        ], 404); // Not Found
    }

    return response()->json([
        'status' => true,
        'message' => 'تم جلب بيانات المستخدم بنجاح',
        'user' => $targetUser
    ], 200);
}

public function deleteUserById($id)
{
    $admin = auth()->user();

    // تحقق من أن المستخدم مصرح له (أدمن فقط)
    if (!$admin || $admin->role !== 'admin') {
        return response()->json([
            'status' => false,
            'message' => 'غير مصرح لك بالوصول'
        ], 403); // Forbidden
    }

    // جلب المستخدم المراد حذفه
    $user = User::find($id);

    if (!$user) {
        return response()->json([
            'status' => false,
            'message' => 'المستخدم غير موجود'
        ], 404); // Not Found
    }

    // حذف المستخدم
    $user->delete();

    return response()->json([
        'status' => true,
        'message' => 'تم حذف الحساب بنجاح'
    ], 200); // OK
}


    /**
     * Delete the authenticated user's account.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function deleteAccount()
    {
        $user = auth()->user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'User not authenticated'
            ], 401); // Unauthorized
        }

        // If using Laravel Sanctum, you can revoke the token here
        // auth()->user()->tokens()->delete();

        $user->delete();

        return response()->json([
            'status' => true,
            'message' => 'Account deleted successfully!'
        ], 200); // OK
    }
    /**
     * Handle password reset request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function resetPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed', Password::defaults()],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'User not found'
            ], 404); // Not Found
        }

        $user->password = Hash::make($request->password);
        $user->save();

        return response()->json([
            'status' => true,
            'message' => 'Password reset successfully!'
        ], 200); // OK
    }
    





    public function changeUserRole(Request $request, $id)
    {
        $authUser = auth()->user();

        if (!$authUser || $authUser->role !== 'admin') {
            return response()->json([
                'status' => false,
                'message' => 'غير مصرح لك. يمكن للمسؤولين فقط تغيير الأدوار.'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'role' => ['required', 'string', 'in:admin,trainer,user,other_service_provider,hall,training_providers,training_bags_trainers'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'خطأ في التحقق من الصحة',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'المستخدم غير موجود'
            ], 404);
        }

        $oldRole = $user->role;
        $newRole = $request->role;

        // تحديث دور المستخدم وإفراغ حقل registration_role
        $user->role = $newRole;
        $user->registration_role = null; // إفراغ الحقل بعد معالجة الطلب
        $user->save();

   // تحديد رسالة الواتساب بناءً على الدور الجديد
        $whatsappMessage = '';
        // تأكد من تعيين هذا الرابط في ملف .env أو config/app.php
        // مثال: APP_FRONTEND_URL=https://your-frontend-app.com
          $accountLink = 'https://sptraining.sa/auth/Login';

        switch ($newRole) {
            case 'trainer':
            case 'hall':
            case 'other_service_provider':
            case 'training_providers':
            case 'training_bags_trainers':
                $whatsappMessage = "تهانينا! 🎉 تم قبول طلبك وتعيين دورك كـ *{$newRole}*. يرجى التوجه إلى حسابك لإتمام عملية الدفع وتفعيل خدماتك: {$accountLink}";
                break;
            case 'admin':
            case 'user':
                $whatsappMessage = "تم تحديث دور حسابك بنجاح إلى *{$newRole}*. يمكنك الآن تسجيل الدخول إلى حسابك: {$accountLink}";
                break;
            default:
                // رسالة افتراضية لأي دور آخر غير متوقع
                $whatsappMessage = "تم تحديث دور حسابك بنجاح إلى *{$newRole}*.";
                break;
        }

        // إرسال رسالة واتساب للمستخدم
        if ($user->phone_number ?? $user->phone) {
            $phone = $user->phone_number ?? $user->phone;
            try {
                app(WhatsAppService::class)->sendText($phone, $whatsappMessage);
                Log::info("تم إرسال رسالة واتساب للمستخدم {$user->id} بعد تغيير الدور: {$phone}");
            } catch (Exception $e) {
                Log::error("فشل إرسال رسالة واتساب للمستخدم {$user->id} (رقم الهاتف: {$phone}) بعد تغيير الدور: " . $e->getMessage());
                // يمكنك هنا إضافة منطق بديل إذا فشل إرسال الواتساب، مثل إرسال بريد إلكتروني
            }
        } else {
            Log::warning("لم يتم إرسال رسالة واتساب للمستخدم {$user->id} بعد تغيير الدور: لا يوجد رقم هاتف مسجل.");
        }


        return response()->json([
            'status' => true,
            'message' => 'تم تحديث دور المستخدم بنجاح! تم إرسال بريد إلكتروني للموافقة إلى المستخدم.',
            'user' => $user,
            'registration_role' => null
        ], 200);
    }



public function getPendingUsersWithRole()
{
    $authUser = auth()->user();

    if (!$authUser || $authUser->role !== 'admin') {
        return response()->json([
            'status' => false,
            'message' => 'Unauthorized. Only admins can access this resource.'
        ], 403);
    }

    $users = User::whereIn('status', ['Under_review', 'pending'])
        ->whereNotNull('Registration_role')
        ->get()
        ->map(function ($user) {
            switch ($user->Registration_role) {
                case 'trainer':
                    $user->profile = TrainersProfile::where('user_id', $user->id)->first();
                    break;
                case 'training_bags_trainers':
                    $user->profile = TrainingBagsTrainerProfile::where('user_id', $user->id)->first();
                    break;
                case 'training_providers':
                    $user->profile = TrainingProvidersProfile::where('user_id', $user->id)->first();
                    break;
                case 'hall':
                    $user->profile = HallProfile::where('user_id', $user->id)->first();
                    break;
                case 'other_service_provider':
                    $user->profile = OtherServiceProvider::where('user_id', $user->id)->first();
                    break;
                default:
                    $user->profile = null;
            }
            return $user;
        });

    return response()->json([
        'status' => true,
        'users' => $users
    ], 200);
}


public function changeUserStatus(Request $request, $id)
{
    $authUser = auth()->user();

    if (!$authUser || $authUser->role !== 'admin') {
        return response()->json([
            'status' => false,
            'message' => 'غير مصرح. فقط الأدمن يمكنه تغيير الحالة.'
        ], 403);
    }

    $validator = Validator::make($request->all(), [
        'status' => ['required', 'in:pending,approved,rejected'],
        'reason' => ['nullable', 'string', 'max:1000'], // ✅ الحقل الجديد
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => false,
            'message' => 'خطأ في التحقق من البيانات',
            'errors' => $validator->errors()
        ], 422);
    }

    $user = User::find($id);

    if (!$user) {
        return response()->json([
            'status' => false,
            'message' => 'المستخدم غير موجود.'
        ], 404);
    }

    $user->status = $request->status;
    $user->status_reason = $request->reason; // ✅ الحقل الجديد
    $user->save();

    return response()->json([
        'status' => true,
        'message' => 'تم تغيير حالة المستخدم بنجاح.',
        'user' => $user
    ], 200);
}



public function getUsersByStatus(Request $request)
{
    $authUser = auth()->user();

    // السماح فقط للأدمن بعرض المستخدمين حسب الحالة
    if (!$authUser || $authUser->role !== 'admin') {
        return response()->json([
            'status' => false,
            'message' => 'غير مصرح. فقط الأدمن يمكنه الوصول لهذه البيانات.'
        ], 403);
    }

    // تحقق من القيمة المطلوبة
    $validator = Validator::make($request->all(), [
        'status' => ['required', 'in:pending,approved,rejected'],
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => false,
            'message' => 'خطأ في التحقق من البيانات',
            'errors' => $validator->errors()
        ], 422);
    }

    // جلب المستخدمين حسب الحالة
    $users = User::where('status', $request->status)->get();

    return response()->json([
        'status' => true,
        'message' => 'تم جلب المستخدمين بنجاح حسب الحالة.',
        'data' => $users
    ], 200);
}



    public function getAuthenticatedUserWithProfile()
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'User not authenticated',
            ], 401);
        }

        // تحميل البروفايل حسب نوع المستخدم الحالي
        switch ($user->role ?? $user->Registration_role) {
            case 'trainer':
                $profile = TrainersProfile::where('user_id', $user->id)->first();
                break;
            case 'training_bags_trainers':
                $profile = TrainingBagsTrainerProfile::where('user_id', $user->id)->first();
                break;
            case 'training_providers':
                $profile = TrainingProvidersProfile::where('user_id', $user->id)->first();
                break;
            case 'hall':
                $profile = HallProfile::where('user_id', $user->id)->first();
                break;
            case 'other_service_provider':
                $profile = OtherServiceProvider::where('user_id', $user->id)->first();
                break;
            default:
                $profile = null;
        }

        // نجيب الاشتراكات اللي عاملها اليوزر الحالي
        // **التعديل الأول:** تم إزالة 'subscribable.user' لتجنب خطأ العلاقة المفقودة (RelationNotFoundException)
        $subscriptions = Payment::with('subscribable')
            ->where('user_id', $user->id) // هنا جبنا الاشتراكات اللي دفعها اليوزر الحالي
            ->get();

        // نضيف بيانات مزود الخدمة (صاحب البروفايل) جوه كل اشتراك
        // **التعديل الثاني:** تغيير منطق الـ map للحفاظ على جميع بيانات الدفع ودمج بيانات المالك
        $subscriptionsWithServiceProvider = $subscriptions->map(function ($subscription) use ($user) {
            
            $serviceProviderProfile = $subscription->subscribable;
            // هنا سيتم التحميل الكسول للعلاقة 'user' أو ستكون قيمتها null إذا لم تكن موجودة في النموذج المذكور
            $serviceProviderUser = $serviceProviderProfile->user ?? null;

            // 1. نبدأ بتحويل الاشتراك إلى مصفوفة (للحفاظ على جميع حقول الدفع)
            $subscriptionArray = $subscription->toArray();

            // 2. نجلب بيانات البروفايل (subscribable) والتي تم تحميلها مسبقاً
            $subscribableData = $serviceProviderProfile ? $serviceProviderProfile->toArray() : null;

            if ($serviceProviderUser && $subscribableData) {
                // 3. دمج بيانات المستخدم مالك الخدمة داخل الـ subscribable
                $subscribableData['service_owner_user'] = [
                    'id'    => $serviceProviderUser->id,
                    'name'  => $serviceProviderUser->name,
                    'email' => $serviceProviderUser->email,
                    'phone' => $serviceProviderUser->phone,
                ];

                // 4. استبدال الـ subscribable في مصفوفة الاشتراك بالنسخة المدمجة
                $subscriptionArray['subscribable'] = $subscribableData;
            } else {
                 // إذا لم يكن هناك بروفايل، نضمن أن القيمة هي null
                 $subscriptionArray['subscribable'] = null;
            }

            // 5. إضافة الإيميل ورقم الهاتف للمستخدم المشترك (المستخدم الحالي) كما كان في الكود الأصلي
            $subscriptionArray['user_email'] = $user->email;
            $subscriptionArray['user_phone'] = $user->phone;

            return $subscriptionArray;
        });

        return response()->json([
            'status' => true,
            'message' => 'تم جلب بيانات المستخدم والبروفايل والاشتراكات والخدمات بنجاح',
            'user' => $user,
            'profile' => $profile,
            'subscriptions' => $subscriptionsWithServiceProvider, // تم إرجاع الاشتراكات مع البيانات الجديدة
        ], 200);
    }

public function getUserWithProfileById($id)
{
    $user = \App\Models\User::find($id);

    if (!$user) {
        return response()->json([
            'status' => false,
            'message' => 'المستخدم غير موجود',
        ], 404);
    }

    $profile = null;
    $works = [];
    $subscribers = collect();
   $busySchedules = collect(); 

    switch ($user->role ?? $user->Registration_role) {
case 'trainer':
    $profile = \App\Models\TrainersProfile::with('category.mainCategory')
        ->where('user_id', $user->id)
        ->first();

    if ($profile) {
        $works = \App\Models\Course::with('hall')
            ->where('trainer_id', $profile->id)
            ->get();

        $courseIds = $works->pluck('id');

        $subscribers = \App\Models\Subscription::where('subscribable_type', \App\Models\Course::class)
            ->whereIn('subscribable_id', $courseIds)
            ->pluck('user_id');

        // ✅ نجيب كل المواعيد المحجوزة (paid أو pending_payment)
        $busySchedules = \App\Models\Subscription::where('subscribable_type', \App\Models\TrainersProfile::class)
            ->where('subscribable_id', $profile->id)
            ->whereIn('status', ['paid', 'pending_payment'])
            ->pluck('schedules')
            ->flatten(1); // نفك المصفوفة عشان يجيب مواعيد مباشرة
    } else {
        $busySchedules = collect();
    }
    break;


case 'training_bags_trainers':
    $profile = \App\Models\TrainingBagsTrainerProfile::with('category.mainCategory')->where('user_id', $user->id)->first();
    if ($profile) {
        $works = $profile->trainingBags;
        $bagIds = $works->pluck('id');
        $subscribers = \App\Models\Subscription::where('subscribable_type', \App\Models\TrainingBag::class)
            ->whereIn('subscribable_id', $bagIds)
            ->pluck('user_id');
    }
    break;


        case 'training_providers':
            $profile = \App\Models\TrainingProvidersProfile::where('user_id', $user->id)->first();
            if ($profile) {
                $works = $profile->services;
                $serviceIds = $works->pluck('id');
                $subscribers = \App\Models\Subscription::where('subscribable_type', \App\Models\TrainingProvidersService::class)
                    ->whereIn('subscribable_id', $serviceIds)
                    ->pluck('user_id');
            }
            break;

        case 'hall':
            $profile = \App\Models\HallProfile::where('user_id', $user->id)->first();
            if ($profile) {
                $works = \App\Models\Hall::where('user_id', $user->id)->get();
                $hallIds = $works->pluck('id');
                $subscribers = \App\Models\Subscription::where('subscribable_type', \App\Models\Hall::class)
                    ->whereIn('subscribable_id', $hallIds)
                    ->pluck('user_id');
            }
            break;


        case 'other_service_provider':
            $profile = \App\Models\OtherServiceProvider::with('category.mainCategory')->where('user_id', $user->id)->first();
            if ($profile) {
                $works = $profile->otherServices;
                $serviceIds = $works->pluck('id');
                $subscribers = \App\Models\Subscription::where('subscribable_type', \App\Models\OtherService::class)
                    ->whereIn('subscribable_id', $serviceIds)
                    ->pluck('user_id');
            }
            break;


        default:
            $profile = null;
            $works = [];
            $subscribers = collect();
    }

    return response()->json([
        'status' => true,
        'message' => 'تم جلب بيانات المستخدم والبروفايل والأعمال والمشتركين بنجاح',
        'user' => $user,
        'profile' => $profile,
        'works' => $works,
        'subscribers_ids' => $subscribers, 
       'busy_schedules' => $busySchedules,
     
    ], 200);
}

 

    /**
     * الحصول على معلومات المستخدم من جوجل ومعالجتها.
     *
     * @return \Illuminate\Http\JsonResponse
     */
 public function loginWithGoogle(Request $request)
{
    $accessToken = $request->input('token');

    // call google API to get user info
    $client = new \GuzzleHttp\Client();
    $response = $client->get('https://www.googleapis.com/oauth2/v3/userinfo', [
        'headers' => [
            'Authorization' => 'Bearer ' . $accessToken,
        ]
    ]);

    $googleUser = json_decode($response->getBody(), true);

    if (!isset($googleUser['email'])) {
        return response()->json(['error' => 'Unable to get Google user info'], 401);
    }

    $email = $googleUser['email'];
    $name = $googleUser['name'] ?? '';

    // check if user exists
    $user = User::where('email', $email)->first();

    if (!$user) {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make(Str::random(16)),
        ]);
    }

    $token = $user->createToken('auth_token')->plainTextToken;

    return response()->json([
        'token' => $token,
        'user' => $user
    ]);
}



}
