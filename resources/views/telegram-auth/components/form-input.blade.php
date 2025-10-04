@props([
    'label' => null,
    'name' => '',
    'type' => 'text',
    'required' => false,
    'placeholder' => '',
    'autocomplete' => '',
    'icon' => '',
])

<div class="form-floating mb-3">
    <input
        type="{{ $type }}"
        class="form-control telegram-input @error($name) is-invalid @enderror"
        id="{{ $name }}"
        name="{{ $name }}"
        placeholder="{{ $placeholder }}"
        value="{{ old($name) }}"
        @if($required) required @endif
        @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        {{ $attributes }}
    >
    <label for="{{ $name }}" class="form-label telegram-label">
        @if($icon)
            <i class="bi bi-{{ $icon }} me-2"></i>
        @endif
        {{ $label }}
    </label>

    @error($name)
        <div class="invalid-feedback">
            {{ $message }}
        </div>
    @enderror
</div>
