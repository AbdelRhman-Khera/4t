<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MainCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MainCategoryController extends Controller
{



    public function index()
    {
        $mainCategories = MainCategory::all();
        return response()->json([
            'status' => true,
            'message' => 'Main categories retrieved successfully.',
            'data' => $mainCategories
        ]);
    }




    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255', 'unique:main_categories'],
            'icon' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'], // Example for image upload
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
            $iconPath = $request->file('icon')->store('icons/main_categories', 'public'); // Store in storage/app/public/icons/main_categories
        }

        $mainCategory = MainCategory::create([
            'name' => $request->name,
            'icon' => $iconPath,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Main category created successfully.',
            'data' => $mainCategory
        ], 201);
    }




public function show(MainCategory $mainCategory)
{
    $mainCategory->load('subCategories');

    return response()->json([
        'status' => true,
        'message' => 'Main category retrieved successfully.',
        'data' => $mainCategory
    ]);
}




public function update(Request $request, MainCategory $mainCategory)
{
    $validator = Validator::make($request->all(), [
        'name' => ['nullable', 'string', 'max:255', 'unique:main_categories,name,' . $mainCategory->id],
        'icon' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,svg', 'max:2048'],
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => false,
            'message' => 'Validation error',
            'errors' => $validator->errors()
        ], 422);
    }

    // تحديث الأيقونة فقط إن وُجدت
    if ($request->hasFile('icon')) {
        // حذف الأيقونة القديمة إن وُجدت (فعّل السطر التالي إن كنت تستخدم التخزين)
        // if ($mainCategory->icon) {
        //     Storage::disk('public')->delete($mainCategory->icon);
        // }

        $iconPath = $request->file('icon')->store('icons/main_categories', 'public');
        $mainCategory->icon = $iconPath;
    }

    // تحديث الحقول الأخرى المُرسلة فقط
    $mainCategory->fill($request->only(['name']))->save();

    return response()->json([
        'status' => true,
        'message' => 'Main category updated successfully.',
        'data' => $mainCategory
    ]);
}




    public function destroy(MainCategory $mainCategory)
    {
        if ($mainCategory->icon) {
            // Storage::disk('public')->delete($mainCategory->icon); // Uncomment if using Storage facade
        }
        $mainCategory->delete();

        return response()->json([
            'status' => true,
            'message' => 'Main category deleted successfully.'
        ], 200); // OK
    }
}
