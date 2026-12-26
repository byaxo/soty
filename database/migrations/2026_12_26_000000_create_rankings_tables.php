<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rankings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            // 0 = ranking anual. No es NULL para que la clave única también lo cubra.
            $table->unsignedTinyInteger('month')->default(0);
            $table->unsignedTinyInteger('winner_position')->nullable();
            $table->text('dedication')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'year', 'month']);
        });

        Schema::create('songs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ranking_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->string('title', 120);
            $table->string('artist', 120);
            $table->text('review')->nullable();
            $table->timestamps();

            $table->unique(['ranking_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('songs');
        Schema::dropIfExists('rankings');
    }
};
