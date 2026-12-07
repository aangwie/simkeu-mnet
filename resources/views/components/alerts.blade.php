@php
    $payload = [];

    foreach (['success', 'error', 'warning', 'info'] as $type) {
        $message = session($type);

        if (filled($message)) {
            $payload[$type] = array_values((array) $message);
        }
    }

    if ($errors->any()) {
        $payload['error'] = array_values(array_unique(array_merge(
            $payload['error'] ?? [],
            $errors->all(),
        )));
    }
@endphp

@if (! empty($payload))
    {{-- Dibaca oleh resources/js/alerts.js lalu ditampilkan dengan SweetAlert2. --}}
    <script type="application/json" data-swal-flash>@json($payload)</script>
@endif
