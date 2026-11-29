@php($months = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'])
@if ($event->event_date)
  <span class="event-date" aria-hidden="true"><strong>{{ $event->event_date->format('j') }}</strong><small>{{ $months[$event->event_date->format('n') - 1] }}</small></span>
@else
  <span class="event-date is-permanent" aria-hidden="true">{{ icon('gift') }}</span>
@endif
