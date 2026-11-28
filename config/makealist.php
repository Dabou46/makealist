<?php

return [
    // Envoie les e-mails en attente juste après chaque réponse (mutualisé OVH, sans processus permanent).
    'queue_after_response' => env('MAKEALIST_QUEUE_AFTER_RESPONSE', true),
];
