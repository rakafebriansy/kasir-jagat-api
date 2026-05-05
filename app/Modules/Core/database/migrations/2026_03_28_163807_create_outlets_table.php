<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('outlets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();

            $table->string('name');
            $table->text('address')->nullable();
            $table->string('print_header')->nullable();
            $table->string('print_phone')->nullable();
            $table->text('print_footer')->nullable();
            $table->boolean('is_tax_active')->default(false);
            $table->decimal('tax_percentage', 5, 2)->default(11.00);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('outlets');
    }
};
