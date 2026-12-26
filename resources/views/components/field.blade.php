@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'bag' => 'default', 'id' => null])
@php
    $id ??= $name;
    $message = $errors->getBag($bag)->first($name);
    $describedBy = trim(($hint ? "$id-hint " : '').($message ? "$id-error" : ''));
@endphp
<div class="field">
    <label for="{{ $id }}">{{ $label }}</label>
    <div @class(['with-reveal' => $type === 'password'])>
        <input class="input" id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
            @if ($type !== 'password') value="{{ is_string($old = old($name, $value)) ? $old : '' }}" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            @if ($message) aria-invalid="true" @endif
            {{ $attributes }}>
        @if ($type === 'password')
            <button type="button" data-reveal="{{ $id }}" aria-pressed="false" aria-label="Ver u ocultar la contraseña" hidden>Ver</button>
        @endif
    </div>
    @if ($hint)<small id="{{ $id }}-hint">{{ $hint }}</small>@endif
    @if ($message)<p class="error" id="{{ $id }}-error">{{ $message }}</p>@endif
</div>
