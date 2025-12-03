<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Collection;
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




class AdminCollectionController extends Controller
{
    // ✅ عرض كل التحصيلات
    public function index()
    {
        $collections = Collection::with('user')->get();

        return response()->json($collections);
    }

// ✅ عرض الطلبات المعلقة فقط
public function pending()
{
    $collections = Collection::with('user')
        ->where('status', 'pending')
        ->get();

    return response()->json($collections);
}

// ✅ عرض كل الطلبات ما عدا المعلقة
public function nonPending()
{
    $collections = Collection::with('user')
        ->where('status', '!=', 'pending')
        ->get();

    return response()->json($collections);
}


public function store(Request $request)
{
    $data = $request->validate([
       'user_id' => 'required|integer',
        'request_name' => 'required|string|max:255',
        'description' => 'required|string',
        'type' => 'required|string',
        'summary.total_paid' => 'required|numeric',
        'summary.total_discount' => 'required|numeric',
        'summary.net_total' => 'required|numeric',
        'deduction_per_payment.platform_fee_percent' => 'required|numeric',
        'deduction_per_payment.tax_amount_percent' => 'required|numeric',
        'total_payments' => 'required|integer',
          'email' => 'nullable|email',
    'phone' => 'nullable|string|max:20',
    'IPN' => 'nullable|string|max:255',
    ]);

    // ✅ التحقق من وجود تحصيل معلق لنفس المستخدم
    $existingPending = Collection::where('user_id', $data['user_id'])
        ->where('status', 'pending')
        ->exists();

    if ($existingPending) {
        return response()->json([
            'message' => 'لا يمكن إنشاء تحصيل جديد لأن هناك طلبًا معلقًا لهذا المستخدم.',
        ], 400);
    }

    // ✅ إنشاء التحصيل الجديد
    $collection = Collection::create([
        'user_id' => $data['user_id'],
        'request_name' => $data['request_name'],
        'description' => $data['description'],
        'type' => $data['type'],
        'total_paid' => $data['summary']['total_paid'],
        'total_discount' => $data['summary']['total_discount'],
        'net_total' => $data['summary']['net_total'],
        'platform_fee_percent' => $data['deduction_per_payment']['platform_fee_percent'],
        'tax_amount_percent' => $data['deduction_per_payment']['tax_amount_percent'],
        'total_payments' => $data['total_payments'],
         'email' => $data['email'] ,
    'phone' => $data['phone'] ,
    'IPN' => $data['IPN'] ,
        'status' => 'pending',
    ]);

    return response()->json($collection, 201);
}



