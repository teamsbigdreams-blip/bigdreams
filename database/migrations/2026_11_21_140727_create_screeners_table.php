<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('screeners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('company')->onDelete('cascade');
            $table->date('date');
            $table->string('pattern_name', 50)->default('HOURLY_DYNAMIC_HH_HL');
            $table->decimal('close', 15, 2)->nullable();
            $table->decimal('price_current', 15, 2)->nullable();
            $table->decimal('result', 15, 2)->nullable();

            $table->timestamps();

            $table->unique(['date', 'company_id', 'pattern_name'], 'uq_screeners_date_company_pattern');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('screeners');
    }
};
