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
        return $this->receipt ? "Receipt for invoice {$this->invoice->number}" : "Invoice {$this->invoice->number}";
    }

    public function toArray(object $notifiable): array
    {
        return ['icon' => 'receipt', 'title' => $this->headline(), 'body' => $this->invoice->money($this->invoice->total_minor).($this->receipt ? ' received. Thank you.' : ', due '.$this->invoice->due_on?->apxDate()),
            'url' => route('dashboard.invoices.show', $this->invoice)];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $i = $this->invoice;
        $mail = Mail::make()->subject($this->headline())->greeting('Hello '.Mail::text($notifiable->name).',');

        return $this->receipt
            ? $mail->line('We received '.$i->money($i->total_minor).' for invoice '.$i->number.'. Your receipt is ready.')->action('Open the receipt', route('dashboard.invoices.show', $i))
            : $mail->line('Invoice '.$i->number.' for '.$i->money($i->total_minor).' is ready, due '.$i->due_on?->apxDate().'. The bank details are on the invoice.')->action('Open the invoice', route('dashboard.invoices.show', $i));
    }
}
