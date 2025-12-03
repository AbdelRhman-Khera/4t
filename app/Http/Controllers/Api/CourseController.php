<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lecture;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\TrainersProfile;
use Illuminate\Support\Facades\Log;
use App\Models\HallReservation; 
use Illuminate\Support\Facades\Cache;


class CourseController extends Controller
{

    public function index()
    {
        $courses = Cache::remember('courses_all', 3600, function () {
            return Course::with(['trainer.user', 'hall.user'])->get();
        });

        return response()->json([
            'status' => true,
            'message' => 'Courses retrieved successfully.',
            'data' => $courses
        ]);
    }

public function getCoursesByTrainer($trainerId)
{
 $cacheKey = "trainer_courses_{$trainerId}";

        $courses = Cache::remember($cacheKey, 3600, function () use ($trainerId) {
            return Course::where('trainer_id', $trainerId)
                ->with(['trainer.user', 'hall.user'])
                ->get();
        });

        if ($courses->isEmpty()) {
            return response()->json([
                'status' => false,
                'message' => 'لا توجد دورات لهذا المدرب.',
                'data' => []
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'تم جلب دورات المدرب بنجاح.',
            'data' => $courses
    ]);
}


public function store(Request $request)
{
    $validator = Validator::make($request->all(), [
        'trainer_id' => ['nullable', 'exists:trainers_profiles,id'],
        'hall_id' => ['nullable', 'exists:halls,id'],
        'description' => ['nullable', 'string'],
        'name' => ['nullable', 'string'],
        'lecture_count' => ['required', 'integer', 'min:1'],
        'duration_hours' => ['required', 'numeric', 'min:0.5'],
        'price' => ['required', 'numeric', 'min:0'],
        'lectures' => ['required', 'array'],
        'lectures.*.title' => ['required', 'string'],
        'lectures.*.date' => ['required', 'date', 'after_or_equal:today'],
        'lectures.*.start_time' => ['required', 'date_format:H:i'],
        'lectures.*.end_time' => ['required', 'date_format:H:i'],
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => false,
            'message' => 'حدث خطأ في التحقق من البيانات',
            'errors' => $validator->errors()
        ], 422);
    }

    // ✅ تحقق من حالة المدرب
    if ($request->filled('trainer_id')) {
        $trainerProfile = TrainersProfile::with('user')->find($request->trainer_id);

        if (!$trainerProfile || !$trainerProfile->user || $trainerProfile->user->status !== 'approved') {
            return response()->json([
                'status' => false,
                'message' => 'المدرب لم يدفع الاشتراك أو لم يجدده في الموعد، الرجاء تجديد الاشتراك.',
            ], 403);
        }

        if ($trainerProfile->user->status_expires_at && !Carbon::parse($trainerProfile->user->status_expires_at)->isFuture()) {
            return response()->json([
                'status' => false,
                'message' => 'انتهت صلاحية اشتراك المدرب، الرجاء تجديد الاشتراك.',
            ], 403);
        }
    }

    // ✅ تحقق من أن القاعة محجوزة من نفس المدرب وأن حالة الحجز مدفوعة
    if ($request->filled('hall_id') && $request->filled('trainer_id')) {
        $hallReservation = HallReservation::where('hall_id', $request->hall_id)
            ->where('trainer_id', $request->trainer_id)
            ->where('payment_status', 'paid')
            ->whereDate('date', $request->lectures[0]['date'])
            ->first();

        if (!$hallReservation) {
            return response()->json([
                'status' => false,
                'message' => 'القاعة لم يتم حجزها بواسطة هذا المدرب أو لم يتم الدفع بعد.',
            ], 403);
        }
    }

    // ✅ تحقق من توقيت المحاضرات
    foreach ($request->lectures as $index => $lecture) {
        $start = Carbon::createFromFormat('H:i', $lecture['start_time']);
        $end = Carbon::createFromFormat('H:i', $lecture['end_time']);

        if ($end->lessThanOrEqualTo($start)) {
            return response()->json([
                'status' => false,
                'message' => "وقت الانتهاء يجب أن يكون بعد وقت البدء في المحاضرة رقم " . ($index + 1),
            ], 422);
        }
    }

    if (count($request->lectures) != $request->lecture_count) {
        return response()->json([
            'status' => false,
            'message' => 'عدد المحاضرات لا يطابق الحقل lecture_count',
        ], 422);
    }

    // ✅ إنشاء الدورة والمحاضرات
    $course = Course::create([
        'trainer_id' => $request->trainer_id,
        'hall_id' => $request->hall_id,
        'description' => $request->description,
        'name' => $request->name,
        'lecture_count' => $request->lecture_count,
        'duration_hours' => $request->duration_hours,
        'price' => $request->price,
        'date' => $request->lectures[0]['date'] ?? now()->toDateString(),
    ]);

    $createdLectures = [];
    foreach ($request->lectures as $lecture) {
        $createdLectures[] = Lecture::create([
            'course_id' => $course->id,
            'title' => $lecture['title'],
            'date' => $lecture['date'],
            'start_time' => $lecture['start_time'],
            'end_time' => $lecture['end_time'],
        ]);
    }
  // بعد إنشاء الكورس في store
Cache::forget('courses_all');
Cache::forget("trainer_courses_{$request->trainer_id}");


    return response()->json([
        'status' => true,
        'message' => 'تم حفظ الدورة والمحاضرات بنجاح',
        'data' => [
            'course' => $course,
            'lectures' => $createdLectures,
        ],
    ], 201);
}


 public function show(Course $course)
    {
        $cacheKey = "course_{$course->id}";

        $courseData = Cache::remember($cacheKey, 3600, function () use ($course) {
            return $course->load(['trainer.user', 'hall.user']);
        });

        return response()->json([
            'status' => true,
            'message' => 'Course retrieved successfully.',
            'data' => $courseData
        ]);
    }


    public function update(Request $request, Course $course)
    {
        $validator = Validator::make($request->all(), [
            'trainer_id' => ['nullable', 'exists:trainers_profiles,id'],
            'hall_id' => ['nullable', 'exists:halls,id'],
            'date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'description' => ['nullable', 'string'],
            'name' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

      
        $course->update($request->all());

        // مسح الكاش
        Cache::forget('courses_all');
        Cache::forget("trainer_courses_{$course->trainer_id}");
        Cache::forget("course_{$course->id}");

        return response()->json([
            'status' => true,
            'message' => 'Course updated successfully.',
            'data' => $course
        ]);
    }


      public function destroy(Course $course)
    {
        $trainerId = $course->trainer_id;
        $courseId = $course->id;

        $course->delete();

        // مسح الكاش
        Cache::forget('courses_all');
        Cache::forget("trainer_courses_{$trainerId}");
        Cache::forget("course_{$courseId}");

        return response()->json([
            'status' => true,
            'message' => 'Course deleted successfully.'
        ], 200);
    }
}
