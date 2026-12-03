<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class RecuperarContrasena extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->mailer($this->mailerPrivado(config('mail.default')))
            ->subject('Restablece tu contraseña de ASEIS')
            ->view('auth.correo-recuperacion', [
                'codigo' => $this->token,
                'enlace' => rtrim(config('app.url'), '/').route('password.reset', [], false),
                'minutos' => config('auth.passwords.'.config('auth.defaults.passwords').'.expire'),
            ]);
    }

    private function mailerPrivado(string $nombre): string
    {
        $config = config("mail.mailers.$nombre");
        if ($config['transport'] === 'log') {
            return 'array';
        }
        // Conserva la cadena de entrega configurada, incluso si incluye un respaldo log.
        if (in_array($config['transport'], ['failover', 'roundrobin'], true)) {
            $privado = $nombre.'_recuperacion';
            $config['mailers'] = array_map($this->mailerPrivado(...), $config['mailers']);
            config(["mail.mailers.$privado" => $config]);

            return $privado;
        }

        return $nombre;
    }
}
