<?php

declare(strict_types=1);

use Crumbls\Layup\View\VideoPlaylistWidget;

function playlistUrlRules(): array
{
    $repeater = VideoPlaylistWidget::getContentFormSchema()[0];
    $field = collect($repeater->getDefaultChildComponents())->first(fn ($field): bool => $field->getName() === 'url');

    return ['url' => $field->getValidationRules()];
}

it('keeps quoted video URLs out of Alpine expressions after HTML decoding', function (): void {
    $url = "https://media.example.test/O'Brien?part=1&size=small";
    $html = VideoPlaylistWidget::make(['videos' => [['url' => $url]]])->render()->toHtml();

    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
    $frame = $document->getElementsByTagName('iframe')->item(0);

    expect($frame->getAttribute(':src'))->toBe('active === 0 ? $el.dataset.embedUrl : null')
        ->and($frame->getAttribute('data-embed-url'))->toBe($url);
});

it('accepts playable URLs in the editor and uses the expected grid source', function (string $url, string $source): void {
    expect(validator(['url' => $url], playlistUrlRules())->passes())->toBeTrue();

    $html = VideoPlaylistWidget::make([
        'layout' => 'grid',
        'videos' => [['url' => $url]],
    ])->render()->toHtml();

    expect($html)->toContain('src="' . e($source) . '"');
})->with([
    'embed' => ['https://www.youtube.com/embed/abc_123-def?start=60', 'https://www.youtube.com/embed/abc_123-def'],
    'privacy-enhanced embed' => ['https://www.youtube-nocookie.com/embed/abc_123-def', 'https://www.youtube-nocookie.com/embed/abc_123-def'],
    'Vimeo' => ['https://player.vimeo.com/video/123?h=abc&loop=1', 'https://player.vimeo.com/video/123?h=abc&loop=1'],
    'quoted URL' => ["http://media.example.test/O'Brien", "http://media.example.test/O'Brien"],
]);

it('rejects invalid playlist URLs in the editor and when rendering saved data', function (mixed $url): void {
    expect(validator(['url' => $url], playlistUrlRules())->fails())->toBeTrue();

    foreach (['list', 'grid'] as $layout) {
        $html = VideoPlaylistWidget::make([
            'layout' => $layout,
            'videos' => [['title' => 'Invalid video', 'url' => $url]],
        ])->render()->toHtml();

        expect($html)->not->toContain('<iframe', '<button', 'Invalid video');
    }
})->with([
    'quoted YouTube ID' => "https://www.youtube.com/watch?v=Chase'sVideo",
    'encoded quote' => 'https://m.youtube.com/watch?v=Chase%27sVideo',
    'trailing newline' => "https://youtube.com/watch?v=abc\n",
    'array parameter' => 'https://youtube.com/watch?v[]=abc',
    'missing ID' => 'https://youtube.com/watch?list=abc',
    'invalid path ID' => "https://www.youtube.com/embed/Chase'sVideo",
    'invalid short link' => 'https://youtu.be/abc.def',
    'JavaScript' => 'javascript:void(0)',
    'data URI' => 'data:text/plain,example',
    'FTP' => 'ftp://media.example.test/video',
    'no scheme' => '//media.example.test/video',
    'non-string' => [['url' => 'https://media.example.test/video']],
]);

it('keeps valid videos in order and numbers only playable entries', function (string $layout): void {
    $html = VideoPlaylistWidget::make([
        'layout' => $layout,
        'videos' => [
            ['title' => 'Skipped', 'url' => 'https://www.youtube.com/watch?v=bad.id'],
            'first' => ['title' => 'First', 'url' => 'https://www.youtube.com/watch?list=one&v=abc-def_123'],
            'second' => ['title' => 'Second', 'url' => 'https://youtu.be/abc_123-def?t=60'],
            'third' => ['title' => 'Third', 'url' => "http://media.example.test/O'Brien?source=youtube&part=2"],
        ],
    ])->render()->toHtml();

    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
    $frames = $document->getElementsByTagName('iframe');
    $attribute = $layout === 'list' ? 'data-embed-url' : 'src';

    expect($html)->not->toContain('Skipped')
        ->and($frames->length)->toBe(3)
        ->and($frames->item(0)->getAttribute($attribute))->toBe('https://www.youtube.com/embed/abc-def_123')
        ->and($frames->item(1)->getAttribute($attribute))->toBe('https://www.youtube.com/embed/abc_123-def')
        ->and($frames->item(2)->getAttribute($attribute))->toBe("http://media.example.test/O'Brien?source=youtube&part=2");

    if ($layout === 'list') {
        expect(substr_count($html, '<button'))->toBe(3)
            ->and($html)->toContain('@click="active = 0"', '@click="active = 1"', '@click="active = 2"');
    }
})->with(['list', 'grid']);
