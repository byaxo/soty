<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CustomTopController;
use App\Http\Controllers\FriendController;
use App\Http\Controllers\OwnCoverController;
use App\Http\Controllers\RankingController;
use App\Http\Controllers\RecoveryController;
use App\Http\Controllers\SocialController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::view('/crear', 'create')->middleware('guest')->name('create');
Route::view('/terminos', 'legal.terms')->name('terms');
Route::view('/seguridad', 'legal.security')->name('security');
Route::view('/app', 'phone')->name('app');
Route::get('/app/soty.apk', function () {
    abort_unless(is_file(config('soty.apk')), 404);

    // Privada: va con la cookie de sesión, y un proxy no debe repartirla.
    return response()->download(config('soty.apk'), 'soty.apk', ['Content-Type' => 'application/vnd.android.package-archive'])->setPrivate();
})->middleware('throttle:covers')->name('app.download');

Route::middleware(['auth', 'throttle:rankings'])->controller(RankingController::class)->group(function () {
    Route::get('/panel', 'index')->name('panel');
    Route::get('/panel/calendario/{year?}', 'calendar')->where('year', '20\d{2}')->name('calendar');
    Route::get('/panel/{period}', 'edit')->name('rankings.edit');
    Route::put('/panel/{period}', 'update')->name('rankings.update');
    Route::get('/panel/{period}/favorita', 'winner')->name('rankings.winner');
    Route::put('/panel/{period}/favorita', 'updateWinner')->name('rankings.winner.update');
    Route::get('/panel/{period}/historias', 'stories')->name('rankings.stories');
});

// Social: amigos, la clasificación y los perfiles. Solo con cuenta.
Route::middleware(['auth', 'throttle:social'])->group(function () {
    $top = '20\d{2}(?:-\d{2})?|lista-\d{1,2}';

    Route::controller(SocialController::class)->group(function () use ($top) {
        Route::get('/social', 'friends')->name('social');
        Route::get('/social/mundo', 'world')->name('social.world');
        Route::post('/social/mundo', 'join')->name('social.join');
        Route::get('/social/perfil', 'mine')->name('social.profile');
        Route::get('/social/perfil/editar', 'edit')->name('social.edit');
        Route::put('/social/perfil', 'update')->name('social.update');
        Route::put('/social/fijados/{top}', 'pin')->where('top', $top)->name('social.pin');
        Route::get('/u/{user:username}', 'show')->name('social.show');
        Route::get('/u/{user:username}/{top}', 'top')->where('top', $top)->name('social.top');
    });

    Route::controller(FriendController::class)->group(function () {
        Route::post('/social/amigos', 'store')->middleware('throttle:friends')->name('friends.store');
        Route::put('/social/amigos/{user:username}', 'accept')->name('friends.accept');
        Route::delete('/social/amigos/{user:username}', 'destroy')->name('friends.destroy');
    });

    Route::controller(CustomTopController::class)->group(function () {
        Route::get('/social/tops/nuevo', 'create')->name('social.custom.create');
        Route::post('/social/tops', 'store')->name('social.custom.store');
        Route::get('/social/tops/{top}', 'edit')->where('top', 'lista-\d{1,2}')->name('social.custom.edit');
        Route::put('/social/tops/{top}', 'update')->where('top', 'lista-\d{1,2}')->name('social.custom.update');
        Route::delete('/social/tops/{top}', 'destroy')->where('top', 'lista-\d{1,2}')->name('social.custom.destroy');
        Route::get('/social/tops/{top}/historia', 'story')->where('top', 'lista-\d{1,2}')->name('social.custom.story');
    });
});

// Abierto a visitantes: elegir canciones no pide cuenta. Los límites van por cuenta o por IP.
Route::controller(CatalogController::class)->group(function () {
    Route::get('/canciones', 'search')->middleware('throttle:search')->name('songs.search');
    Route::get('/canciones/populares', 'popular')->middleware('throttle:search')->name('songs.popular');
    Route::get('/portadas/{cover}/{size}', 'cover')->middleware('throttle:covers')
        ->where(['cover' => '[0-9a-f-]{36}|[0-9A-Za-z]{22}|[0-9a-f]{32}', 'size' => '250|500|1000'])->name('covers.show');
});

// Imágenes que pone cada persona: portadas y su foto. OwnCoverController decide quién las ve.
Route::middleware('auth')->controller(OwnCoverController::class)->group(function () {
    Route::post('/portadas', 'store')->middleware('throttle:rankings')->name('covers.own.store');
    Route::get('/portadas/{cover}', 'show')->middleware('throttle:covers')->where('cover', 'propia-[0-9a-z]{26}')->name('covers.own.show');
});

Route::middleware('throttle:account')->controller(RecoveryController::class)->group(function () {
    Route::view('/recuperar', 'auth.recover')->middleware('guest')->name('recovery.show');
    Route::post('/recuperar', 'recover')->middleware('guest')->name('recovery.recover');
    Route::get('/codigo', 'code')->name('recovery.code');
    Route::post('/codigo', 'saved')->name('recovery.saved');
    Route::view('/cuenta/codigo', 'account.recovery')->middleware(['auth', 'password.confirm'])->name('account.recovery');
    Route::post('/cuenta/codigo', 'renew')->middleware(['auth', 'password.confirm'])->name('account.recovery.renew');
});

Route::middleware(['auth', 'throttle:account'])->controller(AccountController::class)->group(function () {
    Route::get('/cuenta', 'show')->name('account');
    Route::put('/cuenta', 'update')->name('account.update');
    Route::delete('/cuenta', 'destroy')->name('account.destroy');
    Route::delete('/cuenta/sesiones', 'logoutOthers')->name('account.sessions.destroy');

    Route::middleware('password.confirm')->group(function () {
        Route::get('/cuenta/segundo-paso', 'twoFactor')->name('account.two-factor');
        Route::get('/cuenta/mis-datos', 'export')->name('account.export');
    });
});
