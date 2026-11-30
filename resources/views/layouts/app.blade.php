<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
@php
  // Décor de Noël : uniquement sur les pages d'un événement de type Noël (voir Event::usesChristmasTheme).
  // Seulement sur les pages d'un événement (et ses listes, ses envies) : pas sur « Mes achats » ni l'accueil,
  // même si ces pages parlent d'un Noël. Les vues d'un événement reçoivent $event ; celles d'une envie, $list.
  $onEventPage = request()->routeIs('events.show', 'events.edit', 'lists.*', 'items.*');
  $themeEvent = ! $onEventPage ? null : (isset($event) && $event instanceof \App\Models\Event && $event->exists ? $event : (isset($list) && $list instanceof \App\Models\GiftList ? $list->event : null));
  $noel = $themeEvent?->usesChristmasTheme() ?? false;
@endphp
<title>{{ isset($title) ? $title.' · ' : '' }}Make a list</title>
<meta name="description" content="{{ $description ?? 'Des listes d’envies à partager en famille et entre amis, pour Noël, un anniversaire, une naissance ou un mariage. Chacun réserve, la surprise reste entière.' }}">
<meta name="theme-color" content="#f4f0e8">
<link rel="icon" href="{{ asset('assets/logo/icone.svg') }}" type="image/svg+xml">
<link rel="preload" href="{{ asset('assets/fonts/young-serif-400.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="{{ asset('assets/fonts/instrument-sans-variable.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ asset('assets/app.css') }}?v={{ filemtime(public_path('assets/app.css')) }}">
<link rel="stylesheet" href="{{ asset('assets/makealist.css') }}?v={{ filemtime(public_path('assets/makealist.css')) }}">
<script src="{{ asset('assets/app.js') }}?v={{ filemtime(public_path('assets/app.js')) }}" defer></script>
</head>
<body data-base="{{ rtrim(parse_url(url('/'), PHP_URL_PATH) ?? '', '/') }}" @class(['theme-noel' => $noel, 'is-guest' => auth()->guest()])>
<a class="skip" href="#contenu">Aller au contenu</a>
<header class="top">
  <div class="wrap top-in">
    <a class="brand" href="{{ route('home') }}" aria-label="Make a list, accueil">
      {{-- Logo : tools/logo/build.py (les deux A sont des étiquettes kraft ; houx et boule pour un événement de Noël). --}}
      <img src="{{ asset('assets/logo/makealist'.($noel ? '-noel' : '').'.svg') }}" alt="Make a list" class="brand-logo">
    </a>
    @auth
    <nav class="nav" aria-label="Menu principal">
      <a href="{{ route('home') }}" @class(['is-here' => request()->routeIs('home', 'events.*', 'lists.*', 'items.*')])>Mes listes @if (($unread = auth()->user()->unreadNotifications()->count()) > 0)<span class="dot">{{ $unread }}</span>@endif</a>
      <a href="{{ route('purchases') }}" @class(['is-here' => request()->routeIs('purchases')])>Mes achats</a>
      <a href="{{ route('circles.index') }}" @class(['is-here' => request()->routeIs('circles.*')])>Cercles</a>
      <form method="post" action="{{ route('logout') }}">@csrf<button class="link">Quitter</button></form>
    </nav>
    @else
    <nav class="nav" aria-label="Menu principal">
      <a href="{{ route('home') }}#comment" class="nav-hide-sm">Comment ça marche</a>
      <a href="{{ route('login') }}" @class(['is-here' => request()->routeIs('login')])>Connexion</a>
      <a href="{{ route('register') }}" class="btn small primary nav-cta">Créer mon compte</a>
    </nav>
    @endauth
  </div>
  @if ($noel)<div class="lights" aria-hidden="true"></div>@endif
</header>

<main class="wrap" id="contenu">
  @foreach (['party', 'ok', 'err'] as $type)
    @if (session($type))
      <div class="flash flash-{{ $type }}" role="status">
        {{ session($type) }}
        @if ($type === 'ok' && session('link'))
          <div class="copy-row">
            <input type="text" readonly value="{{ session('link') }}" aria-label="Lien à transmettre">
            <button type="button" class="btn small" data-copy="{{ session('link') }}">Copier</button>
          </div>
        @endif
      </div>
    @endif
  @endforeach

  @yield('content')
</main>

<footer class="foot">
  <div class="wrap foot-in">
    <div class="foot-brand">
      <img src="{{ asset('assets/logo/makealist-court.svg') }}" alt="Make a list" class="foot-logo">
      <p>Des listes d’envies à partager avec ceux qu’on aime. Chacun réserve, la surprise reste entière.</p>
    </div>
    <nav class="foot-links" aria-label="Liens du pied de page">
      @guest
        <a href="{{ route('home') }}#comment">Comment ça marche</a>
        <a href="{{ route('home') }}#surprise">La règle de la surprise</a>
        <a href="{{ route('home') }}#questions">Questions fréquentes</a>
        <a href="{{ route('login') }}">Connexion</a>
      @else
        <a href="{{ route('home') }}">Mes listes</a>
        <a href="{{ route('purchases') }}">Mes achats</a>
        <a href="{{ route('circles.index') }}">Mes cercles</a>
      @endguest
    </nav>
  </div>
  <p class="wrap foot-end">
    @if ($noel)<span class="star" aria-hidden="true">✦</span>@endif
    Fait main en Belgique · montants en euros
    @if ($noel)<span class="star" aria-hidden="true">✦</span>@endif
  </p>
</footer>
</body>
</html>
