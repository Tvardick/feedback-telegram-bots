@props([
    'type' => 'info',
    'icon' => '',
    'dismissible' => false,
])

<div class="alert alert-{{ $type }} telegram-alert @if($dismissible) alert-dismissible fade show @endif"
     id="{{ $attributes->get('id') }}"
     style="display: none;"
     {{ $attributes->except('id') }}>

    @if($icon)
        <i class="bi bi-{{ $icon }} me-2"></i>
    @endif

    @if($dismissible)
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Закрити"></button>
    @endif
</div>

