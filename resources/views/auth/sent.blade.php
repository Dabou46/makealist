@extends('layouts.app', ['title' => 'Regarde tes e-mails'])
@section('content')
<section class="card narrow">
  <h1>Regarde tes e-mails</h1>
  <p>Si l'adresse <strong>{{ $email }}</strong> est connue, un lien de connexion vient d'y être envoyé. Il est valable 30 minutes.</p>
  <p class="muted">Rien reçu après quelques minutes ? Vérifie les indésirables, ou demande à l'organisateur de ton cercle de te renvoyer une invitation.</p>
  @if ($devLink)
    <p class="flash flash-link">Mode développement : <a href="{{ $devLink }}">ouvrir le lien de connexion</a></p>
  @endif
  <p><a href="{{ route('login') }}">Essayer une autre adresse</a></p>
</section>
@endsection
