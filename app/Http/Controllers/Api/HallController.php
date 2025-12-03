<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Hall;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use App\Models\User;
use App\Models\Payment;
use App\Models\HallReservation;
use App\Models\Course;
use App\Models\TrainersProfile;
use App\Models\TrainingBagsTrainerProfile; // تأكد من استيراد هذا النموذج
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Services\WhatsAppService; // تأكد من استيراد خدمة الواتساب

class HallController extends Controller
{
    /**
     * Get trainer's hall reservations.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getTrainerHallReservations(Request $request)
    {
        $request->validate([
            'trainer_id' => 'nullable|exists:trainers_profiles,id',
            'training_bags_trainer_id' => 'nullable|exists:training_bags_trainers_profiles,id',
        ]);

        if (!$request->trainer_id && !$request->training_bags_trainer_id) {
            return response()->json([
                'status' => false,
                'message' => 'يجب إرسال معرف المدرب أو معرف مدرب الحقيبة.'
            ], 422);
        }

        $query = HallReservation::with('hall');

        if ($request->trainer_id) {
            $query->where('trainer_id', $request->trainer_id);
        }

        if ($request->training_bags_trainer_id) {
            $query->where('training_bags_trainer_id', $request->training_bags_trainer_id);
        }

        $reservations = $query->get();

        if ($reservations->isEmpty()) {
            return response()->json([
                'status' => true,
                'message' => 'لا توجد حجوزات.',
                'data' => []
            ]);
        }

        $data = $reservations->map(function ($reservation) {
            $start = \Carbon\Carbon::parse($reservation->date . ' ' . $reservation->start_time)->timezone('+03:00');
            $end = \Carbon\Carbon::parse($reservation->end_date . ' ' . $reservation->end_time)->timezone('+03:00');

            return [
                'id' => $reservation->id,
                'start' => $start->toIso8601String(),
                'end' => $end->toIso8601String(),
                'date' => $reservation->date,
                'end_date' => $reservation->end_date,
                'start_time' => $reservation->start_time,
                'end_time' => $reservation->end_time,
                'payment_status' => $reservation->payment_status,
                'created_at' => $reservation->created_at,
                'updated_at' => $reservation->updated_at,

                // بيانات القاعة كاملة
                'hall' => $hall ? [
                'id' => $hall->id,
                'name' => $hall->name,
                'address' => $hall->address,
                'capacity' => $hall->capacity,
                'video' => $hall->video,
                'price_per_person' => $hall->price_per_person,
                'images' => $hall->images ? collect($hall->images)->map(fn($img) => url('storage/' . $img)) : [],
                'cover_image' => $hall->cover_image ? url('storage/' . $hall->cover_image) : null,
                'coffee_break' => $hall->coffee_break ?? false,
            ] : null,
            ];
        });

        return response()->json([
            'status' => true,
            'message' => 'تم جلب حجوزات القاعة بنجاح.',
            'data' => $data
        ]);
    }

    /**
     * Book a hall with payment.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function bookHallWithPayment(Request $request)
    {
      $request->validate([
          'hall_id' => 'required|exists:halls,id',
          'trainer_id' => 'nullable|exists:trainers_profiles,id',
          'training_bags_trainer_id' => 'nullable|exists:training_bags_trainers_profiles,id',
          'user_id' => 'nullable|exists:users,id',
          'start' => 'required|date_format:Y-m-d\TH:i:sP',
          'end' => 'required|date_format:Y-m-d\TH:i:sP|after:start',
          'amount' => 'required|numeric|min:1',
          'card_number' => 'required|string|max:16',
          'name_on_card' => 'required|string|max:100',
          'month' => 'required|string|size:2',
          'year' => 'required|string|size:2',
          'cvv' => 'required|string|max:4',
          'phone' => 'nullable|string|max:15',
      ]);

      if (!$request->trainer_id && !$request->training_bags_trainer_id && !$request->user_id) {
          return response()->json(['message' => 'يجب تحديد المدرب أو المستخدم الذي يحجز القاعة.'], 422);
      }


        $user = auth()->user();
        if (!$user) {
            return response()->json(['message' => 'غير مصرح لك.'], 401);
        }

        $hall = Hall::find($request->hall_id);
        if (!$hall) {
            return response()->json(['message' => 'القاعة غير موجودة.'], 404);
        }

        $start = Carbon::parse($request->start);
        $end = Carbon::parse($request->end);
        $date = $start->toDateString();

        // التحقق من التعارض
        $conflict = HallReservation::where('hall_id', $request->hall_id)
            ->where('date', $date)
            ->where(function ($q) use ($start, $end) {
                $q->where('start_time', '<', $end->format('H:i:s'))
                    ->where('end_time', '>', $start->format('H:i:s'));
            })->exists();

        if ($conflict) {
            return response()->json(['message' => 'القاعة محجوزة بالفعل في هذا الوقت.'], 409);
        }

        // حفظ الحجز بحالة انتظار الدفع
         $reservation = HallReservation::create([
            'hall_id' => $request->hall_id,
            'trainer_id' => $request->trainer_id,
            'training_bags_trainer_id' => $request->training_bags_trainer_id,
            'user_id' => $request->user_id, // هنا حفظ الـ user_id لو كان يوزر عادي
            'date' => $date,
            'end_date' => $end,
            'start_time' => $start->format('H:i:s'),
            'end_time' => $end->format('H:i:s'),
            'payment_status' => 'pending',
        ]);


        // الدفع عبر Moyasar
        $secretKey = env('MOYASAR_SECRET');
        $amountHalala = $request->amount * 100;
        $description = 'حجز قاعة رقم ' . $request->hall_id;
           // تحديد return_url لإعادة توجيه المستخدم
        $returnUrl = 'https://sptraining.sa/payment-result';

        $paymentResponse = $this->makeMoyasarPayment($request, $secretKey, $amountHalala, 'SAR', $description, $reservation->id);

        if (isset($paymentResponse['status'])) {
            $reservation->update([
                'moyasar_payment_id' => $paymentResponse['id'],
            ]);

            $payment = Payment::create([
                'user_id' => $user->id,
                'reservation_id' => $reservation->id,
                'transaction_id' => $paymentResponse['id'],
                'status' => $paymentResponse['status'],
                'amount' => $request->amount,
                'currency' => $paymentResponse['currency'],
                'card_last4' => substr($request->card_number, -4),
                'name_on_card' => $request->name_on_card,
                'phone' => $request->phone,
                'gateway_response' => $paymentResponse,
                'subscribable_type' => Hall::class,
                'subscribable_id' => $request->hall_id,
            ]);

            if ($paymentResponse['status'] === 'initiated' && isset($paymentResponse['source']['transaction_url'])) {
                return response()->json([
                    'message' => 'يجب استكمال المصادقة ثلاثية الأبعاد.',
                    'redirect_url' => $paymentResponse['source']['transaction_url'],
                    'status' => 'requires_3d_secure',
                ], 202);
            }

          if ($paymentResponse['status'] === 'paid') {
    $reservation->update(['payment_status' => 'paid']);

    // 👇 هذا هو السطر المفقود
    $hallOwner = $hall->user ?? null;

    if ($hallOwner) {
        if ($hallOwner->phone_number ?? $hallOwner->phone) {
            $phone = $hallOwner->phone_number ?? $hallOwner->phone;
            $msg = "✅ تم حجز القاعة '{$hall->name}' بواسطة المستخدم {$user->name} والدفع تم بنجاح. تفاصيل الحجز: من {$start->format('Y-m-d H:i')} إلى {$end->format('Y-m-d H:i')}.";

            dispatch(new \App\Jobs\SendWhatsAppMessage($phone, $msg))->afterResponse();

            \Log::info("تمت جدولة إرسال رسالة واتساب لمالك القاعة: {$phone}");
        } else {
            \Log::info("لم يتم إرسال رسالة واتساب لمالك القاعة: لا يوجد رقم هاتف. Hall ID: {$hall->id}");
        }
    } else {
        \Log::warning("لم يتم إرسال رسالة واتساب لمالك القاعة: لم يتم العثور على مالك للقاعة. Hall ID: {$hall->id}");
    }

             // ----------------------------------------------------------------

                return response()->json([
                    'message' => 'تم الدفع وحجز القاعة بنجاح.',
              'payment' => $payment,
                    'reservation' => $reservation,
                    'redirect_url' => 'https://sptraining.sa/PaymentSuccess',
                ]);
            }
        }

        return response()->json([
            'message' => 'فشل في تنفيذ عملية الدفع. حاول مرة أخرى.',
               'details' => $paymentResponse['response'] ?? 'لا توجد تفاصيل.',
            'redirect_url' => 'https://sptraining.sa/PaymentFailed',
        ], 400);
    }

    /**
     * Makes a payment request to the Moyasar API.
     *
     * @param Request $request The incoming request containing payment details.
     * @param string $secretKey Your Moyasar secret API key.
     * @param int $amount The amount in Halala.
     * @param string $currency The currency (e.g., 'SAR').
     * @param string $description A description for the payment.
     * @param int|null $reservationId The ID of the hall reservation.
     * @return array The decoded response from Moyasar.
     */
    public function makeMoyasarPayment($request, $secretKey, $amount, $currency, $description, $reservationId = null, $returnUrl = null)
    {
        $headers = [
            "Authorization: Basic " . base64_encode($secretKey . ':'),
            "Content-Type: application/json"
        ];

        $body = [
            "amount" => $amount,
            "currency" => $currency,
            "description" => $description,
            "callback_url" => url('/api/hall-reservation-webhook'), // رابط الويب هوك الصحيح
                        "return_url" => $returnUrl,
            "metadata" => [
                "our_ref" => $reservationId ? "HALLRESERVATION_{$reservationId}" : null,
                "user_id" => auth()->id(),
                "site_url" => config('app.url'),
                "trainer_type" => $request->training_bags_trainer_id ? 'training_bag' : 'course'
            ],
            "source" => [
                "type" => "creditcard",
                "name" => $request->name_on_card,
                "number" => $request->card_number,
                "month" => $request->month,
                "year" => $request->year,
                "cvc" => $request->cvv
            ]
        ];

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => "https://api.moyasar.com/v1/payments",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($body),
            CURLOPT_HTTPHEADER => $headers,
        ]);

        $response = curl_exec($curl);
        $err = curl_error($curl);
        curl_close($curl);

        return $err ? ['error' => $err] : json_decode($response, true);
    }

    /**
     * Handles incoming webhooks from Moyasar for hall reservations.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
public function hallReservationWebhook(Request $request)
{
    \Log::info('Moyasar Webhook Triggered', [
        'query' => $request->query(),
        'body' => $request->all()
    ]);

    $transactionId = $request->query('id');
    $status = $request->query('status');

    if (!$transactionId || !$status) {
        return response()->json(['message' => 'Missing payment ID or status'], 400);
    }

    // جلب الحجز المرتبط بالمعاملة
    $reservation = \App\Models\HallReservation::where('moyasar_payment_id', $transactionId)->first();

    if (!$reservation) {
        \Log::warning('Reservation not found for Moyasar ID: ' . $transactionId);

        if ($request->isMethod('GET')) {
            return redirect('https://sptraining.sa/PaymentFailed');
        }

        return response()->json(['message' => 'Reservation not found'], 404);
    }

    // تحديث حالة الدفع في الحجز
    $reservation->update([
        'payment_status' => $status,
    ]);

    // تحديث جدول الدفع إذا وجد
    $payment = \App\Models\Payment::where('transaction_id', $transactionId)->first();
    if ($payment) {
        $payment->update(['status' => $status]);
    }

    // في حال نجاح الدفع، إرسال إشعار واتساب لمالك القاعة
    if ($status === 'paid') {
        $hall = \App\Models\Hall::find($reservation->hall_id);
        $user = \App\Models\User::find(optional($payment)->user_id);

        if ($hall && $user) {
            $hallOwner = $hall->user ?? null;

            if ($hallOwner && ($hallOwner->phone_number ?? $hallOwner->phone)) {
                $phone = $hallOwner->phone_number ?? $hallOwner->phone;
                $msg = "✅ تم حجز القاعة '{$hall->name}' بواسطة المستخدم {$user->name} والدفع تم بنجاح. تفاصيل الحجز: من {$reservation->date} {$reservation->start_time} إلى {$reservation->end_date} {$reservation->end_time}.";

                dispatch(new \App\Jobs\SendWhatsAppMessage($phone, $msg))->afterResponse();

                \Log::info("تم إرسال رسالة واتساب لمالك القاعة من الويب هوك: {$phone}");
            }
        }
    }

    // إعادة توجيه إذا كان الطلب قادم من متصفح
    if ($request->isMethod('GET')) {
        $redirectUrl = ($status === 'paid') ? 'https://sptraining.sa/PaymentSuccess' : 'https://sptraining.sa/PaymentFailed';
        return redirect($redirectUrl);
    }

    return response()->json(['message' => 'تم تحديث الحجز والدفع بنجاح'], 200);
}


    /**
     * Get hall reservations for a specific hall.
     *
     * @param int $hallId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getHallReservations($hallId)
    {
        $hall = Hall::find($hallId);

        if (!$hall) {
            return response()->json([
                'status' => false,
                'message' => 'القاعة غير موجودة.'
            ], 200);
        }

        $reservations = $hall->reservations->map(function ($reservation) {
            // تحويل التاريخ والوقت إلى كائن Carbon وتحديد المنطقة الزمنية
            $start = Carbon::parse($reservation->date . ' ' . $reservation->start_time)->timezone('+03:00');
            $end = Carbon::parse($reservation->end_date . ' ' . $reservation->end_time)->timezone('+03:00');

            return [
                'id' => $reservation->id,
                'start' => $start->toIso8601String(), // صيغة ISO 8601
                'end' => $end->toIso8601String(),
                'payment_status' => $reservation->payment_status,
            ];
        });

        return response()->json([
            'status' => true,
            'message' => 'تم جلب حجوزات القاعة بنجاح.',
            'hall_id' => $hall->id,
            'hall_name' => $hall->name,
            'data' => $reservations,
        ]);
    }

    /**
     * Display a listing of the halls.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        $halls = Hall::with('user')->get();
        return response()->json([
            'status' => true,
            'message' => 'Halls retrieved successfully.',
            'data' => $halls
        ]);
    }

    /**
     * Store a newly created hall in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => ['required', 'exists:users,id'],
            'name' => ['required', 'string', 'max:255'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'address' => ['nullable', 'string', 'max:255'],
            'commercial_register' => ['required', 'file', 'mimes:jpeg,png,jpg,gif,svg,pdf', 'max:2048'],
            'price_per_person' => ['nullable', 'numeric', 'min:0'],
            'preparation_available' => ['boolean'],
             'images.*' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'], // مجموعة صور
        'cover_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
            'video' => ['nullable'],
          'coffee_break' => ['boolean'],
          'min_booking' => ['nullable', 'integer', 'min:1'],
          'hall_periods' => ['nullable', 'string', 'max:50'], 
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        // تحقق من الدور والحالة
        $user = User::find($request->user_id);
        if (!in_array($user->role, ['admin', 'hall']) || $user->status !== 'approved') {
            return response()->json([
                'status' => false,
                'message' => 'المدرب لم يدفع الاشتراك أو لم يقم بتجديده في الموعد، الرجاء تجديد الاشتراك.'
            ], 200);
        }

          $data = $request->except(['images', 'cover_image', 'video', 'commercial_register']);

     if ($request->hasFile('images')) {
        $images = [];
        foreach ($request->file('images') as $image) {
            $images[] = $image->store('halls/images', 'public');
        }
        $data['images'] = $images;
    }

    // تخزين صورة الكفر
    if ($request->hasFile('cover_image')) {
        $data['cover_image'] = $request->file('cover_image')->store('halls/cover_images', 'public');
    }

    // الفيديو
    if ($request->hasFile('video')) {
        $data['video'] = $request->file('video')->store('halls/videos', 'public');
    } elseif ($request->has('video') && filter_var($request->video, FILTER_VALIDATE_URL)) {
        $data['video'] = $request->video;
    }

    // السجل التجاري
    if ($request->hasFile('commercial_register')) {
        $data['commercial_register'] = $request->file('commercial_register')->store('halls/commercial_registers', 'public');
    }
if ($request->has('coffee_break')) {
    $data['coffee_break'] = $request->coffee_break;
}
         if ($request->has('min_booking')) {
        $data['min_booking'] = $request->min_booking;
    }
if ($request->has('hall_periods')) {
    $data['hall_periods'] = $request->hall_periods;
}
        $hall = Hall::create($data);

        return response()->json([
            'status' => true,
            'message' => 'تم إنشاء القاعة بنجاح.',
            'data' => $hall
        ], 201);
    }

    /**
     * Update the specified hall in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Hall  $hall
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, Hall $hall)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => ['sometimes', 'exists:users,id'],
            'name' => ['sometimes', 'string', 'max:255'],
            'capacity' => ['sometimes', 'integer', 'min:1'],
            'address' => ['sometimes', 'string', 'max:255'],
            'commercial_register' => ['sometimes', 'file', 'mimes:jpeg,png,jpg,gif,svg,pdf', 'max:2048'],
            'price_per_person' => ['sometimes', 'numeric', 'min:0'],
            'preparation_available' => ['sometimes', 'boolean'],
            'images.*' => ['sometimes', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
'cover_image' => ['sometimes', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
            'video' => ['sometimes'],
          'coffee_break' => ['sometimes', 'boolean'],
          'min_booking' => ['sometimes', 'integer', 'min:1'],
              'hall_periods' => ['sometimes', 'string', 'max:50'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 200);
        }

        $data = $request->only([
        'user_id', 'name', 'capacity', 'address',
        'price_per_person', 'preparation_available', 'coffee_break', 'min_booking', 'hall_periods'
    ]);

    // تحديث مجموعة الصور (لو اتبعت جديدة، نستبدل القديمة)
    if ($request->hasFile('images')) {
        if ($hall->images) {
            foreach ($hall->images as $oldImage) {
                Storage::disk('public')->delete($oldImage);
            }
        }
        $storedImages = [];
        foreach ($request->file('images') as $image) {
            $storedImages[] = $image->store('halls/images', 'public');
        }
        $data['images'] = $storedImages;
    }

    // تحديث صورة الكفر
    if ($request->hasFile('cover_image')) {
        if ($hall->cover_image) {
            Storage::disk('public')->delete($hall->cover_image);
        }
        $data['cover_image'] = $request->file('cover_image')->store('halls/cover_images', 'public');
    }
        // التحقق من الفيديو (رابط أو ملف)
        if ($request->hasFile('video')) {
            if ($hall->video && !filter_var($hall->video, FILTER_VALIDATE_URL)) {
                Storage::disk('public')->delete($hall->video);
            }
            $data['video'] = $request->file('video')->store('halls/videos', 'public');
        } elseif ($request->has('video') && filter_var($request->video, FILTER_VALIDATE_URL)) {
            // لو الفيديو رابط URL
            $data['video'] = $request->video;
            // حذف الفيديو القديم إذا كان ملف (وليس رابط)
            if ($hall->video && !filter_var($hall->video, FILTER_VALIDATE_URL)) {
                Storage::disk('public')->delete($hall->video);
            }
        }

        // تحديث السجل التجاري إذا تم إرساله
        if ($request->hasFile('commercial_register')) {
            if ($hall->commercial_register) {
                Storage::disk('public')->delete($hall->commercial_register);
            }
            $data['commercial_register'] = $request->file('commercial_register')->store('halls/commercial_registers', 'public');
        }

        // تحديث القاعة
        $hall->update($data);
        $updatedHall = $hall->fresh();

        if ($updatedHall) {
            $updatedHall->load('user');
        }

        return response()->json([
            'status' => true,
            'message' => 'تم تحديث القاعة بنجاح.',
            'data' => $updatedHall,
        ]);
    }

    /**
     * Display the specified hall.
     *
     * @param  \App\Models\Hall  $hall
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(Hall $hall)
    {
        $hall->load('user');
        return response()->json([
            'status' => true,
            'message' => 'Hall retrieved successfully.',
            'data' => $hall
        ]);
    }

    /**
     * Remove the specified hall from storage.
     *
     * @param  \App\Models\Hall  $hall
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(Hall $hall)
    {
        if ($hall->image) {
            Storage::disk('public')->delete($hall->image);
        }
        if ($hall->video) {
            Storage::disk('public')->delete($hall->video);
        }

        $hall->delete();

        return response()->json([
            'status' => true,
            'message' => 'Hall deleted successfully.'
        ], 200);
    }
}
