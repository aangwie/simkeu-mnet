<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collector_deposits', function (Blueprint $table) {
            $table->id();
            $table->string('deposit_code', 50)->unique();
            $table->foreignId('collector_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('total_cash_amount', 12, 2);
            $table->enum('status', ['pending', 'verified', 'rejected'])->default('pending')->index();
            $table->text('notes')->nullable();
            $table->datetime('deposited_at');
            $table->datetime('verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collector_deposits');
    }
};
