@php $vis = \Crumbls\Layup\View\BaseView::visibilityClasses($data['hide_on'] ?? []); @endphp
@php $src = \Crumbls\Layup\Support\EmbedUrl::http($data['src'] ?? null); @endphp
@if($src !== null)
<div @if(!empty($data['id']))id="{{ $data['id'] }}"@endif
     class="{{ $vis }} {{ $data['class'] ?? '' }}"
     style="max-width: {{ $data['width'] ?? '300px' }}; width: 100%; {{ \Crumbls\Layup\View\BaseView::buildInlineStyles($data) }}"
     {!! \Crumbls\Layup\View\BaseView::animationAttributes($data) !!}
>
    <dotlottie-player src="{{ $src }}"
                      style="width: 100%"
                      @if(!empty($data['autoplay'])) autoplay @endif
                      @if(!empty($data['loop'])) loop @endif
                      background="transparent"
    ></dotlottie-player>
    <script src="https://unpkg.com/@dotlottie/player-component@2/dist/dotlottie-player.mjs" type="module"></script></div>
@endif
