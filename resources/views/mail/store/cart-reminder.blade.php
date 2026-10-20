@extends('mail.store.layout')

@section('title', 'You left something in your cart')
@section('preheader', 'Your items are still waiting for you.')

@section('content')
    <h1 style="margin:0 0 12px;font-size:24px;line-height:1.25;">{{ $name ? "Hi {$name}, you" : 'You' }} left something in your cart</h1>
    <p style="margin:0;font-size:15px;line-height:1.6;color:#4a4f5a;">
        Your items from {{ $brand['name'] }} are still saved. Pick up where you left off whenever you are ready.
    </p>

    @include('mail.store.partials.button', ['url' => $cartUrl, 'text' => 'Return to your cart'])

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #ece9e3;font-size:14px;line-height:1.5;">
        @foreach ($items as $item)
            <tr>
                <td style="padding:12px 0;">
                    <strong>{{ $item['title'] }}</strong>
                    @if ($item['variant'])<span style="color:#7a7f8a;"> &middot; {{ $item['variant'] }}</span>@endif
                    <span style="color:#7a7f8a;"> &times; {{ $item['quantity'] }}</span>
                </td>
                <td align="right" style="padding:12px 0;white-space:nowrap;">{{ $item['price'] }}</td>
            </tr>
        @endforeach
        <tr>
            <td style="padding:12px 0;border-top:1px solid #ece9e3;font-weight:700;">Subtotal</td>
            <td align="right" style="padding:12px 0;border-top:1px solid #ece9e3;font-weight:700;">{{ $subtotal }}</td>
        </tr>
    </table>

    <p style="margin:24px 0 0;font-size:13px;line-height:1.6;color:#7a7f8a;">You are getting this one-time reminder because you started checkout at {{ $brand['name'] }}. If you have already ordered, you can ignore it.</p>
@endsection
