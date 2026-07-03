<?php

namespace App\Support;

use JsonException;
use RuntimeException;

class JsonFormField
{
    /**
     * @return array<string, mixed>|array<int, mixed>
     */
    public static function array(mixed $value, array $default = []): array
    {
        if ($value === null || $value === '') {
            return $default;
        }

        if (is_array($value)) {
            return $value;
        }

        if (! is_string($value)) {
            return $default;
        }

        $decoded = self::decodeNestedJson($value);

        return is_array($decoded) ? $decoded : $default;
    }

    /**
     * @return array<string, mixed>|array<int, mixed>
     */
    public static function requiredArray(mixed $value, string $field): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        if (is_array($value)) {
            return $value;
        }

        if (! is_string($value)) {
            throw new RuntimeException($field.' must be valid JSON.');
        }

        $decoded = self::decodeNestedJson($value);

        if (! is_array($decoded)) {
            throw new RuntimeException($field.' must be valid JSON.');
        }

        return $decoded;
    }

    /**
     * @return array<int, string>
     */
    public static function recipients(mixed $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        if (is_array($value)) {
            return array_values(array_filter(array_map(
                fn (mixed $recipient): string => trim((string) $recipient),
                $value,
            )));
        }

        if (! is_string($value)) {
            return [];
        }

        $decoded = self::decodeNestedJson($value);

        if (is_array($decoded)) {
            return self::recipients($decoded);
        }

        return array_values(array_filter(array_map(
            fn (string $recipient): string => trim($recipient),
            preg_split('/[\r\n,;]+/', $value) ?: [],
        )));
    }

    public static function prettyJson(mixed $value): string
    {
        $array = self::array($value, []);

        return json_encode($array, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    public static function recipientLines(mixed $value): string
    {
        return implode(PHP_EOL, self::recipients($value));
    }

    public static function encodeArray(mixed $value, string $field): string
    {
        return json_encode(self::requiredArray($value, $field), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    public static function encodeRecipients(mixed $value): string
    {
        return json_encode(self::recipients($value), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private static function decodeNestedJson(string $value): mixed
    {
        $decoded = $value;

        for ($i = 0; $i < 3 && is_string($decoded); $i++) {
            $candidate = trim($decoded);

            if ($candidate === '') {
                return null;
            }

            if (! str_starts_with($candidate, '{') && ! str_starts_with($candidate, '[') && ! str_starts_with($candidate, '"')) {
                return $decoded;
            }

            try {
                $decoded = json_decode($candidate, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                return $decoded;
            }
        }

        return $decoded;
    }
}
