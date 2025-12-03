<?php

namespace App\Mail;

use App\Models\User; // لا تنسَ استيراد نموذج المستخدم
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccountApproved extends Mailable
{
    use Queueable, SerializesModels;

    public $user;

    /**
     * إنشاء مثيل رسالة جديد.
     */
    public function __construct(User $user)
    {
        $this->user = $user;
    }

    /**
     * الحصول على مظروف الرسالة.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'تهانينا! تم تفعيل حسابك وجاهز للاستخدام', // موضوع البريد الإلكتروني
        );
    }

    /**
     * الحصول على تعريف محتوى الرسالة.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'emails.account.approved', // ستكون هذه هي عرض Blade Markdown الخاص بك
            // يمكنك أيضًا استخدام 'view' لعرض Blade عادي: 'view: 'emails.account.approved',
            with: [
                'userName' => $this->user->name,
                // يمكنك تمرير أي بيانات أخرى تحتاجها في عرض البريد الإلكتروني
            ],
        );
    }

    /**
     * الحصول على المرفقات للرسالة.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}