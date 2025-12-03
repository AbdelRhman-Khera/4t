<?php

namespace App\Http\Controllers;

use App\Models\HallReservation;
use Illuminate\Http\Request;
use App\Models\Subscription;
use App\Models\Hall;
use App\Models\TrainersProfile;
use App\Models\TrainingBagsTrainerProfile;
use App\Models\TrainingProvidersProfile;
use App\Models\OtherServiceProvider;
use App\Models\User;
use App\Models\Course; 
use App\Models\TrainingBag; 
use App\Models\TrainingProvidersService; 
use App\Models\OtherService; 
use App\Services\WhatsAppService;
use App\Models\Payment;


class SubscriptionController extends Controller
{
  
    public function getAllSubscriptions(Request $request)
    {
        // التحقق من صلاحية المستخدم (يجب أن يكون 'admin')
        if ($request->user()->role !== 'admin') {
            return response()->json([
                'status' => false,
                'message' => 'غير مصرح لك بالوصول إلى هذه الصفحة.'
            ], 403);
        }

        // بدء الاستعلام على نموذج Subscription
        $query = Subscription::with('user', 'subscribable');

        // الفلترة حسب حالة الاشتراك (paid, pending, canceled, etc.)
        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        // الفلترة حسب نوع الخدمة (مثل App\Models\Course, App\Models\Hall)
        if ($request->has('type')) {
            $query->where('subscribable_type', 'App\\Models\\' . $request->input('type'));
        }

        // البحث حسب معرف المستخدم
        if ($request->has('user_id')) {
            $query->where('user_id', $request->input('user_id'));
        }

        // البحث حسب معرف الخدمة
        if ($request->has('service_id')) {
            $query->where('subscribable_id', $request->input('service_id'));
        }

        // تطبيق الترقيم (Pagination)
        $subscriptions = $query->paginate(15); // يمكنك تغيير عدد النتائج في كل صفحة

        return response()->json([
            'status' => true,
            'subscriptions' => $subscriptions
        ]);
    }

 

  //* عرض جميع الاشتراكات لمستخدم معين.

public function getUserSubscriptions($userId)
{
    $user = \App\Models\User::find($userId);

    if (!$user) {
        return response()->json([
            'status' => false,
            'message' => 'المستخدم غير موجود.'
        ], 404);
    }

    // جلب الاشتراكات مع بيانات المستخدم والخدمة المشترك فيها
    $subscriptions = $user->subscriptions()
        ->with(['user', 'subscribable'])
        ->get();

    return response()->json([
        'status' => true,
        'user_id' => $user->id,
        'subscriptions' => $subscriptions
    ]);
}


    // عرض الخدمات التي اشترك بها المستخدم
    public function mySubscriptions()
    {
        $user = auth()->user();

        $subscriptions = $user->subscriptions()->with('subscribable')->get();

        return response()->json([
            'status' => true,
            'subscriptions' => $subscriptions
        ]);
    }

    // إلغاء الاشتراك
/**
     * إلغاء الاشتراك من قبل المسؤول مع إرسال إشعارات.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $userId
     * @return \Illuminate\Http\JsonResponse
     */
    public function unsubscribe(Request $request, $userId)
    {
        $authUser = $request->user();

        // التحقق إن الأدمن فقط هو اللي يقدر يلغي
        if ($authUser->role !== 'admin') {
            return response()->json(['message' => 'غير مصرح لك بإلغاء الاشتراك'], 403);
        }

        // التحقق من البيانات
        $request->validate([
            'subscribable_type' => 'required|string',
            'subscribable_id'   => 'required|integer',
        ]);

        // البحث عن الاشتراك
        $subscription = \App\Models\Subscription::where('user_id', $userId)
            ->where('subscribable_type', $request->subscribable_type)
            ->where('subscribable_id', $request->subscribable_id)
            ->first();

        if (!$subscription) {
            return response()->json(['message' => 'الاشتراك غير موجود'], 404);
        }

        // جلب بيانات المستخدم الذي تم إلغاء اشتراكه
        $user = User::find($userId);
        $service = null;
        $owner = null;

        // جلب بيانات الخدمة وصاحبها
        $type = $subscription->subscribable_type;
        $id = $subscription->subscribable_id;

        // Load the service with its relevant owner relationship
   switch ($type) {
    case TrainersProfile::class:
        $service = TrainersProfile::with('user')->find($id);
        $owner = $service->user ?? null;
        break;

    case TrainingBagsTrainerProfile::class:  // ✅ مضافة
        $service = TrainingBagsTrainerProfile::with('user')->find($id);
        $owner = $service->user ?? null;
        break;

    case Hall::class:
        $service = Hall::with('hallProfile.user')->find($id);
        $owner = $service->hallProfile->user ?? null;
        break;

    case Course::class:
        $service = Course::with('trainer.user')->find($id);
        $owner = $service->trainer->user ?? null;
        break;

    case TrainingBag::class:
        $service = TrainingBag::with('trainingBagsTrainerProfile.user')->find($id);
        $owner = $service->trainingBagsTrainerProfile->user ?? null;
        break;

    case TrainingProvidersService::class:
        $service = TrainingProvidersService::with('trainingProvidersProfile.user')->find($id);
        $owner = $service->trainingProvidersProfile->user ?? null;
        break;

    case OtherService::class:
        $service = OtherService::with('otherServiceProvider.user')->find($id);
        $owner = $service->otherServiceProvider->user ?? null;
        break;
}


        // تحديث حالة الاشتراك إلى 'pending' أو 'canceled' حسب المنطق
        $subscription->status = 'pending'; // أو 'canceled'
        $subscription->save();

        // إرسال رسالة واتساب للمستخدم
        if ($user && ($user->phone_number ?? $user->phone)) {
            $userPhone = $user->phone_number ?? $user->phone;
            $userMsg = "🚫 تم إلغاء اشتراكك من خدمة " . class_basename($type) . " (ID: {$id}) بواسطة الإدارة. إذا كان لديك استفسار، يرجى التواصل مع الدعم الفني.";
            
            try {
                // استخدام Job لإرسال الرسالة بشكل غير متزامن
                dispatch(new \App\Jobs\SendWhatsAppMessage($userPhone, $userMsg))->afterResponse();
                \Log::info("WhatsApp message to user {$user->name} scheduled successfully for unsubscribe.");
            } catch (\Throwable $e) {
                \Log::error("WhatsApp Error sending unsubscribe message to user: " . $e->getMessage(), ['phone' => $userPhone]);
            }
        }

        // إرسال رسالة واتساب لصاحب الخدمة
        if ($owner && ($owner->phone_number ?? $owner->phone)) {
            $ownerPhone = $owner->phone_number ?? $owner->phone;
            $ownerMsg = "🚫 تم إلغاء اشتراك المستخدم {$user->name} في خدمتك " . class_basename($type) . " (ID: {$id}) بواسطة الإدارة.";
            
            try {
                dispatch(new \App\Jobs\SendWhatsAppMessage($ownerPhone, $ownerMsg))->afterResponse();
                \Log::info("WhatsApp message to owner {$owner->name} scheduled successfully for unsubscribe.");
            } catch (\Throwable $e) {
                \Log::error("WhatsApp Error sending unsubscribe message to owner: " . $e->getMessage(), ['phone' => $ownerPhone]);
            }
        }

        return response()->json(['message' => 'تم إلغاء الاشتراك بنجاح. تم إرسال إشعارات إلى المستخدم وصاحب الخدمة.']);
    }




public function subscribersByProfileId(Request $request)
{
    $request->validate([
        'profile_id' => 'required|integer',
    ]);

    $profileId = $request->profile_id;
    $allSubscribers = collect();

    // أنواع الخدمات المرتبطة بكل نوع بروفايل
    $profileServiceMap = [
        [\App\Models\TrainersProfile::class, 'id'], // TrainersProfile
        [\App\Models\Course::class, 'trainer_id'], // دورات
        [\App\Models\TrainingBagsTrainerProfile::class, 'id'], // بروفايلات الحقائب
        [\App\Models\TrainingBag::class, 'training_bags_trainer_id'], // حقائب التدريب
        [\App\Models\TrainingProvidersService::class, 'training_provider_profile_id'], // خدمات مزود التدريب
        [\App\Models\Hall::class, 'user_id'], // 
        [\App\Models\OtherServiceProvider::class, 'id'],
        [\App\Models\OtherService::class, 'other_service_provider_id'], // خدمات أخرى
    ];
  
    foreach ($profileServiceMap as [$model, $column]) {
        $serviceIds = $model::where($column, $profileId)->pluck('id');

        if ($serviceIds->isNotEmpty()) {
            $subs = \App\Models\Subscription::with('user')
                ->where('subscribable_type', $model)
                ->whereIn('subscribable_id', $serviceIds)
                ->get();

            $allSubscribers = $allSubscribers->merge($subs);
        }
    }

    if ($allSubscribers->isEmpty()) {
        return response()->json(['message' => 'لا توجد خدمات أو مشتركين لهذا البروفايل'], 404);
    }

    return response()->json([
        'status' => true,
        'subscribers' => $allSubscribers
    ]);
}

