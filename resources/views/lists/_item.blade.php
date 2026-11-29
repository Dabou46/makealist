@php
  // Une carte « envie » : en-tête (vignette, titre, prix) · étiquettes · description · pied (lien + action principale).
  // Repris de legacy/app/views/_item.php. Pour son propriétaire, aucune réservation n'est chargée ($status vide).
  $res = $it->reservations;
  $mine = $res->firstWhere('user_id', $me->id);
  $sum = $res->sum(fn ($r) => (float) $r->amount);
  $status = $showRes ? \App\Domain\ItemStatus::of($it) : null;
  $editable = ! $readOnly && ($it->created_by === $me->id || (! $it->is_secret && $canManage));
  $dialog = 'dlg-'.$it->id;
  $badges = [
      'free' => ['free', 'Libre'],
      'taken' => $mine ? ['mine', 'Réservé par toi'] : ['taken', 'Réservé'],
      'group_open' => $mine ? ['mine', 'Tu participes'] : ['group', 'Cadeau commun'],
      'group_closed' => $mine ? ['mine', 'Tu participes'] : ['taken', 'Commun · complet'],
  ];
  [$tone, $label] = $status ? $badges[$status] : [null, null];
  $priorities = \App\Http\Controllers\ItemController::PRIORITIES;
@endphp
<article @class(['item', 'st-'.$status => $status, 'is-mine' => $mine]) id="envie-{{ $it->id }}" @if ($status) data-status="{{ $status }}" @endif>
  <div class="item-top">
    @if ($it->image_url)
      <span class="thumb"><img class="item-img" src="{{ $it->image_url }}" alt="" loading="lazy" referrerpolicy="no-referrer"></span>
    @else
      <span class="thumb thumb-empty prio-bg-{{ $it->priority ?? 2 }}" aria-hidden="true">{{ icon('gift') }}</span>
    @endif
    <div class="item-head">
      <h2>{{ $it->title }}</h2>
      <p class="item-price">
        @if ($it->price !== null)<strong>{{ eur($it->price) }}</strong>@endif
        @if ($it->shop)<span>{{ $it->shop }}</span>@endif
      </p>
    </div>
    @if ($status)
      <span class="badge-status bs-{{ $tone }}">@if ($tone === 'mine'){{ icon('check') }}@endif{{ $label }}</span>
    @endif
  </div>

  <p class="tags">
    @if ($status)<span class="badge-status in-tags bs-{{ $tone }}">@if ($tone === 'mine'){{ icon('check') }}@endif{{ $label }}</span>@endif
    @if (! $it->is_secret)<span class="tag prio-{{ $it->priority }}">{{ $priorities[$it->priority] ?? '' }}</span>@endif
    @if ($it->is_secret)<span class="tag secret">Idée secrète de {{ $it->creator?->is($me) ? 'toi' : $it->creator?->name }}</span>@endif
  </p>

  @if ($it->description)<p class="desc" data-clamp>{!! nl2br(e($it->description)) !!}</p>@endif

  @if ($status === 'group_open' || $status === 'group_closed')
  <div class="group-box">
    @if ($it->price !== null && (float) $it->price > 0)
      @php($pct = min(100, (int) round($sum / (float) $it->price * 20) * 5))
      <div class="xp group-bar"><span class="xp-fill w-{{ $pct }}"></span></div>
      <p class="muted"><strong>{{ eur($sum) ?: '0 €' }}</strong> réunis sur {{ eur($it->price) }}</p>
    @endif
    <ul class="plain parts">
      @foreach ($res as $r)
        <li><span class="avatar mini av-{{ $r->user_id % 6 }}" aria-hidden="true">{{ initial($r->user?->name) }}</span>
          <span>{{ $r->user_id === $me->id ? 'Toi' : $visibility->reserverNameFor($me, $r, $list) }}@if ($r->amount !== null) · {{ eur($r->amount) }}@endif @if ($r->note)<span class="muted">— {{ $r->note }}</span>@endif</span></li>
      @endforeach
    </ul>
  </div>
  @elseif ($status === 'taken' && $mine && $mine->note)
    <p class="muted item-note">Ta note : {{ $mine->note }}</p>
  @elseif ($status === 'taken' && ! $mine && ($who = $visibility->reserverNameFor($me, $res->first(), $list)))
    {{-- Vue privée « Qui offre quoi » : droit accordé dans un cercle, jamais calculé sur sa propre liste. --}}
    <p class="who-note" title="Visible uniquement par toi">
      <span class="avatar mini av-{{ $res->first()->user_id % 6 }}" aria-hidden="true">{{ initial($who) }}</span>
      <span>Réservé par <strong>{{ $who }}</strong>{{ $res->first()->purchased_at ? ' · acheté ✓' : '' }}@if ($res->first()->note) — {{ $res->first()->note }}@endif</span>
      <span class="who-lock" aria-label="Visible uniquement par toi">🤫</span>
    </p>
  @endif

  <div class="item-fill"></div>
  <div class="item-foot">
    <div class="item-links">
      @if ($it->url)
        <a class="icon-btn" href="{{ $it->url }}" target="_blank" rel="noopener noreferrer">{{ icon('external') }}<span>Voir l'article</span></a>
      @endif
      @if ($editable)
        @if ($status)<a class="icon-btn" href="{{ route('items.edit', $it) }}" title="Modifier">{{ icon('edit') }}<span class="sr">Modifier</span></a>@endif
        <form method="post" action="{{ route('items.destroy', $it) }}" data-confirm="Retirer « {{ $it->title }} » de la liste ?">@csrf @method('delete')
          <button class="icon-btn danger" title="Retirer">{{ icon('trash') }}<span class="sr">Retirer</span></button></form>
      @endif
    </div>

    @if (! $status && $editable)
    <div class="item-actions">
      <a class="btn small" href="{{ route('items.edit', $it) }}">{{ icon('edit') }} Modifier</a>
    </div>
    @endif
    @if ($status && ! $readOnly)
    <div class="item-actions">
      @if ($status === 'free')
        <button type="button" class="btn small" data-dialog="{{ $dialog }}">{{ icon('users') }} À plusieurs</button>
        <form method="post" action="{{ route('items.reserve', $it) }}">@csrf<input type="hidden" name="kind" value="full">
          <button class="btn small primary">Je le prends</button></form>
      @elseif ($status === 'taken' && $mine)
        <form method="post" action="{{ route('items.release', $it) }}" data-confirm="Libérer « {{ $it->title }} » ? Quelqu'un d'autre pourra le réserver.">@csrf
          <button class="btn small">Libérer</button></form>
      @elseif ($mine || $status === 'group_open')
        <button type="button" @class(['btn', 'small', 'primary' => ! $mine]) data-dialog="{{ $dialog }}">{{ $mine ? 'Ma participation' : 'Participer' }}</button>
      @endif
    </div>
    @endif
  </div>

  @if ($status && ! $readOnly && ($status === 'free' || $mine || $status === 'group_open'))
  <dialog class="dialog" id="{{ $dialog }}" aria-labelledby="{{ $dialog }}-t">
    <form method="post" action="{{ route('items.reserve', $it) }}" class="form">@csrf
      <input type="hidden" name="kind" value="part">
      <p class="hero-kicker">Cadeau commun</p>
      <h2 id="{{ $dialog }}-t">{{ $it->title }}</h2>
      <p class="muted">{{ $status === 'free'
          ? 'Tu lances un cadeau à plusieurs : les autres pourront se joindre à toi et indiquer leur part.'
          : 'Indique combien tu mets. Les autres participants voient le total réuni.' }}</p>
      <label>Ma participation (€) <input name="amount" inputmode="decimal" placeholder="ex. 20" value="{{ $mine?->amount !== null ? str_replace('.', ',', (string) (float) $mine->amount) : '' }}"></label>
      <label>Un mot pour les autres <small>Facultatif.</small>
        <input name="note" maxlength="255" placeholder="ex. Je m'occupe de la commande" value="{{ $mine?->note }}"></label>
      <div class="dialog-actions">
        <button type="button" class="btn" data-close>Annuler</button>
        <button class="btn primary">{{ $status === 'free' ? 'Lancer le cadeau commun' : 'Enregistrer' }}</button>
      </div>
    </form>
    @if ($mine && $status !== 'free')
    <div class="dialog-more">
      <form method="post" action="{{ route('items.group', $it) }}">@csrf
        <button class="link">{{ $status === 'group_closed' ? 'Rouvrir aux participations' : 'Marquer le cadeau comme complet' }}</button></form>
      <form method="post" action="{{ route('items.release', $it) }}">@csrf<button class="link">Me retirer</button></form>
    </div>
    @endif
  </dialog>
  @endif
</article>
