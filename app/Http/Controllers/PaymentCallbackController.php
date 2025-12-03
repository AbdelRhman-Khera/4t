<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Payment;
use App\Models\Fee;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use App\Models\HallReservation;
use App\Models\Course;
use App\Models\Hall;
use App\Models\OtherService;
use App\Models\TrainingBag;
use App\Models\TrainingProvidersService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;


class PaymentCallbackController extends Controller
{
public function handleCallback(Request $request)
{
    $webhookSecret = env('MOYASAR_WEBHOOK_SECRET');
    $providedHeader = $request->header('Authorization');

    if (!$providedHeader || $providedHeader !== 'Bearer ' . $webhookSecret) {
        return response()->json(['message' => 'Unauthorized'], 401);
    }

    Log::info('📩 Callback Received', $request->all());

    $paymentId = $request->get('id');
    if (!$paymentId) {
        return response()->json(['message' => 'Missing payment ID'], 400);
    }

    $payment = \App\Models\Payment::where('transaction_id', $paymentId)->first();
    if (!$payment) {
        return response()->json(['message' => 'Payment not found'], 404);
    }

    $payment->status = $request->get('status', 'pending');
    $payment->gateway_response = json_encode($request->all());
    $payment->save();

    return response()->json(['message' => 'تم تحديث حالة الدفع بنجاح ✅']);
}


public function getMoyasarPayments(Request $request)
{
    $user = Auth::user();

    // 🔒 التحقق إذا المستخدم مش إدمن
    if (!$user || $user->role !== 'admin') {
        return response()->json(['error' => 'Unauthorized. Admins only.'], 403);
    }

    // ✅ إذا المستخدم إدمن، نكمل الطلب
    $secretKey = env('MOYASAR_SECRET');

    $response = Http::withHeaders([
        'Authorization' => 'Basic ' . base64_encode($secretKey . ':'),
    ])->get('https://api.moyasar.com/v1/payments');

    if ($response->successful()) {
        return response()->json($response->json(), 200);
    }

    return response()->json([
        'error' => 'Failed to fetch payments',
        'message' => $response->body()
    ], $response->status());
}

public function handleWebhook(Request $request)
{
    // الرمز الذي وضعته أثناء إعداد الـ webhook
    $secret = 'my-secret-123';

    // تحقق من الهيدر المرسل من المزود
    $signature = $request->header('X-Signature');

    // تحقق من تطابق التوقيع
    if ($signature !== $secret) {
        return response()->json(['message' => 'Unauthorized'], 401);
    }

    // سجل البيانات أو نفذ الإجراءات حسب نوع الحدث
    $data = $request->all();

    // مثال على تخزين أو معالجة الدفع
    \Log::info('Webhook Received:', $data);

    return response()->json(['message' => 'Webhook received successfully']);
}


