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
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('collected_by')->constrained('users')->cascadeOnDelete();
            $table->enum('payment_method', ['cash_collector', 'transfer_admin', 'cash_admin'])->index();
            $table->decimal('amount_paid', 12, 2);
            $table->decimal('commission_earned', 12, 2)->default(0);
            $table->foreignId('deposit_id')->nullable()->constrained('collector_deposits')->nullOnDelete();
            $table->string('proof_image')->nullable();
            $table->datetime('paid_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
