@extends('layouts.app', ['title' => 'Connexion'])
@section('content')
<section class="card narrow center">
@if ($token)
  <h1>Te voilà !</h1>
  <form method="post" action="{{ route('login.do') }}" data-autosubmit>
    @csrf
    <input type="hidden" name="t" value="{{ $token }}">
    <button class="btn primary">Entrer</button>
  </form>
@else
  <h1>Lien expiré</h1>
  <p>Ce lien a déjà servi ou n'est plus valable.</p>
  <p><a class="btn primary" href="{{ route('login') }}">Demander un nouveau lien</a></p>
@endif
</section>
@endsection
