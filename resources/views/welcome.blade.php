{{--
    Page d'accueil publique (visiteur non connecté) : GET /
    Même démarche que la page d'accueil de « Make a broc » : on explique le service avant de demander un compte.
    Les illustrations (feuille de liste, étiquettes) sont en HTML/CSS (makealist.css, section « Accueil public »).
    Ne promettre ici que ce qui existe vraiment dans l'application.
--}}
@extends('layouts.app', ['title' => 'Listes d’envies à partager'])
@section('content')

{{-- ===== Bandeau : l'accroche à gauche, une liste écrite à la main à droite ===== --}}
<section class="w-hero">
  <div class="w-hero-text">
    <p class="w-kicker">Listes d’envies partagées</p>
    <h1>Fais ta liste.<br><span>Tes proches s’occupent du reste.</span></h1>
    <p class="w-lead">Pour Noël, un anniversaire, une naissance ou juste « au cas où » : chacun note ses envies, la famille et les amis réservent d’un clic. Et sur ta propre liste, tu ne vois jamais qui offre quoi.</p>
    <div class="w-cta">
      <a class="btn primary big" href="{{ route('register') }}">Créer ma première liste</a>
      <a class="btn big" href="#comment">Voir comment ça marche</a>
    </div>
    <p class="w-small">Pas de mot de passe : un lien de connexion arrive dans ta boîte e-mail.</p>
  </div>

  <div class="w-hero-art" aria-hidden="true">
    <div class="sheet sheet-hero">
      <p class="sheet-title">Ma liste · anniversaire</p>
      <ul class="sheet-list">
        <li><span class="box"></span><span>Le dernier Blake et Mortimer</span></li>
        <li><span class="box"></span><span>Un vélo, cadre bas, taille M <em class="heart">♥</em></span></li>
        <li><span class="box"></span><span>Coffret de thés</span></li>
        <li><span class="box"></span><span>Des places de concert</span></li>
        <li><span class="box"></span><span>Chaussettes rigolotes</span></li>
      </ul>
    </div>
    <span class="kraft-tag tag-hero-1">35 €</span>
    <span class="kraft-tag tag-hero-2">à plusieurs ?</span>
  </div>
</section>

{{-- ===== Comment ça marche : quatre étapes ===== --}}
<section class="w-section" id="comment">
  <p class="w-kicker">Comment ça marche</p>
  <h2 class="w-title">Quatre étapes, et plus aucun tableau qui circule par e-mail.</h2>
  <ol class="steps">
    <li>
      <span class="step-num">1</span>
      <h3>Crée ton cercle</h3>
      <p>Ta famille, tes amis, tes collègues : chaque cercle ne voit que ses propres listes. Invite tes proches par e-mail, et ajoute les enfants dont tu tiens la liste.</p>
    </li>
    <li>
      <span class="step-num">2</span>
      <h3>Lance une occasion</h3>
      <p>Un Noël, les 40 ans de Sophie, une naissance… Un même événement peut réunir plusieurs cercles, par exemple tes deux familles pour Noël.</p>
    </li>
    <li>
      <span class="step-num">3</span>
      <h3>Chacun fait sa liste</h3>
      <p>Prix, magasin, lien, taille, couleur. Colle l’adresse d’un article : le nom, le prix et la photo se remplissent souvent tout seuls. La liste reste un brouillon tant qu’on ne la publie pas.</p>
    </li>
    <li>
      <span class="step-num">4</span>
      <h3>On réserve, sans doublon</h3>
      <p>« Je le prends », ou un cadeau commun où chacun indique sa part. Ce qui est réservé apparaît comme pris pour les autres, jamais pour la personne fêtée.</p>
    </li>
  </ol>
</section>

{{-- ===== La règle de la surprise : deux vues de la même liste ===== --}}
<section class="w-section w-surprise" id="surprise">
  <div class="w-surprise-text">
    <p class="w-kicker">La règle de la surprise</p>
    <h2 class="w-title">La même liste, deux regards.</h2>
    <p>Sur ta propre liste, tu ne vois ni les réservations ni les idées glissées par tes proches. Ce n’est pas simplement caché à l’écran : ces informations ne sont jamais envoyées à ton navigateur.</p>
    <ul class="ticks">
      <li><strong>Idées secrètes.</strong> Tes proches peuvent ajouter une idée sur ta liste. Elle est visible d’eux seuls.</li>
      <li><strong>Rien ne trahit une réservation.</strong> Si tu retires une envie déjà réservée, tu vois le même message que pour une envie libre ; c’est la personne qui l’avait réservée qui est prévenue.</li>
      <li><strong>Les listes des enfants</strong> sont tenues par leurs parents, qui voient ce qui est réservé pour éviter les doublons.</li>
    </ul>
  </div>
  <div class="w-surprise-art" aria-hidden="true">
    <figure class="sheet sheet-view">
      <figcaption>Ce que voit Léa</figcaption>
      <ul class="sheet-list">
        <li><span class="box"></span><span>Lego Technic, la grue</span></li>
        <li><span class="box"></span><span>Livre de dinosaures</span></li>
        <li><span class="box"></span><span>Une lampe frontale</span></li>
      </ul>
    </figure>
    <figure class="sheet sheet-view is-others">
      <figcaption>Ce que voient les autres</figcaption>
      <ul class="sheet-list">
        <li class="is-taken"><span class="box is-ticked"></span><span>Lego Technic, la grue <span class="stamp">réservé</span></span></li>
        <li><span class="box"></span><span>Livre de dinosaures</span></li>
        <li><span class="box"></span><span>Une lampe frontale</span></li>
        <li class="is-secret"><span class="box"></span><span>Un microscope <span class="secret">idée secrète</span></span></li>
      </ul>
    </figure>
  </div>
</section>

{{-- ===== Les occasions ===== --}}
<section class="w-section" id="occasions">
  <p class="w-kicker">Pour toutes les occasions</p>
  <h2 class="w-title">Une liste par occasion, et une qui reste toujours ouverte.</h2>
  <div class="occasions">
    @foreach ([
      ['christmas', 'Noël', 'Chacun fait sa liste et tout le monde offre à tout le monde. Le seul moment où le site sort les guirlandes.'],
      ['birthday', 'Anniversaire', 'Seules les personnes fêtées font une liste. Pratique pour un anniversaire à deux, ou pour des jumeaux.'],
      ['birth', 'Naissance', 'La liste du bébé, tenue par les parents, avec les cadeaux communs pour les gros achats.'],
      ['wedding', 'Mariage', 'Une liste pour les mariés, à partager avec les deux familles et les amis.'],
      ['housewarming', 'Crémaillère', 'De quoi équiper la nouvelle maison sans recevoir trois grille-pain.'],
      ['permanent', 'Liste permanente', 'Sans date : une liste toujours à jour, pour qu’on sache quoi t’offrir à tout moment.'],
    ] as [$type, $label, $text])
      <article class="occasion occasion-{{ $type }}">
        <span class="occasion-ico" aria-hidden="true">@include('partials.occasion-icon', ['type' => $type])</span>
        <h3>{{ $label }}</h3>
        <p>{{ $text }}</p>
      </article>
    @endforeach
  </div>
</section>

{{-- ===== Les petits plus ===== --}}
<section class="w-section">
  <p class="w-kicker">Les petits plus</p>
  <h2 class="w-title">Pensé pour les vraies familles.</h2>
  <div class="extras">
    <article><h3>Les cadeaux communs</h3><p>Un vélo, une console, un week-end : lance un cadeau à plusieurs. Chacun indique sa part, tout le monde voit la somme réunie, et on le déclare complet quand il est bouclé.</p></article>
    <article><h3>Tes achats en un coup d’œil</h3><p>Tout ce que tu as réservé, pour qui, et ton budget total. Coche ce qui est acheté, et sois prévenu si une envie réservée a changé ou a été retirée.</p></article>
    <article><h3>Plusieurs cercles</h3><p>Ta famille et celle de ton conjoint, sans tout mélanger : chacun ne voit que les listes des personnes avec qui il partage un cercle.</p></article>
    <article><h3>Brouillon, puis publication</h3><p>Prépare ta liste tranquillement. Quand elle est prête, publie-la : tes proches reçoivent un petit e-mail, et tu peux encore la compléter ensuite.</p></article>
  </div>
</section>

{{-- ===== Questions fréquentes ===== --}}
<section class="w-section" id="questions">
  <p class="w-kicker">Questions fréquentes</p>
  <h2 class="w-title">Ce qu’on nous demande souvent.</h2>
  <div class="faq">
    @foreach ([
      ['Faut-il un mot de passe ?', 'Non. Tu indiques ton adresse e-mail et tu reçois un lien de connexion. Sur ton téléphone ou ton ordinateur, tu restes connecté longtemps.'],
      ['Qui peut voir ma liste ?', 'Uniquement les personnes avec qui tu partages un cercle invité à l’événement, et seulement une fois que tu l’as publiée. Avant, c’est un brouillon que personne ne voit.'],
      ['Je peux modifier ma liste après l’avoir publiée ?', 'Oui, à tout moment : ajouter, préciser, retirer. Si tu modifies ou retires une envie déjà réservée, la personne qui l’avait réservée est prévenue, sans que tu saches qui c’est.'],
      ['Et les enfants qui n’ont pas d’adresse e-mail ?', 'Un parent les ajoute au cercle et tient leur liste. Plusieurs parents peuvent gérer la même liste.'],
      ['Comment réserver à plusieurs ?', 'Sur une envie libre, choisis « À plusieurs » et indique ta part. Les autres ajoutent la leur, et la somme réunie s’affiche.'],
      ['Dans quelle monnaie sont les prix ?', 'En euros, partout.'],
    ] as [$q, $a])
      <details class="faq-item">
        <summary>{{ $q }}</summary>
        <p>{{ $a }}</p>
      </details>
    @endforeach
  </div>
</section>

{{-- ===== Dernier appel ===== --}}
<section class="w-final">
  <h2>La prochaine fête arrive plus vite qu’on ne croit.</h2>
  <p>Crée ton cercle, invite tes proches, et laisse les listes se remplir.</p>
  <a class="btn big on-ink" href="{{ route('register') }}">Créer mon compte</a>
  <p class="w-small">Déjà inscrit ? <a href="{{ route('login') }}">Connexion</a></p>
</section>
@endsection
