<x-mail::message>
# {{ $greeting }}

{{ $kicker }}

@foreach ($lines as $line)
{{ $line }}

@endforeach

<x-mail::panel>
**{{ $eventTitle }}**

{{ $eventWhen }}

{{ $eventVenue }}
</x-mail::panel>

<x-mail::button :url="$actionUrl">
{{ $actionText }}
</x-mail::button>
</x-mail::message>
