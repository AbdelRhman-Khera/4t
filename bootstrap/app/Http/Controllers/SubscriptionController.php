<?php

namespace App\Http\Controllers;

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
    public function unsubscribe(Request $request)
    {
        $request->validate([
            'subscribable_type' => 'required|string',
            'subscribable_id' => 'required|integer',
        ]);

        $user = auth()->user();

        $deleted = $user->subscriptions()
            ->where('subscribable_type', $request->subscribable_type)
            ->where('subscribable_id', $request->subscribable_id)
            ->delete();

        if ($deleted) {
            return response()->json(['message' => 'تم إلغاء الاشتراك']);
        }

        return response()->json(['message' => 'الاشتراك غير موجود'], 404);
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
        // TrainersProfile ينشئ دورات
        [\App\Models\Course::class, 'trainer_id'],

        // TrainingBagsTrainerProfile ينشئ حقائب
        [\App\Models\TrainingBag::class, 'training_bags_trainer_id'],

        // TrainingProvidersProfile ينشئ خدمات مزود تدريب
        [\App\Models\TrainingProvidersService::class, 'training_provider_profile_id'],

        // HallProfile ينشئ قاعات
        [\App\Models\Hall::class, 'user_id'],

        // OtherServiceProvider ينشئ خدمات أخرى
        [\App\Models\OtherService::class, 'other_service_provider_id'],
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
        ]);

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
                    ]);

                    $subscription = $user->subscriptions()->create([
                        'subscribable_type' => $type,
                        'subscribable_id' => $id,
                        'status' => 'paid',
                        'payment_id' => $payment->id,
                    ]);

                    // إرسال رسالة واتساب لصاحب الخدمة بعد الدفع الناجح
                    $owner = null;
                    // Dynamically load the service with its relevant owner relationship
                    switch ($type) {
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
            'callback_url' => 'https://api.technocode-academy.com/api/handleWebhook',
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
        \App\Models\Course::class,
        \App\Models\TrainingBag::class,
        \App\Models\TrainingProvidersService::class,
        \App\Models\OtherService::class,
        \App\Models\Hall::class,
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
        // 1. **التحقق من التوقيع (الأمان - هام جداً):**
        // هذا التحقق ضروري للتأكد من أن الـ Webhook قادم من Moyasar وليس من مصدر خارجي.
        // **هام:** يجب عليك استبدال هذا المنطق بالتحقق الصحيح لتوقيع Moyasar HMAC-SHA256.
        // عادةً ما يتم ذلك باستخدام سر الـ API الخاص بك ومحتوى الطلب الخام.
        // راجع وثائق Moyasar الرسمية للحصول على أحدث طريقة للتحقق.
        $secret = env('MOYASAR_WEBHOOK_SECRET', 'my-secret-123'); // استخدم سر الـ Webhook الخاص بك من .env
        $signature = $request->header('X-Signature');

        // مثال على منطق التحقق (تحتاج إلى التأكد من وثائق Moyasar للطريقة الدقيقة)
        // $expectedSignature = hash_hmac('sha256', $request->getContent(), $secret);
        // if ($signature !== $expectedSignature) {
        //     \Log::warning('Webhook Unauthorized: Invalid signature or missing X-Signature header', ['signature' => $signature, 'payload' => $request->all()]);
        //     return response()->json(['message' => 'Unauthorized'], 401);
        // }


        $payload = $request->all();
        \Log::info('Moyasar Webhook Received:', $payload);

        $paymentIdFromWebhook = null;
        $paymentStatusFromWebhook = null;
        $fullMoyasarResponse = $payload;

        // **التغيير هنا:** تحديد ما إذا كان الطلب هو Webhook (POST) أو إعادة توجيه متصفح (GET)
        if ($request->isMethod('GET') && $request->has('id') && $request->has('status')) {
            // هذا على الأرجح إعادة توجيه لمتصفح المستخدم من Moyasar (بسبب سلوكها)
            $paymentIdFromWebhook = $request->query('id');
            $paymentStatusFromWebhook = $request->query('status');
            \Log::info('Moyasar Webhook: Detected browser redirect via GET request.', ['query_params' => $request->query()]);
        } elseif (isset($payload['data']) && is_array($payload['data'])) {
            // هذا هو الـ Webhook القياسي (POST request) من Moyasar
            $paymentIdFromWebhook = $payload['data']['id'] ?? null;
            $paymentStatusFromWebhook = $payload['data']['status'] ?? null;
            $fullMoyasarResponse = $payload['data'];
            \Log::info('Moyasar Webhook: Detected POST webhook.', ['payload_data' => $payload['data']]);
        } else {
            // هذا يتعامل مع الـ Webhooks التي قد ترسل الـ ID والحالة مباشرة في المستوى الأعلى (POST request)
            $paymentIdFromWebhook = $payload['id'] ?? null;
            $paymentStatusFromWebhook = $payload['status'] ?? null;
            \Log::info('Moyasar Webhook: Detected POST webhook (root level).', ['payload' => $payload]);
        }


        // 3. **التحقق من البيانات المستخرجة:**
        if (!$paymentIdFromWebhook || !$paymentStatusFromWebhook) {
            \Log::warning('Moyasar Webhook: Missing essential data after parsing payload', ['payload' => $payload]);
            // إذا كان طلب متصفح، قم بإعادة التوجيه حتى لو كانت البيانات ناقصة لضمان تجربة المستخدم
            if ($request->isMethod('GET')) {
                return redirect('https://sptraining.sa/PaymentFailed');
            }
            return response()->json(['message' => 'Invalid webhook payload - Missing ID or Status'], 400);
        }

        // 4. **البحث عن سجل الدفع في قاعدة البيانات:**
        $payment = Payment::where('transaction_id', $paymentIdFromWebhook)->first();

        if (!$payment) {
            \Log::warning('Moyasar Webhook: Payment record not found for transaction_id', ['transaction_id' => $paymentIdFromWebhook, 'payload' => $payload]);
            // إذا كان طلب متصفح، قم بإعادة التوجيه حتى لو لم يتم العثور على سجل الدفع
            if ($request->isMethod('GET')) {
                $redirectUrl = ($paymentStatusFromWebhook === 'paid') ? 'https://sptraining.sa/PaymentSuccess' : 'https://sptraining.sa/PaymentFailed';
                return redirect($redirectUrl);
            }
            // بالنسبة للـ Webhook الفعلي (POST)، أرجع 200 OK
            return response()->json(['message' => 'Payment record not found for this transaction ID, but webhook received.'], 200);
        }

        // 5. **تحديث حالة الدفع في قاعدة البيانات:**
        if ($payment->status !== $paymentStatusFromWebhook) {
            $payment->status = $paymentStatusFromWebhook;
            // تحديث gateway_response فقط إذا كان Webhook POST كامل
            if ($request->isMethod('POST')) {
                $payment->gateway_response = $fullMoyasarResponse;
            }
            $payment->save();
            \Log::info("Payment {$payment->id} status updated to {$paymentStatusFromWebhook}.");
        }

        // 6. **إنشاء/تحديث الاشتراك بناءً على حالة الدفع:**
        if ($paymentStatusFromWebhook === 'paid') {
            $subscription = Subscription::where('payment_id', $payment->id)->first();

            if (!$subscription) {
                try {
                    $user = User::find($payment->user_id);
                    if ($user) {
                        $subscription = $user->subscriptions()->create([
                            'subscribable_type' => $payment->subscribable_type,
                            'subscribable_id' => $payment->subscribable_id,
                            'status' => 'paid',
                            'payment_id' => $payment->id,
                        ]);
                        // إرسال رسالة واتساب لصاحب الخدمة
                        $type = $payment->subscribable_type;
                        $serviceId = $payment->subscribable_id;
                        $service = null;
                        $owner = null;

                        switch ($type) {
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
            $subscription = Subscription::where('payment_id', $payment->id)->first();
            if ($subscription && $subscription->status !== $paymentStatusFromWebhook) {
                $subscription->update(['status' => $paymentStatusFromWebhook]);
                \Log::warning("Subscription {$subscription->id} status updated to {$paymentStatusFromWebhook} from webhook.");
            }
        }

        // **الأهم:** إذا كان هذا الطلب قادمًا من متصفح (GET request)، قم بإعادة التوجيه.
        if ($request->isMethod('GET')) {
            $redirectUrl = ($paymentStatusFromWebhook === 'paid') ? 'https://sptraining.sa/PaymentSuccess' : 'https://sptraining.sa/PaymentFailed';
            return redirect($redirectUrl);
        }

        // بالنسبة للـ Webhooks القياسية (POST requests)، أرجع استجابة JSON.
        return response()->json(['message' => 'Webhook processed successfully'], 200);
    }
 
}
