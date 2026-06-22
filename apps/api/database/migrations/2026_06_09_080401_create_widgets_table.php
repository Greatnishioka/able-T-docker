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
        Schema::create('widgets', function (Blueprint $table) {
            $table->id();
            $table->uuid('widget_uuid')->unique();
            $table->foreignId('dashboard_id')->constrained('dashboards')->cascadeOnDelete();
            $table->foreignId('source_table_id')->constrained('custom_tables')->cascadeOnDelete();
            $table->foreignId('widget_type_id')->constrained('widget_types')->restrictOnDelete();
            $table->string('title')->nullable();
            $table->foreignId('metric_id')->nullable()->constrained('widget_metrics')->restrictOnDelete();
            $table->foreignId('group_by_column_id')->nullable()->constrained('custom_columns')->nullOnDelete();
            $table->foreignId('value_column_id')->nullable()->constrained('custom_columns')->nullOnDelete();
            $table->foreignId('sort_column_id')->nullable()->constrained('custom_columns')->nullOnDelete();
            $table->foreignId('sort_direction_id')->nullable()->constrained('sort_directions')->restrictOnDelete();
            $table->unsignedInteger('limit_count')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['dashboard_id', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('widgets');
    }
};
