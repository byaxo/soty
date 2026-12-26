@php
    $confirmed = $user->hasEnabledTwoFactorAuthentication();
    $showCodes = $confirmed && in_array(session('status'), ['two-factor-authentication-confirmed', 'recovery-codes-generated'], true);
@endphp
<x-layout title="Segundo paso">
    <div class="sheet sheet--read stack">
        <h1>Segundo paso al entrar</h1>
        @if ($confirmed)
            <p class="lead">Está activado. Al entrar te pediremos un código de tu app de autenticación.</p>
            @if ($showCodes)
                <h2>Guarda estos códigos</h2>
                <p>Si pierdes el móvil, cada uno te deja entrar una vez. No los volveremos a mostrar.</p>
                <ul class="codes">@foreach ($user->recoveryCodes() as $code)<li>{{ $code }}</li>@endforeach</ul>
            @endif
            <form method="post" action="{{ route('two-factor.regenerate-recovery-codes') }}">@csrf
                <button class="button button--quiet">Generar códigos nuevos</button>
            </form>
            <form method="post" action="{{ route('two-factor.disable') }}">@csrf @method('delete')
                <button class="button button--quiet">Desactivar segundo paso</button>
            </form>
        @elseif ($user->two_factor_secret)
            <p class="lead">Escanea el código con tu app de autenticación y escribe los seis números que te dé.</p>
            <div class="qr">{!! $user->twoFactorQrCodeSvg() !!}</div>
            <p>¿No puedes escanearlo? Escribe esta clave en la app:<br><span class="secret">{{ Laravel\Fortify\Fortify::currentEncrypter()->decrypt($user->two_factor_secret) }}</span></p>
            <form class="stack" method="post" action="{{ route('two-factor.confirm') }}">
                @csrf
                <x-field name="code" label="Código de seis números" bag="confirmTwoFactorAuthentication" inputmode="numeric" autocomplete="one-time-code" required autofocus />
                <button class="button">Activar segundo paso</button>
            </form>
        @else
            <p class="lead">Necesitas una app de autenticación en el móvil: Google Authenticator, Aegis, 1Password o la que ya uses.</p>
            <form method="post" action="{{ route('two-factor.enable') }}">@csrf
                <button class="button">Empezar</button>
            </form>
        @endif
        <p><a href="{{ route('account') }}">Volver a tu cuenta</a></p>
    </div>
</x-layout>
