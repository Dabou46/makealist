<x-mail::message>
# Bonjour {{ $recipient->name }} !

@if ($kind === 'empty')
**{{ $event->name }}**, c'est dans {{ plural($days, 'jour') }}, et {{ count($lists) > 1 ? 'ces listes sont' : 'cette liste est' }} encore vide{{ count($lists) > 1 ? 's' : '' }} :

@foreach ($lists as $l)
- [{{ $l['name'] }}]({{ $l['url'] }})
@endforeach

Quelques pistes suffisent pour aider les proches. Rien n'est visible tant que la liste n'est pas publiée.
@else
**{{ $event->name }}**, c'est dans {{ plural($days, 'jour') }}. Le bon moment pour trouver le cadeau :

@foreach ($lists as $l)
- [{{ $l['name'] }}]({{ $l['url'] }})
@endforeach

Pas d'inquiétude : ce que tu réserves reste une surprise.
@endif

<x-mail::button :url="$eventUrl" color="success">
Voir l'événement
</x-mail::button>
</x-mail::message>
