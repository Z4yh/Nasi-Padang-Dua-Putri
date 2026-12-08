<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SendOtpNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $otp,
        public string $purpose = 'password'
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $isEmailChange = $this->purpose === 'email';

        $subject = $isEmailChange
            ? 'Kode Verifikasi OTP Pergantian Email - RM Padang Tiga Putri'
            : 'Kode Verifikasi OTP - RM Padang Tiga Putri';

        $actionDescription = $isEmailChange
            ? 'Kami menerima permintaan perubahan alamat email pada akun Anda.'
            : 'Kami menerima permintaan perubahan kata sandi pada akun Anda.';

        return (new MailMessage)
            ->subject($subject)
            ->greeting('Halo, ' . $notifiable->name . '!')
            ->line($actionDescription)
            ->line('Gunakan 6 digit kode OTP berikut untuk menyetujui dan menyelesaikan verifikasi:')
            ->line('## ' . $this->otp)
            ->line('Kode ini hanya berlaku selama 5 menit. Jangan berikan kode ini kepada siapa pun demi keamanan akun Anda.')
            ->salutation('Salam hormat, RM Padang Tiga Putri');
    }
}
