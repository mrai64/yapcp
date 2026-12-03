# Catalogo fotografico — Laravel Blade + Tailwind CSS 4

---

## WARN NON USARE WARN

Rilevato in web app uso di tailwindcss v3, diverso dal 4. **NON VANNO MESCOLATI**.
La scelta fatta in seguito è per un css puro con incorporazione in base64 del font Yanone

![Pacchetto originario](./README_catalogue_img01.png)

---

Pacchetto iniziale con sei template Blade, CSS Tailwind compilato e visualizzatore HTML statico in iframe.

## 1. Copia dei file

Copia le directory `resources/` e `app/` nel progetto Laravel, mantenendo i percorsi.

I file statici destinati alla pubblicazione devono essere copiati/compilati in:

```text
public/catalog/assets/
```

## 2. ~~Installazione e compilazione Tailwind CSS 4~~ (no)

Nel progetto Laravel:

```bash
npm install tailwindcss @tailwindcss/cli
```

Compila il CSS dei template:

```bash
npx @tailwindcss/cli \
  -i ./resources/css/catalog.css \
  -o ./public/catalog/assets/catalog.css \
  --minify
```

Compila il CSS del visualizzatore:

```bash
cp resources/css/viewer.css public/catalog/assets/viewer.css
```

Copia il JavaScript:

```bash
mkdir -p public/catalog/assets
cp resources/js/catalog-viewer.js public/catalog/assets/catalog-viewer.js
```

I documenti HTML generati puntano a `/catalog/assets/catalog.css`. Il visualizzatore usa `/catalog/assets/viewer.css` e `/catalog/assets/catalog-viewer.js`.

Ricompila il CSS quando cambi le classi Tailwind o il markup Blade.

## 3. Generare una pagina statica

Il servizio `App\Services\CatalogPageRenderer` renderizza una view Blade e salva il risultato sul disk `public`.

Esempio in un controller, job o action Livewire:

```php
use App\Services\CatalogPageRenderer;

public function generate(CatalogPageRenderer $renderer)
{
    $renderer->render(
        'catalog.pages.image-centered',
        [
            'title' => 'Fotografia',
            'image' => '/storage/catalog/concorso-001/images/foto-001.jpg',
            'alt' => 'Fotografia premiata',
        ],
        'catalog/concorso-001/page-0004.html'
    );
}
```

Il file sarà raggiungibile, dopo aver eseguito `php artisan storage:link`, a:

```text
/storage/catalog/concorso-001/page-0004.html
```

Per evitare che l'URL delle immagini dipenda dalla posizione del file HTML, usare URL assoluti dal dominio, per esempio `/storage/catalog/...`.

## 4. Dati dei template

### Pagina vuota

View: `catalog.pages.blank`

Dati opzionali: `title`, `locale`, `catalogCss`.

### Copertina concorso

View: `catalog.pages.competition-cover`

Dati:

- `title` (obbligatorio)
- `subtitle`, `eyebrow`, `year`, `organizer`, `footer`
- `logo`, `logoAlt`
- `image`, `imageAlt`
- `position`: `left`, `center`, `right`
- `imageSide`: `left`, `right`, `background`

`position` controlla l'allineamento del contenuto. `imageSide` sceglie la posizione dell'immagine. Per `background` l'immagine viene usata come sfondo con una sovrapposizione scura.

### Copertina tema / sezione

View: `catalog.pages.section-cover`

Dati analoghi alla copertina concorso, con `sectionLabel` aggiuntivo.

### Immagine centrata

View: `catalog.pages.image-centered`

Dati: `image` (obbligatorio), `alt` (opzionale).

Immagine contenuta entro l'80% della larghezza e l'80% dell'altezza disponibili.

### Immagine in alto con didascalia sotto

View: `catalog.pages.image-top-caption`

Dati: `image` (obbligatorio), `alt`, `author`, `caption`, `metadata`.

L'area della didascalia è riservata nella fascia inferiore (18% dell'altezza pagina). L'immagine è limitata all'80% della larghezza e al 70% dell'altezza del viewport.

### Immagine a sinistra con didascalia a destra

View: `catalog.pages.image-left-caption`

Dati: `image` (obbligatorio), `alt`, `author`, `caption`, `metadata`.

L'immagine non supera il 50% della larghezza della pagina e l'80% dell'altezza.

## 5. Manifest e visualizzatore

Il visualizzatore Blade `catalog.viewer` riceve `$pages`, un array ordinato di URL delle pagine HTML:

```php
return view('catalog.viewer', [
    'title' => 'Catalogo concorso',
    'pages' => [
        '/storage/catalog/concorso-001/page-0001.html',
        '/storage/catalog/concorso-001/page-0002.html',
        '/storage/catalog/concorso-001/page-0003.html',
    ],
]);
```

Il JavaScript:

- passa alla pagina successiva o precedente;
- torna alla prima dopo l'ultima e viceversa;
- supporta frecce, PageUp/PageDown, Home ed End;
- supporta swipe orizzontale su touch;
- precarica la pagina successiva;
- offre il pulsante schermo intero.

Per una pubblicazione totalmente statica, genera anche una pagina HTML del visualizzatore passando la lista `$pages` al template e salva il risultato come `index.html`. Non serve una rotta Laravel per consultarlo.

## 6. Note operative

- Ogni pagina generata è un documento HTML completo, non un frammento.
- Il CSS è condiviso: non duplicarlo dentro ogni HTML.
- Il catalogo richiede che CSS, JavaScript e immagini siano raggiungibili agli URL indicati.
- L'iframe isola gli stili dei documenti. Mantieni il visualizzatore e le pagine sullo stesso dominio per evitare limitazioni cross-origin in eventuali estensioni future.
- Il documento mantiene sempre il rapporto 16:9. Su schermi con rapporto diverso viene centrato e sono visibili bande scure (letterboxing), senza deformare o ritagliare il contenuto.
- Le didascalie hanno aree riservate, ma testi eccezionalmente lunghi possono comunque richiedere una regola editoriale (limite caratteri o riduzione font).

