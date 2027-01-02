<?php

declare(strict_types=1);

namespace Crumbls\Layup\View;

use Crumbls\Layup\Support\EmbedUrl;
use Crumbls\Layup\Support\WidgetContext;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

class VideoWidget extends BaseWidget
{
    public static function getType(): string
    {
        return 'video';
    }

    public static function getLabel(): string
    {
        return __('layup::widgets.labels.video');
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
            TextInput::make('url')
                ->label(__('layup::widgets.video.video_url'))
                ->helperText(__('layup::widgets.video.youtube_vimeo_or_direct_video_url'))
                ->required()
                ->type('url')
                ->rule(EmbedUrl::rule(EmbedUrl::video(...))),
            Select::make('aspect')
                ->label(__('layup::widgets.video.aspect_ratio'))
                ->options(['16/9' => __('layup::widgets.video.16_9_widescreen'),
                    '4/3' => __('layup::widgets.video.4_3_standard'),
                    '1/1' => __('layup::widgets.video.1_1_square'),
                    '21/9' => __('layup::widgets.video.21_9_ultra_wide'), ])
                ->default('16/9'),
            TextInput::make('title')
                ->label(__('layup::widgets.video.title_caption')),
            Toggle::make('autoplay')
                ->label(__('layup::widgets.video.autoplay'))
                ->default(false),
            Toggle::make('loop')
                ->label(__('layup::widgets.video.loop'))
                ->default(false),
            Toggle::make('privacy_enhanced')
                ->label(__('layup::widgets.video.privacy_enhanced_mode_youtube'))
                ->helperText(__('layup::widgets.video.uses_youtube_nocookie_com_domain'))
                ->default(false),
        ];
    }

    public static function getDefaultData(): array
    {
        return [
            'url' => '',
            'aspect' => '16/9',
            'title' => '',
            'autoplay' => false,
            'loop' => false,
            'privacy_enhanced' => false,
        ];
    }

    public static function getPreview(array $data): string
    {
        $url = $data['url'] ?? '';
        if (! $url) {
            return '▶ (no video)';
        }

        if (str_contains((string) $url, 'youtube') || str_contains((string) $url, 'youtu.be')) {
            return '▶ YouTube · ' . $url;
        }
        if (str_contains((string) $url, 'vimeo')) {
            return '▶ Vimeo · ' . $url;
        }

        return '▶ Video · ' . basename((string) $url);
    }

    public static function onSave(array $data, ?WidgetContext $context = null): array
    {
        unset($data['embed_url']);
        $source = static::source($data);
        if ($source !== null) {
            $data['embed_url'] = $source;
        }

        return $data;
    }

    /** Recompute from the form field, including for imported or previously saved videos. */
    public static function source(array $data): ?string
    {
        if (! is_string($data['url'] ?? null)) {
            return null;
        }

        return EmbedUrl::http(static::toEmbedUrl($data['url'], ! empty($data['privacy_enhanced'])));
    }

    protected static function toEmbedUrl(string $url, bool $privacyEnhanced = false): string
    {
        return EmbedUrl::video($url, $privacyEnhanced) ?? '';
    }
}
