<x-mail::message>
# Merci {{ $reservation->guest_name }} !

Tu as réservé **{{ $title }}** pour **{{ $event->name }}**@if ($reservation->amount !== null) (participation de {{ eur($reservation->amount) }})@endif @if ($reservation->quantity > 1) ({{ $reservation->quantity }} exemplaires)@endif.

Personne d'autre ne pourra le prendre, et les personnes fêtées ne savent pas qui offre quoi{{ $event->type === 'wedding' ? ' avant le mariage' : '' }}.

Garde cet e-mail : le bouton ci-dessous te permet de revoir ou d'annuler ta réservation.

<x-mail::button :url="$link" color="success">
Ma réservation
</x-mail::button>
</x-mail::message>
