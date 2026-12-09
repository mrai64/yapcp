<!DOCTYPE html>
<html lang="{{ $locale ?? 'it' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Catalogo fotografico' }}</title>
    <link rel="stylesheet" href="{{ $viewerCss ?? '/catalog/assets/viewer.css' }}">
</head>
<body class="viewer-body">
    <main
        class="viewer"
        data-catalog-viewer
        data-pages="{{ json_encode(array_values($pages), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
    >
        <iframe
            class="viewer__frame"
            data-catalog-frame
            title="Pagine del catalogo fotografico"
            src="about:blank"
        ></iframe>

        <nav class="viewer__controls" aria-label="Navigazione catalogo">
            <button type="button" class="viewer__button" data-catalog-previous aria-label="Pagina precedente">‹</button>
            <span class="viewer__counter" data-catalog-counter aria-live="polite">—</span>
            <button type="button" class="viewer__button" data-catalog-next aria-label="Pagina successiva">›</button>
            <button type="button" class="viewer__button viewer__fullscreen" data-catalog-fullscreen aria-label="Schermo intero">⛶</button>
        </nav>
    </main>

    <script src="{{ $viewerJs ?? '/catalog/assets/catalog-viewer.js' }}" defer></script>
</body>
</html>
