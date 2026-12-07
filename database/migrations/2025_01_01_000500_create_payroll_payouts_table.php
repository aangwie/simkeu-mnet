<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collector_id')->constrained('users')->cascadeOnDelete();
            $table->string('period_month', 7)->index();
            $table->integer('total_transactions')->default(0);
            $table->decimal('total_commission', 12, 2)->default(0);
            $table->decimal('allowance_amount', 12, 2)->default(0);
            $table->decimal('bonus_or_deduction', 12, 2)->default(0);
            $table->decimal('net_payout', 12, 2)->default(0);
            $table->enum('status', ['draft', 'paid'])->default('draft')->index();
            $table->datetime('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['collector_id', 'period_month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_payouts');
    }
};
