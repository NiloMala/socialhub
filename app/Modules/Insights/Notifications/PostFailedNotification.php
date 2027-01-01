<?php

namespace App\Modules\Insights\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class PostFailedNotification extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    /** @param  list<string>  $failures  uma linha por conta que falhou */
    public function __construct(
        public readonly string $title,
        public readonly string $post,
        public readonly array $failures,
        public readonly string $postId,
    ) {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->error()
            ->subject($this->title)
            ->greeting('Olá!')
            ->line('Publicação: '.Str::limit($this->post, 100));

        foreach ($this->failures as $failure) {
            $mail->line(Str::limit($failure, 300));
        }

        return $mail
            ->action('Ver a publicação', rtrim((string) config('app.url'), '/').'/publicacoes/'.$this->postId)
            ->line('Nada foi reenviado automaticamente por este aviso.')
            ->salutation('Equipe '.config('app.name'));
    }
}
