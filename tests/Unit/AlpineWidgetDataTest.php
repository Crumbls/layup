<?php

declare(strict_types=1);

use Crumbls\Layup\Forms\Components\ColorPicker;
use Crumbls\Layup\Forms\Components\SpanPicker;
use Crumbls\Layup\View\AccordionWidget;
use Crumbls\Layup\View\BackToTopWidget;
use Crumbls\Layup\View\BarCounterWidget;
use Crumbls\Layup\View\BeforeAfterWidget;
use Crumbls\Layup\View\ContentToggleWidget;
use Crumbls\Layup\View\CountdownWidget;
use Crumbls\Layup\View\GalleryWidget;
use Crumbls\Layup\View\PricingToggleWidget;
use Crumbls\Layup\View\QuoteCarouselWidget;
use Crumbls\Layup\View\ShareButtonsWidget;
use Crumbls\Layup\View\SkillBarWidget;
use Crumbls\Layup\View\SliderWidget;
use Crumbls\Layup\View\TableOfContentsWidget;
use Crumbls\Layup\View\TabsWidget;
use Crumbls\Layup\View\TestimonialCarouselWidget;
use Crumbls\Layup\View\TestimonialSliderWidget;
use Crumbls\Layup\View\TypewriterWidget;
use Illuminate\Support\Js;

function alpineWidgetDocument(string $class, array $data): DOMDocument
{
    $document = new DOMDocument;
    $document->loadHTML($class::make($data)->render()->toHtml(), LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);

    return $document;
}

it('serializes strings and arrays for Alpine after HTML decoding', function (): void {
    $value = "O'Brien & \"friends\" <test>\\path\nline two";
    $literal = Js::from($value)->toHtml();
    $toggle = alpineWidgetDocument(ContentToggleWidget::class, ['show_text' => $value, 'hide_text' => $value]);
    $countdown = alpineWidgetDocument(CountdownWidget::class, ['target_date' => $value]);
    $words = alpineWidgetDocument(TypewriterWidget::class, ['words' => ['first' => ['word' => $value], 'second' => 'next']]);
    $pricing = alpineWidgetDocument(PricingToggleWidget::class, ['accent_color' => $value]);

    expect($toggle->getElementsByTagName('button')->item(0)->getAttribute('x-text'))->toBe("open ? {$literal} : {$literal}")
        ->and($countdown->getElementsByTagName('div')->item(0)->getAttribute('x-data'))->toBe("layupCountdown({$literal})")
        ->and($words->getElementsByTagName('div')->item(0)->getAttribute('x-data'))->toContain(Js::from([$value, 'next'])->toHtml())
        ->and($pricing->getElementsByTagName('button')->item(0)->getAttribute(':style'))->toContain($literal);
});

it('serializes translated text in Alpine click handlers', function (): void {
    $label = "It's copied & ready";
    app('translator')->addLines(['frontend.share_buttons.copied' => $label], app()->getLocale(), 'layup');

    $html = ShareButtonsWidget::make(['networks' => ['copy']])->render()->toHtml();

    expect(html_entity_decode($html))->toContain('$el.textContent = ' . Js::from($label)->toHtml());
});

it('passes editor field paths and colors to Alpine as data', function (): void {
    $path = "data.O'Brien.color";
    $color = '#abc123';
    $props = [
        'getFieldWrapperView' => fn (): string => 'layup-test-layout',
        'getStatePath' => fn (): string => $path,
    ];
    $picker = view('layup::forms.components.color-picker', $props + [
        'field' => ColorPicker::make('color'),
        'getSwatches' => fn (): array => ["O'Brien" => $color],
        'getAllowCustom' => fn (): bool => false,
    ])->render();
    $span = view('layup::forms.components.span-picker', $props + [
        'field' => SpanPicker::make('width'),
        'getColor' => fn (): string => $color,
        'getBreakpointLabel' => fn (): string => 'Mobile',
    ])->render();

    $entangle = '$wire.$entangle(' . Js::from($path)->toHtml() . ')';
    expect(html_entity_decode($picker))->toContain($entangle, 'data-color="#abc123"', 'pickPreset($el.dataset.color)')
        ->and(html_entity_decode($span))->toContain($entangle, 'color: ' . Js::from($color)->toHtml());
});

