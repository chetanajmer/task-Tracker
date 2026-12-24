@extends('layout')
@use('App\Support\Platform')
@section('title', 'Payment')
@section('body')
<div class="empty">
@if ($test)
    <h1>Test payment</h1><p class="muted">No Cashfree keys are set on this computer, so no real money moves.</p>
    <form method="post" action="{{ route('billing.test', $payment->order_id) }}">@csrf<button class="btn">Pretend to pay {{ Platform::rupees($payment->amount) }}</button></form>
@else
    <h1>Opening Cashfree</h1><p class="muted">You will pay {{ Platform::rupees($payment->amount) }} on Cashfree’s secure page.</p>
    <button class="btn" id="pay" type="button">Continue to payment</button>
    <script src="https://sdk.cashfree.com/js/v3/cashfree.js"></script>
    <script>
        const go = () => { try { Cashfree({ mode: @json($mode) }).checkout({ paymentSessionId: @json($payment->session_id), redirectTarget: '_self' }); } catch (e) { alert('The payment page did not open. Please check your internet and try again.'); } };
        document.getElementById('pay').addEventListener('click', go); if (window.Cashfree) go();
    </script>
@endif
    <a class="btn plain" href="{{ route('billing') }}">Cancel</a>
</div>
@endsection
