<?php

namespace App\Domain\Billing\Notifications;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Payment $payment) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Payment received: '.$this->payment->description)
            ->line("Thank you. We received {$this->payment->currency} {$this->payment->amountDecimal()} for {$this->payment->description}.")
            ->line('Receipt number: '.strtoupper(substr($this->payment->uuid, 0, 8)))
            ->action('View receipt', route('billing.receipt', $this->payment));
    }
}
