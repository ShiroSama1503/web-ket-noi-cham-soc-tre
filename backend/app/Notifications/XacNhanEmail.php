<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * Email xác nhận tài khoản (03 §2.2): link có chữ ký, hết hạn 60 phút, gửi qua queue.
 * Link trỏ về API GET /api/auth/email/verify/{id}/{hash}; API xác nhận xong redirect về frontend.
 */
class XacNhanEmail extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        $this->afterCommit();
    }

    protected function verificationUrl($notifiable): string
    {
        return URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes(60),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ],
        );
    }

    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject('Xác nhận email tài khoản CareNest')
            ->greeting('Xin chào!')
            ->line('Cảm ơn bạn đã đăng ký CareNest. Vui lòng bấm nút bên dưới để xác nhận địa chỉ email.')
            ->action('Xác nhận email', $url)
            ->line('Liên kết có hiệu lực trong 60 phút.')
            ->line('Nếu bạn không đăng ký tài khoản, hãy bỏ qua email này.')
            ->salutation('Trân trọng, đội ngũ CareNest');
    }
}
