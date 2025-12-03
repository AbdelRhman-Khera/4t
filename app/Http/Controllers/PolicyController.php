<?php

namespace App\Http\Controllers;

use App\Models\Policy;
use Illuminate\Http\Request;

class PolicyController extends Controller
{
    // عرض كل السياسات
    public function index()
    {
        return response()->json(Policy::where('is_active', true)->get());
    }

    // عرض سياسة معينة
    public function show($id)
    {
        $policy = Policy::findOrFail($id);
        return response()->json($policy);
    }

    // إنشاء سياسة جديدة
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
        ]);

        $policy = Policy::create($validated);
        return response()->json($policy, 201);
    }

    // تحديث سياسة
    public function update(Request $request, $id)
    {
        $policy = Policy::findOrFail($id);

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'content' => 'sometimes|string',
            'is_active' => 'sometimes|boolean',
        ]);

        $policy->update($validated);
        return response()->json($policy);
    }

    // حذف سياسة
    public function destroy($id)
    {
        $policy = Policy::findOrFail($id);
        $policy->delete();

        return response()->json(['message' => 'Policy deleted']);
    }
}
