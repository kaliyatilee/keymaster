<?php

namespace App\Domain\Identity\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sent to administrators when someone asks for a teacher account. */
class TeacherRequestReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public User $applicant) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New teacher request on '.config('app.name'))
            ->line("{$this->applicant->name} (username {$this->applicant->username}, {$this->applicant->email}) has asked for a teacher account.")
            ->line('Approve only people you can confirm are teachers: teachers can invite children into classes. You can approve once they have verified their email address.')
            ->action('Review teacher requests', route('admin.teacher-requests.index'));
    }
}
