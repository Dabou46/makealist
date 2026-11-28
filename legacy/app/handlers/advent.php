<?php
declare(strict_types=1);

function advent_event_or_404(): array
{
    $event = current_event();
    if (!advent_exists($event)) {
        not_found();
    }
    return $event;
}

function h_advent(): void
{
    $me = require_login();
    $event = advent_event_or_404();
    render('advent', ['opened' => advent_opened($me, $event), 'today' => advent_current_day($event)]);
}

function h_advent_open(int $day): void
{
    $me = require_login();
    $event = advent_event_or_404();
    if (!advent_unlocked($event, $day)) {
        flash('err', 'Pas si vite ! Cette case ne s\'ouvre que le ' . date_fr(advent_door_date($event, $day)) . '. Les lutins surveillent.');
        redirect('/avent');
    }
    $new = q_auto(
        'INSERT IGNORE INTO advent_opens (user_id, event_id, day, opened_at) VALUES (?, ?, ?, ?)',
        [$me['id'], $event['id'], $day, now()]
    )->rowCount();
    if ($new) {
        flash('party', "Case $day ouverte !");
    }
    redirect('/avent/' . $day);
}

function h_advent_day(int $day): void
{
    $me = require_login();
    $event = advent_event_or_404();
    $opened = advent_opened($me, $event);
    if (!in_array($day, $opened, true)) {
        redirect('/avent');
    }
    render('advent_day', [
        'day'     => $day,
        'word'    => advent_words()[$day],
        'entries' => advent_entries($me, $event, $day),
        'opened'  => $opened,
    ]);
}

/** Les photos sont privées : servies ici après contrôle, jamais en accès direct. */
function h_advent_photo(int $id): void
{
    $me = require_login();
    $entry = q_auto('SELECT a.*, e.event_date FROM advent_entries a JOIN events e ON e.id = a.event_id WHERE a.id = ?', [$id])->fetch();
    if (!$entry || !$entry['file']) {
        not_found();
    }
    $inFamily = $entry['family_id'] === null
        || q('SELECT 1 FROM family_user WHERE user_id = ? AND family_id = ?', [$me['id'], $entry['family_id']])->fetch();
    $visible = $me['is_admin'] || ($inFamily && advent_unlocked($entry, (int) $entry['day']));
    $path = advent_photo_path($entry['file']);
    if (!$visible || !is_file($path)) {
        not_found();
    }
    header('Content-Type: ' . $entry['mime']);
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: private, max-age=86400');
    header('X-Content-Type-Options: nosniff');
    readfile($path);
}

// ---------------------------------------------------------------- Gestion : remplir les cases

function h_admin_advent(): void
{
    require_admin();
    $event = advent_event_or_404();
    $rows = q_auto(
        'SELECT a.*, f.name AS family_name FROM advent_entries a LEFT JOIN families f ON f.id = a.family_id
         WHERE a.event_id = ? ORDER BY a.day, a.id',
        [$event['id']]
    )->fetchAll();
    $byDay = [];
    foreach ($rows as $r) {
        $byDay[$r['day']][] = $r;
    }
    render('admin_advent', ['byDay' => $byDay, 'families' => q('SELECT * FROM families ORDER BY name')->fetchAll()]);
}

function h_admin_advent_add(): void
{
    $me = require_admin();
    $event = advent_event_or_404();
    $day = (int) ($_POST['day'] ?? 0);
    $familyId = (int) ($_POST['family_id'] ?? 0) ?: null;
    $caption = post_str('caption', 500);
    $upload = $_FILES['photo'] ?? null;
    $hasFile = $upload && $upload['error'] !== UPLOAD_ERR_NO_FILE;
    $back = '/admin/avent#case-' . $day;

    if ($day < 1 || $day > 24 || ($familyId && !q('SELECT 1 FROM families WHERE id = ?', [$familyId])->fetch())) {
        not_found();
    }
    if (!$hasFile && $caption === '') {
        flash('err', 'Ajoute une photo, un message, ou les deux.');
        redirect($back);
    }

    $file = $mime = null;
    if ($hasFile) {
        if ($upload['error'] !== UPLOAD_ERR_OK || $upload['size'] > 8 * 1024 * 1024) {
            flash('err', "La photo n'a pas pu être envoyée (8 Mo maximum).");
            redirect($back);
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
        if (!isset(ADVENT_PHOTO_TYPES[$mime]) || !@getimagesize($upload['tmp_name'])) {
            flash('err', 'Ce fichier n\'est pas une image (JPEG, PNG, WebP ou GIF).');
            redirect($back);
        }
        $file = bin2hex(random_bytes(16)) . '.' . ADVENT_PHOTO_TYPES[$mime];
        $dir = dirname(advent_photo_path($file));
        if ((!is_dir($dir) && !mkdir($dir, 0755, true)) || !move_uploaded_file($upload['tmp_name'], advent_photo_path($file))) {
            flash('err', "Impossible d'enregistrer la photo : le dossier storage/ doit être accessible en écriture.");
            redirect($back);
        }
    }
    q_auto(
        'INSERT INTO advent_entries (event_id, day, family_id, caption, file, mime, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$event['id'], $day, $familyId, $caption !== '' ? $caption : null, $file, $mime, $me['id'], now()]
    );
    flash('ok', "Ajouté à la case $day.");
    redirect($back);
}

function h_admin_advent_delete(int $id): void
{
    require_admin();
    $entry = q_auto('SELECT * FROM advent_entries WHERE id = ?', [$id])->fetch() ?: not_found();
    if ($entry['file']) {
        @unlink(advent_photo_path($entry['file']));
    }
    q('DELETE FROM advent_entries WHERE id = ?', [$id]);
    flash('ok', 'Retiré du calendrier.');
    redirect('/admin/avent#case-' . $entry['day']);
}
