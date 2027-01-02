@php $src = \Crumbls\Layup\View\VideoWidget::source($data); @endphp
@if($src !== null)
<div @if(!empty($data['id']))id="{{ $data['id'] }}"@endif class="relative w-full {{ \Crumbls\Layup\View\BaseView::visibilityClasses($data['hide_on'] ?? []) }} {{ $data['class'] ?? '' }}" style="aspect-ratio: {{ $data['aspect'] ?? '16/9' }}; {{ \Crumbls\Layup\View\BaseView::buildInlineStyles($data) }}" {!! \Crumbls\Layup\View\BaseView::animationAttributes($data) !!}>
    <iframe src="{{ $src }}"
            class="absolute inset-0 w-full h-full rounded"
            frameborder="0"
            allowfullscreen
            @if(!empty($data['title']))title="{{ $data['title'] }}"@endif
            loading="lazy"></iframe></div>
@endif
