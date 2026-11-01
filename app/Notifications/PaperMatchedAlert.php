<?php

namespace App\Notifications;

use App\Models\Paper;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaperMatchedAlert extends Notification
{
    public function __construct(public Paper $paper)
    {
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New paper matches your ArchiveIT alert')
            ->line('A new paper was published that matches one of your saved searches:')
            ->line($this->paper->title)
            ->action('View paper', route('papers.show', $this->paper))
            ->line('You can remove alerts any time from the Alerts page.');
    }
}
