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
        Schema::create('widget_filters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('widget_id')->constrained('widgets')->cascadeOnDelete();
            $table->foreignId('column_id')->constrained('custom_columns')->cascadeOnDelete();
            $table->foreignId('operator_id')->constrained('filter_operators')->restrictOnDelete();
            $table->text('value')->nullable();
            $table->text('value_to')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['widget_id', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('widget_filters');
    }
};
