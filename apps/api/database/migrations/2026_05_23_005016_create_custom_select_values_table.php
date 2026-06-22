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
        Schema::create('custom_select_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('row_id')->constrained('custom_rows')->cascadeOnDelete();
            $table->foreignId('column_id')->constrained('custom_columns')->cascadeOnDelete();
            $table->foreignId('selected_option_id')->constrained('custom_column_options')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['row_id', 'column_id']);
            $table->index('row_id');
            $table->index(['column_id', 'selected_option_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('custom_select_values');
    }
};
