<div @if(!empty($data['id']))id="{{ $data['id'] }}"@endif class="rounded overflow-hidden {{ \Crumbls\Layup\View\BaseView::visibilityClasses($data['hide_on'] ?? []) }} {{ $data['class'] ?? '' }}" style="height: {{ $data['height'] ?? '300px' }}; {{ \Crumbls\Layup\View\BaseView::buildInlineStyles($data) }}" {!! \Crumbls\Layup\View\BaseView::animationAttributes($data) !!}>
    @if(!empty($data['embed']))
        {{ \Crumbls\Layup\Support\EmbedMarkup::forDisplay($data['embed'] ?? '') }}
    @elseif(!empty($data['address']) && is_string($data['address']))
        <iframe
            src="https://maps.google.com/maps?q={{ urlencode($data['address']) }}&amp;z={{ (int) ($data['zoom'] ?? 13) }}&amp;output=embed"
            class="w-full h-full border-0"
            allowfullscreen
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
        ></iframe>
    @endif
</div>
