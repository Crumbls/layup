<?php

declare(strict_types=1);

namespace Crumbls\Layup\Support;

use Closure;
use Illuminate\Support\Str;

final class EmbedUrl
{
    /** Use the same resolver for Filament validation and rendering saved content. */
    public static function rule(?Closure $resolve = null): Closure
    {
        $resolve ??= self::http(...);

        return static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($resolve): void {
            if ($resolve($value) === null) {
                $fail('validation.url')->translate();
            }
        };
    }

    public static function http(mixed $url): ?string
    {
        if (! is_string($url) || trim($url) !== $url || ! Str::isUrl($url, ['http', 'https'])) {
            return null;
        }

        return parse_url($url, PHP_URL_HOST) ? $url : null;
    }

    public static function video(mixed $value, bool $privacyEnhanced = false): ?string
    {
        $url = self::http($value);
        if ($url === null) {
            return null;
        }

        $parts = parse_url($url);
        $host = strtolower(rtrim($parts['host'], '.'));
        $path = trim($parts['path'] ?? '', '/');

        if (in_array($host, ['vimeo.com', 'www.vimeo.com'], true) && preg_match('~\A(?:video/)?(\d+)\z~', $path, $matches)) {
            return 'https://player.vimeo.com/video/' . $matches[1] . (isset($parts['query']) ? '?' . $parts['query'] : '');
        }

        if (in_array($host, ['youtu.be', 'www.youtu.be'], true)) {
            $id = $path;
        } elseif (Str::endsWith('.' . $host, ['.youtube.com', '.youtube-nocookie.com'])) {
            if (preg_match('~\A(?:embed|shorts|live|v)/([^/]+)\z~', $path, $matches)) {
                $id = $matches[1];
            } else {
                parse_str($parts['query'] ?? '', $query);
                $id = $query['v'] ?? null;
            }
        } else {
            return $url;
        }

        if (! is_string($id) || ! preg_match('/\A[a-zA-Z0-9_-]+\z/', $id)) {
            return null;
        }

        $domain = $privacyEnhanced || str_ends_with($host, 'youtube-nocookie.com')
            ? 'www.youtube-nocookie.com'
            : 'www.youtube.com';

        return "https://{$domain}/embed/{$id}";
    }
}