   // الاشتراك في خدمة
    // الاشتراك في خدمة
    public function subscribeWithPayment(Request $request)
    {
        $request->validate([
            'subscribable_type' => 'required|string',
            'subscribable_id' => 'required|integer',
            'amount' => 'required|numeric|min:1',
            'card_number' => 'required|string|max:16',
            'name_on_card' => 'required|string|max:100',
            'month' => 'required|string|size:2',
            'year' => 'required|string|size:2',
            'cvv' => 'required|string|max:4',
            'phone' => 'nullable|string|max:15',
            'description' => 'nullable|string|max:1000',
     		'start_date' => 'required|date_format:Y-m-d H:i:s',	
			'end_date' => 'required|date_format:Y-m-d H:i:s|after_or_equal:start_date',
          'num_of_days' => 'required|integer|min:1',
          'start_time' => 'required|date_format:H:i',
          'end_time' => 'required|date_format:H:i|after:start_time',
            'city' => 'required|string|max:255',
                  'schedules' => 'required|array|min:1',
            'schedules.*.date' => 'required|date_format:Y-m-d',
            'schedules.*.start_time' => 'required|date_format:H:i',
            'schedules.*.end_time' => 'required|date_format:H:i|after:schedules.*.start_time',
          
        ]);
      foreach ($request->schedules as $schedule) {
    if (strtotime($schedule['end_time']) <= strtotime($schedule['start_time'])) {
        return response()->json([
            'message' => "وقت النهاية يجب أن يكون بعد وقت البداية لكل تاريخ.",
            'schedule' => $schedule
        ], 422);
    }
        }   

$user = auth()->user();

if (!$user) {
    return response()->json(['message' => 'غير مصرح لك. الرجاء تسجيل الدخول أولاً.'], 401);
}

$type = $request->subscribable_type;
$id = $request->subscribable_id;

/*
$existingSubscription = $user->subscriptions()
    ->where('subscribable_type', $type)
    ->where('subscribable_id', $id)
    ->where('status', 'paid')
    ->first();

if ($existingSubscription) {
    return response()->json([
        'message' => 'أنت مشترك بالفعل في هذه الخدمة ✅',
        'redirect_url' => 'https://sptraining.sa/AlreadySubscribed',
    ], 200);
}
*/
      
        $type = $request->subscribable_type;
        $id = $request->subscribable_id;

        $allowedTypes = [
            \App\Models\Hall::class,
            \App\Models\Course::class,
            \App\Models\TrainingBag::class,
            \App\Models\TrainingProvidersService::class,
            \App\Models\OtherService::class,
            \App\Models\TrainersProfile::class,
            \App\Models\OtherServiceProvider::class,            
            \App\Models\TrainingBagsTrainerProfile::class,  
        ];

        if (!in_array($type, $allowedTypes)) {
            return response()->json(['message' => 'نوع الخدمة غير صالح'], 400);
        }

        $service = $type::find($id);
        if (!$service) {
            return response()->json(['message' => 'الخدمة غير موجودة'], 404);
        }

        $secretKey = env('MOYASAR_SECRET');
        $amountHalala = $request->amount * 100;
        $description = 'Subscription Payment for ' . class_basename($type) . ' ID: ' . $id;

        $paymentResponse = $this->makeMoyasarPayment($request, $secretKey, $amountHalala, 'SAR', $description);

        if (isset($paymentResponse['status'])) {
            if ($paymentResponse['status'] === 'initiated' && isset($paymentResponse['source']['transaction_url'])) {
                // حفظ سجل الدفع الأولي بحالة 'initiated'
                try {
                    Payment::create([
                        'user_id' => $user->id,
                        'transaction_id' => $paymentResponse['id'],
                        'status' => $paymentResponse['status'],
                        'amount' => $request->amount,
                        'currency' => $paymentResponse['currency'],
                        'card_last4' => substr($request->card_number, -4),
                        'name_on_card' => $request->name_on_card,
                        'phone' => $request->phone,
                        'gateway_response' => $paymentResponse,
                        'subscribable_type' => $type,
                        'subscribable_id' => $id,
                       'description' => $request->description ?? ($service->description ?? null),
                       'start_date' => $request->start_date,
                       'end_date' => $request->end_date,
                       'num_of_days' => $request->num_of_days,
                        'start_time' => $request->start_time,
                       'end_time' => $request->end_time,
                    'schedules' => $request->schedules,
                        'city' => $request->city,
              ]);
                } catch (\Exception $e) {
                    \Log::error('Error saving initiated payment to DB: ' . $e->getMessage(), ['payment_response' => $paymentResponse]);
                }

                // إرجاع رابط المصادقة للواجهة الأمامية
                return response()->json([
                    'message' => 'يتطلب الدفع مصادقة إضافية. يرجى إعادة توجيه المستخدم.',
                    'status' => 'requires_3d_secure',
                    'redirect_url' => $paymentResponse['source']['transaction_url'],
                    'moyasar_payment_id' => $paymentResponse['id'], // مفيد لتتبع الدفع
                ], 202); // 202 Accepted للإشارة إلى أن المعاملة قيد التنفيذ
            } elseif ($paymentResponse['status'] === 'paid') {
                // إذا تم الدفع بنجاح مباشرة (بدون 3D Secure أو بعد إكمالها آلياً)
                try {
                    $payment = Payment::create([
                        'user_id' => $user->id,
                        'transaction_id' => $paymentResponse['id'],
                        'status' => $paymentResponse['status'],
                        'amount' => $request->amount,
                        'currency' => $paymentResponse['currency'],
                        'card_last4' => substr($request->card_number, -4),
                        'name_on_card' => $request->name_on_card,
                        'phone' => $request->phone,
                        'gateway_response' => $paymentResponse,
                        'subscribable_type' => $type,
                        'subscribable_id' => $id,
                        'description' => $request->description ?? ($service->description ?? null),
                               'start_date' => $request->start_date,
                  'end_date' => $request->end_date,
                  'num_of_days' => $request->num_of_days,
                   'start_time' => $request->start_time,
                   'end_time' => $request->end_time,
                           'schedules' => $request->schedules,
                         'city' => $request->city,
              ]);
                   $subscription = $user->subscriptions()->create([
                  'subscribable_type' => $type,
                  'subscribable_id' => $id,
                  'status' => 'paid',
                  'payment_id' => $payment->id,
                  'description' => $request->description ?? ($service->description ?? null),
                  'start_date' => $request->start_date,
                  'end_date' => $request->end_date,
                  'num_of_days' => $request->num_of_days,
                   'start_time' => $request->start_time,
                   'end_time' => $request->end_time,
                   'city' => $request->city,
                    'schedules' => $request->schedules,
              ]);


                    // إرسال رسالة واتساب لصاحب الخدمة بعد الدفع الناجح
                    $owner = null;
                    // Dynamically load the service with its relevant owner relationship
                    switch ($type) {
                            case \App\Models\OtherServiceProvider::class:
                            $service = \App\Models\OtherServiceProvider::with('user')->find($id);
                            $owner = $service->user ?? null;
                            break;

                        case \App\Models\TrainingBagsTrainerProfile::class:
                            $service = \App\Models\TrainingBagsTrainerProfile::with('user')->find($id);
                            $owner = $service->user ?? null;
                            break;

                          case \App\Models\TrainersProfile::class:
                              $service = \App\Models\TrainersProfile::with('user')->find($id);
                              $owner = $service->user ?? null;
                              break;
                        case Hall::class:
                            $service = Hall::with('hallProfile.user')->find($id);
                            $owner = $service->hallProfile->user ?? null;
                            break;
                        case Course::class:
                            $service = Course::with('trainer.user')->find($id);
                            $owner = $service->trainer->user ?? null;
                            break;
                        case TrainingBag::class:
                            $service = TrainingBag::with('trainingBagsTrainerProfile.user')->find($id);
                            $owner = $service->trainingBagsTrainerProfile->user ?? null;
                            break;
                        case TrainingProvidersService::class:
                            $service = TrainingProvidersService::with('trainingProvidersProfile.user')->find($id);
                            $owner = $service->trainingProvidersProfile->user ?? null;
                            break;
                        case OtherService::class:
                            $service = OtherService::with('otherServiceProvider.user')->find($id);
                            $owner = $service->otherServiceProvider->user ?? null;
                            break;
                    }

                  if ($owner) {
    if ($owner->phone_number ?? $owner->phone) {
        $phone = $owner->phone_number ?? $owner->phone;
        $msg = "✅ تم اشتراك المستخدم {$user->name} في خدمتك (ID: {$id}) والدفع تم بنجاح.";

        try {
            dispatch(new \App\Jobs\SendWhatsAppMessage($phone, $msg))->afterResponse();
            \Log::info("✅ تمت جدولة إرسال رسالة واتساب إلى {$phone}");
        } catch (\Throwable $e) {
            \Log::error("WhatsApp Error: " . $e->getMessage(), [
                'phone' => $phone,
                'message' => $msg,
            ]);
        }
    } else {
        \Log::info("لم يتم إرسال رسالة: المالك موجود لخدمة من نوع {$type} ID: {$id} ولكن لا يوجد رقم هاتف مسجل.");
    }
} else {
    \Log::info("لم يتم إرسال رسالة: لم يتم العثور على مالك لخدمة من نوع {$type} ID: {$id}.");
}

                    return response()->json([
                        'message' => 'تم الدفع والاشتراك بنجاح ✅',
                        'subscription' => $subscription,
                        'payment_record' => $payment,
                        'redirect_url' => 'https://sptraining.sa/PaymentSuccess', // إعادة توجيه مباشر للنجاح
                    ]);
                } catch (\Exception $e) {
                    \Log::error('Error saving payment or subscription to DB after successful Moyasar payment: ' . $e->getMessage(), [
                        'payment_response' => $paymentResponse, 'user_id' => $user->id, 'subscribable_type' => $type, 'subscribable_id' => $id,
                    ]);
                    return response()->json([
                        'message' => 'تم الدفع بنجاح ولكن حدث خطأ أثناء تسجيل الاشتراك. الرجاء التواصل مع الدعم الفني.',
                        'payment' => $paymentResponse,
                        'redirect_url' => 'https://sptraining.sa/PaymentFailed', // إعادة توجيه للفشل في حالة خطأ DB
                    ], 500);
                }
            }
        }

        // إذا لم يكن status لا 'initiated' ولا 'paid' (أي فشل)
        \Log::error('Moyasar Payment Failed with unexpected status', ['response' => $paymentResponse, 'user_id' => $user->id, 'subscribable_type' => $type, 'subscribable_id' => $id]);
        return response()->json([
            'message' => 'فشل الدفع. الرجاء المحاولة لاحقاً أو التواصل مع الدعم الفني.',
            'details' => $paymentResponse['response'] ?? 'No specific details available',
            'redirect_url' => 'https://sptraining.sa/PaymentFailed', // إعادة توجيه للفشل العام
        ], 400);
    }

