<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->enum('type', ['payable', 'receivable']);
            $table->uuid('payable_id')->nullable()->constrained('account_payables')->nullOnDelete();
            $table->uuid('receivable_id')->nullable()->constrained('account_receivables')->nullOnDelete();
            $table->string('payment_method'); // cash, transfer, qris
            $table->decimal('amount', 15, 2);
            $table->date('payment_date');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_payments');
    }
};
