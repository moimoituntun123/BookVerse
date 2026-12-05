@props(['bag' => 'default'])

@php
    $messages = $bag === 'default' ? [
        'success' => session('registered') ? 'Tạo tài khoản thành công. Nhấn xác nhận để chuyển đến trang đăng nhập.' : session('success'),
        'notice' => session('notice'),
        'warning' => session('warning'),
        'error' => session('error'),
    ] : [];
    $validationMessages = array_values(array_unique($errors->getBag($bag)->all()));
@endphp

<div class="bookverse-notifications" data-notification-host>
    @foreach ($messages as $tone => $message)
        @if (is_string($message) && $message !== '')
            <div class="bookverse-notification" data-tone="{{ $tone }}" role="{{ $tone === 'error' ? 'alert' : 'status' }}">{{ $message }}</div>
        @endif
    @endforeach

    @if ($validationMessages !== [])
        <div class="bookverse-notification" data-tone="error" role="alert">
            @if (count($validationMessages) === 1)
                {{ $validationMessages[0] }}
            @else
                <ul>
                    @foreach ($validationMessages as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif
</div>
