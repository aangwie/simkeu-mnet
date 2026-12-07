<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('customer_code', 50)->unique();
            $table->string('name');
            $table->string('phone', 20)->nullable();
            $table->text('address')->nullable();
            $table->string('area', 100)->nullable()->index();
            $table->foreignId('assigned_collector_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->decimal('monthly_fee', 12, 2)->default(0);
            $table->enum('status', ['active', 'isolated', 'inactive'])->default('active')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
