@php($img = $p->imageData())
<img
    src="{{ $img['src'] }}"
    @if($img['srcset']) srcset="{{ $img['srcset'] }}" sizes="{{ $sizes ?? '(max-width: 760px) 50vw, 25vw' }}" @endif
    @if($img['width']) width="{{ $img['width'] }}" height="{{ $img['height'] }}" @endif
    alt="{{ $p->name }}"
    decoding="async"
    @if(!empty($eager)) fetchpriority="high" @else loading="lazy" @endif
>
