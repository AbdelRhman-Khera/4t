<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشغيل الهجرات.
     */
    public function up(): void
    {
        Schema::table('negotiations', function (Blueprint $table) {
            // إضافة حقول sender_id و receiver_id كـ nullable في البداية
            // هذا يسمح بوجود سجلات قديمة لا تحتوي على هذه القيم
            $table->foreignId('sender_id')->nullable()->constrained('users')->onDelete('cascade')->after('id'); // يمكنك تحديد مكانها
            $table->foreignId('receiver_id')->nullable()->constrained('users')->onDelete('cascade')->after('sender_id');

            // إضافة حقول العنوان والوصف والسعر الحالي
            $table->string('title')->nullable()->after('receiver_id'); // يمكن أن تكون nullable إذا كانت السجلات القديمة لا تحتوي عليها
            $table->text('description')->nullable()->after('title');
            $table->decimal('current_price', 10, 2)->nullable()->after('description'); // يمكن أن تكون nullable

            // تعديل حقل status ليحتوي على القيم الجديدة
            $table->string('status')->default('pending')->change();

            // إضافة عمود للحذف الناعم
            $table->softDeletes();
        });
    }

    /**
     * التراجع عن الهجرات.
     */
    public function down(): void
    {
        Schema::table('negotiations', function (Blueprint $table) {
            // إزالة عمود الحذف الناعم أولاً
            $table->dropSoftDeletes();

            // إزالة المفاتيح الخارجية
            $table->dropForeign(['sender_id']);
            $table->dropForeign(['receiver_id']);

            // إزالة الأعمدة
            $table->dropColumn(['sender_id', 'receiver_id', 'title', 'description', 'current_price']);

            // إعادة حقل status إلى حالته الأصلية إذا كان قد تم تعديله
            $table->string('status')->default('pending')->change();
        });
    }
};
