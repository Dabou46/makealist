@extends('layouts.app', ['title' => 'Piocher dans la liste permanente'])
@section('content')
@php($isSelf = $list->owner_id === auth()->id())
<section class="card narrow">
  <p class="hero-kicker">{{ $list->event->name }}</p>
  <h1>Piocher dans {{ $isSelf ? 'ma' : 'la' }} liste permanente</h1>
  <p class="muted">Coche les envies à recopier dans {{ $isSelf ? 'ta liste' : 'la liste de '.$list->owner->name }} pour {{ $list->event->name }}.
    Seule l'envie est recopiée : ce qui a pu être réservé ailleurs reste une surprise.</p>
  @if ($items->isEmpty())
    <p class="card empty">La liste permanente est vide pour l'instant.</p>
  @else
  <form method="post" action="{{ route('lists.pick.store', $list) }}" class="form">@csrf
    <div class="pick-list">
      @foreach ($items as $it)
        @php($dup = in_array(mb_strtolower($it->title), $already, true))
        <label class="check pick-item">
          <input type="checkbox" name="items[]" value="{{ $it->id }}" @checked(! $dup)>
          <span><strong>{{ $it->title }}</strong>
            <small>@if ($it->price !== null){{ eur($it->price) }}@endif @if ($it->shop) · {{ $it->shop }}@endif @if ($dup) · déjà dans la liste @endif</small></span>
        </label>
      @endforeach
    </div>
    <div class="inline-forms">
      <button class="btn primary">Recopier les envies cochées</button>
      <a class="btn" href="{{ route('lists.show', [$list->event_id, $list->owner_id]) }}">Annuler</a>
    </div>
  </form>
  @endif
</section>
@endsection
