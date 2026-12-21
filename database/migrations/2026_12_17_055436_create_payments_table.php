<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('order_id', 100);
            $table->string('source_app', 50)->nullable();
            $table->string('gateway', 30);
            $table->string('payment_method', 30)->default('card');
            $table->decimal('amount', 12, 2);
            $table->string('currency', 10);
            $table->string('status', 20)->default('pending');
            $table->string('gateway_transaction_id')->nullable();
            $table->string('mode', 20)->default('sandbox');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
