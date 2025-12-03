<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Fee;

class FeeController extends Controller
{
    public function store(Request $request)
    {
        $user = auth()->user(); // باستخدام Sanctum

        if (!$user || $user->role !== 'admin') {
            return response()->json(['message' => 'غير مصرح لك بتنفيذ هذا الإجراء'], 403);
        }

        $request->validate([
            'amount' => 'nullable|numeric|min:0|max:100',
            'tax_amount' => 'nullable|numeric|min:0|max:100',
            'platform_fee' => 'nullable|numeric|min:0|max:100',
        ]);

        // حذف السجل القديم
        Fee::truncate();

        // إنشاء سجل جديد كنسبة مئوية
        $fee = Fee::create([
            'amount' => $request->amount,
            'tax_amount' => $request->tax_amount ?? 0,
            'platform_fee' => $request->platform_fee ?? 0,
        ]);

        return response()->json([
            'message' => 'تم تحديث البيانات بنجاح',
            'data' => $fee
        ], 201);
    }

    public function show()
    {
        $fee = Fee::latest()->first();

        if (!$fee) {
            return response()->json(['message' => 'لا توجد بيانات حالياً'], 404);
        }

        return response()->json(['data' => $fee], 200);
    }
}
