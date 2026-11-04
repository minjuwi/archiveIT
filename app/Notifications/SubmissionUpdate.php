<?php

namespace App\Notifications;

use App\Models\Paper;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Emails the student, or the library staff, when a submission moves through review. */
class SubmissionUpdate extends Notification
{
    public function __construct(public Paper $paper, public string $event, public ?string $comments = null) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        [$subject, $line, $url] = match ($this->event) {
            'submitted' => ['New submission to review', 'A student submitted a paper for review.', route('reviews.show', $this->paper)],
            'resubmitted' => ['Revised submission to review', 'A student sent a revised version of a paper that is being reviewed.', route('reviews.show', $this->paper)],
            'revision' => ['Revision requested', 'The library asked for changes to your submission.', route('submissions.edit', $this->paper)],
            'approved' => ['Submission approved', 'Your submission was approved and is waiting to be published.', route('submissions.index')],
            'declined' => ['Submission declined', 'Your submission was declined.', route('submissions.index')],
            'published' => ['Your paper is now public', 'Your paper was published in the repository.', route('papers.show', $this->paper)],
        };

        $mail = (new MailMessage)->subject("ArchiveIT: {$subject}")->line($line)->line("“{$this->paper->title}”");
        if ($this->comments) {
            $mail->line('Comments: ' . $this->comments);
        }

        return $mail->action('Open in ArchiveIT', $url);
    }
}
