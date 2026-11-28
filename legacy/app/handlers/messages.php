<?php
declare(strict_types=1);

/** Retour après envoi : la liste concernée si le formulaire en vient, sinon le fil. */
function back_after_message(array $thread): never
{
    $back = post_str('back');
    if ($back === 'liste') {
        redirect('/liste/' . $thread['owner_id'] . ($thread['item_id'] ? '#envie-' . $thread['item_id'] : ''));
    }
    redirect('/messages/' . $thread['id']);
}

function message_body(): string
{
    $body = post_str('body', 2000);
    if ($body === '') {
        fail(400, 'Le message est vide.');
    }
    return $body;
}

/** Question sur une envie précise : visible ensuite de la famille sur la carte. */
function h_item_question(int $itemId): void
{
    $me = require_login();
    $event = open_event_or_fail();
    $item = find_item($itemId);
    // Pas de question à son auteur sur une idée secrète : il ne doit pas savoir qu'elle existe.
    if (!$item || $item['deleted_at'] || $item['is_secret'] || $item['event_id'] !== $event['id']) {
        not_found();
    }
    if (can_manage_list($me, $item['owner_id']) || !can_view($me, $item['owner_id'])) {
        forbidden();
    }
    $id = start_thread($me, find_user($item['owner_id']), $event, $item, message_body(), !isset($_POST['sign']));
    flash('ok', 'Question envoyée ! La réponse apparaîtra sous l\'envie, et tu seras prévenu par e-mail.');
    back_after_message(find_thread($id));
}

/** Message général à une personne. */
function h_message_new(): void
{
    $me = require_login();
    $event = open_event_or_fail();
    $owner = find_user((int) ($_POST['to'] ?? 0)) ?? not_found();
    if ($owner['id'] === $me['id'] || can_manage_list($me, $owner['id']) || !can_view($me, $owner['id'])) {
        forbidden();
    }
    $id = start_thread($me, $owner, $event, null, message_body(), !isset($_POST['sign']));
    flash('ok', "Message envoyé à {$owner['name']}" . ($owner['is_child'] ? ' (ses parents le liront)' : '') . '.');
    redirect('/messages/' . $id);
}

function h_messages(): void
{
    $me = require_login();
    $event = current_event();
    render('messages', ['threads' => $event ? my_threads($me, $event) : []]);
}

function h_thread(int $id): void
{
    $me = require_login();
    $thread = find_thread($id) ?? not_found();
    if (!thread_side($thread, $me['id'])) {
        not_found();
    }
    $messages = thread_messages($id);
    mark_thread_read($id, $me['id']);
    render('thread', ['thread' => $thread, 'messages' => $messages, 'side' => thread_side($thread, $me['id'])]);
}

function h_thread_reply(int $id): void
{
    $me = require_login();
    $thread = find_thread($id) ?? not_found();
    if (!thread_side($thread, $me['id'])) {
        not_found();
    }
    $event = find_event($thread['event_id']);
    if ($event['archived']) {
        fail(403, 'Cette édition est archivée.');
    }
    reply_thread($thread, $me, message_body());
    flash('ok', 'Réponse envoyée.');
    back_after_message($thread);
}
