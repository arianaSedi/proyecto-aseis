<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\URL;

class ConfirmarCorreo extends VerifyEmail
{
    public function toMail($notifiable): MailMessage
    {
        $ruta = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $notifiable->getKey(),
            'hash' => sha1($notifiable->getEmailForVerification()),
        ], absolute: false);
        $mailer = config('mail.default');

        return (new MailMessage)
            ->mailer(config("mail.mailers.$mailer.transport") === 'log' ? 'array' : $mailer)
            ->subject('Confirma tu correo de ASEIS')
            ->greeting('Confirma tu correo electrónico')
            ->line('Se creó una cuenta de ASEIS con esta dirección.')
            ->action('Confirmar correo', rtrim(config('app.url'), '/').$ruta)
            ->line('El enlace vence en 60 minutos. Si no esperabas este correo, puedes ignorarlo.');
    }
}
