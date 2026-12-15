<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

/** A mail message with the reply-to address and sign-off from Settings → Notifications. */
class Mail
{
    public static function make(): MailMessage
    {
        $mail = (new MailMessage)->salutation(setting('notifications.signature') ?: config('app.name'));
        if ($replyTo = setting('notifications.reply_to')) {
            $mail->replyTo($replyTo);
        }

        return $mail;
    }

    /**
     * Text someone typed (a name, a message), made safe for a mail line: lines are read as
     * Markdown, so "[verify](https://…)" would become a working link in our email.
     */
    public static function text(?string $value): string
    {
        return preg_replace('/([\\\\`*_{}\[\]()#+\-.!|<>~])/', '\\\\$1', (string) $value);
    }
}
