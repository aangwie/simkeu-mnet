<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 50)->unique();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->date('billing_period');
            $table->decimal('amount', 12, 2);
            $table->enum('status', ['unpaid', 'paid', 'partial'])->default('unpaid')->index();
            $table->date('due_date');
            $table->timestamps();

            $table->unique(['customer_id', 'billing_period']);
            $table->index('billing_period');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
