<?php

namespace App\Support;

final class CacheKey
{
    /**
     * Construit une clé de cache stable à partir de paramètres.
     *
     * Les paramètres sont triés RÉCURSIVEMENT : ?sort=price&q=jazz et ?q=jazz&sort=price,
     * ou filter[city] et filter[category] dans un ordre différent, donnent la même clé.
     *
     * @param  array<string, mixed>  $params
     */
    public static function for(string $prefix, array $params = []): string
    {
        return $prefix.':'.md5((string) json_encode(self::sortRecursive($params)));
    }

    /**
     * @param  array<mixed>  $params
     * @return array<mixed>
     */
    private static function sortRecursive(array $params): array
    {
        ksort($params);

        foreach ($params as $key => $value) {
            if (is_array($value)) {
                $params[$key] = self::sortRecursive($value);
            }
        }

        return $params;
    }
}
