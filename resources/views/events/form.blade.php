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
    <label>Nom <small>ex. Noël 2027, Les 40 ans de Sophie…</small>
      <input name="name" required maxlength="120" value="{{ old('name', $event->name) }}">
    </label>
    <label data-dated>Date
      <input type="date" name="event_date" value="{{ old('event_date', $event->event_date?->format('Y-m-d')) }}">
    </label>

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
      <legend>Personnes fêtées</legend>
      <p class="muted">Pour un anniversaire, un mariage, une naissance ou une crémaillère : seules ces personnes font une liste, les autres offrent. Pour Noël, chacun fait la sienne.</p>
      @error('recipients')<p class="field-error">{{ $message }}</p>@enderror
      <div class="choices">
        @foreach ($people as $p)
          <label class="check"><input type="checkbox" name="recipients[]" value="{{ $p->id }}" @checked(in_array($p->id, old('recipients', $selectedRecipients)))> {{ $p->name }}</label>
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
      var type = document.getElementById('f-type');
      var sync = function () {
        document.querySelector('[data-recipients]').hidden = type.value === 'christmas' || type.value === 'permanent';
        document.querySelector('[data-dated]').hidden = type.value === 'permanent';
      };
      type.addEventListener('change', sync);
      sync();
    })();
  </script>
  @endif
</section>
@endsection
