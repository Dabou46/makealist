<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ isset($title) ? $title.' · ' : '' }}Makealist</title>
<link rel="icon" href="{{ asset('assets/favicon.svg') }}" type="image/svg+xml">
<link rel="stylesheet" href="{{ asset('assets/app.css') }}?v={{ filemtime(public_path('assets/app.css')) }}">
<link rel="stylesheet" href="{{ asset('assets/makealist.css') }}?v={{ filemtime(public_path('assets/makealist.css')) }}">
<script src="{{ asset('assets/app.js') }}?v={{ filemtime(public_path('assets/app.js')) }}" defer></script>
</head>
<body data-base="{{ rtrim(parse_url(url('/'), PHP_URL_PATH) ?? '', '/') }}">
<header class="top">
  <div class="wrap top-in">
    <a class="brand" href="{{ route('home') }}">
      <img src="{{ asset('assets/favicon.svg') }}" width="30" height="30" alt="">
      Makealist</a>
    @auth
    <nav class="nav">
      <a href="{{ route('home') }}" @class(['is-here' => request()->routeIs('home')])>Accueil @if (($unread = auth()->user()->unreadNotifications()->count()) > 0)<span class="dot">{{ $unread }}</span>@endif</a>
      <a href="{{ route('purchases') }}" @class(['is-here' => request()->routeIs('purchases')])>Mes achats</a>
      <a href="{{ route('circles.index') }}" @class(['is-here' => request()->routeIs('circles.*')])>Cercles</a>
      <form method="post" action="{{ route('logout') }}">@csrf<button class="link">Quitter</button></form>
    </nav>
    @else
    <nav class="nav">
      <a href="{{ route('login') }}">Connexion</a>
      <a href="{{ route('register') }}" class="btn small primary nav-cta">Créer mon compte</a>
    </nav>
    @endauth
  </div>
  <div class="lights" aria-hidden="true"></div>
</header>

<main class="wrap">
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

<footer class="wrap foot"><span class="star" aria-hidden="true">✦</span> Fait maison, avec soin <span class="star" aria-hidden="true">✦</span></footer>
</body>
</html>
