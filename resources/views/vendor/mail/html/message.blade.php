<x-mail::layout>
<x-slot:header>
<x-mail::header :url="config('app.url')">
{{ \App\Constants\AppConstant::APP_NAME }}
</x-mail::header>
</x-slot:header>

{!! $slot !!}

@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

<x-slot:footer>
<x-mail::footer>
© {{ date('Y') }} {{ \App\Constants\AppConstant::APP_NAME }}. Campus events, done right.
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
