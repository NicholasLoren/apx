<?php

namespace App\Notifications;

use App\Models\Invoice;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** A new invoice for the client, or its receipt once paid (FR-81). */
class InvoiceIssued extends Notification
{
    public function __construct(public Invoice $invoice, public bool $receipt = false) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function headline(): string
    {
        return $this->receipt ? __('Receipt for invoice :number', ['number' => $this->invoice->number]) : __('Invoice :number', ['number' => $this->invoice->number]);
    }

    public function toArray(object $notifiable): array
    {
        return ['icon' => 'receipt', 'title' => $this->headline(), 'body' => $this->invoice->money($this->invoice->total_minor).($this->receipt ? __(' received. Thank you.') : __(', due ').$this->invoice->due_on?->apxDate()),
            'url' => route('dashboard.invoices.show', $this->invoice)];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $i = $this->invoice;
        $mail = Mail::make()->subject($this->headline())->greeting(__('Hello ').Mail::text($notifiable->name).',');

        return $this->receipt
            ? $mail->line(__('We received ').$i->money($i->total_minor).__(' for invoice ').$i->number.__('. Your receipt is ready.'))->action(__('Open the receipt'), route('dashboard.invoices.show', $i))
            : $mail->line(__('Invoice ').$i->number.' for '.$i->money($i->total_minor).__(' is ready, due ').$i->due_on?->apxDate().__('. The bank details are on the invoice.'))->action(__('Open the invoice'), route('dashboard.invoices.show', $i));
    }
}
