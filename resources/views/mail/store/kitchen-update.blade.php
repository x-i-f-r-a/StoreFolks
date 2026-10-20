@extends('mail.store.layout')

@section('title', $type === 'delivery' ? "Order #{$order->number} is out for delivery" : "Order #{$order->number} is ready to collect")
@section('preheader', $type === 'delivery' ? 'Your food is on its way.' : 'Your order is ready for you.')

@section('content')
    <p style="margin:0 0 6px;font-size:13px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:{{ $brand['color'] }};">Order #{{ $order->number }}</p>
    <h1 style="margin:0 0 12px;font-size:24px;line-height:1.25;">{{ $type === 'delivery' ? 'Your order is out for delivery' : 'Your order is ready to collect' }}</h1>
    <p style="margin:0;font-size:15px;line-height:1.6;color:#4a4f5a;">
        @if ($type === 'delivery')
            {{ $brand['name'] }} has prepared your food and it is on its way to you.
            @if ($order->payment_method === 'cod') Please keep {{ $total }} ready to pay when it arrives. @endif
        @else
            {{ $brand['name'] }} has prepared your food. Come and collect it{{ $brand['address'] ? ' from '.$brand['address'] : '' }}.
            @if ($order->payment_method === 'cod') Please bring {{ $total }} to pay when you collect. @endif
        @endif
    </p>

    @include('mail.store.partials.button', ['url' => $statusUrl, 'text' => 'View your order'])

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #ece9e3;font-size:14px;line-height:1.5;">
        @foreach ($items as $item)
            <tr>
                <td style="padding:12px 0;">
                    <strong>{{ $item['title'] }}</strong>
                    @if ($item['variant'])<span style="color:#7a7f8a;"> &middot; {{ $item['variant'] }}</span>@endif
                </td>
                <td align="right" style="padding:12px 0;color:#5a5f6a;white-space:nowrap;">Qty {{ $item['quantity'] }}</td>
            </tr>
        @endforeach
    </table>

    <p style="margin:24px 0 0;font-size:13px;line-height:1.6;color:#7a7f8a;">Questions about your order? Just reply to this email.</p>
@endsection
