@extends('catalog.layouts.base')

@section('content')
@php
    $position = in_array($position ?? 'left', ['left', 'center', 'right'], true)
        ? $position
        : 'left';
    $imageSide = in_array($imageSide ?? 'right', ['left', 'right', 'background'], true)
        ? $imageSide
        : 'right';
@endphp

<section class="cover cover--competition cover--{{ $position }} cover--image-{{ $imageSide }}">
    @if(!empty($image) && $imageSide === 'background')
        <img class="cover__background" src="{{ $image }}" alt="" aria-hidden="true">
        <div class="cover__scrim"></div>
    @endif

    <div class="cover__content">
        @if(!empty($logo))
            <img class="cover__logo" src="{{ $logo }}" alt="{{ $logoAlt ?? 'Logo' }}">
        @endif

        @if(!empty($eyebrow))
            <p class="cover__eyebrow">{{ $eyebrow }}</p>
        @endif

        <h1 class="cover__title">{{ $title }}</h1>

        @if(!empty($subtitle))
            <p class="cover__subtitle">{{ $subtitle }}</p>
        @endif

        @if(!empty($year))
            <p class="cover__year">{{ $year }}</p>
        @endif

        @if(!empty($organizer))
            <p class="cover__organizer">{{ $organizer }}</p>
        @endif
    </div>

    @if(!empty($image) && in_array($imageSide, ['left', 'right'], true))
        <div class="cover__image-wrap">
            <img class="cover__image" src="{{ $image }}" alt="{{ $imageAlt ?? '' }}">
        </div>
    @endif

    @if(!empty($footer))
        <p class="cover__footer">{{ $footer }}</p>
    @endif
</section>
@endsection
