@extends('layouts.storefront')

@section('title', 'WhatsApp Test')
@section('main-class', 'container')

@section('content')
    <section class="checkout-panel" style="max-width: 560px; margin: 32px auto; padding: 24px;">
        <h1 class="section-heading">WhatsApp Test Message</h1>
        <p>Enter a phone number to send a test message through the configured OpenWA session.</p>

        @if (session('whatsapp_test_result'))
            @php($result = session('whatsapp_test_result'))
            <p role="status" style="font-weight: 600; color: {{ $result['success'] ? 'var(--accent-sage)' : 'var(--ink-secondary)' }};">
                {{ $result['message'] }}
                @if ($result['status'] !== null)
                    (HTTP {{ $result['status'] }})
                @endif
            </p>
        @endif

        <form method="POST" action="{{ route('whatsapp.test.send') }}">
            @csrf
            <div class="form-field">
                <label for="phone">WhatsApp number</label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required maxlength="30" placeholder="+91 99105 71209">
                @error('phone')
                    <small class="text-danger">{{ $message }}</small>
                @enderror
            </div>
            <button type="submit" class="btn btn-primary" style="margin-top: 16px;">Send test message</button>
        </form>

        <hr style="margin: 24px 0;">
        <form method="POST" action="{{ route('whatsapp.test.start') }}">
            @csrf
            <label class="account-checkbox">
                <input type="checkbox" name="relink" value="1">
                <span>Request fresh QR pairing if credentials are unavailable on this node</span>
            </label>
            <button type="submit" class="btn btn-secondary" style="margin-top: 12px;">Start session</button>
        </form>
    </section>
@endsection