    protected function makeMoyasarPayment(Request $request, $secretKey, $amount, $currency, $description)
    {
        $metadata = [
            'subscribable_type' => $request->subscribable_type,
            'subscribable_id' => $request->subscribable_id,
            'user_id' => auth()->id(),
            'card_last4' => substr($request->card_number, -4),
            'phone' => $request->phone,
            'site_url' => url('/')
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api.moyasar.com/v1/payments");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
            'amount' => $amount,
            'currency' => $currency,
            'description' => $description,
            // هذا هو الـ callback_url لـ Webhook (الخادم إلى الخادم)
            'callback_url' => 'https://api.sptraining.sa/api/handleWebhook',
            // هذا هو الـ return_url لإعادة توجيه متصفح المستخدم بعد 3D Secure
            'return_url' => 'https://sptraining.sa/payment-result',
            'source' => [
                'type' => 'creditcard',
                'name' => $request->name_on_card,
                'number' => $request->card_number,
                'cvc' => $request->cvv,
                'month' => $request->month,
                'year' => $request->year,
            ],
            'metadata' => array_filter($metadata)
        ]));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_USERPWD, $secretKey . ":");

        $response = curl_exec($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $decodedResponse = json_decode($response, true);

        if ($decodedResponse === null && json_last_error() !== JSON_ERROR_NONE) {
            \Log::error('Moyasar API: Failed to decode JSON response', ['raw_response' => $response, 'http_code' => $httpcode]);
            return ['status' => 'failed', 'response' => ['message' => 'Invalid JSON response from Moyasar']];
        }

        return $decodedResponse;
    }

