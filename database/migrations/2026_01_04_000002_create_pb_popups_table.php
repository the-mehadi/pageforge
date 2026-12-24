<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pb_popups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->json('data')->nullable();
            $table->json('conditions')->nullable();
            $table->string('trigger_type', 30)->default('page_load');
            $table->string('trigger_value')->nullable();
            $table->unsignedInteger('priority')->default(10);
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('schema_version')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pb_popups');
    }
};
