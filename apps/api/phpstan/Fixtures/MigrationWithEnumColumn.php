<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enum_fixture', static function (Blueprint $table): void {
            $table->id();
            $table->enum('status', ['active', 'inactive']);
        });
    }
};
