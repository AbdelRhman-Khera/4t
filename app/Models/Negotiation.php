<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes; // لاستخدام الحذف الناعم

class Negotiation extends Model
{
    use SoftDeletes; // تفعيل الحذف الناعم لهذا النموذج

    // الحقول التي يمكن تعبئتها جماعياً (Mass Assignable)
    protected $fillable = [
        'sender_id',
        'receiver_id',
        'title',
        'description',
        'current_price',
        'status',
        'service_name',
    ];

    // تحويل حقل 'status' إلى نوع string (للتأكد من التعامل معه كنص)
    protected $casts = [
        'status' => 'string',
    ];

    /**
     * تعريف العلاقة مع المستخدم المُرسل (Sender).
     * المفاوضة تنتمي إلى مرسل واحد.
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /**
     * تعريف العلاقة مع المستخدم المُستقبل (Receiver).
     * المفاوضة تنتمي إلى مستقبل واحد.
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    /**
     * تعريف العلاقة مع تاريخ المفاوضة (NegotiationHistory).
     * المفاوضة الواحدة يمكن أن تحتوي على العديد من سجلات التاريخ.
     */
    public function history(): HasMany
    {
        return $this->hasMany(NegotiationHistory::class);
    }
}