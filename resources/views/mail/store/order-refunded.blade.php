@extends('mail.store.layout')

@section('title', "Refund for order #{$order->number}")
@section('preheader', "A refund of {$amount} has been issued for order #{$order->number}.")

@section('content')
    <p style="margin:0 0 6px;font-size:13px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:{{ $brand['color'] }};">Order #{{ $order->number }}</p>
    <h1 style="margin:0 0 12px;font-size:24px;line-height:1.25;">Your refund of {{ $amount }} is on its way</h1>
    <p style="margin:0;font-size:15px;line-height:1.6;color:#4a4f5a;">
        The money is being returned {{ $method }}.
        @if ($order->payment_method !== 'cod')
            Banks usually take 5 to 7 working days to show it.
        @endif
        @if ($reason)
            <br>Reason: {{ $reason }}.
        @endif
    </p>

    @include('mail.store.partials.button', ['url' => $statusUrl, 'text' => 'View your order'])

    <p style="margin:0;font-size:13px;line-height:1.6;color:#7a7f8a;">Questions? Just reply to this email.</p>
@endsection
