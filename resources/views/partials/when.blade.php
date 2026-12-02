{{-- « dans 26 jours », « demain », « aujourd'hui », la date passée, ou « liste permanente ». --}}
@if ($event->isArchived())
  Événement archivé
@elseif (! $event->event_date)
  {{ $event->type === 'permanent' ? 'Liste permanente' : 'Sans date fixée' }}
@else
  @php($d = days_until($event->event_date))
  @if ($d > 1) Dans {{ $d }} jours, le {{ date_fr($event->event_date) }}
  @elseif ($d === 1) Demain !
  @elseif ($d === 0) Aujourd'hui !
  @else Le {{ date_fr($event->event_date) }}
  @endif
@endif
