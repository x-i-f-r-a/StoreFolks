@extends('mail.store.layout')

@section('title', "New order #{$order->number}")
@section('preheader', "{$total} from ".($customer[0] ?? 'a customer'))

@section('content')
    <p style="margin:0 0 6px;font-size:13px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:{{ $brand['color'] }};">New order</p>
    <h1 style="margin:0 0 12px;font-size:24px;line-height:1.25;">#{{ $order->number }} &middot; {{ $total }}</h1>
    <p style="margin:0;font-size:15px;line-height:1.6;color:#4a4f5a;">
        {!! collect($customer)->map(fn ($line) => e($line))->implode(' &middot; ') !!}
    </p>

    @include('mail.store.partials.button', ['url' => $adminUrl, 'text' => 'Open the order'])

    @include('mail.store.partials.summary')

    @if ($order->notes)
        <p style="margin:20px 0 0;padding:14px 16px;background:#f7f5f1;border-radius:12px;font-size:14px;line-height:1.55;">
            <strong>Note from the customer:</strong><br>{{ $order->notes }}
        </p>
    @endif
@endsection
