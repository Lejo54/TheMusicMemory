@php
    $text = session('message');

    // Type : session('message_type') si tu le fournis ('success' ou 'error'),
    // sinon déduit du texte (« Failed… », « Error… », « incorrect »… => erreur).
    $type = session('message_type')
        ?? (str((string) $text)->lower()->contains(['fail', 'error', 'incorrect', 'differ', 'missing', 'invalid', 'échec', 'erreur'])
            ? 'error'
            : 'success');
@endphp

@if ($text)
    <div class="alert alert-dismissible fade show tmm-message tmm-message--{{ $type }}"
        role="{{ $type === 'error' ? 'alert' : 'status' }}">
        <span class="tmm-message__icon" aria-hidden="true">{{ $type === 'error' ? '!' : '✓' }}</span>
        <p class="tmm-message__text">{{ $text }}</p>
        <button type="button" class="tmm-message__close" data-bs-dismiss="alert" aria-label="Close">×</button>
    </div>
@endif