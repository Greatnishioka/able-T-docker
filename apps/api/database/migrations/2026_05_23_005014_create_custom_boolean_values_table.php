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
        Schema::create('custom_boolean_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('row_id')->constrained('custom_rows')->cascadeOnDelete();
            $table->foreignId('column_id')->constrained('custom_columns')->cascadeOnDelete();
            $table->boolean('value');
            $table->timestamps();

            $table->unique(['row_id', 'column_id']);
            $table->index('row_id');
            $table->index(['column_id', 'value']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('custom_boolean_values');
    }
};
