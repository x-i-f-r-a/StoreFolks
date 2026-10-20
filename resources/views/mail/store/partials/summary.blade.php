{{-- Items, totals, delivery address and payment: the body every order email shares. --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #ece9e3;margin-top:8px;">
    @foreach ($items as $item)
        <tr>
            <td width="60" style="padding:14px 12px 14px 0;vertical-align:top;">
                @if ($item['image'])
                    <img src="{{ $item['image'] }}" alt="" width="56" height="56" style="width:56px;height:56px;border-radius:8px;object-fit:cover;display:block;background:#f4f2ee;">
                @else
                    <div style="width:56px;height:56px;border-radius:8px;background:#f4f2ee;"></div>
                @endif
            </td>
            <td style="padding:14px 0;vertical-align:top;font-size:14px;line-height:1.45;">
                <strong>{{ $item['title'] }}</strong>
                @if ($item['variant'])<br><span style="color:#7a7f8a;">{{ $item['variant'] }}</span>@endif
                <br><span style="color:#7a7f8a;">Qty {{ $item['quantity'] }} &times; {{ $item['price'] }}</span>
            </td>
            <td align="right" style="padding:14px 0;vertical-align:top;font-size:14px;font-weight:700;white-space:nowrap;">{{ $item['total'] }}</td>
        </tr>
    @endforeach
</table>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #ece9e3;font-size:14px;">
    @foreach ($totals as [$label, $value])
        <tr>
            <td style="padding:6px 0;color:#5a5f6a;{{ $loop->first ? 'padding-top:14px;' : '' }}">{{ $label }}</td>
            <td align="right" style="padding:6px 0;{{ $loop->first ? 'padding-top:14px;' : '' }}">{{ $value }}</td>
        </tr>
    @endforeach
    <tr>
        <td style="padding:12px 0 0;border-top:1px solid #ece9e3;font-size:16px;font-weight:800;">Total</td>
        <td align="right" style="padding:12px 0 0;border-top:1px solid #ece9e3;font-size:16px;font-weight:800;">{{ $total }}</td>
    </tr>
</table>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:24px;font-size:14px;line-height:1.55;">
    <tr>
        @if ($address)
            <td width="50%" style="vertical-align:top;padding-right:12px;">
                <div style="font-size:11px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:#7a7f8a;margin-bottom:6px;">Delivering to</div>
                {!! collect($address)->map(fn ($line) => e($line))->implode('<br>') !!}
            </td>
        @endif
        <td style="vertical-align:top;">
            <div style="font-size:11px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:#7a7f8a;margin-bottom:6px;">Payment</div>
            {{ $payment }}
        </td>
    </tr>
</table>
