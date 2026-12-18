<div class="workspace-field">
    <label for="{{ $name }}">{{ $label }}</label>
    <div class="password-field-control">
        <input id="{{ $name }}" type="password" name="{{ $name }}" autocomplete="{{ $autocomplete }}" required>
        <button type="button" data-password-toggle aria-controls="{{ $name }}" aria-pressed="false" aria-label="Tampilkan {{ $label }}">Lihat</button>
    </div>
</div>
