<?php

namespace App\Libraries;

/**
 * Télécharge des images dont l'adresse vient d'un autre site.
 * L'adresse n'est pas fiable : HTTPS seulement, jamais vers le réseau interne, sans redirection, taille et durée limitées.
 */
final class RemoteImages
{
    private const MAX_BYTES = 8 * 1024 * 1024;

    private const TIMEOUT = 20;

    /**
     * @param list<string> $urls
     *
     * @return array<string, string> Adresse => contenu ; une image en échec est absente
     */
    public static function download(array $urls): array
    {
        $multi    = curl_multi_init();
        $handles  = [];
        $contents = [];

        foreach (array_unique($urls) as $url) {
            $target = self::target($url);

            if ($target === null) {
                continue;
            }

            $contents[$url] = '';
            $handles[$url]  = curl_init($url);
            curl_setopt_array($handles[$url], [
                CURLOPT_PROTOCOLS      => CURLPROTO_HTTPS,
                // L'adresse IP contrôlée est celle qui est utilisée : le DNS ne peut pas changer entre les deux.
                CURLOPT_RESOLVE        => [$target],
                CURLOPT_PROXY          => '',
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_FAILONERROR    => true,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_TIMEOUT        => self::TIMEOUT,
                // Sans ceci, certains sites répondent en AVIF, que nous n'acceptons pas.
                CURLOPT_HTTPHEADER    => ['Accept: image/jpeg,image/png,image/webp;q=0.9'],
                CURLOPT_USERAGENT     => 'Mozilla/5.0 (compatible; ImageImport/1.0)',
                CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$contents, $url): int {
                    $contents[$url] .= $chunk;

                    // Une valeur différente de la taille reçue interrompt le téléchargement.
                    return strlen($contents[$url]) > self::MAX_BYTES ? 0 : strlen($chunk);
                },
            ]);
            curl_multi_add_handle($multi, $handles[$url]);
        }

        do {
            $status = curl_multi_exec($multi, $running);

            if ($running > 0) {
                curl_multi_select($multi, 1.0);
            }
        } while ($running > 0 && $status === CURLM_OK);

        $failed = [];

        while (($info = curl_multi_info_read($multi)) !== false) {
            if ($info['result'] !== CURLE_OK) {
                $failed[] = array_search($info['handle'], $handles, true);
            }
        }

        curl_multi_close($multi);

        return array_filter(array_diff_key($contents, array_flip($failed)), static fn (string $content): bool => $content !== '');
    }

    /** @return string|null « hôte:443:ip » pour cURL, ou null si l'adresse est refusée */
    private static function target(string $url): ?string
    {
        $parts = parse_url($url);
        $host  = strtolower((string) ($parts['host'] ?? ''));

        if (strtolower((string) ($parts['scheme'] ?? '')) !== 'https' || $host === '' || isset($parts['user']) || ($parts['port'] ?? 443) !== 443) {
            return null;
        }

        $addresses = gethostbynamel($host) ?: [];

        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE) === false) {
                return null;
            }
        }

        return $addresses === [] ? null : "{$host}:443:{$addresses[0]}";
    }
}
