<?php

declare(strict_types=1);

namespace Crumbls\Layup\View;

use Closure;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Str;

class VideoPlaylistWidget extends BaseWidget
{
    public static function getType(): string
    {
        return 'video-playlist';
    }

    public static function getLabel(): string
    {
        return __('layup::widgets.labels.video-playlist');
    }

    public static function getIcon(): string
    {
        return 'heroicon-o-play-circle';
    }

    public static function getCategory(): string
    {
        return 'media';
    }

    public static function getContentFormSchema(): array
    {
        return [
            Repeater::make('videos')
                ->label(__('layup::widgets.video-playlist.videos'))
                ->schema([
                    TextInput::make('title')->label(__('layup::widgets.video-playlist.title'))->required(),
                    TextInput::make('url')
                        ->label(__('layup::widgets.video-playlist.youtube_vimeo_url'))
                        ->type('url')
                        ->required()
                        ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                            if (self::embedUrl($value) === null) {
                                $fail('validation.url')->translate();
                            }
                        }),
                    TextInput::make('duration')->label(__('layup::widgets.video-playlist.duration'))->placeholder(__('layup::widgets.video-playlist.3_45'))->nullable(),
                ])
                ->defaultItems(3)
                ->columnSpanFull(),
            Select::make('layout')
                ->label(__('layup::widgets.video-playlist.layout'))
                ->options(['list' => __('layup::widgets.video-playlist.list_with_player'),
                    'grid' => __('layup::widgets.video-playlist.3_column_grid'), ])
                ->default('list'),
        ];
    }

    public static function getDefaultData(): array
    {
        return [
            'videos' => [],
            'layout' => 'list',
        ];
    }

    public static function getPreview(array $data): string
    {
        $count = count($data['videos'] ?? []);

        return "Video Playlist ({$count} videos)";
    }

    /**
     * Recheck stored entries and give the player and its buttons matching numeric indexes.
     *
     * @return list<array>
     */
    public static function playableVideos(mixed $videos): array
    {
        if (! is_array($videos)) {
            return [];
        }

        $playable = [];
        foreach ($videos as $video) {
            if (! is_array($video)) {
                continue;
            }

            $url = self::embedUrl($video['url'] ?? null);
            if ($url !== null) {
                $video['url'] = $url;
                $playable[] = $video;
            }
        }

        return $playable;
    }

    private static function embedUrl(mixed $url): ?string
    {
        if (! is_string($url) || trim($url) !== $url || ! Str::isUrl($url, ['http', 'https'])) {
            return null;
        }

        $parts = parse_url($url);
        if (! isset($parts['host'])) {
            return null;
        }

        $host = strtolower(rtrim($parts['host'], '.'));
        $path = trim($parts['path'] ?? '', '/');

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

        $domain = str_ends_with($host, 'youtube-nocookie.com') ? 'www.youtube-nocookie.com' : 'www.youtube.com';

        return "https://{$domain}/embed/{$id}";
    }
}