it('reads the gallery lightbox URL from its existing data attribute', function (): void {
    $url = "https://example.test/O'Brien.jpg?size=1&scale=2";
    $html = GalleryWidget::make(['images' => [$url], 'lightbox' => true])->render()->toHtml();

    expect($html)->toContain('data-lightbox-src="' . e($url) . '"', '@click="show($el.dataset.lightboxSrc)"');
});

it('uses sequential positions for keyed repeater data', function (string $class, string $key, string $action): void {
    $html = $class::make([$key => ["O'Brien" => [], 'other-key' => []]])->render()->toHtml();

    expect($html)->not->toContain('O&#039;Brien', 'other-key')
        ->and($html)->toContain(sprintf($action, 0), sprintf($action, 1));
})->with([
    [AccordionWidget::class, 'items', 'toggle(%d)'],
    [TabsWidget::class, 'tabs', 'select(%d)'],
    [SliderWidget::class, 'slides', 'goTo(%d)'],
    [TestimonialCarouselWidget::class, 'testimonials', 'goTo(%d)'],
    [TestimonialSliderWidget::class, 'testimonials', 'current = %d'],
    [QuoteCarouselWidget::class, 'quotes', 'active = %d'],
]);

it('keeps timing, position and percentage settings numeric in Alpine', function (): void {
    $invalid = "invalid'value";
    $cases = [
        [BackToTopWidget::make(['show_after' => $invalid]), 'window.scrollY > 300'],
        [BeforeAfterWidget::make(['initial_position' => $invalid, 'before_image' => 'one.jpg', 'after_image' => 'two.jpg']), 'pos: 50'],
        [SliderWidget::make(['speed' => $invalid, 'slides' => [[]], 'autoplay' => true]), 'layupSlider(1, true, 5000)'],
        [TestimonialCarouselWidget::make(['speed' => $invalid, 'testimonials' => [[]], 'autoplay' => false]), 'layupSlider(1, false, 5000)'],
        [TypewriterWidget::make(['speed' => $invalid, 'pause' => $invalid]), 'this.deleting ? 50 : 100'],
        [QuoteCarouselWidget::make(['interval' => $invalid]), '% total, 5000)'],
        [BarCounterWidget::make(['bars' => [['percent' => '62.5']], 'animate' => false]), 'layupBarCounter(62.5, false)'],
        [SkillBarWidget::make(['skills' => [['percent' => $invalid]]]), 'width = 0, 100)'],
    ];

    foreach ($cases as [$widget, $expression]) {
        expect($widget->render()->toHtml())->toContain($expression)->not->toContain(e($invalid), $invalid);
    }
});

it('keeps bar colors outside Alpine expressions', function (string $class, string $key): void {
    $document = alpineWidgetDocument($class, [$key => [['color' => '#abc123', 'percent' => '62']]]);
    $bar = (new DOMXPath($document))->query('//*[@*[name()=":style"]]')->item(0);

    expect($bar->getAttribute(':style'))->not->toContain('#abc123')
        ->and($bar->getAttribute('style'))->toContain('#abc123');
})->with([[SkillBarWidget::class, 'skills'], [BarCounterWidget::class, 'bars']]);

it('limits the table of contents to the supported heading levels', function (): void {
    $document = alpineWidgetDocument(TableOfContentsWidget::class, ['heading_levels' => ['h2', "O'Brien", 'h4']]);
    $expression = $document->getElementsByTagName('nav')->item(0)->getAttribute('x-data');

    expect($expression)->toContain('h2,h4')->not->toContain("O'Brien");
});