 public function getAllPayments()
{
    try {
        $payments = Payment::with('subscribable')->latest()->get();

        $hallReservationsPayments = $payments->filter(function ($payment) {
            return $payment->subscribable_type === \App\Models\Hall::class;
        })->values();

        $otherSubscriptionsPayments = $payments->filter(function ($payment) {
            return $payment->subscribable_type !== \App\Models\Hall::class;
        })->values();

        // جلب نسب الخصومات من جدول fees
        $fee = Fee::latest()->first();
        $platformFeePercent = $fee?->platform_fee ?? 0;
        $taxAmountPercent = $fee?->tax_amount ?? 0;

        // الحسابات الإجمالية
        $totalPaid = 0;
        $netTotal = 0;
        $totalDiscount = 0;

        $totalHallPaid = 0;
        $netHallTotal = 0;
        $totalHallDiscount = 0;

        foreach ($payments as $payment) {
            $platformDeduction = ($platformFeePercent / 100) * $payment->amount;
            $taxDeduction = ($taxAmountPercent / 100) * $payment->amount;
            $totalDeduction = $platformDeduction + $taxDeduction;

            $payment->platform_deduction = round($platformDeduction, 2);
            $payment->tax_deduction = round($taxDeduction, 2);
            $payment->total_deduction = round($totalDeduction, 2);
            $payment->net_amount = round($payment->amount - $totalDeduction, 2);

            $totalPaid += $payment->amount;
            $totalDiscount += $totalDeduction;
            $netTotal += $payment->net_amount;

            if ($payment->subscribable_type === \App\Models\Hall::class) {
                $totalHallPaid += $payment->amount;
                $totalHallDiscount += $totalDeduction;
                $netHallTotal += $payment->net_amount;
            }
        }

        return response()->json([
            'status' => true,
            'message' => 'تم جلب جميع المدفوعات بنجاح.',
            'summary' => [
                'total_paid' => round($totalPaid, 2),
                'total_discount' => round($totalDiscount, 2),
                'net_total' => round($netTotal, 2),
            ],
            'deduction_per_payment' => [
                'platform_fee_percent' => $platformFeePercent,
                'tax_amount_percent' => $taxAmountPercent,
            ],
            'hall_reservations_payments' => $hallReservationsPayments,
            'other_subscriptions_payments' => $otherSubscriptionsPayments,
            'hall_summary' => [
                'total_paid' => round($totalHallPaid, 2),
                'total_discount' => round($totalHallDiscount, 2),
                'net_total' => round($netHallTotal, 2),
            ],
        ], 200);

    } catch (\Exception $e) {
        Log::error('فشل في جلب المدفوعات: ' . $e->getMessage());

        return response()->json([
            'status' => false,
            'message' => 'حدث خطأ أثناء جلب المدفوعات',
        ], 500);
    }
}



