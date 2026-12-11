<?php

namespace App\Services;

class VideoUrlValidator
{
    public function isValid(string $url): bool
    {
        $trimmed = trim($url);

        if ($trimmed === '' || strlen($trimmed) > 2048) {
            return false;
        }

        if (filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
        $host = (string) parse_url($trimmed, PHP_URL_HOST);

        return in_array($scheme, ['http', 'https'], true) && $host !== '';
    }
}
