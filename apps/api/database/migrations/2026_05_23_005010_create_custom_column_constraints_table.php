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
        Schema::create('custom_column_constraints', function (Blueprint $table) {
            $table->id();
            $table->uuid('constraint_uuid')->unique();
            $table->foreignId('column_id')->constrained('custom_columns')->cascadeOnDelete();
            $table->foreignId('constraint_type_id')->constrained('custom_column_constraint_types')->restrictOnDelete();
            $table->json('parameters')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('custom_column_constraints');
    }
};