  public function getUserPaymentsById($id)
    {
        try {
            // جلب المدفوعات الخاصة بمستخدم معين مع بيانات الخدمة المرتبطة
            $payments = Payment::with('subscribable')
                ->where('user_id', $id)
                ->latest()
                ->get();

            if ($payments->isEmpty()) {
                return response()->json([
                    'status' => false,
                    'message' => 'لا توجد مدفوعات لهذا المستخدم',
                    'hall_reservations_payments' => [], // إرجاع مصفوفات فارغة حتى لو لا توجد مدفوعات
                    'other_subscriptions_payments' => [],
                ], 404);
            }

            // فصل المدفوعات إلى حجوزات قاعات واشتراكات أخرى
            $hallReservationsPayments = $payments->filter(function ($payment) {
                // الشرط الأساسي: هل نوع الخدمة هو HallReservation؟
                return $payment->subscribable_type === \App\Models\Hall::class;
            })->values();

            $otherSubscriptionsPayments = $payments->filter(function ($payment) {
                // جميع المدفوعات الأخرى التي ليست HallReservation
                return $payment->subscribable_type !== \App\Models\Hall::class;
            })->values();

            return response()->json([
                'status' => true,
                'message' => 'تم جلب مدفوعات المستخدم بنجاح',
                'hall_reservations_payments' => $hallReservationsPayments,
                'other_subscriptions_payments' => $otherSubscriptionsPayments,
            ], 200);

        } catch (\Exception $e) {
            Log::error('خطأ أثناء جلب مدفوعات المستخدم: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء جلب البيانات',
            ], 500);
        }
    }
    
    public function deletePaymentsForOwnedServices($ownerId)
{
    try {
        $serviceOwnerMap = [
            Course::class => 'trainer_id',
            TrainingBag::class => 'training_bags_trainer_id',
            TrainingProvidersService::class => 'training_provider_profile_id',
            OtherService::class => 'other_service_provider_id',
        ];

        $ownedServiceConditions = [];
        $hasOwnedServices = false;

        foreach ($serviceOwnerMap as $modelClass => $ownerColumn) {
            $ownedIds = $modelClass::where($ownerColumn, $ownerId)->pluck('id')->toArray();
            if (!empty($ownedIds)) {
                $ownedServiceConditions[] = ['type' => $modelClass, 'ids' => $ownedIds];
                $hasOwnedServices = true;
            }
        }

        $ownedHallIds = Hall::where('user_id', $ownerId)->pluck('id')->toArray();
        if (!empty($ownedHallIds)) {
            $ownedServiceConditions[] = ['type' => Hall::class, 'ids' => $ownedHallIds];
            $hasOwnedServices = true;
        }

        if (!$hasOwnedServices) {
            return response()->json([
                'status' => false,
                'message' => 'لا توجد خدمات مملوكة لهذا المستخدم، وبالتالي لا توجد مدفوعات لحذفها.',
            ], 404);
        }

        // بناء الاستعلام لحذف المدفوعات
        $deletedCount = 0;

        foreach ($ownedServiceConditions as $condition) {
            $count = Payment::where('subscribable_type', $condition['type'])
                            ->whereIn('subscribable_id', $condition['ids'])
                            ->delete();

            $deletedCount += $count;
        }

        return response()->json([
            'status' => true,
            'message' => "تم حذف {$deletedCount} دفعة مرتبطة بالخدمات المملوكة.",
            'deleted_count' => $deletedCount,
        ]);

    } catch (\Exception $e) {
        Log::error('خطأ أثناء حذف المدفوعات للخدمات المملوكة: ' . $e->getMessage());

        return response()->json([
            'status' => false,
            'message' => 'حدث خطأ أثناء حذف المدفوعات.',
        ], 500);
    }
}


   public function getPaymentsForOwnedServices($ownerId)
    {
        try {
            // خريطة أنواع الخدمات وأعمدة المالك المرتبطة بها
                  $serviceOwnerMap = [
            \App\Models\TrainersProfile::class => 'id', // 
              \App\Models\OtherServiceProvider::class => 'id',        
            \App\Models\Course::class => 'trainer_id', // الدورات
            \App\Models\TrainingBagsTrainerProfile::class => 'id', // بروفايل الحقائب
            \App\Models\TrainingBag::class => 'training_bags_trainer_id', // حقائب التدريب
            \App\Models\TrainingProvidersService::class => 'training_provider_profile_id', // خدمات مزود التدريب
            \App\Models\Hall::class => 'user_id', // القاعات
            \App\Models\OtherService::class => 'other_service_provider_id', // خدمات أخرى
        ];
            $ownedServiceConditions = []; // لتخزين شروط الاستعلام (subscribable_type, subscribable_id)
            $hasOwnedServices = false;

            // 1. جلب معرفات الخدمات التي يملكها المستخدم مباشرة
            foreach ($serviceOwnerMap as $modelClass => $ownerColumn) {
                $ownedIds = $modelClass::where($ownerColumn, $ownerId)->pluck('id')->toArray();
                if (!empty($ownedIds)) {
                    $ownedServiceConditions[] = ['type' => $modelClass, 'ids' => $ownedIds];
                    $hasOwnedServices = true;
                }
            }

            // 2. معالجة Hall بشكل خاص:
            //    نجلب أولاً معرفات القاعات (Hall) التي يملكها الـ $ownerId.
            //    ثم نجد جميع المدفوعات المرتبطة بتلك القاعات المملوكة.
            $ownedHallIds = Hall::where('user_id', $ownerId)->pluck('id')->toArray();
            if (!empty($ownedHallIds)) {
                // نضيف معرفات القاعات إلى الشروط، مع تحديد نوعها كـ Hall
                $ownedServiceConditions[] = ['type' => Hall::class, 'ids' => $ownedHallIds];
                $hasOwnedServices = true;
            }

            // إذا لم يتم العثور على أي خدمات مملوكة (بما في ذلك القاعات)، نرجع رسالة مناسبة.
            if (!$hasOwnedServices) {
                return response()->json([
                    'status' => false,
                    'message' => 'لا توجد خدمات مملوكة لهذا المستخدم، وبالتالي لا توجد مدفوعات مرتبطة بها.',
                    'hall_reservations_payments' => [], // إرجاع مصفوفات فارغة
                    'other_subscriptions_payments' => [], // إرجاع مصفوفات فارغة
                ], 404);
            }

            // 3. بناء استعلام المدفوعات بناءً على الخدمات المملوكة التي تم جمعها
            $paymentsQuery = Payment::with('subscribable');

            $paymentsQuery->where(function ($query) use ($ownedServiceConditions) {
                foreach ($ownedServiceConditions as $condition) {
                    // لكل نوع خدمة مملوكة، نضيف شرط OR WHERE
                    $query->orWhere(function ($subQuery) use ($condition) {
                        $subQuery->where('subscribable_type', $condition['type'])
                                 ->whereIn('subscribable_id', $condition['ids']);
                    });
                }
            });

            $payments = $paymentsQuery->latest()->get();

            // إذا لم يتم العثور على مدفوعات لهذه الخدمات المملوكة
            if ($payments->isEmpty()) {
                return response()->json([
                    'status' => false,
                    'message' => 'لا توجد مدفوعات لهذه الخدمات المملوكة.',
                    'hall_reservations_payments' => [], // إرجاع مصفوفات فارغة
                    'other_subscriptions_payments' => [], // إرجاع مصفوفات فارغة
                ], 404);
            }

            // فصل المدفوعات إلى حجوزات قاعات واشتراكات أخرى
            $hallReservationsPayments = $payments->filter(function ($payment) {
                return $payment->subscribable_type === \App\Models\Hall::class;
            })->values();

            $otherSubscriptionsPayments = $payments->filter(function ($payment) {
                return $payment->subscribable_type !== \App\Models\Hall::class;
            })->values();

            // 4. جلب خصم الضريبة ورسوم المنصة من جدول fees كنسب مئوية
            $fee = Fee::latest()->first();
            $platformFeePercent = $fee?->platform_fee ?? 0;
            $taxAmountPercent = $fee?->tax_amount ?? 0;

            // 5. الحسابات الإجمالية وتفاصيل الخصم لكل دفعة
            $totalPaid = 0;
            $netTotal = 0;
            $totalDiscount = 0;

            // متغيرات خاصة بمدفوعات حجوزات القاعات
            $totalHallPaid = 0;
            $netHallTotal = 0;
            $totalHallDiscount = 0;

            foreach ($payments as $payment) {
                $platformDeduction = ($platformFeePercent / 100) * $payment->amount;
                $taxDeduction = ($taxAmountPercent / 100) * $payment->amount;
                $totalDeduction = $platformDeduction + $taxDeduction;

                $payment->platform_deduction = round($platformDeduction, 2);
                $payment->tax_deduction = round($taxDeduction, 2);
                $payment->total_deduction = round($totalDeduction, 2);
                $payment->net_amount = round($payment->amount - $totalDeduction, 2);

                $totalDiscount += $totalDeduction;
                $netTotal += ($payment->amount - $totalDeduction);
                $totalPaid += $payment->amount; // يجب إضافة هذا لحساب الإجمالي العام

                // إذا كانت الدفعة تخص حجز قاعة، قم بإضافتها إلى إجمالي القاعات
                if ($payment->subscribable_type === \App\Models\Hall::class) {
                    $totalHallPaid += $payment->amount;
                    $totalHallDiscount += $totalDeduction;
                    $netHallTotal += $payment->net_amount;
                }
            }

            // 6. إرجاع الاستجابة النهائية
            return response()->json([
                'status' => true,
                'message' => 'تم جلب المدفوعات للخدمات المملوكة بنجاح.',
                'summary' => [
                    'total_paid' => round($totalPaid, 2),
                    'total_discount' => round($totalDiscount, 2),
                    'net_total' => round($netTotal, 2),
                ],
                'deduction_per_payment' => [
                    'platform_fee_percent' => $platformFeePercent,
                    'tax_amount_percent' => $taxAmountPercent,
                ],
                'hall_reservations_payments' => $hallReservationsPayments,
                'other_subscriptions_payments' => $otherSubscriptionsPayments,
                'hall_summary' => [ // ملخص خاص بمدفوعات حجوزات القاعات
                    'total_paid' => round($totalHallPaid, 2),
                    'total_discount' => round($totalHallDiscount, 2),
                    'net_total' => round($netHallTotal, 2),
                ],
            ], 200);

        } catch (\Exception $e) {
            Log::error('خطأ أثناء جلب المدفوعات للخدمات المملوكة: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء جلب المدفوعات.',
            ], 500);
        }
    }


   public function simpleUserPayment(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'name_on_card' => 'required|string|max:100',
            'card_number' => 'required|string|max:16',
            'cvv' => 'required|string|max:4',
            'month' => 'required|string|size:2',
            'year' => 'required|string|size:4',
            'phone' => 'required|string',
            'amount' => 'required|numeric|min:1',
        ]);

        $secretKey = env('MOYASAR_SECRET');

        // لا داعي لإرسال user_id في metadata لـ Moyasar لو مش بيرجعوه في الـ URL
        // لكن ممكن نستخدمها لأغراض تتبع داخل Moyasar لو بتدعم ده
        $metadata = [
            'user_id_for_tracking' => $request->user_id, // فقط للتعقب في Moyasar dashboard
            'phone' => $request->phone,
        ];

        // Moyasar بتدعم إرسال order_id أو reference_id
        // هنستخدم reference_id لربط الدفعة في Moyasar بـ user_id بتاعنا
        // ممكن تولد ID فريد هنا أو تستخدم user_id مباشرة لو كل مستخدم له دفعة واحدة بس في كل مرة
        $ourInternalPaymentReference = 'USER_' . $request->user_id . '_' . time(); // مثال على معرف فريد
   // تحديد return_url لإعادة توجيه المستخدم بعد الدفع
        $returnUrl = 'https://sptraining.sa/payment-result'; // استخدم نفس صفحة النتائج العامة
        $payload = [
            'amount' => $request->amount * 100, // بالهللة
            'currency' => 'SAR',
            'description' => 'دفع لتفعيل الحساب',
            // هنا الفكرة: هنضيف الـ reference ID بتاعنا للـ callback URL
            'callback_url' => url('/api/handleSimpleUserPayment?our_ref=' . $ourInternalPaymentReference),
            'return_url' => $returnUrl,
            'source' => [
                'type' => 'creditcard',
                'name' => $request->name_on_card,
                'number' => $request->card_number,
                'cvc' => $request->cvv,
                'month' => $request->month,
                'year' => $request->year,
            ],
            'metadata' => $metadata, // لا يزال ممكن إرسالها للتعقب في لوحة تحكم Moyasar
            'reference_id' => $ourInternalPaymentReference, // ده مهم جداً للربط
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api.moyasar.com/v1/payments");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_USERPWD, $secretKey . ":");

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        $decodedResponse = json_decode($response, true);

        Log::info('Moyasar API Response:', [
            'http_code' => $httpCode,
            'response' => $decodedResponse,
            'curl_error' => $curlError,
            'payload_sent' => $payload // سجل الـ payload المرسل للمراجعة
        ]);

        if ($httpCode === 200 && isset($decodedResponse['status']) && $decodedResponse['status'] === 'initiated') {
            // هنا ممكن تسجل عملية دفع معلقة في قاعدة بياناتك
            // PaymentTransaction::create([
            //     'user_id' => $request->user_id,
            //     'moyasar_payment_id' => $decodedResponse['id'], // ID الدفعة من Moyasar
            //     'amount' => $request->amount,
            //     'status' => 'pending',
            //     'our_reference_id' => $ourInternalPaymentReference,
            // ]);

            return response()->json([
                'status' => true,
                'message' => 'تم إنشاء الدفع بنجاح. يرجى إتمام العملية.',
                'payment_url' => $decodedResponse['source']['transaction_url'] ?? null,
                  'redirect_url' => 'https://sptraining.sa/PaymentSuccess',
                'moyasar_payment_id' => $decodedResponse['id'] ?? null, // أضف ID الدفعة من Moyasar هنا
                'response' => $decodedResponse
            ]);
        }

        return response()->json([
            'status' => false,
            'message' => 'فشل في إنشاء الدفع.',
            'response' => $decodedResponse,
               'redirect_url' => 'https://sptraining.sa/PaymentFailed',
            'error_details' => $curlError
        ], 200);
    }
    
    
