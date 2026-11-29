<x-mail::message>
# Bonjour {{ $user->name }} !

Clique sur ce bouton pour te connecter à Makealist. Le lien est valable {{ $minutes }} minutes et ne sert qu'une fois.

<x-mail::button :url="$link" color="success">
Me connecter
</x-mail::button>

Si tu n'as rien demandé, ignore simplement ce message : personne ne peut entrer sans ce lien.
</x-mail::message>
