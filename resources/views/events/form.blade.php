@extends('layouts.app', ['title' => $event->exists ? "Modifier l'événement" : 'Nouvel événement'])
@section('content')
<section class="card narrow">
  <h1>{{ $event->exists ? "Modifier l'événement" : 'Nouvel événement' }}</h1>
  @if ($circles->isEmpty())
    <p class="hint">Il faut d'abord un cercle pour inviter des proches à l'événement.</p>
    <a class="btn primary" href="{{ route('circles.create') }}">Créer un cercle</a>
  @else
  @foreach ($errors->all() as $error)<p class="error">{{ $error }}</p>@endforeach
  <form method="post" action="{{ $event->exists ? route('events.update', $event) : route('events.store') }}" class="form" id="event-form">
    @csrf @if ($event->exists) @method('put') @endif
    <label>Occasion
      <select name="type" id="f-type" required>
        @unless (old('type', $event->type))<option value="" selected disabled>Choisis l'occasion…</option>@endunless
        @foreach ($types as $value => $label)<option value="{{ $value }}" @selected(old('type', $event->type) === $value)>{{ $label }}</option>@endforeach
      </select>
    </label>
    <p class="muted type-tagline" id="f-tagline" aria-live="polite"></p>
    <label>Nom <small id="f-name-hint">ex. Noël 2027, Les 40 ans de Sophie…</small>
      <input name="name" required maxlength="120" value="{{ old('name', $event->name) }}">
    </label>
    <label data-dated>Date <small data-date-optional hidden>Facultative.</small>
      <input type="date" name="event_date" value="{{ old('event_date', $event->event_date?->format('Y-m-d')) }}">
    </label>
    <label data-budget>Budget par cadeau (€) <small>Chacun offre un cadeau d'environ ce montant. Les envies plus chères sont signalées.</small>
      <input name="budget" inputmode="decimal" placeholder="ex. 20" value="{{ old('budget', $event->budget !== null ? str_replace('.', ',', (string) (float) $event->budget) : '') }}">
    </label>
    <label class="check" data-stars><input type="checkbox" name="stars" value="1" @checked(old('stars', $stars))>
      <span>Tirage des étoiles <small>Chacun tire au sort une personne à qui faire un plus beau cadeau, en secret, même pour toi.</small></span></label>

    <fieldset>
      <legend>Cercles invités</legend>
      <p class="muted">Chacun ne voit que les listes des personnes avec qui il partage un de ces cercles.</p>
      <div class="choices">
        @foreach ($circles as $c)
          <label class="check"><input type="checkbox" name="circles[]" value="{{ $c->id }}" @checked(in_array($c->id, old('circles', $selectedCircles)))> {{ $c->name }}</label>
        @endforeach
      </div>
    </fieldset>

    <fieldset data-recipients>
      <legend data-legend>Personnes fêtées</legend>
      <p class="muted" data-recipients-help></p>
      @error('recipients')<p class="field-error">{{ $message }}</p>@enderror
      <div class="choices">
        @foreach ($people as $p)
          <label class="check"><input type="checkbox" name="recipients[]" value="{{ $p->id }}" @checked(in_array($p->id, old('recipients', $selectedRecipients)))> <span>{{ $p->name }}@if ($p->is_managed) <small>(enfant)</small>@endif</span></label>
        @endforeach
      </div>
    </fieldset>

    <div class="inline-forms">
      <button class="btn primary">{{ $event->exists ? 'Enregistrer' : "Créer l'événement" }}</button>
      <a class="btn" href="{{ $event->exists ? route('events.show', $event) : route('home') }}">Annuler</a>
    </div>
  </form>
  <script>
    (function () {
      var info = @json($typeInfo);
      var children = @json($children);
      var isNew = @json(! $event->exists && ! old('type'));
      var texts = {
        recipients: ['Personnes fêtées', 'Seules ces personnes font une liste ; les autres membres des cercles offrent.'],
        draw: ['Participants au tirage', 'Chacun fait sa liste, puis le tirage attribue à chacun une personne : il ne verra que sa liste. Au moins trois participants.'],
        surprise: ['À qui offrez-vous ce cadeau ?', 'Une seule personne. Elle ne verra ni cet événement, ni le cadeau, ni qui participe.'],
        children: ['Enfants gâtés par saint Nicolas', 'Les enfants dont les parents remplissent la liste sont cochés d\'office.']
      };
      var type = document.getElementById('f-type');
      var boxes = document.querySelectorAll('[data-recipients] input[type=checkbox]');
      var sync = function (changed) {
        var t = info[type.value] || {mode: 'recipients', date: 'required', hint: '', tagline: ''};
        var mode = t.mode;
        document.getElementById('f-tagline').textContent = t.tagline;
        document.getElementById('f-name-hint').textContent = t.hint ? 'ex. ' + t.hint : '';
        document.querySelector('[data-recipients]').hidden = mode === 'everyone' || type.value === 'permanent';
        document.querySelector('[data-dated]').hidden = t.date === 'none';
        document.querySelector('[data-date-optional]').hidden = t.date !== 'optional';
        document.querySelector('[data-budget]').hidden = ! t.budget;
        document.querySelector('[data-stars]').hidden = ! t.stars;
        var txt = t.children ? texts.children : (texts[mode] || texts.recipients);
        document.querySelector('[data-legend]').textContent = txt[0];
        document.querySelector('[data-recipients-help]').textContent = txt[1];
        // Saint-Nicolas, nouvel événement : on coche les enfants si rien n'est coché.
        if (changed && isNew && t.children && ! Array.prototype.some.call(boxes, function (b) { return b.checked; })) {
          boxes.forEach(function (b) { b.checked = children.indexOf(parseInt(b.value, 10)) !== -1; });
        }
      };
      type.addEventListener('change', function () { sync(true); });
      sync(isNew);
    })();
  </script>
  @endif
</section>
@endsection
