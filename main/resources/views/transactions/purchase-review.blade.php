@extends('layouts.learning')
@section('title', 'Review KodeBit purchase')
@section('content')
<section class="account-shell" aria-labelledby="purchase-title">
    <a class="secondary-link" href="{{ route('wallet.index') }}">Back to Wallet</a>
    <h1 id="purchase-title">Review your purchase</h1>
    @include('layouts.form-errors')
    <div class="wallet-package">
        <h2>{{ $details['label'] }}</h2>
        <p><strong><x-kodebits :amount="$details['kodebits']"/></strong></p>
        <p class="package-price">Total: PHP {{ \App\Support\ExactMoney::decimal($details['price_minor']) }}</p>
        @if($sandbox)
            <p class="lesson-note">Xendit Test Mode. Use test payment details only. No real money is charged.</p>
        @endif
        <form class="studio-form" method="post" action="{{ route('wallet.purchase') }}">
            @csrf
            <input type="hidden" name="package" value="{{ $package }}">
            <input type="hidden" name="confirmation_id" value="{{ $confirmationId }}">
            <x-password-field name="current_password" label="Current password" autocomplete="current-password" />
            <label class="checkbox-label"><input type="checkbox" name="email_receipt" value="1" @checked(old('email_receipt'))> Email me the receipt</label>
            <p class="field-hint">Your receipt will also be available in Wallet after payment is confirmed.</p>
            <button class="button button-play" type="submit" name="confirmed" value="1">Confirm purchase</button>
        </form>
    </div>
</section>
@endsection
