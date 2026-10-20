{{--
    Layout for every email a store sends. Table-based with inline styles so it renders in Gmail,
    Outlook and phone mail apps. Shows only the merchant's brand: never the platform's name.
--}}
@php($c = $brand['color'])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light only">
    <title>@yield('title')</title>
</head>
<body style="margin:0;padding:0;background:#f4f2ee;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1f2430;-webkit-font-smoothing:antialiased;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;">@yield('preheader')</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f2ee;">
        <tr>
            <td align="center" style="padding:32px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;">
                    <tr>
                        <td align="center" style="padding:0 0 20px;">
                            <a href="{{ $brand['url'] }}" style="text-decoration:none;color:#1f2430;">
                                @if ($brand['logo'])
                                    <img src="{{ $brand['logo'] }}" alt="{{ $brand['name'] }}" height="40" style="height:40px;width:auto;border:0;display:block;">
                                @else
                                    <span style="font-size:22px;font-weight:800;letter-spacing:-0.02em;">{{ $brand['name'] }}</span>
                                @endif
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#ffffff;border-radius:16px;border-top:4px solid {{ $c }};padding:32px 28px;">
                            @yield('content')
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:24px 16px 0;font-size:12px;line-height:1.6;color:#7a7f8a;">
                            <strong style="color:#4a4f5a;">{{ $brand['name'] }}</strong>
                            @if ($brand['address'])<br>{{ $brand['address'] }}@endif
                            @if ($brand['email'] || $brand['phone'])
                                <br>
                                @if ($brand['email'])<a href="mailto:{{ $brand['email'] }}" style="color:#7a7f8a;">{{ $brand['email'] }}</a>@endif
                                @if ($brand['email'] && $brand['phone']) &middot; @endif
                                @if ($brand['phone'])+91 {{ $brand['phone'] }}@endif
                            @endif
                            <br><a href="{{ $brand['url'] }}" style="color:#7a7f8a;">{{ preg_replace('#^https?://#', '', $brand['url']) }}</a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
