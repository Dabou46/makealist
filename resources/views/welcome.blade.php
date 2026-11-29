@extends('layouts.app', ['title' => 'Listes de cadeaux partagées'])
@section('content')
<section class="hero">
  <p class="hero-kicker">Listes de cadeaux partagées</p>
  <h1>Fini les tableaux qui circulent</h1>
  <p class="hero-text">Chacun fait sa liste, la famille et les amis réservent d'un clic, et <strong>la surprise reste entière</strong> : sur ta propre liste, tu ne vois jamais qui offre quoi.</p>
  <div class="inline-forms">
    <a class="btn primary" href="{{ route('register') }}">Créer mon compte</a>
    <a class="btn" href="{{ route('login') }}">J'ai déjà un compte</a>
  </div>
</section>

<div class="landing-steps">
  <section class="card"><h2>✏️ Tu fais ta liste</h2><p class="muted">Tes envies, avec le prix, le lien du magasin et tes précisions. Colle un lien : le nom, le prix et la photo se remplissent tout seuls.</p></section>
  <section class="card"><h2>👨‍👩‍👧 Tes cercles</h2><p class="muted">Ta famille, tes amis, tes collègues : chaque cercle ne voit que ses propres listes. Les enfants ont leur liste, gérée par leurs parents.</p></section>
  <section class="card"><h2>🎁 Pour chaque occasion</h2><p class="muted">Noël, anniversaire, mariage, naissance, crémaillère, ou une liste permanente toujours à jour.</p></section>
  <section class="card"><h2>🤝 Les cadeaux communs</h2><p class="muted">Lance un cadeau à plusieurs, chacun indique sa part et voit le total réuni. Fini les doublons.</p></section>
</div>
<p class="muted center">Pas de mot de passe : un lien de connexion arrive dans ta boîte e-mail.</p>
@endsection
