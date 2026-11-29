@extends('layouts.app', ['title' => 'Mes cercles'])
@section('content')
<div class="page-head">
  <div><h1>Mes cercles</h1><p class="muted">Chaque cercle ne voit que les listes de ses membres.</p></div>
  <a class="btn primary" href="{{ route('circles.create') }}">{{ icon('plus') }} Nouveau cercle</a>
</div>
@if ($circles->isEmpty())
  <p class="card empty">Tu ne fais encore partie d'aucun cercle. Crée le premier, ou demande à un proche de t'inviter dans le sien.</p>
@else
<div class="circle-list">
  @foreach ($circles as $c)
    <a class="circle-card" href="{{ route('circles.show', $c) }}">
      <strong>{{ $c->name }}</strong>
      <span class="muted">{{ plural($c->members_count, 'membre') }}@if ($c->pivot->role === 'organizer') · tu l'organises @endif</span>
    </a>
  @endforeach
</div>
@endif
@endsection
