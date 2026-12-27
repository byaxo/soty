<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('bio', 160)->nullable();
            // Una portada propia (own_covers) que hace de foto.
            $table->string('avatar', 36)->nullable();
            // La canción que da color al perfil: título, artista y portada.
            $table->json('anthem')->nullable();
            $table->string('visibility', 10)->default('amigos');
            $table->boolean('ranked')->default(true);
            $table->boolean('shows_reviews')->default(false);
        });

        // Quien ya tenía cuenta entró sabiendo que nadie más vería nada: sale en Mundo si lo pide.
        DB::table('users')->update(['ranked' => false]);

        Schema::table('rankings', function (Blueprint $table) {
            // Los tops a medida llevan título, año 0 y, en «month», su número.
            $table->string('title', 40)->nullable();
            $table->timestamp('pinned_at')->nullable();
        });

        Schema::create('friendships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('friend_id')->constrained('users')->cascadeOnDelete();
            // Sin fecha, la solicitud sigue pendiente.
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'friend_id']);
            $table->index('friend_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('friendships');
        DB::table('rankings')->where('year', 0)->delete();
        Schema::table('rankings', fn (Blueprint $table) => $table->dropColumn(['title', 'pinned_at']));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['bio', 'avatar', 'anthem', 'visibility', 'ranked', 'shows_reviews']));
    }
};
