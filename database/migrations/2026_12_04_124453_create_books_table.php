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
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('title')->index();
            $table->string('isbn', 20)->nullable()->index();
            $table->text('description')->nullable();
            $table->string('publisher')->nullable()->index();
            $table->unsignedSmallInteger('publication_year')->nullable()->index();
            $table->string('edition')->nullable();
            $table->string('language', 50)->nullable();
            $table->text('cover_image_path')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
