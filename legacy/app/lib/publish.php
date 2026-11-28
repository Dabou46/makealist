<?php
declare(strict_types=1);

// Publication des listes. Une liste naît en brouillon : son auteur (ou le parent d'un enfant) la remplit
// tranquillement, puis la publie. Il peut la masquer à nouveau ; les réservations déjà faites sont conservées.

/** Requête touchant list_status ; crée la table si le site a été installé avant cette fonctionnalité. */
function ls_q(string $sql, array $params = []): PDOStatement
{
    try {
        return q($sql, $params);
    } catch (PDOException $e) {
        if ($e->getCode() !== '42S02') {
            throw $e;
        }
        run_schema();
        // Les listes qui existaient déjà restent visibles : seules les nouvelles commencent en brouillon.
        q(
            'INSERT IGNORE INTO list_status (owner_id, event_id, published, published_at, updated_at)
             SELECT DISTINCT owner_id, event_id, 1, ?, ? FROM items WHERE deleted_at IS NULL AND is_secret = 0',
            [now(), now()]
        );
        return q($sql, $params);
    }
}

function list_published(int $ownerId, int $eventId): bool
{
    static $cache = [];
    $cache[$eventId] ??= array_flip(
        ls_q('SELECT owner_id FROM list_status WHERE event_id = ? AND published = 1', [$eventId])->fetchAll(PDO::FETCH_COLUMN)
    );
    return isset($cache[$eventId][$ownerId]);
}

function set_list_published(int $ownerId, int $eventId, bool $published): void
{
    ls_q(
        'INSERT INTO list_status (owner_id, event_id, published, published_at, updated_at) VALUES (?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE published = VALUES(published), updated_at = VALUES(updated_at),
                                 published_at = IF(VALUES(published) = 1, VALUES(published_at), published_at)',
        [$ownerId, $eventId, (int) $published, $published ? now() : null, now()]
    );
}
