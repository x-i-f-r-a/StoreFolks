<x-mail::message>
# {{ $subjectText }}

@foreach ($lines as $line)
{{ $line }}

@endforeach
@if ($actionUrl)
<x-mail::button :url="$actionUrl">
{{ $actionText }}
</x-mail::button>
@endif
</x-mail::message>
