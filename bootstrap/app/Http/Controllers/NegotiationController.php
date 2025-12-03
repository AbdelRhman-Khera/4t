<?php

namespace App\Http\Controllers;

use App\Models\Negotiation;
use App\Models\NegotiationHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;

class NegotiationController extends Controller
{
    
public function getBetweenUsers(Request $request)
{
    $request->validate([
        'user1_id' => 'required|exists:users,id',
        'user2_id' => 'required|exists:users,id',
        'service_name' => 'nullable|string',
    ]);

    // تحميل العلاقة مع sender و receiver للحصول على الأسماء
    $negotiations = Negotiation::with(['sender:id,name', 'receiver:id,name'])
        ->where(function ($query) use ($request) {
            $query->where('sender_id', $request->user1_id)
                  ->where('receiver_id', $request->user2_id);
        })->orWhere(function ($query) use ($request) {
            $query->where('sender_id', $request->user2_id)
                  ->where('receiver_id', $request->user1_id);
        });

    if ($request->filled('service_name')) {
        $negotiations->where('service_name', 'like', '%' . $request->service_name . '%');
    }

    $negotiations = $negotiations->orderBy('created_at', 'asc')->get();

    if ($negotiations->isEmpty()) {
        return response()->json([
            'status' => false,
            'message' => 'لا يوجد مفاوضات بين الطرفين بالخدمة المحددة'
        ], 200);
    }

    return response()->json([
        'status' => true,
        'message' => 'تم جلب المفاوضات بنجاح',
        'data' => $negotiations
    ], 200);
}



    /**
     * Create a new negotiation (initial offer).
     * يقوم بإنشاء مفاوضة جديدة (عرض مبدئي).
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        // Validate the request data.
        $request->validate([
            'receiver_id' => ['required', 'exists:users,id', Rule::notIn([Auth::id()])], // Cannot negotiate with self
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'initial_price' => 'required|numeric|min:0',
            'service_name' => 'required|string|max:255', // Added service_name validation
        ]);

        $senderId = Auth::id();

        // Create the negotiation.
        $negotiation = Negotiation::create([
            'sender_id' => $senderId,
            'receiver_id' => $request->receiver_id,
            'title' => $request->title,
            'description' => $request->description,
            'initial_price' => $request->initial_price, // Store initial price
            'current_price' => $request->initial_price,
            'status' => 'pending', // Initial status.
            'service_name' => $request->service_name, // Added service_name to creation
        ]);

        // Record the initial offer in history.
        NegotiationHistory::create([
            'negotiation_id' => $negotiation->id,
            'user_id' => $senderId,
            'message' => 'Initial offer for: ' . $request->title,
            'offered_price' => $request->initial_price,
            'type' => 'initial_offer',
        ]);

        return response()->json([
            'message' => 'Negotiation created successfully.',
            'negotiation' => $negotiation->load('sender', 'receiver', 'history') // Load relationships.
        ], 201);
    }


    /**
     * Add a counter offer or a message to an existing negotiation.
     * إضافة عرض مضاد أو رسالة إلى مفاوضة موجودة.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Negotiation  $negotiation
     * @return \Illuminate\Http\JsonResponse
     */
public function addOffer(Request $request, Negotiation $negotiation)
{
    $request->validate([
        'message' => 'nullable|string|max:1000',
        'offered_price' => 'nullable|numeric|min:0',
    ]);

    $userId = Auth::id();

    Log::info('DEBUG (Final): Current Authenticated User ID: ' . $userId);
    Log::info('DEBUG (Final): Negotiation ID being processed: ' . $negotiation->id);
    Log::info('DEBUG (Final): Negotiation Sender ID from object: ' . $negotiation->sender_id);
    Log::info('DEBUG (Final): Negotiation Receiver ID from object: ' . $negotiation->receiver_id);
    Log::info('DEBUG (Final): Negotiation Status from object: ' . $negotiation->status);

    // الشرط الأول: التأكد من أن المستخدم جزء من المفاوضة
    if ((int)$userId !== (int)$negotiation->sender_id && (int)$userId !== (int)$negotiation->receiver_id) {
        Log::warning('Unauthorized access to negotiation.', [
            'user_id' => $userId,
            'negotiation_id' => $negotiation->id,
        ]);
        return response()->json(['message' => 'Unauthorized to access this negotiation.'], 403);
    }

    // الشرط الثاني: حالة مرفوضة لا تسمح بإضافة عرض جديد
   if (in_array($negotiation->status, ['accepted', 'completed_payment'])) {

        return response()->json(['message' => 'Negotiation is not in an active state for new offers/messages.'], 400);
    }

    // التجهيز للعرض
    $historyType = 'message';
    $message = $request->message;
    $offeredPrice = $request->offered_price;

    if ($offeredPrice !== null) {
        $negotiation->current_price = $offeredPrice;
        $negotiation->status = 'counter_offered';
        $historyType = 'counter_offer';
        $message = $message ?: 'New counter offer.';
    } elseif ($message === null) {
        return response()->json(['message' => 'Either message or offered_price must be provided.'], 400);
    }

    $negotiation->save();

    NegotiationHistory::create([
        'negotiation_id' => $negotiation->id,
        'user_id' => $userId,
        'message' => $message,
        'offered_price' => $offeredPrice,
        'type' => $historyType,
    ]);

    return response()->json([
        'message' => 'Offer/message added successfully.',
        'negotiation' => $negotiation->load('sender', 'receiver', 'history.user'),
    ]);
}



