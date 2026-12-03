<?php

namespace App\Domain\Identity\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells an applicant whether their teacher request was approved. */
class TeacherRequestReviewed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public bool $approved) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $app = (string) config('app.name');

        if ($this->approved) {
            return (new MailMessage)
                ->subject("Your {$app} teacher account is ready")
                ->line('Your request for a teacher account has been approved.')
                ->line('Sign in to create your first class, share its join code and set assignments.')
                ->action('Open the teacher dashboard', route('teacher.dashboard'));
        }

        return (new MailMessage)
            ->subject("Your {$app} teacher request")
            ->line('Your request for a teacher account was not approved. Your student account still works as before.')
            ->line('If you are a teacher, reply to this email from your school address and we will look at it again.');
    }
}
