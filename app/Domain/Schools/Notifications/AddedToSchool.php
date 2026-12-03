<?php

namespace App\Domain\Schools\Notifications;

use App\Models\School;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AddedToSchool extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  string|null  $token  Password-reset token for new accounts.
     */
    public function __construct(
        public School $school,
        public User $addedBy,
        public ?string $token = null,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $app = (string) config('app.name');
        $message = (new MailMessage)
            ->subject("You've been added as a teacher at {$this->school->name}")
            ->line("{$this->addedBy->name} added you as a teacher at {$this->school->name} on {$app}, a typing practice website for schools.");

        if ($this->token !== null && $notifiable instanceof User) {
            return $message
                ->line("Your username is {$notifiable->username}. Choose a password to sign in. The link works for 60 minutes; after that use \"Forgot password\".")
                ->action('Choose your password', route('password.reset', ['token' => $this->token, 'email' => $notifiable->email]));
        }

        return $message
            ->line('Sign in with your existing account to see the school\'s classes.')
            ->action('Open the teacher dashboard', route('teacher.dashboard'));
    }
}