public function requestTrainer(Request $request)
{
    $request->validate([
        'subscribable_type' => 'required|string',
        'subscribable_id' => 'required|integer',
        'description' => 'nullable|string|max:1000',
        'start_date' => 'required|date_format:Y-m-d H:i:s',
        'end_date' => 'required|date_format:Y-m-d H:i:s|after_or_equal:start_date',
        'num_of_days' => 'required|integer|min:1',
        'start_time' => 'required|date_format:H:i',
        'end_time' => 'required|date_format:H:i|after:start_time',
        'city' => 'required|string|max:255',
        'schedules' => 'nullable|array',
        'schedules.*.date' => 'required_with:schedules|date_format:Y-m-d',
        'schedules.*.start_time' => 'required_with:schedules|date_format:H:i',
        'schedules.*.end_time' => 'required_with:schedules|date_format:H:i|after:schedules.*.start_time',
    ]);

    // ✅ توليد التواريخ تلقائيًا بين البداية والنهاية لو المستخدم ما أرسلها
    if (empty($request->schedules)) {
        $schedules = [];
        $startDate = \Carbon\Carbon::parse($request->start_date)->startOfDay();
        $endDate = \Carbon\Carbon::parse($request->end_date)->startOfDay();

        while ($startDate->lte($endDate)) {
            $schedules[] = [
                'date' => $startDate->format('Y-m-d'),
                'start_time' => $request->start_time,
                'end_time' => $request->end_time,
            ];
            $startDate->addDay();
        }

        $request->merge(['schedules' => $schedules]);
    }

    // ✅ التحقق من صحة أوقات البداية والنهاية داخل كل يوم
    foreach ($request->schedules as $schedule) {
        if (strtotime($schedule['end_time']) <= strtotime($schedule['start_time'])) {
            return response()->json([
                'message' => "وقت النهاية يجب أن يكون بعد وقت البداية لكل تاريخ.",
                'schedule' => $schedule
            ], 422);
        }
    }

    $user = auth()->user();
    if (!$user) {
        return response()->json(['message' => 'غير مصرح لك. الرجاء تسجيل الدخول أولاً.'], 401);
    }

    $type = $request->subscribable_type;
    $id = $request->subscribable_id;

    $allowedTypes = [
        \App\Models\Hall::class,
        \App\Models\Course::class,
        \App\Models\TrainingBag::class,
        \App\Models\TrainingProvidersService::class,
        \App\Models\OtherService::class,
        \App\Models\TrainersProfile::class,
        \App\Models\OtherServiceProvider::class,
        \App\Models\TrainingBagsTrainerProfile::class,
    ];

    if (!in_array($type, $allowedTypes)) {
        return response()->json(['message' => 'نوع الخدمة غير صالح'], 400);
    }

    $service = $type::find($id);
    if (!$service) {
        return response()->json(['message' => 'الخدمة غير موجودة'], 404);
    }

// ✅ التحقق من الحجز المتداخل للقاعة فقط
if ($type === \App\Models\Hall::class) {
    // القاعة: start_date و end_date يشملان الوقت
    $newStart = \Carbon\Carbon::parse($request->start_date);
    $newEnd = \Carbon\Carbon::parse($request->end_date);

    $conflict = \App\Models\HallReservation::where('hall_id', $id)
        ->where('payment_status', '!=', 'cancelled') // لو عندك حالة إلغاء
        ->where(function($q) use ($newStart, $newEnd) {
            $q->whereRaw("CONCAT(date, ' ', start_time) < ?", [$newEnd])
              ->whereRaw("CONCAT(date, ' ', end_time) > ?", [$newStart]);
        })
        ->exists();

    if ($conflict) {
        return response()->json([
            'message' => "القاعة محجوزة بالفعل في هذه الفترة",
        ], 422);
    }
}

// ✅ باقي الخدمات: التحقق زي ما هو على schedules
if ($type !== \App\Models\Hall::class && !empty($request->schedules)) {
    foreach ($request->schedules as $schedule) {
        $exists = \App\Models\Subscription::where('subscribable_type', $type)
            ->where('subscribable_id', $id)
            ->whereIn('status', ['paid', 'pending_payment'])
            ->whereJsonContains('schedules', [
                'date' => $schedule['date'],
                'start_time' => $schedule['start_time'],
                'end_time' => $schedule['end_time'],
            ])
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => "المدرب/الخدمة محجوز بالفعل في هذا الوقت",
                'conflict_schedule' => $schedule,
            ], 422);
        }
    }
}

    // ✅ إنشاء الاشتراك لو مفيش تعارض
    $subscription = $user->subscriptions()->create([
        'subscribable_type' => $type,
        'subscribable_id' => $id,
        'status' => 'pending',
        'description' => $request->description ?? ($service->description ?? null),
        'start_date' => $request->start_date,
        'end_date' => $request->end_date,
        'num_of_days' => $request->num_of_days,
        'start_time' => $request->start_time,
        'end_time' => $request->end_time,
        'city' => $request->city,
        'schedules' => $request->schedules,
    ]);

    // ✅ لو الخدمة قاعة، نحفظ حجز كمان
    if ($type === \App\Models\Hall::class) {
        foreach ($request->schedules as $schedule) {
            \App\Models\HallReservation::create([
                'hall_id' => $id,
                'trainer_id' => $request->trainer_id ?? null,
                'training_bags_trainer_id' => $request->training_bags_trainer_id ?? null,
                'user_id' => $user->id,
                'date' => $schedule['date'],
                'start_time' => $schedule['start_time'],
                'end_time' => $schedule['end_time'],
                'payment_status' => 'pending',
            ]);
        }
    }

    return response()->json([
        'message' => 'تم إنشاء طلب الاشتراك والحجز بنجاح ✅',
        'subscription' => $subscription,
    ]);
}


   public function indexrequestTrainer(Request $request)
    {
        $user = auth()->user(); // تم التعديل لاستخدام الدالة المساعدة auth()

        if (!$user) {
            return response()->json(['message' => 'غير مصرح لك. الرجاء تسجيل الدخول أولاً.'], 401);
        }

        // لو المستخدم الحالي مزود خدمة (مدرب، قاعة، مزود خدمات آخر ...)
        if (in_array($user->role, ['trainer', 'hall', 'other_service_provider', 'training_providers', 'training_bags_trainers'])) {
            // الاشتراكات اللي جاية للـ provider (يعني العملاء اللي اشتركوا عنده)
            $subscriptions = Subscription::whereHas('subscribable', function ($q) use ($user) {
                // نبحث عن الاشتراكات المرتبطة بـ user_id للمزود في جدول البروفايل/الخدمة
                $q->where('user_id', $user->id);
            })
            ->with(['user', 'subscribable']) // نجيب بيانات العميل + البروفايل/الخدمة
            ->latest()
            ->get();

            $formattedSubscriptions = $subscriptions->map(function ($subscription) {
                // نبدأ بتحويل الاشتراك إلى مصفوفة للحفاظ على جميع بيانات الدفع الأصلية
                $subscriptionArray = $subscription->toArray();

                // إضافة بيانات العميل (المشترك)
                if ($subscription->user) {
                    $subscriptionArray['customer'] = $subscription->user->only(['id', 'name', 'email', 'phone']);
                } else {
                    $subscriptionArray['customer'] = null;
                }
                
                // تعديل الـ subscribable لضمان أنها تحتوي على بيانات البروفايل الأصلية
                $subscriptionArray['subscribable'] = $subscription->subscribable ? $subscription->subscribable->toArray() : null;

                // إزالة العلاقة user المحملة مسبقاً لمنع التكرار
                unset($subscriptionArray['user']);

                return $subscriptionArray;
            });

        } else {
            // لو المستخدم عادي → نشوف هو اشترك عند مين (العملاء اللي اشتركوا)
            $subscriptions = $user->subscriptions()
                ->with(['subscribable']) // نجيب البروفايل أو الخدمة فقط
                ->latest()
                ->get();
                
            $formattedSubscriptions = $subscriptions->map(function ($subscription) use ($user) {
                // نبدأ بتحويل الاشتراك إلى مصفوفة للحفاظ على جميع بيانات الدفع الأصلية
                $subscriptionArray = $subscription->toArray();
                
                $serviceProviderProfile = $subscription->subscribable;

                $serviceProviderUser = null;
                // التحميل الكسول (Lazy Loading) لبيانات مالك الخدمة مع استخدام try-catch 
                // لضمان عدم حدوث crash في حال عدم وجود العلاقة 'user' في أحد نماذج الـ subscribable (مثل TrainingProvidersService)
                if ($serviceProviderProfile) {
                    try {
                        $serviceProviderUser = $serviceProviderProfile->user;
                    } catch (\Illuminate\Database\Eloquent\RelationNotFoundException $e) {
                        // في حال عدم وجود العلاقة، نترك $serviceProviderUser كـ null ونستمر
                        // يمكن طباعة خطأ للمطور هنا إن لزم الأمر: error_log("Missing 'user' relationship on model: " . get_class($serviceProviderProfile));
                    }
                }
                
                $subscribableData = $serviceProviderProfile ? $serviceProviderProfile->toArray() : null;

                if ($serviceProviderUser && $subscribableData) {
                    // دمج بيانات المستخدم مالك الخدمة داخل الـ subscribable
                    $subscribableData['service_owner_user'] = $serviceProviderUser->only(['id', 'name', 'email', 'phone']);
                    $subscriptionArray['subscribable'] = $subscribableData;
                } else {
                    $subscriptionArray['subscribable'] = $subscribableData;
                }

                // إضافة بيانات المستخدم المشترك (اليوزر الحالي)
                $subscriptionArray['subscriber_email'] = $user->email;
                $subscriptionArray['subscriber_phone'] = $user->phone;
                
                // إزالة العلاقة user المحملة مسبقاً (إن وجدت)
                unset($subscriptionArray['user']);

                return $subscriptionArray;
            });
        }

        return response()->json([
            'message' => 'تم جلب الطلبات بنجاح ✅',
            'subscriptions' => $formattedSubscriptions,
        ]);
    }
  

