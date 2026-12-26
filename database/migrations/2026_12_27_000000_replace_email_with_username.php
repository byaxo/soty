<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->nullable()->unique()->after('name');
            // Huella del código que sustituye al correo para recuperar la cuenta.
            $table->string('recovery_code')->nullable()->after('password');
        });

        // Quien ya tuviera cuenta entra con lo que iba antes de la arroba.
        foreach (DB::table('users')->orderBy('id')->get(['id', 'email']) as $user) {
            $base = Str::limit(preg_replace('/[^a-z0-9._-]/', '', Str::lower(Str::before($user->email, '@'))), 20, '');
            $username = strlen($base) < 3 ? "soty$user->id" : $base;
            DB::table('users')->where('id', $user->id)->update([
                'username' => DB::table('users')->where('username', $username)->exists() ? "$username-$user->id" : $username,
            ]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->nullable(false)->change();
            $table->dropUnique(['email']);
        });
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('email'));
        Schema::dropIfExists('password_reset_tokens');

        // Los identificadores de MusicBrainz tienen 36 caracteres.
        Schema::table('songs', fn (Blueprint $table) => $table->string('cover', 36)->nullable()->change());
    }

    // No hay vuelta atrás: los correos se han borrado.
};