public function handleSimpleUserPayment(Request $request)
{
    // 1. التحقق من التوقيع (اختياري في حالة Webhook POST)
    $secret = env('MOYASAR_WEBHOOK_SECRET', 'my-secret-123');
    $signature = $request->header('X-Signature');

    // تفعيل التحقق فقط في طلبات POST (Webhook)
    if ($request->isMethod('POST')) {
        $expectedSignature = hash_hmac('sha256', $request->getContent(), $secret);
        if ($signature !== $expectedSignature) {
            Log::warning('Unauthorized Webhook - Signature mismatch.', ['received' => $signature]);
            return response()->json(['message' => 'Unauthorized'], 401);
        }
    }

    // 2. استخراج البيانات من الطلب (GET أو POST)
    $payload = $request->all();
    $status = null;
    $moyasarPaymentId = null;
    $ourReferenceId = null;

    if ($request->isMethod('GET')) {
        $status = $request->query('status');
        $moyasarPaymentId = $request->query('id');
        $ourReferenceId = $request->query('our_ref');
        Log::info('GET Redirect from Moyasar:', $request->query());
    } else {
        $status = $payload['status'] ?? ($payload['data']['status'] ?? null);
        $moyasarPaymentId = $payload['id'] ?? ($payload['data']['id'] ?? null);
        $ourReferenceId = $payload['metadata']['our_ref'] ?? ($payload['data']['metadata']['our_ref'] ?? null);
        Log::info('POST Webhook from Moyasar:', $payload);
    }

    // 3. التحقق من البيانات الأساسية
    if (!$status || !$moyasarPaymentId || !$ourReferenceId) {
        Log::warning('Missing data in webhook', ['status' => $status, 'id' => $moyasarPaymentId, 'our_ref' => $ourReferenceId]);

        if ($request->isMethod('GET')) {
            return redirect('https://sptraining.sa/PaymentFailed');
        }

        return response()->json(['message' => 'Invalid data'], 400);
    }

    // 4. استخراج user_id من our_ref مثل: USER_5_1722048473
    $userId = null;
    if (str_starts_with($ourReferenceId, 'USER_')) {
        $parts = explode('_', $ourReferenceId);
        if (isset($parts[1])) {
            $userId = (int) $parts[1];
        }
    }

    if (!$userId) {
        Log::error('Invalid our_ref format', ['our_ref' => $ourReferenceId]);

        if ($request->isMethod('GET')) {
            return redirect('https://sptraining.sa/PaymentFailed');
        }

        return response()->json(['message' => 'Could not determine user ID from reference.'], 400);
    }

    // 5. تحديث حالة المستخدم
    $user = User::find($userId);
    if (!$user) {
        Log::warning("User not found for ID: {$userId}");

        if ($request->isMethod('GET')) {
            return redirect('https://sptraining.sa/PaymentFailed');
        }

        return response()->json(['message' => 'User not found'], 404);
    }

    if ($status === 'paid') {
        $user->status = 'approved';
        $user->status_expires_at = now()->addYear();
        $user->save();
        Log::info("User ID {$userId} approved due to successful payment: {$moyasarPaymentId}");

        // ✅ إرسال رسالة واتساب بعد نجاح الدفع
        try {
            if ($user->phone ?? null) {
                $phone = $user->phone;
                $msg = "✅ تم تفعيل حسابك بنجاح. رقم المعاملة: {$moyasarPaymentId}. شكراً لك على الدفع.";

                dispatch(new \App\Jobs\SendWhatsAppMessage($phone, $msg))->afterResponse();
                \Log::info("✅ تم إرسال رسالة واتساب للمستخدم ID {$userId} على الرقم: {$phone}");
            } else {
                \Log::info("📭 لم يتم إرسال رسالة واتساب: لا يوجد رقم هاتف للمستخدم ID {$userId}");
            }
        } catch (\Throwable $e) {
            \Log::error("❌ WhatsApp Error أثناء إرسال رسالة للمستخدم ID {$userId}: " . $e->getMessage(), [
                'phone' => $user->phone ?? 'غير متوفر',
                'user_id' => $userId,
                'payment_id' => $moyasarPaymentId,
            ]);
        }
    } else {
        Log::info("Payment failed or not completed for user {$userId}. Status: {$status}");
    }

    // 6. إعادة التوجيه في حالة الطلب من المتصفح
    if ($request->isMethod('GET')) {
        $redirectUrl = ($status === 'paid') ? 'https://sptraining.sa/PaymentSuccess' : 'https://sptraining.sa/PaymentFailed';
        return redirect($redirectUrl);
    }

    // 7. رد للـ Webhook POST
    return response()->json(['message' => 'تمت معالجة الدفع بنجاح.'], 200);
}
}