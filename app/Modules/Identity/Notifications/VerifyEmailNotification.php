<?php

namespace App\Modules\Identity\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class VerifyEmailNotification extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function url(object $notifiable): string
    {
        return URL::temporarySignedRoute('auth.email.verify', now()->addMinutes(60), [
            'id' => $notifiable->getKey(),
            'hash' => hash('sha256', $notifiable->getEmailForVerification()),
        ]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Confirme seu e-mail')
            ->greeting('Olá!')
            ->line('Confirme seu endereço de e-mail para concluir o cadastro.')
            ->action('Confirmar e-mail', $this->url($notifiable))
            ->line('O link vale por 60 minutos.')
            ->line('Se você não criou uma conta, ignore este e-mail.')
            ->salutation('Equipe '.config('app.name'));
    }
}
