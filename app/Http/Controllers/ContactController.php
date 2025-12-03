<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Contact;

class ContactController extends Controller
{
    public function requestProfit(Request $request)
{
    $validated = $request->validate([
        'name'    => 'required|string|max:255',
        'email'   => 'nullable|email|max:255',
        'phone'   => 'nullable|string|max:20',
        'message' => 'required|string',
    ]);

    $validated['type'] = 'profit_request';

    $contact = Contact::create($validated);

    return response()->json([
        'message' => 'تم إرسال طلب الأرباح بنجاح',
        'data'    => $contact,
    ], 201);
}

public function getProfitRequests()
{
    $requests = Contact::where('type', 'profit_request')->latest()->get();

    return response()->json([
        'message' => 'طلبات الأرباح',
        'data'    => $requests
    ]);
}

    
    // 🔹 إنشاء رسالة تواصل
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'    => 'required|string|max:255',
            'email'   => 'nullable|email|max:255',
            'phone'   => 'nullable|string|max:20',
            'message' => 'required|string',
        ]);

        $contact = Contact::create($validated);

        return response()->json([
            'message' => 'تم إرسال الرسالة بنجاح',
            'data'    => $contact,
        ], 201);
    }

    // 🔹 عرض كل الرسائل (مثلاً للإدارة)
public function index()
{
    $contacts = Contact::where('type', 'general')
                       ->latest()
                       ->get();

    return response()->json([
        'message' => 'قائمة الرسائل العامة',
        'data'    => $contacts,
    ]);
}

    // 🔹 عرض رسالة محددة
    public function show($id)
    {
        $contact = Contact::find($id);

        if (!$contact) {
            return response()->json(['message' => 'الرسالة غير موجودة'], 404);
        }

        return response()->json([
            'message' => 'تفاصيل الرسالة',
            'data'    => $contact,
        ]);
    }

    // 🔹 حذف رسالة
    public function destroy($id)
    {
        $contact = Contact::find($id);

        if (!$contact) {
            return response()->json(['message' => 'الرسالة غير موجودة'], 404);
        }

        $contact->delete();

        return response()->json(['message' => 'تم حذف الرسالة بنجاح']);
    }
}
