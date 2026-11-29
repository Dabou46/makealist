@extends('layouts.app', ['title' => 'Nouveau cercle'])
@section('content')
<section class="card narrow">
  <h1>Nouveau cercle</h1>
  <p class="muted">Un cercle, ce sont les personnes qui se font des cadeaux : ta famille, celle de ton conjoint, tes amis… Tu en seras l'organisateur, et tu pourras y inviter tes proches.</p>
  @foreach ($errors->all() as $error)<p class="error">{{ $error }}</p>@endforeach
  <form method="post" action="{{ route('circles.store') }}" class="form">
    @csrf
    <label>Nom du cercle <small>ex. Famille Garnier, Les copains du foot…</small>
      <input name="name" required maxlength="80" value="{{ old('name') }}" autofocus>
    </label>
    <label>Type
      <select name="kind">
        @foreach ($kinds as $value => $label)<option value="{{ $value }}" @selected(old('kind') === $value)>{{ $label }}</option>@endforeach
      </select>
    </label>
    <div class="inline-forms"><button class="btn primary">Créer le cercle</button><a class="btn" href="{{ route('circles.index') }}">Annuler</a></div>
  </form>
</section>
@endsection
