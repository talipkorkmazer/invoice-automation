<?php

namespace App\Support;

class ParasutErrorParser
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function parse(array $payload): string
    {
        if (isset($payload['errors']) && is_array($payload['errors'])) {
            $messages = array_map(function (array $error): string {
                return collect([
                    $error['code'] ?? null,
                    $error['title'] ?? null,
                    $error['detail'] ?? null,
                    data_get($error, 'source.pointer'),
                    $error['message'] ?? null,
                ])->filter()->implode(' ');
            }, $payload['errors']);

            return collect($messages)->filter()->implode('; ') ?: 'Paraşüt isteği başarısız oldu';
        }

        foreach (['error_description', 'message'] as $key) {
            if (filled($payload[$key] ?? null)) {
                return (string) $payload[$key];
            }
        }

        return 'Paraşüt isteği başarısız oldu';
    }
}
