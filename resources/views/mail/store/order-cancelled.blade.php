@extends('mail.store.layout')

@section('title', "Order #{$order->number} cancelled")
@section('preheader', "Your order #{$order->number} has been cancelled.")

@section('content')
    <p style="margin:0 0 6px;font-size:13px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:#7a7f8a;">Order #{{ $order->number }}</p>
    <h1 style="margin:0 0 12px;font-size:24px;line-height:1.25;">Your order has been cancelled</h1>
    <p style="margin:0;font-size:15px;line-height:1.6;color:#4a4f5a;">
        @if ($reason)
            Reason: {{ $reason }}.
        @endif
        @if ($refunded)
            A refund of {{ $refunded }} is on its way to you.
        @elseif ($order->payment_method === 'cod')
            You have not been charged.
        @endif
    </p>

    @include('mail.store.partials.button', ['url' => $brand['url'], 'text' => 'Continue shopping'])

    @include('mail.store.partials.summary')

    <p style="margin:24px 0 0;font-size:13px;line-height:1.6;color:#7a7f8a;">If you did not expect this, reply to this email and we will help.</p>
@endsection
