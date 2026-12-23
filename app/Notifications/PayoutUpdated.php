<?php

namespace App\Notifications;

use App\Models\Payout;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** A payout to a seller or provider: on its way (`due`), sent, or cancelled (FR-84, FR-85). */
class PayoutUpdated extends Notification
{
    public function __construct(public Payout $payout, public string $event) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function headline(): string
    {
        return match ($this->event) {
            'sent' => __('Payout sent: :amount', ['amount' => $this->payout->money($this->payout->amount_minor)]),
            'cancelled' => __('Payout cancelled for order :reference', ['reference' => $this->payout->orderReference()]),
            default => __('Payout on its way for order :reference', ['reference' => $this->payout->orderReference()]),
        };
    }

    private function body(): string
    {
        $p = $this->payout;

        return match ($this->event) {
            'sent' => __('We sent :amount to your bank account, reference :ref.', ['amount' => $p->money($p->amount_minor), 'ref' => $p->sent_reference]),
            'cancelled' => __('Reason: :reason', ['reason' => $p->cancel_reason]),
            default => __(':amount will be sent to your bank account by :date.', ['amount' => $p->money($p->amount_minor), 'date' => $p->due_at?->apxDate()])
                .(! $p->user?->payout_details ? ' '.__('Add your bank details in My money first.') : ''),
        };
    }

    public function toArray(object $notifiable): array
    {
        return ['icon' => 'banknote', 'title' => $this->headline(), 'body' => $this->body(), 'url' => route('dashboard.money')];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return Mail::make()->subject($this->headline())->greeting(__('Hello ').Mail::text($notifiable->name).',')
            ->line($this->body())->action(__('Open My money'), route('dashboard.money'));
    }
}