public function getServiceDetails(Request $request)
{
    $request->validate([
        'subscribable_type' => 'required|string',
        'subscribable_id' => 'required|integer',
    ]);

    $type = $request->subscribable_type;
    $id = $request->subscribable_id;

    // قائمة الأنواع المسموح بها
    $allowedTypes = [
      \App\Models\TrainersProfile::class,
        \App\Models\Course::class,
        \App\Models\TrainingBag::class,
        \App\Models\TrainingProvidersService::class,
        \App\Models\OtherService::class,
        \App\Models\Hall::class,
        \App\Models\OtherServiceProvider::class, // ✅ مضافة
    \App\Models\TrainingBagsTrainerProfile::class, // ✅ مضافة
      
    ];

    // التحقق من النوع
    if (!in_array($type, $allowedTypes)) {
        return response()->json(['message' => 'نوع الخدمة غير صالح'], 400);
    }

    // جلب العنصر
    $service = $type::find($id);

    if (!$service) {
        return response()->json(['message' => 'الخدمة غير موجودة'], 404);
    }

    return response()->json([
        'status' => true,
        'service' => $service,
    ]);
}





public function handleWebhook(Request $request)
{
    $secret = env('MOYASAR_WEBHOOK_SECRET', 'my-secret-123');
    $signature = $request->header('X-Signature');

    $payload = $request->all();
    \Log::info('Moyasar Webhook Received:', $payload);

    $paymentIdFromWebhook = null;
    $paymentStatusFromWebhook = null;
    $fullMoyasarResponse = $payload;

    if ($request->isMethod('GET') && $request->has('id') && $request->has('status')) {
        $paymentIdFromWebhook = $request->query('id');
        $paymentStatusFromWebhook = $request->query('status');
        \Log::info('Moyasar Webhook: Detected browser redirect via GET request.', ['query_params' => $request->query()]);
    } elseif (isset($payload['data']) && is_array($payload['data'])) {
        $paymentIdFromWebhook = $payload['data']['id'] ?? null;
        $paymentStatusFromWebhook = $payload['data']['status'] ?? null;
        $fullMoyasarResponse = $payload['data'];
        \Log::info('Moyasar Webhook: Detected POST webhook.', ['payload_data' => $payload['data']]);
    } else {
        $paymentIdFromWebhook = $payload['id'] ?? null;
        $paymentStatusFromWebhook = $payload['status'] ?? null;
        \Log::info('Moyasar Webhook: Detected POST webhook (root level).', ['payload' => $payload]);
    }

    if (!$paymentIdFromWebhook || !$paymentStatusFromWebhook) {
        \Log::warning('Moyasar Webhook: Missing essential data after parsing payload', ['payload' => $payload]);
        if ($request->isMethod('GET')) {
            return redirect('https://sptraining.sa/PaymentFailed');
        }
        return response()->json(['message' => 'Invalid webhook payload - Missing ID or Status'], 400);
    }

    $payment = Payment::where('transaction_id', $paymentIdFromWebhook)->first();

    if (!$payment) {
        \Log::warning('Moyasar Webhook: Payment record not found for transaction_id', ['transaction_id' => $paymentIdFromWebhook, 'payload' => $payload]);
        if ($request->isMethod('GET')) {
            $redirectUrl = ($paymentStatusFromWebhook === 'paid') ? 'https://sptraining.sa/PaymentSuccess' : 'https://sptraining.sa/PaymentFailed';
            return redirect($redirectUrl);
        }
        return response()->json(['message' => 'Payment record not found for this transaction ID, but webhook received.'], 200);
    }

    if ($payment->status !== $paymentStatusFromWebhook) {
        $payment->status = $paymentStatusFromWebhook;
        if ($request->isMethod('POST')) {
            $payment->gateway_response = $fullMoyasarResponse;
        }
        $payment->save();
        \Log::info("Payment {$payment->id} status updated to {$paymentStatusFromWebhook}.");
    }

    if ($paymentStatusFromWebhook === 'paid') {
        $subscription = Subscription::where('payment_id', $payment->id)->first();

        if (!$subscription) {
            try {
                $user = User::find($payment->user_id);
                if ($user) {
                    $subscription = $user->subscriptions()->create([
                        'subscribable_type' => $payment->subscribable_type,
                        'subscribable_id'   => $payment->subscribable_id,
                        'status'            => 'paid',
                        'payment_id'        => $payment->id,
                        'description'       => $payment->description,
                        'start_date'        => $payment->start_date,
                        'end_date'          => $payment->end_date,
                        'num_of_days'       => $payment->num_of_days,
                        'start_time'        => $payment->start_time,
                        'end_time'          => $payment->end_time,
                        'city'              => $payment->city,
                    ]);

                    // إرسال رسالة واتساب لصاحب الخدمة
                    $type = $payment->subscribable_type;
                    $serviceId = $payment->subscribable_id;
                    $service = null;
                    $owner = null;

                    switch ($type) {
                        case TrainersProfile::class:
                            $service = TrainersProfile::with('user')->find($serviceId);
                            $owner = $service->user ?? null;
                            break;
                        case OtherServiceProvider::class:
                            $service = OtherServiceProvider::with('user')->find($serviceId);
                            $owner = $service->user ?? null;
                            break;
                        case TrainingBagsTrainerProfile::class:
                            $service = TrainingBagsTrainerProfile::with('user')->find($serviceId);
                            $owner = $service->user ?? null;
                            break;
                        case Hall::class:
                            $service = Hall::with('hallProfile.user')->find($serviceId);
                            $owner = $service->hallProfile->user ?? null;
                            break;
                        case Course::class:
                            $service = Course::with('trainer.user')->find($serviceId);
                            $owner = $service->trainer->user ?? null;
                            break;
                        case TrainingBag::class:
                            $service = TrainingBag::with('trainingBagsTrainerProfile.user')->find($serviceId);
                            $owner = $service->trainingBagsTrainerProfile->user ?? null;
                            break;
                        case TrainingProvidersService::class:
                            $service = TrainingProvidersService::with('trainingProvidersProfile.user')->find($serviceId);
                            $owner = $service->trainingProvidersProfile->user ?? null;
                            break;
                        case OtherService::class:
                            $service = OtherService::with('otherServiceProvider.user')->find($serviceId);
                            $owner = $service->otherServiceProvider->user ?? null;
                            break;
                    }

                    if ($owner) {
                        if ($owner->phone_number ?? $owner->phone) {
                            $phone = $owner->phone_number ?? $owner->phone;
                            $msg = "✅ تم اشتراك المستخدم {$user->name} في خدمتك (ID: {$serviceId}) والدفع تم بنجاح.";
                            app(WhatsAppService::class)->sendText($phone, $msg);
                        } else {
                            \Log::info("لم يتم إرسال رسالة: المالك موجود لخدمة من نوع {$type} ID: {$serviceId} ولكن لا يوجد رقم هاتف مسجل.");
                        }
                    } else {
                        \Log::info("لم يتم إرسال رسالة: لم يتم العثور على مالك لخدمة من نوع {$type} ID: {$serviceId}.");
                    }
                    \Log::info("Subscription created successfully for user {$user->id} and payment {$payment->id}.");
                } else {
                    \Log::error("Moyasar Webhook: User not found for payment {$payment->id}. Cannot create subscription.");
                }
            } catch (\Exception $e) {
                \Log::error('Error creating subscription from webhook: ' . $e->getMessage(), ['payment_id' => $payment->id, 'payload' => $payload]);
            }
        } elseif ($subscription->status !== 'paid') {
            $subscription->update(['status' => 'paid']);
            \Log::info("Subscription {$subscription->id} status updated to paid from webhook.");
        }
    } elseif (in_array($paymentStatusFromWebhook, ['failed', 'refunded', 'canceled'])) {
      $subscription = Subscription::where('payment_id', $payment->id)
    ->orWhereHas('payments', function($q) use ($payment) {
        $q->where('transaction_id', $payment->transaction_id);
    })
    ->first();
if ($subscription && $subscription->subscribable_type === \App\Models\Hall::class) {
    \App\Models\HallReservation::where('hall_id', $subscription->subscribable_id)
        ->where('user_id', $subscription->user_id)
        ->update(['payment_status' => $payment->status]);
}

        if ($subscription && $subscription->status !== $paymentStatusFromWebhook) {
            $subscription->update(['status' => $paymentStatusFromWebhook]);
            \Log::warning("Subscription {$subscription->id} status updated to {$paymentStatusFromWebhook} from webhook.");
        }
    }

    // ✅ لو الدفع مرتبط بـ قاعة، نحدث الحجز
    if ($payment->subscribable_type === Hall::class) {
       $reservations = HallReservation::where('moyasar_payment_id', $paymentIdFromWebhook)->get();


      if ($reservations->count()) {
    foreach ($reservations as $reservation) {
        $reservation->update([
            'payment_status' => $paymentStatusFromWebhook,
        ]);

        if ($paymentStatusFromWebhook === 'paid') {
            $hall = Hall::find($reservation->hall_id);
            $user = User::find($payment->user_id);

            if ($hall && $user) {
                $hallOwner = $hall->user ?? null;

                if ($hallOwner && ($hallOwner->phone_number ?? $hallOwner->phone)) {
                    $phone = $hallOwner->phone_number ?? $hallOwner->phone;
                    $msg = "✅ تم حجز القاعة '{$hall->name}' بواسطة {$user->name} والدفع تم بنجاح. 
                    من {$reservation->date} {$reservation->start_time} إلى {$reservation->end_date} {$reservation->end_time}.";

                    dispatch(new \App\Jobs\SendWhatsAppMessage($phone, $msg))->afterResponse();
                }
            }
        }
    }
}
}

    // **الأهم:** إذا كان هذا الطلب قادمًا من متصفح (GET request)، قم بإعادة التوجيه.
    if ($request->isMethod('GET')) {
        $redirectUrl = ($paymentStatusFromWebhook === 'paid') ? 'https://sptraining.sa/PaymentSuccess' : 'https://sptraining.sa/PaymentFailed';
        return redirect($redirectUrl);
    }

    // ✅ بالنسبة للـ Webhooks القياسية (POST requests)، أرجع استجابة JSON.
    return response()->json(['message' => 'Webhook processed successfully'], 200);
}

  
  
  
public function trainerDecision(Request $request, $id)
{
    $subscription = Subscription::findOrFail($id);
    $user = $subscription->user; // المستخدم صاحب الاشتراك
    $userPhone = $user->phone ?? $user->phone_number; // رقم المستخدم

    if ($request->action === 'accept') {
        // مجرد تحديث الحالة
       $subscription->update([
    'status' => 'pending_payment',
    'payment_id' => null, // عشان يربط أول عملية دفع بالاشتراك ده
]);


        // إرسال رسالة واتساب للمستخدم عشان يكمل الدفع
        if ($userPhone) {
            $userMsg = "✅ تم قبول طلبك. برجاء الدخول على الرابط التالي لإكمال الدفع وتأكيد اشتراكك: https://sptraining.sa/profile";
            try {
                dispatch(new \App\Jobs\SendWhatsAppMessage($userPhone, $userMsg))->afterResponse();
                \Log::info("WhatsApp message to user {$user->name} scheduled successfully for subscription accepted pending payment.");
            } catch (\Throwable $e) {
                \Log::error("WhatsApp Error sending accept message to user: " . $e->getMessage(), ['phone' => $userPhone]);
            }
        }

        return response()->json([
           'message' => 'تم قبول الاشتراك. برجاء الدخول على الرابط التالي لإكمال الدفع وتأكيد الاشتراك: https://sptraining.sa/profile',
            'subscription' => $subscription
        ]);
    }

    if ($request->action === 'reject') {
        $subscription->update(['status' => 'rejected']);

        // إرسال رسالة واتساب عند الرفض
        if ($userPhone) {
            $userMsg = "🚫 تم رفض طلبك. يمكنك مراجعة تفاصيلك من خلال الرابط: https://sptraining.sa/profile";
            try {
                dispatch(new \App\Jobs\SendWhatsAppMessage($userPhone, $userMsg))->afterResponse();
                \Log::info("WhatsApp message to user {$user->name} scheduled successfully for subscription rejected.");
            } catch (\Throwable $e) {
                \Log::error("WhatsApp Error sending reject message to user: " . $e->getMessage(), ['phone' => $userPhone]);
            }
        }

        return response()->json(['message' => 'تم رفض الطلب.']);
    }
}



