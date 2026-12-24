<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pb_pages', function (Blueprint $table) {
            $table->json('published_meta')->nullable()->after('published_data');
        });
    }

    public function down(): void
    {
        Schema::table('pb_pages', function (Blueprint $table) {
            $table->dropColumn('published_meta');
        });
    }
};
