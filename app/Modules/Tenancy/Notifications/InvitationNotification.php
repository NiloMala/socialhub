<?php

namespace App\Modules\Tenancy\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvitationNotification extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $token, public readonly string $organizationName)
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function url(): string
    {
        return config('socialhub.frontend_url').'/convite?'.http_build_query(['token' => $this->token]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        // O nome vem de um usuário: sem caracteres de markdown para não virar link no e-mail.
        $name = preg_replace('/[\[\]()<>*_`#|\\\\]/u', '', $this->organizationName);

        return (new MailMessage)
            ->subject('Convite para o '.config('app.name'))
            ->greeting('Olá!')
            ->line("Você foi convidado para a organização {$name}.")
            ->action('Aceitar convite', $this->url())
            ->line('O convite vale por 7 dias.')
            ->line('Se você não esperava este convite, ignore este e-mail.')
            ->salutation('Equipe '.config('app.name'));
    }
}
