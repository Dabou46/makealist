<x-mail::message>
# Bonjour {{ $recipient->name }} !

{{ $owner->name }} vient de publier sa liste pour **{{ $event->name }}** : {{ plural(count($titles), 'envie') }} n'attendent plus que toi.

@foreach (array_slice($titles, 0, 5) as $title)
- {{ $title }}
@endforeach
@if (count($titles) > 5)
- … et {{ count($titles) - 5 }} autre{{ count($titles) - 5 > 1 ? 's' : '' }}
@endif

<x-mail::button :url="$url" color="success">
Voir la liste
</x-mail::button>

Les meilleures idées partent vite. Et pas d'inquiétude : {{ $owner->name }} ne verra jamais ce que tu réserves.
</x-mail::message>