protected function makeMoyasarPaymentForSubscription(Subscription $subscription, Request $request, $amount)
{
    $user = $subscription->user;
    $type = $subscription->subscribable_type;
    $id = $subscription->subscribable_id;

    $metadata = [
        'subscribable_type' => $type,
        'subscribable_id' => $id,
        'user_id' => $user->id,
        'card_last4' => substr($request->card_number, -4),
        'site_url' => url('/'),
    ];

    $secretKey = env('MOYASAR_SECRET');
    $currency = 'SAR';
    $description = 'Payment for subscription ID: ' . $subscription->id;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "https://api.moyasar.com/v1/payments");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'amount' => $amount,
        'currency' => $currency,
        'description' => $description,
        'callback_url' => url('/api/handleWebhook'),
        'return_url' => url('/subscription/' . $subscription->id . '/payment-result'),
        'source' => [
            'type' => 'creditcard',
            'name' => $request->name_on_card,
            'number' => $request->card_number,
            'cvc' => $request->cvv,
            'month' => $request->month,
            'year' => $request->year,
        ],
        'metadata' => array_filter($metadata)
    ]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_USERPWD, $secretKey . ":");

    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $decodedResponse = json_decode($response, true);
    if ($decodedResponse === null && json_last_error() !== JSON_ERROR_NONE) {
        \Log::error('Moyasar Payment: Invalid JSON response', ['response' => $response, 'http_code' => $httpcode]);
        return ['status' => 'failed', 'response' => 'Invalid JSON response from Moyasar'];
    }

    // حفظ سجل الدفع في جدول payments
    $payment = Payment::create([
        'user_id' => $user->id,
        'transaction_id' => $decodedResponse['id'] ?? null, // UUID من Moyasar
        'status' => $decodedResponse['status'],
        'amount' => $amount / 100, // تحويل من هللة إلى ريال
        'currency' => $decodedResponse['currency'] ?? $currency,
        'card_last4' => substr($request->card_number, -4),
        'name_on_card' => $request->name_on_card,
        'gateway_response' => $decodedResponse,
        'subscribable_type' => $type,
        'subscribable_id' => $id,
        'description' => $subscription->description,
        'start_date' => $subscription->start_date,
        'end_date' => $subscription->end_date,
        'num_of_days' => $subscription->num_of_days,
        'start_time' => $subscription->start_time,
        'end_time' => $subscription->end_time,
        'schedules' => $subscription->schedules,
        'city' => $subscription->city,
    ]);

    return ['payment' => $payment, 'response' => $decodedResponse];
}

