<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Order chats are kept for good as the trail of each trade (D-30). Record which
 * side wrote each message, so the record still reads after an account is erased
 * and its id is cleared.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_messages', function (Blueprint $table) {
            $table->string('party', 10)->nullable()->after('user_id'); // buyer, seller, staff; null for system notes
        });

        // Correlated subqueries: works on MySQL and on SQLite (tests), which has no UPDATE … JOIN.
        DB::table('order_messages')->whereNotNull('user_id')->where('system', false)->update(['party' => DB::raw(
            "case when user_id = (select buyer_id from orders where orders.id = order_messages.order_id) then 'buyer'
                  when user_id = (select seller_id from orders where orders.id = order_messages.order_id) then 'seller' else 'staff' end"
        )]);
    }

    public function down(): void
    {
        Schema::table('order_messages', fn (Blueprint $table) => $table->dropColumn('party'));
    }
};
