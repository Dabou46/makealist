@extends('layouts.app', ['title' => 'Créer mon compte'])
@section('content')
<section class="card narrow">
  <h1>Créer mon compte</h1>
  <p class="muted">Ton prénom et ton adresse e-mail suffisent. Pas de mot de passe à retenir : un lien de connexion arrive dans ta boîte.</p>
  @foreach ($errors->all() as $error)<p class="error">{{ $error }}</p>@endforeach
  <form method="post" action="{{ route('register.store') }}" class="form">
    @csrf
    <label>Prénom <small>C'est ce que verront tes proches.</small>
      <input name="name" required maxlength="80" autocomplete="given-name" value="{{ old('name') }}">
    </label>
    <label>Adresse e-mail
      <input type="email" name="email" required maxlength="190" autocomplete="email" value="{{ old('email') }}">
    </label>
    <label class="check"><input type="checkbox" name="terms" value="1" @checked(old('terms')) required>
      <span>J'accepte que Makealist garde mon prénom, mon adresse et mes listes pour faire fonctionner le service. Je peux tout supprimer quand je veux.</span></label>
    <div><button class="btn primary">Créer mon compte</button></div>
  </form>
  <p class="muted invite-note">Déjà un compte ? <a href="{{ route('login') }}">Connexion</a>.</p>
</section>
@endsection
