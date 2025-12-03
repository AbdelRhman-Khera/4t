<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TrainingBag;
use Illuminate\Http\Request;
use App\Models\TrainingBagsTrainerProfile;
use Illuminate\Support\Facades\Validator;
use App\Models\HallReservation;


class TrainingBagController extends Controller
{
    /**
     * Display a listing of the training bags.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        $trainingBags = TrainingBag::with(['trainingBagsTrainerProfile.user', 'hall.user'])->get();
        return response()->json([
            'status' => true,
            'message' => 'Training bags retrieved successfully.',
            'data' => $trainingBags
        ]);
    }
public function getBagsByTrainer($trainerId)
{
    $bags = TrainingBag::where('training_bags_trainer_id', $trainerId)
        ->with(['trainingBagsTrainerProfile.user', 'hall.user'])
        ->get();

    if ($bags->isEmpty()) {
        return response()->json([
            'status' => false,
            'message' => 'لا توجد حقائب تدريبية لهذا المدرب.',
            'data' => []
        ], 404);
    }

    return response()->json([
        'status' => true,
        'message' => 'تم جلب الحقائب التدريبية بنجاح.',
        'data' => $bags
    ]);
}

    /**
     * Store a newly created training bag in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */


public function store(Request $request)
{
    $validator = Validator::make($request->all(), [
        'training_bags_trainer_id' => ['nullable', 'exists:training_bags_trainers_profiles,id'],
        'hall_id' => ['nullable', 'exists:halls,id'],
        'description' => ['nullable', 'string'],
        'date' => ['nullable', 'date', 'after_or_equal:today'],
        'time' => ['nullable', 'date_format:H:i'],
        'price' => ['required', 'numeric', 'min:0'],
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => false,
            'message' => 'حدث خطأ في التحقق من البيانات.',
            'errors' => $validator->errors()
        ], 422);
    }

    // ✅ تحقق من المدرب إن كان approved
    if ($request->filled('training_bags_trainer_id')) {
        $trainerProfile = TrainingBagsTrainerProfile::with('user')->find($request->training_bags_trainer_id);

        if (!$trainerProfile || !$trainerProfile->user || $trainerProfile->user->status !== 'approved') {
            return response()->json([
                'status' => false,
                'message' => 'المدرب لم يدفع الاشتراك أو لم يقم بتجديده في الموعد، الرجاء تجديد الاشتراك.'
            ], 403);
        }

        // ✅ تحقق من حجز القاعة من قبل هذا المدرب والدفع تم
if ($request->filled('hall_id') && $request->filled('date')) {
    $validReservation = HallReservation::where('hall_id', $request->hall_id)
        ->where('training_bags_trainer_id', $trainerProfile->id) // ✅ هذا هو الصحيح
        ->where('payment_status', 'paid')
        ->whereDate('date', $request->date)
        ->exists();

    if (!$validReservation) {
        return response()->json([
            'status' => false,
            'message' => 'القاعة لم يتم حجزها بواسطة هذا المدرب أو لم يتم الدفع بعد في هذا التاريخ.',
        ], 403);
    }
}
    }

    // ✅ إنشاء الحقيبة التدريبية
    $trainingBag = TrainingBag::create($request->all());

    return response()->json([
        'status' => true,
        'message' => 'تم إنشاء الحقيبة التدريبية بنجاح.',
        'data' => $trainingBag
    ], 201);
}

    /**
     * Display the specified training bag.
     *
     * @param  \App\Models\TrainingBag  $trainingBag
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(TrainingBag $trainingBag)
    {
        $trainingBag->load(['trainingBagsTrainerProfile.user', 'hall.user']);
        return response()->json([
            'status' => true,
            'message' => 'Training bag retrieved successfully.',
            'data' => $trainingBag
        ]);
    }

    /**
     * Update the specified training bag in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\TrainingBag  $trainingBag
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, TrainingBag $trainingBag)
    {
        $validator = Validator::make($request->all(), [
            'training_bags_trainer_id' => ['nullable', 'exists:training_bags_trainers_profiles,id'],
            'hall_id' => ['nullable', 'exists:halls,id'],
            'description' => ['nullable', 'string'],
            'date' => ['nullable', 'date', 'after_or_equal:today'],
            'time' => ['nullable', 'date_format:H:i'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $trainingBag->update($request->all());

        return response()->json([
            'status' => true,
            'message' => 'Training bag updated successfully.',
            'data' => $trainingBag
        ]);
    }

    /**
     * Remove the specified training bag from storage.
     *
     * @param  \App\Models\TrainingBag  $trainingBag
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(TrainingBag $trainingBag)
    {
        $trainingBag->delete();

        return response()->json([
            'status' => true,
            'message' => 'Training bag deleted successfully.'
        ], 200);
    }
}
