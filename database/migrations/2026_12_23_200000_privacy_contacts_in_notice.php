<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** T-32: the privacy notice names the data protection officer from Settings → General, once there is one. */
return new class extends Migration
{
    private const SHIPPED = 'APXTRACT, Kampala, Uganda, is the controller of the personal data described here. Contact us about privacy at [{contact.privacy}](mailto:{contact.privacy}).';

    private const UPDATED = 'APXTRACT, Kampala, Uganda, is the controller of the personal data described here. Contact us about privacy at [{contact.privacy}](mailto:{contact.privacy}). {contact.dpo}';

    public function up(): void
    {
        $this->swap(self::SHIPPED, self::UPDATED);
    }

    public function down(): void
    {
        $this->swap(self::UPDATED, self::SHIPPED);
    }

    private function swap(string $find, string $put): void
    {
        $body = DB::table('pages')->where('slug', 'privacy')->value('body');
        if (is_string($body) && substr_count($body, $find) === 1 && ! str_contains($body, $put)) {
            DB::table('pages')->where('slug', 'privacy')->update(['body' => str_replace($find, $put, $body)]);
        }
    }
};
