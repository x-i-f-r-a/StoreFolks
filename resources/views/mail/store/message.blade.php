@extends('mail.store.layout')

@section('title', $greeting)
@section('preheader', $lines[0] ?? '')

@section('content')
    <h1 style="margin:0 0 12px;font-size:22px;line-height:1.3;">{{ $greeting }}</h1>
    @foreach ($lines as $line)
        <p style="margin:0 0 12px;font-size:15px;line-height:1.6;color:#4a4f5a;">{{ $line }}</p>
    @endforeach

    @if ($actionUrl)
        @include('mail.store.partials.button', ['url' => $actionUrl, 'text' => $actionText])
        <p style="margin:0 0 16px;font-size:12px;line-height:1.6;color:#7a7f8a;word-break:break-all;">If the button does not work, copy this link into your browser:<br>{{ $actionUrl }}</p>
    @endif

    @foreach ($after as $line)
        <p style="margin:0 0 8px;font-size:13px;line-height:1.6;color:#7a7f8a;">{{ $line }}</p>
    @endforeach
@endsection
