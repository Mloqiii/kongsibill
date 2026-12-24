<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->date('due_on')->nullable();
            $table->json('items')->nullable(); // null when the bill was split equally
            $table->decimal('extras', 10, 2)->default(0); // service charge and tax
            $table->string('share_token', 40)->nullable()->unique();
        });
        Schema::table('participants', function (Blueprint $table) {
            $table->string('method')->nullable(); // BANK, CASH or PAYER (paid the shop)
        });

        // Bills made before this change need a share link and a payment method too
        DB::table('bills')->orderBy('id')->each(fn ($bill) => DB::table('bills')
            ->where('id', $bill->id)->update(['share_token' => Str::random(40)]));
        DB::table('participants')->where('status', 'PAID')->update(['method' => 'BANK']);
    }

    public function down(): void
    {
        Schema::table('participants', fn (Blueprint $table) => $table->dropColumn('method'));
        Schema::table('bills', function (Blueprint $table) {
            $table->dropUnique(['share_token']);
            $table->dropColumn(['due_on', 'items', 'extras', 'share_token']);
        });
    }
};
