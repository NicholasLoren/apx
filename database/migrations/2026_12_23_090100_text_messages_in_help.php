<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * FR-130: the settings guide mentions Email delivery and Text messages, and the privacy
 * notice says what we keep for text messages and who delivers them. Each sentence is
 * changed only where it still reads as shipped: edits made in Dashboard → Pages are kept.
 */
return new class extends Migration
{
    /** [slug, as shipped, updated] */
    private const UPDATES = [
        ['team-settings', '- **Settings**: every adjustable value, grouped (general, uploads, exchange, identity checks, invoices, notifications and more), each with a hint.', '- **Settings**: every adjustable value, grouped (general, uploads, exchange, identity checks, invoices, notifications and more), each with a hint. **Email delivery** holds the mail server the platform sends through, and **Text messages** the Africa\'s Talking account for SMS and which updates go by text; each has a button to send a test. Passwords and API keys are stored encrypted and never shown again.'],
        ['privacy', '| You use the site | A session cookie', '| You ask for updates by text | Your mobile number, when you agreed, and the texts we sent you (number, wording, whether it arrived, cost) | To send the updates you asked for. Basis: consent, which you can withdraw on your account page at any time. |
| You use the site | A session cookie'],
        ['privacy', '- Google or X, only if you choose to sign in with them:', '- Africa\'s Talking (Nairobi, Kenya), only if you ask for updates by text: it receives your mobile number and the text of each message in order to deliver it.
- Google or X, only if you choose to sign in with them:'],
        ['privacy', '- **Sessions:** end when you sign out or after a period without activity.', '- **Text messages:** the record of texts sent is removed after {privacy.notification_days} days. Your number stays on your account until you remove it or delete your account.
- **Sessions:** end when you sign out or after a period without activity.'],
    ];

    public function up(): void
    {
        $this->swap(0, 1);
    }

    public function down(): void
    {
        $this->swap(1, 0);
    }

    private function swap(int $from, int $to): void
    {
        foreach (self::UPDATES as $u) {
            [$slug, $find, $put] = [$u[0], $u[$from + 1], $u[$to + 1]];
            $body = DB::table('pages')->where('slug', $slug)->value('body');
            // The new sentence contains the old one, so going up also checks it is not there yet.
            if (is_string($body) && substr_count($body, $find) === 1 && ($from === 1 || ! str_contains($body, $put))) {
                DB::table('pages')->where('slug', $slug)->update(['body' => str_replace($find, $put, $body)]);
            }
        }
    }
};
