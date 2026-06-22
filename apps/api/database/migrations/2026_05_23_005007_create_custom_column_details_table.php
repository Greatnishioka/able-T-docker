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
        Schema::create('custom_column_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('column_id')->unique()->constrained('custom_columns')->cascadeOnDelete();
            $table->foreignId('column_type_id')->constrained('custom_column_types')->restrictOnDelete();
            $table->string('name');
            $table->text('default_value')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('custom_column_details');
    }
};
