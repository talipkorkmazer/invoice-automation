<?php

namespace App\Support;

class TokenRenderer
{
    /**
     * @param  array<string, scalar|null>  $tokens
     */
    public function renderString(string $template, array $tokens): string
    {
        $replacements = [];

        foreach ($tokens as $key => $value) {
            $replacements['{{'.$key.'}}'] = (string) $value;
        }

        return strtr($template, $replacements);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, scalar|null>  $tokens
     * @return array<string, mixed>
     */
    public function renderArray(array $payload, array $tokens): array
    {
        return array_map(function ($value) use ($tokens) {
            if (is_string($value)) {
                return $this->renderString($value, $tokens);
            }

            if (is_array($value)) {
                return $this->renderArray($value, $tokens);
            }

            return $value;
        }, $payload);
    }
}
