@php
    $flashNotification = null;

    if (is_array(session('swal'))) {
        $flashNotification = session('swal');
    } elseif ($errors->any()) {
        $flashNotification = [
            'icon' => 'error',
            'title' => 'Periksa kembali data',
            'text' => $errors->first(),
        ];
    } elseif (filled(session('status'))) {
        $flashNotification = [
            'icon' => 'success',
            'title' => 'Berhasil',
            'text' => session('status'),
        ];
    }

    if ($flashNotification !== null) {
        $icon = $flashNotification['icon'] ?? $flashNotification['type'] ?? 'info';
        $icon = in_array($icon, ['success', 'error', 'warning', 'info'], true) ? $icon : 'info';
        $title = $flashNotification['title'] ?? match ($icon) {
            'success' => 'Berhasil',
            'error' => 'Terjadi kesalahan',
            'warning' => 'Perhatian',
            default => 'Informasi',
        };
        $text = $flashNotification['text'] ?? $flashNotification['message'] ?? '';

        $notificationPayload = filled($title) || filled($text)
            ? ['icon' => $icon, 'title' => $title, 'text' => $text]
            : null;
    }
@endphp

@if ($notificationPayload ?? null)
    <div hidden data-swal-payload="{{ json_encode($notificationPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"></div>
@endif
