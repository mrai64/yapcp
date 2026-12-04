# Feature: Template per ContestCatalogPage

> **Branch:** `feat/0426-contest-Catalog-page-templates`  
> **Stato:** In Corso  
> **priorità:** B  
> **id assegnato:** 2026-11-13.01  
> **Titolo e urgenza:** (B) feat: ContestCatalogPage / template per catalogo  
> **Project/issue link:** [#426](https://github.com/mrai64/yapcp/issues/426)  
> **Milestone link:** [M5](https://github.com/mrai64/yapcp/milestones/5)

- [📝 Logica Tecnica](#-logica-tecnica)
  - [Architettura e Scelte Progettuali](#architettura-e-scelte-progettuali)
  - [1. Servizio di Rendering e Manifest (`CatalogPageRenderer`)](#1-servizio-di-rendering-e-manifest-catalogpagerenderer)
  - [2. Layout Base e Template Blade delle Pagine](#2-layout-base-e-template-blade-delle-pagine)
  - [3. Visualizzatore Statico (`viewer.blade.php`, CSS e JS)](#3-visualizzatore-statico-viewerbladephp-css-e-js)
  - [4. Foglio di Stile del Catalogo (`catalog.css`)](#4-foglio-di-stile-del-catalogo-catalogcss)
  - [5. Documentazione di Pacchetto e Versioning](#5-documentazione-di-pacchetto-e-versioning)
- [🗄️ Modifiche al Database](#️-modifiche-al-database)
- [👮‍♂️ Pre Merge check](#️-pre-merge-check)
- [🚀 Note per il Deploy](#-note-per-il-deploy)

---

## 📝 Logica Tecnica

### Architettura e Scelte Progettuali

In questo branch sono stati introdotti i template Blade, gli asset CSS/JS, il visualizzatore statico e il servizio di rendering per generare le pagine HTML statiche del catalogo fotografico di concorso (a supporto della futura integrazione con i record/layout di `ContestCatalogPage`).

Scelte principali implementate rispetto a `main-2026`:

- **Generazione di documenti HTML completi e autonomi:** ogni pagina del catalogo viene renderizzata tramite Blade come documento HTML completo (rapporto fisso 16:9 con letterboxing scuro `#111`), salvata sul disk `public` e consultabile dentro un `<iframe>` del visualizzatore senza richiedere rotte applicative dedicate.
- **CSS puro al posto di Tailwind CSS 4:** l'applicazione utilizza Tailwind CSS v3; per evitare conflitti e dipendenze di build incompatibili (documentati in `README_catalogue.md`), `resources/css/catalog.css` è scritto in CSS puro e incorpora il font display `Yanone Kaffeesatz` in Base64 (`@font-face`) così da garantire portabilità anche in esportazioni statiche/PDF offline.
- **Isolamento degli stili nel visualizzatore:** `catalog.viewer` incapsula ogni pagina dentro un `<iframe>`, mantenendo separati gli stili dell'interfaccia di navigazione (`viewer.css`) da quelli editoriali della pagina (`catalog.css`).

---

### 1. Servizio di Rendering e Manifest (`CatalogPageRenderer`)

File: `app/Services/CatalogPageRenderer.php`

Espone due metodi pubblici:

- **`render(string $template, array $data, string $path): string`**
  - Verifica che `$template` appartenga al namespace `catalog.pages.` (in caso contrario solleva `InvalidArgumentException`).
  - Renderizza la view Blade con `$data` e salva il risultato su `Storage::disk('public')->put($path, $html)`.
  - Restituisce `$path`.
- **`writeManifest(array $pagePaths, string $directory): string`**
  - Converte la lista ordinata di percorsi relativi sul disk `public` in URL pubblici tramite `Storage::disk('public')->url($path)`.
  - Scrive il file JSON `<directory>/pages.json` formattato (`JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR`) e ne restituisce il percorso.

---

### 2. Layout Base e Template Blade delle Pagine

#### Layout Base

File: `resources/views/catalog/layouts/base.blade.php`

- Struttura HTML5 completa con `color-scheme: light`, `$locale` (default `'it'`), `$title` (default `'Catalogo fotografico'`) e foglio di stile configurabile via `$catalogCss` (default `'/catalog/assets/catalog.css'`).
- Avvolge `@yield('content')` in `<body class="catalog-body"><main class="catalog-page">...</main></body>`.

#### Sei Template di Pagina (`resources/views/catalog/pages/`)

1. **`blank.blade.php`** (`catalog.pages.blank`)
   - Pagina bianca (`<div class="blank-page" aria-label="Pagina vuota"></div>`); accetta i parametri opzionali del layout (`title`, `locale`, `catalogCss`).
2. **`competition-cover.blade.php`** (`catalog.pages.competition-cover`)
   - Copertina del concorso.
   - Dati: `title` (obbligatorio), opzionali `subtitle`, `eyebrow`, `year`, `organizer`, `footer`, `logo`, `logoAlt`, `image`, `imageAlt`.
   - Opzioni layout: `position` (`left`, `center`, `right`, default `left`) e `imageSide` (`left`, `right`, `background`, default `right`). Se `imageSide === 'background'`, l'immagine viene posizionata a tutto schermo con overlay scuro (`.cover__scrim`).
3. **`section-cover.blade.php`** (`catalog.pages.section-cover`)
   - Copertina di sezione/tema.
   - Dati analoghi a `competition-cover` (esclusi `year` e `organizer`), con l'aggiunta di `sectionLabel` (default `'Sezione'`).
4. **`image-centered.blade.php`** (`catalog.pages.image-centered`)
   - Immagine singola centrata dentro un contenitore con limite massimo `80%` in larghezza e `80%` in altezza.
   - Dati: `image` (obbligatorio), `alt` (opzionale).
5. **`image-top-caption.blade.php`** (`catalog.pages.image-top-caption`)
   - Immagine in alto (max `80%` larghezza, `70vh` altezza) con area didascalia dedicata nella fascia inferiore (`18%` dell'altezza pagina).
   - Dati: `image` (obbligatorio), `alt`, `author`, `caption`, `metadata`.
6. **`image-left-caption.blade.php`** (`catalog.pages.image-left-caption`)
   - Griglia a due colonne paritarie (`1fr 1fr`): immagine a sinistra (max `80%` altezza colonna) e didascalia a destra.
   - Dati: `image` (obbligatorio), `alt`, `author`, `caption`, `metadata`.

---

### 3. Visualizzatore Statico (`viewer.blade.php`, CSS e JS)

- **View:** `resources/views/catalog/viewer.blade.php` (`catalog.viewer`)
  - Riceve `$pages` (array ordinato di URL delle pagine HTML, passato in JSON su `data-pages`), `$title`, `$locale`, `$viewerCss` (default `'/catalog/assets/viewer.css'`) e `$viewerJs` (default `'/catalog/assets/catalog-viewer.js'`).
  - Renderizza l'`<iframe>` (`data-catalog-frame`) e i controlli di navigazione flottanti: pagina precedente, contatore `X / N`, pagina successiva e schermo intero.
- **Foglio di stile:** `resources/css/viewer.css`
  - Viewport full-bleed (`100vw` × `100dvh`) su sfondo `#111` e barra controlli inferiore semi-trasparente con `backdrop-filter: blur(8px)`.
- **Script:** `resources/js/catalog-viewer.js`
  - Navigazione circolare tra le pagine (con ritorno alla prima dopo l'ultima e viceversa).
  - Supporto tastiera (`ArrowRight`, `PageDown`, `ArrowLeft`, `PageUp`, `Home`, `End`).
  - Supporto swipe orizzontale su dispositivi touch (soglia `> 45px`).
  - Precaricamento della pagina successiva tramite `<link rel="prefetch" as="document">`.
  - Gestione modalità schermo intero (`requestFullscreen` / `exitFullscreen`).

---

### 4. Foglio di Stile del Catalogo (`catalog.css`)

File: `resources/css/catalog.css`

- Definisce il contenitore `.catalog-page` con aspect ratio fisso **16:9** (`width: min(100vw, 177.7778dvh); height: min(100dvh, 56.25vw);`) centrato su sfondo scuro `#111`.
- Gestisce varianti delle copertine (`.cover--center`, `.cover--right`, `.cover--image-left`, `.cover--image-background`), posizionamento e contenimento delle didascalie (`.caption--bottom`, `.caption--side`, `overflow-wrap: anywhere`) e adattamenti `@media (max-aspect-ratio: 4/3)`.
- Incorpora i pesi del font `Yanone Kaffeesatz` in formato Base64 tramite `@font-face` (classe utility `.fyk` e variabile `--font-display`).

---

### 5. Documentazione di Pacchetto e Versioning

- `README_catalogue.md` e `README_catalogue_img01.png`: guida operativa iniziale del pacchetto catalogo (istruzioni per pubblicazione asset in `public/catalog/assets/`, esempi di utilizzo di `CatalogPageRenderer` e `catalog.viewer`, nota sull'incompatibilità con Tailwind CSS 4 e passaggio a CSS puro).
- `storage/app/private/version.json`: aggiornamento versione applicativa (`2026.11.22` → `2026.12.1`).

---

## 🗄️ Modifiche al Database

Nessuna modifica necessaria al database.

## 👮‍♂️ Pre Merge check

> <!-- to avoid index in Larecipe -->
- [ ] **Test:** Tutti i test (nuovi ed esistenti) passano in verde (`php artisan test`)?
- [x] **Docs:** Il file in `/docs/dev/` è aggiornato?
- [ ] **Manual:** Il manuale utente riflette le modifiche introdotte?
- [ ] **Cleanup:** Ho rimosso eventuali `dd()` o `dump()` dimenticati?
- [ ] **Commit:** I messaggi dei commit sono chiari?

## 🚀 Note per il Deploy

> <!-- to avoid index in Larecipe -->
- Nessuna migrazione database richiesta.
- Pubblicare/copiare gli asset statici in `public/catalog/assets/` (`catalog.css`, `viewer.css`, `catalog-viewer.js`), poiché le view puntano a `/catalog/assets/...` e la directory pubblica non è ancora inclusa nel repository.
- Verificare che il collegamento simbolico dello storage pubblico (`php artisan storage:link`) sia presente per servire le pagine HTML e il manifest `pages.json` generati su disk `public`.
