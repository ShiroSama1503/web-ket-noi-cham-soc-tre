<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email đặt lại mật khẩu (03 §2.5): link về trang frontend, hết hạn 60 phút.
 * FRONTEND_URL/auth/reset-password?token=…&email=…
 */
class DatLaiMatKhau extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(#[\SensitiveParameter] public readonly string $token) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function resetUrl(object $notifiable): string
    {
        return rtrim(config('app.frontend_url'), '/').'/auth/reset-password?'.http_build_query([
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Đặt lại mật khẩu CareNest')
            ->greeting('Xin chào!')
            ->line('Bạn nhận được email này vì có yêu cầu đặt lại mật khẩu cho tài khoản CareNest của bạn.')
            ->action('Đặt lại mật khẩu', $this->resetUrl($notifiable))
            ->line('Liên kết có hiệu lực trong 60 phút.')
            ->line('Nếu bạn không yêu cầu, hãy bỏ qua email này — mật khẩu hiện tại vẫn được giữ nguyên.')
            ->salutation('Trân trọng, đội ngũ CareNest');
    }
}
