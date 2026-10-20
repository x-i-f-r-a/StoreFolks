@extends('mail.store.layout')

@section('title', "Order #{$order->number} confirmed")
@section('preheader', "Thanks for shopping with {$brand['name']}. Here is your order summary.")

@section('content')
    <p style="margin:0 0 6px;font-size:13px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:{{ $brand['color'] }};">Order #{{ $order->number }}</p>
    <h1 style="margin:0 0 12px;font-size:24px;line-height:1.25;">Thank you for your order</h1>
    <p style="margin:0;font-size:15px;line-height:1.6;color:#4a4f5a;">
        We have received your order and will let you know as soon as it ships.
        @if ($order->payment_method === 'cod')
            Please keep {{ $total }} ready to pay when it arrives.
        @endif
    </p>

    @include('mail.store.partials.button', ['url' => $statusUrl, 'text' => 'View your order'])

    @include('mail.store.partials.summary')

    <p style="margin:24px 0 0;font-size:13px;line-height:1.6;color:#7a7f8a;">Questions about your order? Just reply to this email.</p>
@endsection
