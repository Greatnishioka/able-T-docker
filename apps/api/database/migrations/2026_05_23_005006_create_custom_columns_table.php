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
        Schema::create('custom_columns', function (Blueprint $table) {
            $table->id();
            $table->uuid('column_uuid')->unique();
            $table->foreignId('table_id')->constrained('custom_tables')->cascadeOnDelete();
            $table->unsignedInteger('sort_order');
            $table->boolean('is_required')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('custom_columns');
    }
};