public function processSubscriptionPayment(Request $request, $subscriptionId)
{
    $subscription = Subscription::findOrFail($subscriptionId);

    $request->validate([
       'amount' => 'required|numeric|min:1',
        'card_number' => 'required|string|max:16',
        'name_on_card' => 'required|string|max:100',
        'month' => 'required|string|size:2',
        'year' => 'required|string|size:2',
        'cvv' => 'required|string|max:4',
    ]);

   $amountHalala = $request->amount * 100;

    $paymentData = $this->makeMoyasarPaymentForSubscription($subscription, $request, $amountHalala);
    $payment = $paymentData['payment'];
    $paymentResponse = $paymentData['response'];

    // ربط الدفع بالاشتراك باستخدام ID الرقمي للجدول payments
    $subscription->update([
        'payment_id' => $payment->id,
        'status' => 'pending_payment',
    ]);
  if ($subscription->subscribable_type === \App\Models\Hall::class) {
    \App\Models\HallReservation::where('user_id', $subscription->user_id)
        ->where('hall_id', $subscription->subscribable_id)
        ->where('payment_status', 'pending')
        ->update(['moyasar_payment_id' => $payment->transaction_id]);
}


    if ($paymentResponse['status'] === 'paid') {
        $subscription->update(['status' => 'paid']);
        return response()->json([
            'message' => 'تم الدفع بنجاح ✅',
            'subscription' => $subscription,
        ]);
    } elseif ($paymentResponse['status'] === 'initiated' && isset($paymentResponse['source']['transaction_url'])) {
        return response()->json([
            'message' => 'يتطلب الدفع مصادقة إضافية.',
            'redirect_url' => $paymentResponse['source']['transaction_url'],
            'moyasar_payment_id' => $paymentResponse['id'],
        ], 202);
    }

    return response()->json([
        'message' => 'فشل الدفع. حاول مرة أخرى.',
        'payment_response' => $paymentResponse,
    ], 400);
}

  
}
