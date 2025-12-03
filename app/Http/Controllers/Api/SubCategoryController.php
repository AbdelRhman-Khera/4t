<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SubCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage; // إضافة هذا للاستخدام مع Storage::disk()
use Illuminate\Support\Facades\Cache; // إضافة الكاش

class SubCategoryController extends Controller
{
    /**
     * Display a listing of the sub categories.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        // استخدام Cache::remember لجلب جميع الفئات الفرعية من الكاش أو قاعدة البيانات
        $subCategories = Cache::remember('sub_categories_all', now()->addHours(1), function () {
            return SubCategory::with('mainCategory')->get();
        });

        return response()->json([
            'status' => true,
            'message' => 'Sub categories retrieved successfully.',
            'data' => $subCategories
        ]);
    }

    /**
     * Store a newly created sub category in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'icon' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
            'description' => ['nullable', 'string'],
            'main_category_id' => ['required', 'exists:main_categories,id'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $iconPath = null;
        if ($request->hasFile('icon')) {
            $iconPath = $request->file('icon')->store('icons/sub_categories', 'public');
        }

        $subCategory = SubCategory::create([
            'name' => $request->name,
            'icon' => $iconPath,
            'description' => $request->description,
            'main_category_id' => $request->main_category_id,
        ]);

        // مسح كاش جميع الفئات الفرعية بعد إضافة فئة فرعية جديدة
        Cache::forget('sub_categories_all');
        // مسح الكاش الخاص بالفئة الرئيسية المرتبطة، لأنها تعرض الفئات الفرعية
        Cache::forget("main_category_{$request->main_category_id}");


        return response()->json([
            'status' => true,
            'message' => 'Sub category created successfully.',
            'data' => $subCategory
        ], 201);
    }

    /**
     * Display the specified sub category.
     *
     * @param  \App\Models\SubCategory  $subCategory
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(SubCategory $subCategory)
    {
        $cacheKey = "sub_category_{$subCategory->id}";

        // جلب الفئة الفرعية مع الفئة الرئيسية من الكاش أو قاعدة البيانات
        $subCategoryData = Cache::remember($cacheKey, now()->addHours(1), function () use ($subCategory) {
            return $subCategory->load('mainCategory');
        });

        return response()->json([
            'status' => true,
            'message' => 'Sub category retrieved successfully.',
            'data' => $subCategoryData
        ]);
    }

    /**
     * Update the specified sub category in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\SubCategory  $subCategory
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, SubCategory $subCategory)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['nullable', 'string', 'max:255'],
            'icon' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
            'description' => ['nullable', 'string'],
            'main_category_id' => ['nullable', 'exists:main_categories,id'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        // حفظ main_category_id القديم قبل التحديث
        $oldMainCategoryId = $subCategory->main_category_id;

        // تحديث الأيقونة إن وُجدت
        if ($request->hasFile('icon')) {
            // حذف الأيقونة القديمة إذا كانت موجودة
            if ($subCategory->icon) {
                Storage::disk('public')->delete($subCategory->icon);
            }

            $iconPath = $request->file('icon')->store('icons/sub_categories', 'public');
            $subCategory->icon = $iconPath;
        }

        // تحديث فقط الحقول المُرسلة (ماعدا الأيقونة التي حدثناها يدويًا)
        $subCategory->fill($request->only(['name', 'description', 'main_category_id']));
        $subCategory->save();

        // مسح كاش جميع الفئات الفرعية والكاش الخاص بالفئة المحدثة
        Cache::forget('sub_categories_all');
        Cache::forget("sub_category_{$subCategory->id}");

        // إذا تغيرت الفئة الرئيسية، امسح الكاش الخاص بالفئات الرئيسية القديمة والجديدة
        if ($request->filled('main_category_id') && $request->main_category_id != $oldMainCategoryId) {
            Cache::forget("main_category_{$oldMainCategoryId}");
            Cache::forget("main_category_{$request->main_category_id}");
        } else if ($request->filled('main_category_id')) {
            // إذا لم تتغير ولكن تم إرسالها (لتأكيد)
             Cache::forget("main_category_{$request->main_category_id}");
        }


        return response()->json([
            'status' => true,
            'message' => 'Sub category updated successfully.',
            'data' => $subCategory
        ]);
    }

    /**
     * Remove the specified sub category from storage.
     *
     * @param  \App\Models\SubCategory  $subCategory
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(SubCategory $subCategory)
    {
        $subCategoryId = $subCategory->id; // حفظ الـ ID قبل الحذف
        $mainCategoryId = $subCategory->main_category_id; // حفظ الـ main_category_id قبل الحذف

        if ($subCategory->icon) {
            Storage::disk('public')->delete($subCategory->icon);
        }
        $subCategory->delete();

        // مسح كاش جميع الفئات الفرعية والكاش الخاص بالفئة المحذوفة
        Cache::forget('sub_categories_all');
        Cache::forget("sub_category_{$subCategoryId}");
        // مسح الكاش الخاص بالفئة الرئيسية المرتبطة
        Cache::forget("main_category_{$mainCategoryId}");

        return response()->json([
            'status' => true,
            'message' => 'Sub category deleted successfully.'
        ], 200);
    }
}