    // ✅ عرض تحصيل محدد
    public function show($id)
    {
        $collection = Collection::with('user')->findOrFail($id);

        return response()->json([
            'user' => $collection->user, // بيانات المستخدم
            'request_name' => $collection->request_name,
            'description' => $collection->description,
            'type' => $collection->type,
            'summary' => [
                'total_paid' => $collection->total_paid,
                'total_discount' => $collection->total_discount,
                'net_total' => $collection->net_total,
            ],
            'deduction_per_payment' => [
                'platform_fee_percent' => $collection->platform_fee_percent,
                'tax_amount_percent' => $collection->tax_amount_percent,
            ],
            'total_payments' => $collection->total_payments,
               'email' => $collection->email,
    'phone' => $collection->phone,
    'IPN' => $collection->IPN,
        ]);
    }

public function updateStatusAndDeletePayments(Request $request, $userId) // تغيير اسم المتغير ليعكس استخدامه كـ user_id
{
    $user = Auth::user();

    if (!$user || $user->role !== 'admin') {
        return response()->json(['message' => 'غير مصرح لك بتنفيذ هذا الإجراء'], 403);
    }

    $data = $request->validate([
        'status' => 'required|in:pending,approved,rejected,done'
    ]);

    // البحث عن المجموعة باستخدام user_id
    // إذا كان user_id فريدًا لكل مجموعة، استخدم first()
    // إذا كان يمكن أن يكون هناك عدة مجموعات لنفس user_id، قد تحتاج إلى منطق إضافي لتحديد المجموعة الصحيحة.
    $collection = Collection::withoutGlobalScopes()->where('user_id', $userId)->first();

    if (!$collection) {
        return response()->json(['message' => 'التحصيل غير موجود لـ user_id هذا'], 404);
    }

    $collection->status = $data['status'];
    $collection->save();

    // بقية الكود كما هو... حذف المدفوعات المرتبطة بالخدمات المملوكة
    try {
        $ownerId = $collection->user_id; // هذا سيبقى هو نفسه $userId الذي مررته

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
                'message' => 'تم تحديث الحالة ولكن لا توجد خدمات مملوكة لهذا المستخدم، لذلك لم يتم حذف أي مدفوعات.',
                'status' => $collection->status,
                'deleted_count' => 0,
            ]);
        }

        $deletedCount = 0;
        foreach ($ownedServiceConditions as $condition) {
            $count = Payment::where('subscribable_type', $condition['type'])
                            ->whereIn('subscribable_id', $condition['ids'])
                            ->delete();

            $deletedCount += $count;
        }

        return response()->json([
            'message' => 'تم تحديث الحالة وحذف المدفوعات المرتبطة بالخدمات المملوكة.',
            'status' => $collection->status,
            'deleted_count' => $deletedCount,
        ]);

    } catch (\Exception $e) {
        \Log::error('خطأ أثناء حذف المدفوعات للخدمات المملوكة: ' . $e->getMessage());

        return response()->json([
            'message' => 'تم تحديث الحالة، ولكن حدث خطأ أثناء حذف المدفوعات.',
            'status' => $collection->status,
            'error' => $e->getMessage(),
        ], 500);
    }
}




    // ✅ تعديل تحصيل
    public function update(Request $request, $id)
    {
           $user = Auth::user();

    // ✅ التحقق أن المستخدم أدمن
    if (!$user || $user->role !== 'admin') {
        return response()->json(['message' => 'غير مصرح لك بتنفيذ هذا الإجراء'], 403);
    }
        $collection = Collection::findOrFail($id);

        $data = $request->validate([
            'user_id' => 'sometimes|exists:users,id',
            'request_name' => 'sometimes|string|max:255',
            'description' => 'sometimes|string',
            'type' => 'sometimes|string',
            'summary.total_paid' => 'sometimes|numeric',
            'summary.total_discount' => 'sometimes|numeric',
            'summary.net_total' => 'sometimes|numeric',
            'deduction_per_payment.platform_fee_percent' => 'sometimes|numeric',
            'deduction_per_payment.tax_amount_percent' => 'sometimes|numeric',
            'total_payments' => 'sometimes|integer',
              'email' => 'sometimes|email',
    'phone' => 'sometimes|string|max:20',
    'IPN' => 'sometimes|string|max:255',
                'status' => 'sometimes|in:pending,approved,rejected,done', // ← أضف هذا

        ]);

        $collection->update([
            'user_id' => $data['user_id'] ?? $collection->user_id,
            'request_name' => $data['request_name'] ?? $collection->request_name,
            'description' => $data['description'] ?? $collection->description,
            'type' => $data['type'] ?? $collection->type,
            'total_paid' => $data['summary']['total_paid'] ?? $collection->total_paid,
            'total_discount' => $data['summary']['total_discount'] ?? $collection->total_discount,
            'net_total' => $data['summary']['net_total'] ?? $collection->net_total,
            'platform_fee_percent' => $data['deduction_per_payment']['platform_fee_percent'] ?? $collection->platform_fee_percent,
            'tax_amount_percent' => $data['deduction_per_payment']['tax_amount_percent'] ?? $collection->tax_amount_percent,
            'total_payments' => $data['total_payments'] ?? $collection->total_payments,
                'status' => $data['status'] ?? $collection->status,
                   'email' => $data['email'] ?? $collection->email,
    'phone' => $data['phone'] ?? $collection->phone,
    'IPN' => $data['IPN'] ?? $collection->IPN,

        ]);

        return response()->json($collection);
    }

    // ✅ حذف تحصيل
    public function destroy($id)
    {
        $collection = Collection::findOrFail($id);
        $collection->delete();

        return response()->json(['message' => 'تم حذف التحصيل بنجاح']);
    }
}
