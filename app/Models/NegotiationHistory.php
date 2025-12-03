<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NegotiationHistory extends Model
{
    // اسم الجدول في قاعدة البيانات إذا كان مختلفاً عن الاسم الافتراضي (negotiation_histories)
    protected $table = 'negotiation_histories';

    // الحقول التي يمكن تعبئتها جماعياً
    protected $fillable = [
        'negotiation_id',
        'user_id',
        'message',
        'offered_price',
        'type',
    ];

    // تحويل حقل 'type' إلى نوع string
    protected $casts = [
        'type' => 'string',
    ];

    /**
     * تعريف العلاقة مع المفاوضة الأم (Negotiation).
     * سجل التاريخ ينتمي إلى مفاوضة واحدة.
     */
    public function negotiation(): BelongsTo
    {
        return $this->belongsTo(Negotiation::class);
    }

    /**
     * تعريف العلاقة مع المستخدم الذي قام بهذا الإدخال في التاريخ.
     * سجل التاريخ ينتمي إلى مستخدم واحد.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}