<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pb_page_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained('pb_pages')->cascadeOnDelete();
            $table->json('data')->nullable();
            $table->unsignedInteger('schema_version')->default(1);
            $table->string('label')->nullable();
            $table->unsignedBigInteger('created_by')->nullable()->index();
            $table->timestamps();

            $table->index(['page_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pb_page_revisions');
    }
};
