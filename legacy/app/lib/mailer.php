<?php
declare(strict_types=1);

/** Envoie un mail en texte brut, avec une version HTML en plus si $html est fourni. */
function send_mail(string $to, string $subject, string $body, ?string $html = null): bool
{
    $app = (string) config('app_name');
    $mail = config('mail');
    $body = rtrim($body) . "\n\n-- \n$app\n";

    if (($mail['mode'] ?? 'mail') === 'log') {
        if ($html !== null) {
            @file_put_contents(ROOT_DIR . '/storage/last-mail.html', mail_document($html));
        }
        return (bool) @file_put_contents(
            ROOT_DIR . '/storage/mail.log',
            '[' . date('c') . "] À : $to\nObjet : $subject\n\n$body\n" . str_repeat('-', 60) . "\n",
            FILE_APPEND
        );
    }

    $from = $mail['from'];
    $headers = [
        'From: ' . mb_encode_mimeheader($app, 'UTF-8') . " <$from>",
        'MIME-Version: 1.0',
    ];
    if ($html === null) {
        $headers[] = 'Content-Type: text/plain; charset=UTF-8';
        $headers[] = 'Content-Transfer-Encoding: 8bit';
        $message = $body;
    } else {
        $boundary = 'lc-' . bin2hex(random_bytes(12));
        $headers[] = "Content-Type: multipart/alternative; boundary=\"$boundary\"";
        $message = "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($body))
            . "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode(mail_document($html)))
            . "--$boundary--\r\n";
    }
    $ok = @mail($to, mb_encode_mimeheader($subject, 'UTF-8'), $message, implode("\r\n", $headers), "-f$from");
    if (!$ok) {
        @file_put_contents(ROOT_DIR . '/storage/error.log', '[' . date('c') . "] mail() refusé pour $to\n", FILE_APPEND);
    }
    return $ok;
}

/** Enveloppe d'un e-mail HTML ; la balise viewport évite le rendu « réduit » sur certaines messageries mobiles. */
function mail_document(string $html): string
{
    return '<!doctype html><html lang="fr"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1"></head>'
        . '<body style="margin:0;padding:0;background:#fbf7f0">' . $html . '</body></html>';
}