    /**
     * Update the status of a negotiation (accept/reject).
     * تحديث حالة المفاوضة (قبول/رفض).
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Negotiation  $negotiation
     * @return \Illuminate\Http\JsonResponse
     */

public function updateStatus(Request $request, Negotiation $negotiation)
{
    // Validate the request data.
    $request->validate([
        'action' => ['required', 'string', Rule::in(['accepted', 'rejected'])],
    ]);

    $userId = Auth::id();

    // Logs for debugging
    Log::info('Updating negotiation status', [
        'user_id' => $userId,
        'auth_user' => Auth::user(),
        'negotiation_receiver_id' => $negotiation->receiver_id,
        'negotiation_id' => $negotiation->id,
        'status' => $negotiation->status,
        'action' => $request->action,
    ]);

    // Only the receiver can accept or reject.
// Only the receiver can accept or reject.
// تأكد من أن كلتا القيمتين من نوع integer قبل المقارنة
if ((int)$userId !== (int)$negotiation->receiver_id) {
    Log::warning('Unauthorized status update attempt', [
        'user_id' => $userId,
        'negotiation_receiver_id' => $negotiation->receiver_id,
    ]);

    return response()->json(['message' => 'Unauthorized to update negotiation status.'], 403);
}

    // Prevent status changes if already accepted/rejected/completed.
    if (in_array($negotiation->status, ['accepted', 'rejected', 'completed_payment'])) {
        Log::warning('Status change rejected due to current status', [
            'current_status' => $negotiation->status,
        ]);

        return response()->json(['message' => 'Negotiation status cannot be changed from its current state.'], 400);
    }

    $negotiation->status = $request->action;
    $negotiation->save();

    // Record the status change in history.
    NegotiationHistory::create([
        'negotiation_id' => $negotiation->id,
        'user_id' => $userId,
        'message' => 'Negotiation ' . $request->action . '.',
        'type' => 'status_update',
    ]);

    $responseMessage = 'Negotiation ' . $request->action . ' successfully.';
    if ($request->action === 'accepted') {
        $responseMessage .= ' Please proceed to payment.';
    }

    return response()->json([
        'message' => $responseMessage,
        'negotiation' => $negotiation->load('sender', 'receiver', 'history')
    ]);
}

