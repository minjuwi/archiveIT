<?php

namespace App\Notifications;

use App\Models\SavedSearch;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

/** "3 new papers match your saved search" email. */
class SearchAlert extends Notification
{
    public function __construct(public SavedSearch $search, public Collection $papers) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $n = $this->papers->count();
        $mail = (new MailMessage)
            ->subject("ArchiveIT: {$n} new " . str('paper')->plural($n) . " for “{$this->search->name}”")
            ->line("New papers were published that match your saved search “{$this->search->name}”:");
        foreach ($this->papers->take(10) as $p) {
            $mail->line("• {$p->title} ({$p->year}) – " . route('papers.show', $p));
        }
        if ($n > 10) {
            $mail->line('…and ' . ($n - 10) . ' more.');
        }

        return $mail->action('See all results', $this->search->url())
            ->line('You can turn these emails off in My library.');
    }
}
