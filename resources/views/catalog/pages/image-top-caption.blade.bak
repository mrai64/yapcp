@extends('catalog.layouts.base')

@section('content')
<article class="image-top-caption">
    <figure class="image-top-caption__figure">
        <img
            class="image-top-caption__image"
            src="{{ $image }}"
            alt="{{ $alt ?? '' }}"
        >
    </figure>

    <footer class="caption caption--bottom">
        @if(!empty($author))
            <p class="caption__author">{{ $author }}</p>
        @endif
        @if(!empty($caption))
            <p class="caption__text">{{ $caption }}</p>
        @endif
        @if(!empty($metadata))
            <p class="caption__metadata">{{ $metadata }}</p>
        @endif
    </footer>
</article>
@endsection
