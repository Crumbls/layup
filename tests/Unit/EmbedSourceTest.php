<?php

declare(strict_types=1);

use Crumbls\Layup\View\AudioWidget;
use Crumbls\Layup\View\EmbedWidget;
use Crumbls\Layup\View\LottieWidget;
use Crumbls\Layup\View\MapWidget;
use Crumbls\Layup\View\Section;
use Crumbls\Layup\View\VideoWidget;

function embedFieldRules(string $widget, string $name): array
{
    $field = collect($widget::getContentFormSchema())->first(fn ($field): bool => $field->getName() === $name);

    return [$name => $field->getValidationRules()];
}

function renderEmbedSection(array $settings): string
{
    return view('layup::components.section', ['section' => ['settings' => $settings, 'rows' => []]])->render();
}

it('enforces absolute web URLs in forms and when rendering stored media', function (string $widget, string $name, string $element): void {
    $rules = embedFieldRules($widget, $name);
    $render = static fn (mixed $value): string => $widget === Section::class
        ? renderEmbedSection([$name => $value])
        : $widget::make([$name => $value])->render()->toHtml();

    foreach (['http://example.test/file', "https://media.example.test/O'Brien?one=1&two=2"] as $url) {
        expect(validator([$name => $url], $rules)->passes())->toBeTrue()
            ->and($render($url))->toContain($element, 'src="' . e($url) . '"');
    }

    foreach (['ftp://example.test/file', 'data:text/plain,example', '//example.test/file', '/file', 'https://', "https://example.test/file\n", ['temporary']] as $value) {
        expect(validator([$name => $value], $rules)->fails())->toBeTrue()
            ->and($render($value))->not->toContain($element);
    }
})->with([
    'video' => [VideoWidget::class, 'url', '<iframe'],
    'audio' => [AudioWidget::class, 'url', '<audio'],
    'animation' => [LottieWidget::class, 'src', '<dotlottie-player'],
    'background video' => [Section::class, 'background_video', '<video'],
]);

it('derives the standalone video source from the original URL on save and render', function (string $url, string $expected): void {
    $data = ['url' => $url, 'privacy_enhanced' => true, 'embed_url' => 'ftp://example.test/stale'];
    expect(VideoWidget::onSave($data)['embed_url'])->toBe($expected)
        ->and(VideoWidget::make($data)->render()->toHtml())->toContain('src="' . e($expected) . '"')->not->toContain('stale');
})->with([
    ['https://www.youtube.com/watch?list=one&v=abc_123-def', 'https://www.youtube-nocookie.com/embed/abc_123-def'],
    ['https://youtu.be/abc_123-def', 'https://www.youtube-nocookie.com/embed/abc_123-def'],
    ['https://vimeo.com/1234', 'https://player.vimeo.com/video/1234'],
    ['https://player.vimeo.com/video/1234?h=abc&loop=1', 'https://player.vimeo.com/video/1234?h=abc&loop=1'],
    ['https://example.test/youtube.com/embed/abc_123-def', 'https://example.test/youtube.com/embed/abc_123-def'],
]);

it('drops the cached video source when the original URL becomes invalid', function (): void {
    $data = ['url' => "https://youtube.com/watch?v=abc_123-def's", 'embed_url' => 'https://example.test/stale'];
    expect(validator($data, embedFieldRules(VideoWidget::class, 'url'))->fails())->toBeTrue()
        ->and(VideoWidget::onSave($data))->not->toHaveKey('embed_url')
        ->and(VideoWidget::make($data)->render()->toHtml())->not->toContain('<iframe');
});

it('keeps local media available when remote sources are unusable', function (): void {
    $audio = AudioWidget::make(['file' => 'layup/audio/example.mp3', 'url' => 'ftp://example.test/audio'])->render()->toHtml();
    $section = renderEmbedSection(['background_image' => 'layup/cover.jpg', 'background_video' => '/movie.mp4']);
    $pending = AudioWidget::make(['file' => ['temporary'], 'cover' => ['temporary']])->render()->toHtml();

    expect($audio)->toContain('src="' . asset('storage/layup/audio/example.mp3') . '"')->not->toContain('ftp://')
        ->and($section)->toContain('layup/cover.jpg')->not->toContain('<video')
        ->and($pending)->not->toContain('<audio', '<img');
});

it('checks pasted embed sources and respects disabled raw HTML', function (string $widget, string $field): void {
    $rules = embedFieldRules($widget, $field);
    $valid = '<iframe src="https://example.test/player?one=1&amp;two=2" allowfullscreen></iframe>';
    $render = static fn (mixed $value): string => $widget::make([$field => $value])->render()->toHtml();

    config(['layup.allow_raw_html' => true]);
    expect(validator([$field => $valid], $rules)->passes())->toBeTrue()
        ->and($render($valid))->toContain($valid);

    foreach ([
        'ftp://example.test/player',
        '<iframe src="//example.test/player"></iframe>',
        '<iframe srcdoc="text"></iframe>',
        '<iframe src="ftp&#58;//example.test/player"></iframe>',
        $valid . '<IFRAME SRC=ftp://example.test/other></IFRAME>',
        '<object data="/local"></object>',
        '<video src="https://example.test/video.mp4" poster="/local.jpg"></video>',
        '<embed src="data:text/plain,example">',
        '<script src="//example.test/embed.js"></script>',
    ] as $invalid) {
        expect(validator([$field => $invalid], $rules)->fails())->toBeTrue()
            ->and($render($invalid))->not->toContain($invalid, '<iframe');
    }

    config(['layup.allow_raw_html' => false]);
    expect($render($valid))->toContain(e($valid))->not->toContain('<iframe');
})->with([[EmbedWidget::class, 'html'], [MapWidget::class, 'embed']]);

it('preserves trusted provider markup and address-based maps', function (): void {
    $snippet = '<blockquote>Example</blockquote><script async src="https://example.test/embed.js"></script>';
    expect(EmbedWidget::make(['html' => $snippet])->render()->toHtml())->toContain($snippet)
        ->and(MapWidget::make(['address' => 'Main & First'])->render()->toHtml())
        ->toContain('https://maps.google.com/maps?q=Main+%26+First', 'output=embed');
});
