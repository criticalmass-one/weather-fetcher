<?php declare(strict_types=1);

namespace App\Api;

final class ServiceToken
{
    public const string HEADER = 'X-Criticalmass-Token';

    /**
     * Optionen fuer jede Anfrage an criticalmass.in. Ein leeres Token schickt keine Kopfzeile;
     * criticalmass.in lehnt die Anfrage dann mit 401 ab.
     *
     * Weiterleitungen werden nicht verfolgt: HttpClient reicht eigene Kopfzeilen auch an einen fremden Host
     * weiter. Eine Weiterleitung endet so als Fehler.
     *
     * @return array{max_redirects: int, headers: array<string, string>}
     */
    public static function requestOptions(#[\SensitiveParameter] string $token): array
    {
        return [
            'max_redirects' => 0,
            'headers' => '' === $token ? [] : [self::HEADER => $token],
        ];
    }
}
