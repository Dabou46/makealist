<?php

namespace App\Http\Controllers;

use App\Domain\ItemRemoval;
use App\Domain\Visibility;
use App\Models\GiftList;
use App\Models\Item;
use App\Models\User;
use App\Notifications\ReservedItemChanged;
use Illuminate\Http\Request;

/**
 * Envies et idées secrètes (legacy/app/handlers/lists.php). Celui qui gère la liste ajoute des envies ;
 * les autres membres y glissent des idées secrètes, que le destinataire ne verra jamais.
 */
class ItemController extends Controller
{
    public const PRIORITIES = [1 => "J'adorerais", 2 => 'Ça me ferait plaisir', 3 => 'Pourquoi pas'];

    public function __construct(private Visibility $visibility) {}

    public function create(Request $request, GiftList $list)
    {
        $secret = $this->secretFor($request->user(), $list);

        return view('items.form', [
            'item' => new Item(['priority' => 2]),
            'list' => $list,
            'owner' => $list->owner,
            'secret' => $secret,
            'priorities' => self::PRIORITIES,
        ]);
    }

    public function store(Request $request, GiftList $list)
    {
        $secret = $this->secretFor($request->user(), $list);
        $data = $this->validated($request, $secret);
        $item = $list->items()->create($data + [
            'created_by' => $request->user()->id,
            'is_secret' => $secret,
            'priority' => $secret ? null : $data['priority'],
        ]);

        return redirect()->to(route('lists.show', [$list->event_id, $list->owner_id]).'#envie-'.$item->id)
            ->with('ok', $secret ? "Idée ajoutée — {$list->owner->name} ne la verra pas." : 'Envie ajoutée.');
    }

    public function edit(Request $request, Item $item)
    {
        $this->authorizeEdit($request->user(), $item);

        return view('items.form', [
            'item' => $item,
            'list' => $item->giftList,
            'owner' => $item->giftList->owner,
            'secret' => $item->is_secret,
            'priorities' => self::PRIORITIES,
        ]);
    }

    public function update(Request $request, Item $item)
    {
        $this->authorizeEdit($request->user(), $item);
        $data = $this->validated($request, $item->is_secret);
        if ($item->is_secret) {
            unset($data['priority']);
        }
        $item->fill($data);
        $changed = $item->isDirty(['title', 'description', 'url', 'shop', 'price']);
        $item->save();
        if ($changed) {
            $reservers = $item->reservations()->with('user')->get()->pluck('user')->filter()
                ->reject(fn (User $u) => $u->is($request->user()));
            foreach ($reservers as $reserver) {
                $reserver->notify(new ReservedItemChanged($item));
            }
        }
        $list = $item->giftList;

        return redirect()->to(route('lists.show', [$list->event_id, $list->owner_id]).'#envie-'.$item->id)->with('ok', 'Envie modifiée.');
    }

    /** Même message qu'elle soit réservée ou non ; seuls les réservants sont prévenus. */
    public function destroy(Request $request, Item $item, ItemRemoval $removal)
    {
        $this->authorizeEdit($request->user(), $item);
        $list = $item->giftList;
        $message = $removal->remove($request->user(), $item);

        return redirect()->route('lists.show', [$list->event_id, $list->owner_id])->with('ok', $message);
    }

    /** Qui gère la liste ajoute une envie ; un autre membre d'un cercle partagé, une idée secrète. */
    private function secretFor(User $me, GiftList $list): bool
    {
        abort_if($list->event->isArchived(), 403, 'Cet événement est archivé : les listes ne sont plus modifiables.');
        if ($this->visibility->canManage($me, $list)) {
            return false;
        }
        abort_unless($this->visibility->canAddSecretIdea($me, $list), 404);

        return true;
    }

    /** Son auteur, ou qui gère la liste pour une envie (jamais pour une idée secrète, qui n'existe pas pour lui). */
    private function authorizeEdit(User $me, Item $item): void
    {
        $list = $item->giftList;
        abort_unless($this->visibility->canSeeItem($me, $item), 404);
        abort_if($list->event->isArchived(), 403, 'Cet événement est archivé : les listes ne sont plus modifiables.');
        $allowed = $item->created_by === $me->id || (! $item->is_secret && $this->visibility->canManage($me, $list));
        abort_unless($allowed, 403);
    }

    private function validated(Request $request, bool $secret): array
    {
        $data = $this->validatedFields($request, $secret);
        $data['quantity'] = max(1, (int) ($data['quantity'] ?? 1));
        $data['group_only'] = (bool) ($data['group_only'] ?? false);
        // Une cagnotte porte sur un seul cadeau.
        if ($data['group_only']) {
            $data['quantity'] = 1;
        }

        return $data;
    }

    private function validatedFields(Request $request, bool $secret): array
    {
        $request->merge(['group_only' => $request->boolean('group_only')]);
        $request->merge([
            'price' => $request->filled('price') ? (parse_price($request->input('price')) ?? 'invalide') : null,
            'url' => $request->filled('url') ? (clean_url($request->input('url')) ?? 'invalide') : null,
            'image_url' => $request->filled('image_url') ? (clean_url($request->input('image_url')) ?? 'invalide') : null,
        ]);

        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'url' => ['nullable', 'url', 'max:2000'],
            'shop' => ['nullable', 'string', 'max:120'],
            'image_url' => ['nullable', 'url', 'max:2000'],
            'priority' => [$secret ? 'nullable' : 'required', 'integer', 'between:1,3'],
            'quantity' => ['nullable', 'integer', 'between:1,99'],
            'group_only' => ['nullable', 'boolean'],
        ], [
            'quantity.*' => 'Le nombre d’exemplaires va de 1 à 99.',
            'title.*' => "Donne un nom à l'envie.",
            'price.*' => 'Le prix doit être un nombre (ex. 49,90).',
            'url.*' => "Le lien vers l'article n'est pas valide.",
            'image_url.*' => "Le lien de l'image n'est pas valide.",
            'priority.*' => "Choisis un niveau d'envie.",
        ]);
    }
}
