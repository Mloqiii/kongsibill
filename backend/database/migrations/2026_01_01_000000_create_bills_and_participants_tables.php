<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{
 public function up(): void
 {
 Schema::create('bills', function (Blueprint $table) {
 $table->id();
 $table->foreignId('user_id')->constrained()->cascadeOnDelete();
 $table->string('title');
 $table->decimal('total', 10, 2);
 $table->timestamps();
 });
 Schema::create('participants', function (Blueprint $table) {
 $table->id();
 $table->foreignId('bill_id')->constrained()->cascadeOnDelete();
 $table->string('name');
 $table->decimal('amount', 10, 2);
 $table->string('reference')->unique(); // like a virtual account number
 $table->string('status')->default('PENDING'); // PENDING or PAID
 $table->timestamp('paid_at')->nullable();
 $table->timestamps();
 });
 }
 public function down(): void
 {
 Schema::dropIfExists('participants');
 Schema::dropIfExists('bills');
 }
};
