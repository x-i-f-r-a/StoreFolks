@extends('mail.store.layout')

@section('title', "Order #{$order->number} is on its way")
@section('preheader', $complete ? 'Your order has shipped.' : 'Part of your order has shipped.')

@section('content')
    <p style="margin:0 0 6px;font-size:13px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:{{ $brand['color'] }};">Order #{{ $order->number }}</p>
    <h1 style="margin:0 0 12px;font-size:24px;line-height:1.25;">{{ $complete ? 'Your order is on its way' : 'Part of your order is on its way' }}</h1>
    <p style="margin:0;font-size:15px;line-height:1.6;color:#4a4f5a;">
        Good news: these items have left {{ $brand['name'] }}.
        @if (! $complete) We will email you again when the rest ships. @endif
    </p>

    @if ($tracking)
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:20px;background:#f7f5f1;border-radius:12px;">
            <tr>
                <td style="padding:16px 18px;font-size:14px;line-height:1.6;">
                    @if (! empty($tracking['company']))<span style="color:#7a7f8a;">Courier</span> <strong>{{ $tracking['company'] }}</strong><br>@endif
                    @if (! empty($tracking['number']))<span style="color:#7a7f8a;">Tracking number</span> <strong style="font-family:Menlo,Consolas,monospace;">{{ $tracking['number'] }}</strong>@endif
                </td>
            </tr>
        </table>
    @endif

    @include('mail.store.partials.button', ['url' => $tracking['url'] ?? $statusUrl, 'text' => ! empty($tracking['url']) ? 'Track your parcel' : 'View your order'])

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #ece9e3;font-size:14px;line-height:1.5;">
        @foreach ($shippedItems as $item)
            <tr>
                <td style="padding:12px 0;">
                    <strong>{{ $item['title'] }}</strong>
                    @if ($item['variant'])<span style="color:#7a7f8a;"> &middot; {{ $item['variant'] }}</span>@endif
                </td>
                <td align="right" style="padding:12px 0;color:#5a5f6a;white-space:nowrap;">Qty {{ $item['quantity'] }}</td>
            </tr>
        @endforeach
    </table>

    @if ($address)
        <p style="margin:20px 0 0;font-size:14px;line-height:1.55;">
            <span style="display:block;font-size:11px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:#7a7f8a;margin-bottom:6px;">Delivering to</span>
            {!! collect($address)->map(fn ($line) => e($line))->implode('<br>') !!}
        </p>
    @endif
@endsection
