@extends('layouts.app', ['title' => 'Connexion'])
@section('content')
<section class="card narrow">
  <h1>Connexion</h1>
  <p class="muted">Pas de mot de passe : indique ton adresse e-mail, tu recevras un lien pour entrer.</p>
  @error('email')<p class="error">{{ $message }}</p>@enderror
  <form method="post" action="{{ route('login.send') }}" class="form">
    @csrf
    <label>Adresse e-mail
      <input type="email" name="email" required autofocus autocomplete="email" value="{{ old('email') }}">
    </label>
    <div><button class="btn primary">Recevoir mon lien</button></div>
  </form>
  <p class="muted invite-note">Pas encore de compte ? <a href="{{ route('register') }}">Crée-le en une minute</a>.</p>
</section>
@endsection
