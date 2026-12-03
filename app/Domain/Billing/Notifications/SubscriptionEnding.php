<?php

namespace App\Domain\Billing\Notifications;

use App\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubscriptionEnding extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Subscription $subscription) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $plan = $this->subscription->plan->name;
        $date = $this->subscription->ends_at->toFormattedDayDateString();
        $whose = $this->subscription->school_id !== null ? 'Your school\'s' : 'Your';

        return (new MailMessage)
            ->subject("{$whose} {$plan} plan ends on {$date}")
            ->line("{$whose} {$plan} plan on ".config('app.name')." ends on {$date}.")
            ->line('Renew for 1, 3 or 12 months with PayPal or Paynow (EcoCash, OneMoney or card) to keep your limits. Nothing is deleted if it ends: classes and students stay, but you cannot add more than the free plan allows.')
            ->action('Renew now', route('billing'));
    }
}
