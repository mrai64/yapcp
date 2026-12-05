(() => {
    'use strict';

    const root = document.querySelector('[data-catalog-viewer]');
    if (!root) return;

    const frame = root.querySelector('[data-catalog-frame]');
    const previousButton = root.querySelector('[data-catalog-previous]');
    const nextButton = root.querySelector('[data-catalog-next]');
    const counter = root.querySelector('[data-catalog-counter]');
    const fullscreenButton = root.querySelector('[data-catalog-fullscreen]');

    let pages = [];
    let currentIndex = 0;
    let touchStartX = null;

    try {
        pages = JSON.parse(root.dataset.pages || '[]');
    } catch (error) {
        console.error('Elenco pagine del catalogo non valido.', error);
    }

    if (!Array.isArray(pages) || pages.length === 0) {
        if (counter) counter.textContent = 'Nessuna pagina';
        if (previousButton) previousButton.disabled = true;
        if (nextButton) nextButton.disabled = true;
        return;
    }

    const normalizeIndex = (index) => (index + pages.length) % pages.length;

    function updateCounter() {
        if (counter) {
            counter.textContent = `${currentIndex + 1} / ${pages.length}`;
        }
    }

    function preload(index) {
        const link = document.createElement('link');
        link.rel = 'prefetch';
        link.href = pages[normalizeIndex(index)];
        link.as = 'document';
        document.head.appendChild(link);
    }

    function showPage(index) {
        currentIndex = normalizeIndex(index);
        frame.src = pages[currentIndex];
        updateCounter();
        preload(currentIndex + 1);
    }

    function nextPage() {
        showPage(currentIndex + 1);
    }

    function previousPage() {
        showPage(currentIndex - 1);
    }

    nextButton?.addEventListener('click', nextPage);
    previousButton?.addEventListener('click', previousPage);

    document.addEventListener('keydown', (event) => {
        if (event.altKey || event.ctrlKey || event.metaKey) return;

        if (event.key === 'ArrowRight' || event.key === 'PageDown') {
            event.preventDefault();
            nextPage();
        } else if (event.key === 'ArrowLeft' || event.key === 'PageUp') {
            event.preventDefault();
            previousPage();
        } else if (event.key === 'Home') {
            event.preventDefault();
            showPage(0);
        } else if (event.key === 'End') {
            event.preventDefault();
            showPage(pages.length - 1);
        }
    });

    root.addEventListener('touchstart', (event) => {
        touchStartX = event.changedTouches[0]?.screenX ?? null;
    }, { passive: true });

    root.addEventListener('touchend', (event) => {
        if (touchStartX === null) return;
        const delta = (event.changedTouches[0]?.screenX ?? touchStartX) - touchStartX;
        if (Math.abs(delta) > 45) {
            delta < 0 ? nextPage() : previousPage();
        }
        touchStartX = null;
    }, { passive: true });

    fullscreenButton?.addEventListener('click', async () => {
        try {
            if (!document.fullscreenElement) {
                await root.requestFullscreen();
            } else {
                await document.exitFullscreen();
            }
        } catch (error) {
            console.warn('Modalità schermo intero non disponibile.', error);
        }
    });

    showPage(0);
})();
