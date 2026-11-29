<x-mail::message>
# Bonjour {{ $name }} !

**{{ $by->name }}** t'invite à rejoindre le cercle **« {{ $circle->name }} »** sur Makealist : on y range les listes de cadeaux, fini les tableaux qui circulent et les « tu as pris quoi, toi ? ».

**Comment ça marche ?**

1. ✏️ **Tu fais ta liste** : tes envies, avec le prix, le lien du magasin et tes précisions (taille, couleur…).
2. 📣 **Tu la publies quand elle est prête.** Au début, c'est un brouillon que toi seul vois. Une fois publiée, elle reste modifiable.
3. 🎁 **Tu choisis quoi offrir** : tu réserves d'un clic sur les listes des autres, fini les doublons.
4. 🤫 **La surprise reste entière** : sur ta propre liste, tu ne vois jamais qui a réservé quoi. Promis, même en trichant.

<x-mail::button :url="$link" color="success">
Rejoindre « {{ $circle->name }} »
</x-mail::button>

Pas de compte à créer, pas de mot de passe. Ce lien est rien que pour toi : il est valable {{ $days }} jours et ne sert qu'une fois. Pour revenir ensuite, indique simplement ton adresse sur {{ config('app.url') }} et un nouveau lien arrive dans ta boîte.

À très vite,<br>
{{ $by->name }}
</x-mail::message>
