@php
    $flashSuccess = session('success');
    $flashWarning = session('warning');
    $flashInfo = session('info');
    $flashError = session('error');

    $validationErrors = collect($errors?->all() ?? [])
        ->map(fn ($message) => trim((string) $message))
        ->filter()
        ->unique()
        ->values();

    if ($flashError !== null && trim((string) $flashError) !== '') {
        $normalizedFlashError = trim((string) $flashError);
        $validationErrors = $validationErrors
            ->reject(fn ($message) => $message === $normalizedFlashError)
            ->values();
    }

    $flashItems = [];

    if ($flashSuccess !== null && trim((string) $flashSuccess) !== '') {
        $flashItems[] = [
            'type' => 'success',
            'role' => 'status',
            'icon' => 'fa-solid fa-circle-check',
            'message' => (string) $flashSuccess,
            'list' => [],
        ];
    }

    if ($flashWarning !== null && trim((string) $flashWarning) !== '') {
        $flashItems[] = [
            'type' => 'warning',
            'role' => 'alert',
            'icon' => 'fa-solid fa-triangle-exclamation',
            'message' => (string) $flashWarning,
            'list' => [],
        ];
    }

    if ($flashInfo !== null && trim((string) $flashInfo) !== '') {
        $flashItems[] = [
            'type' => 'info',
            'role' => 'status',
            'icon' => 'fa-solid fa-circle-info',
            'message' => (string) $flashInfo,
            'list' => [],
        ];
    }

    if ($flashError !== null && trim((string) $flashError) !== '') {
        $flashItems[] = [
            'type' => 'error',
            'role' => 'alert',
            'icon' => 'fa-solid fa-circle-exclamation',
            'message' => (string) $flashError,
            'list' => [],
        ];
    }

    if ($validationErrors->isNotEmpty()) {
        $flashItems[] = [
            'type' => 'error',
            'role' => 'alert',
            'icon' => 'fa-solid fa-circle-exclamation',
            'message' => $validationErrors->count() === 1 ? $validationErrors->first() : 'Periksa kembali data yang dimasukkan:',
            'list' => $validationErrors->count() > 1 ? $validationErrors->all() : [],
        ];
    }
@endphp

@if(!empty($flashItems))
    <div class="as-flash-stack" data-as-flash-stack>
        @foreach($flashItems as $item)
            <div class="as-flash as-flash-{{ $item['type'] }}" role="{{ $item['role'] }}" data-as-flash data-as-flash-type="{{ $item['type'] }}">
                <i class="{{ $item['icon'] }} as-flash-icon" aria-hidden="true"></i>
                <div class="as-flash-body">
                    <div class="as-flash-message">{{ $item['message'] }}</div>
                    @if(!empty($item['list']))
                        <ul class="as-flash-list">
                            @foreach($item['list'] as $line)
                                <li>{{ $line }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
                <button type="button" class="as-flash-close" aria-label="Tutup pesan" onclick="var el=this.closest('[data-as-flash]');var st=el?el.closest('[data-as-flash-stack]'):null;if(el)el.remove();if(st&&!st.querySelector('[data-as-flash]'))st.remove();">&times;</button>
            </div>
        @endforeach
    </div>
@endif
