<?php

namespace App\Modules\Social\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ClientConnectedNotification extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $network,
        public readonly string $username,
        public readonly string $accountId,
    ) {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Conta conectada pelo link: {$this->network}")
            ->greeting('Olá!')
            ->line("Uma conta foi conectada pelo link de conexão: {$this->network}, {$this->username}.")
            ->action('Ver a conta', rtrim((string) config('app.url'), '/').'/contas/'.$this->accountId)
            ->line('Se você não esperava por isso, desconecte a conta e revogue o link.')
            ->salutation('Equipe '.config('app.name'));
    }
}
