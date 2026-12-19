@extends('errors.layout')

@section('title', 'Too Many Attempts')
@section('code', 'ERROR 429 • RATE LIMITED')
@section('heading', 'Too Many Attempts — Please Wait')
@section('message', 'For your security and to protect the CYC Portal, we temporarily paused requests from your device.')

@php
    $retryAfter = 60;
    if (isset($exception) && method_exists($exception, 'getHeaders')) {
        $headers = $exception->getHeaders();
        $retryAfter = max(5, (int) ($headers['Retry-After'] ?? $headers['retry-after'] ?? 60));
    }
@endphp

@section('extra')
    <div style="display:inline-flex;align-items:center;gap:10px;padding:10px 18px;border-radius:16px;background:#FEF3C7;border:1px solid #F59E0B;color:#78350F;font-size:13px;font-weight:700;">
        <span>You can try again in</span>
        <span id="pycRetryCountdown" style="font-family:monospace;font-size:15px;font-weight:800;color:#0B2545;">{{ $retryAfter }}s</span>
    </div>
    <script>
        (function () {
            let left = {{ $retryAfter }};
            const el = document.getElementById('pycRetryCountdown');
            const btn = document.getElementById('pycRetryBtn');
            const timer = setInterval(function () {
                left = Math.max(0, left - 1);
                if (el) el.textContent = left + 's';
                if (left <= 0) {
                    clearInterval(timer);
                    if (btn) {
                        btn.disabled = false;
                        btn.textContent = 'Try Again Now';
                    }
                }
            }, 1000);
        })();
    </script>
@endsection

@section('actions')
    <button type="button" id="pycRetryBtn" disabled onclick="window.location.reload()" class="home-btn">
        Wait for Countdown...
    </button>
    <a href="{{ url('/') }}" class="outline-btn">Go Back Home</a>
@endsection
