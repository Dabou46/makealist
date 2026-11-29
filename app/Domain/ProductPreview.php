<?php

namespace App\Domain;

/**
 * Remplissage d'une envie depuis le lien d'un shop (Open Graph, JSON-LD), repris tel quel de
 * legacy/app/lib/preview.php : protection SSRF (IP publique vérifiée, connexion à cette IP, 4 redirections au plus,
 * 1,5 Mo au plus). Amazon bloque la lecture automatique, ce que le formulaire explique.
 */
class ProductPreview
{
    /**
     * Récupère titre, image, prix et boutique d'une page produit (Open Graph, JSON-LD).
     * Renvoie [] si rien d'exploitable.
     */
    public function fetch(string $url): array
    {
        $html = null;
        for ($hop = 0; $hop < 4; $hop++) {
            $ip = $this->safeIp($url);
            if ($ip === null) {
                return [];
            }
            [$status, $body, $location] = $this->get($url, $ip);
            if ($status >= 300 && $status < 400 && $location) {
                $url = $this->resolve($url, $location);
                continue;
            }
            if ($status === 200) {
                $html = $body;
            }
            break;
        }
        if (!$html) {
            return [];
        }
        if (!mb_check_encoding($html, 'UTF-8')) {
            $html = mb_convert_encoding($html, 'UTF-8', 'ISO-8859-1');
        }

        $meta = [];
        preg_match_all('/<meta\b[^>]*>/i', $html, $tags);
        foreach ($tags[0] as $tag) {
            preg_match_all('/([a-zA-Z:_-]+)\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/', $tag, $attrs, PREG_SET_ORDER);
            $a = [];
            foreach ($attrs as $m) {
                $a[strtolower($m[1])] = $m[2] !== '' ? $m[2] : ($m[3] ?? '');
            }
            $key = strtolower($a['property'] ?? $a['name'] ?? $a['itemprop'] ?? '');
            if ($key !== '' && isset($a['content']) && !isset($meta[$key])) {
                $meta[$key] = trim(html_entity_decode($a['content'], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            }
        }

        $title = $meta['og:title'] ?? '';
        if ($title === '' && preg_match('~<title[^>]*>(.*?)</title>~is', $html, $m)) {
            $title = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        $price = $meta['product:price:amount'] ?? $meta['og:price:amount'] ?? $meta['price'] ?? '';
        if ($price === '' && preg_match('~"price"\s*:\s*"?(\d+(?:[.,]\d{1,2})?)"?~', $html, $m)) {
            $price = $m[1];
        }

        $image = $meta['og:image'] ?? $meta['og:image:secure_url'] ?? '';
        $host = preg_replace('/^www\./', '', (string) parse_url($url, PHP_URL_HOST));

        return array_filter([
            'title'       => mb_substr(preg_replace('/\s+/', ' ', $title), 0, 200),
            'description' => mb_substr($meta['og:description'] ?? $meta['description'] ?? '', 0, 500),
            'image'       => $image !== '' ? (clean_url($this->resolve($url, $image)) ?? '') : '',
            'price'       => parse_price($price),
            'shop'        => mb_substr($meta['og:site_name'] ?? $host, 0, 120),
        ], fn ($v) => $v !== '' && $v !== null);
    }

    /** IP publique de l'hôte, ou null (bloque localhost et réseaux privés). */
    private function safeIp(string $url): ?string
    {
        $parts = parse_url($url);
        if (!$parts || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || empty($parts['host'])) {
            return null;
        }
        if (isset($parts['port']) && !in_array($parts['port'], [80, 443], true)) {
            return null;
        }
        $ips = gethostbynamel($parts['host']);
        if (!$ips) {
            return null;
        }
        foreach ($ips as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return null;
            }
        }
        return $ips[0];
    }

    private function get(string $url, string $ip): array
    {
        $parts = parse_url($url);
        $port = strtolower($parts['scheme']) === 'https' ? 443 : 80;
        $body = '';
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RESOLVE        => ["{$parts['host']}:$port:$ip"], // on se connecte à l'IP vérifiée
            CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT        => 7,
            CURLOPT_ENCODING       => '',
            CURLOPT_HTTPHEADER     => ['Accept: text/html,application/xhtml+xml', 'Accept-Language: fr-BE,fr;q=0.9,en;q=0.5'],
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36',
            CURLOPT_WRITEFUNCTION  => function ($ch, string $chunk) use (&$body): int {
                $body .= $chunk;
                return strlen($body) > 1500000 ? 0 : strlen($chunk);
            },
        ]);
        if (PHP_OS_FAMILY === 'Windows') {
            curl_setopt($ch, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
        }
        curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $location = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
        curl_close($ch);
        return [$status, $body, $location];
    }

    private function resolve(string $base, string $ref): string
    {
        if (preg_match('~^https?://~i', $ref)) {
            return $ref;
        }
        $b = parse_url($base);
        $origin = $b['scheme'] . '://' . $b['host'];
        if (str_starts_with($ref, '//')) {
            return $b['scheme'] . ':' . $ref;
        }
        if (str_starts_with($ref, '/')) {
            return $origin . $ref;
        }
        $dir = preg_replace('~/[^/]*$~', '/', $b['path'] ?? '/');
        return $origin . $dir . $ref;
    }
}
