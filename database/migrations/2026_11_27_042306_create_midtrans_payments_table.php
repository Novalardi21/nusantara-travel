<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('midtrans_payments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('id_pesan')->index();
            $table->string('order_id', 50)->unique();
            $table->unsignedBigInteger('amount');
            $table->string('status', 32)->default('creating');
            $table->text('snap_token')->nullable();
            $table->text('redirect_url')->nullable();
            $table->string('transaction_id', 100)->nullable();
            $table->string('payment_type', 50)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('midtrans_payments');
    }
};