    /**
     * Display a specific negotiation with its full history.
     * عرض مفاوضة محددة مع تاريخها الكامل.
     *
     * @param  \App\Models\Negotiation  $negotiation
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(Negotiation $negotiation)
    {
        $userId = Auth::id();

        // Check if the authenticated user is part of this negotiation.
        // التحقق مما إذا كان المستخدم المصادق عليه جزءًا من هذه المفاوضة.
        if ($userId !== $negotiation->sender_id && $userId !== $negotiation->receiver_id) {
            return response()->json(['message' => 'Unauthorized to view this negotiation.'], 403);
        }

        // Load the negotiation with its sender, receiver, and history.
        // تحميل المفاوضة مع المرسل والمستقبل وتاريخها.
        return response()->json([
            'negotiation' => $negotiation->load('sender', 'receiver', 'history.user') // Load user for each history entry.
        ]);
    }

    /**
     * Display all negotiations for the authenticated user (as sender or receiver).
     * عرض جميع المفاوضات للمستخدم المصادق عليه (سواء كان مرسلاً أو مستقبلاً).
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $userId = Auth::id();

        // Get negotiations where the user is either the sender or the receiver.
        // الحصول على المفاوضات حيث يكون المستخدم إما المرسل أو المستقبل.
       $negotiationsQuery = Negotiation::where(function ($query) use ($userId) {
    $query->where('sender_id', $userId)
          ->orWhere('receiver_id', $userId);
})->with('sender', 'receiver')->latest();

if ($request->has('status')) {
    $negotiationsQuery->where('status', $request->status);
}

$negotiations = $negotiationsQuery->get();


        // Optional: Filter by status if a 'status' query parameter is provided.
        // اختياري: التصفية حسب الحالة إذا تم توفير معلمة استعلام 'status'.
        if ($request->has('status')) {
            $status = $request->status;
            $negotiations = $negotiations->filter(function ($negotiation) use ($status) {
                return $negotiation->status === $status;
            });
        }

        return response()->json(['negotiations' => $negotiations]);
    }

    /**
     * Display all negotiations for a specific service provider (receiver).
     * عرض جميع المفاوضات لمقدم خدمة محدد (المستقبل).
     *
     * @param  int  $providerId
     * @return \Illuminate\Http\JsonResponse
     */
    public function providerNegotiations(int $providerId)
    {
        // You might want to add authorization here, e.g., only admins or the provider themselves can view this.
        // قد ترغب في إضافة تفويض هنا، على سبيل المثال، يمكن للمسؤولين فقط أو مقدم الخدمة نفسه عرض هذا.
        // For now, it's accessible if the providerId is valid.

        $negotiations = Negotiation::where('receiver_id', $providerId)
                                ->with('sender', 'receiver')
                                ->latest()
                                ->get();

        return response()->json(['negotiations' => $negotiations]);
    }

    /**
     * Soft delete a negotiation.
     * حذف مفاوضة بشكل ناعم.
     *
     * @param  \App\Models\Negotiation  $negotiation
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(Negotiation $negotiation)
    {
        $userId = Auth::id();

        // Only the sender or receiver of the negotiation can soft delete it.
        // فقط المرسل أو المستقبل للمفاوضة يمكنه حذفها بشكل ناعم.
        if ($userId !== $negotiation->sender_id && $userId !== $negotiation->receiver_id) {
            return response()->json(['message' => 'Unauthorized to delete this negotiation.'], 403);
        }

        $negotiation->delete(); // This performs a soft delete.

        return response()->json(['message' => 'Negotiation deleted successfully (soft deleted).']);
    }

    /**
     * Restore a soft-deleted negotiation.
     * استعادة مفاوضة تم حذفها بشكل ناعم.
     *
     * @param  int  $negotiationId
     * @return \Illuminate\Http\JsonResponse
     */
    public function restore(int $negotiationId)
    {
        // Find the negotiation, including soft-deleted ones.
        // البحث عن المفاوضة، بما في ذلك المفاوضات المحذوفة بشكل ناعم.
        $negotiation = Negotiation::withTrashed()->find($negotiationId);

        if (!$negotiation) {
            return response()->json(['message' => 'Negotiation not found.'], 404);
        }

        $userId = Auth::id();

        // Only the sender or receiver can restore it.
        // فقط المرسل أو المستقبل يمكنه استعادتها.
        if ($userId !== $negotiation->sender_id && $userId !== $negotiation->receiver_id) {
            return response()->json(['message' => 'Unauthorized to restore this negotiation.'], 403);
        }

        $negotiation->restore(); // This restores the soft-deleted negotiation.

        return response()->json(['message' => 'Negotiation restored successfully.']);
    }
}
