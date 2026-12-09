---
title: 'Feature: Assegnazione Giuria da Giuria'
---

> **Branch:** `feat/0071-contest-jury-copy`  
> **Project/issue link:** [#71](https://github.com/mrai64/yapcp/issues/71)  
> **Stato:** In Corso  
> **priorità:** B  
> **id assegnato:** 2025-12-22.05  
> **Titolo e urgenza:** (B) feat: Organization / Contest Design / ContestJury add copy from other Section   
> **Milestone link:** [M5](https://github.com/mrai64/yapcp/milestones/5)
> **Autori:** mrai64, antigravity

- [📝 Logica Tecnica](#-logica-tecnica)
  - [Contesto](#contesto)
  - [1. Action `ApplyJuryFromJuryAction` (`app/Actions/Yapcp/ApplyJuryFromJuryAction.php`)](#1-action-applyjuryfromjuryaction-appactionsyapcpapplyjuryfromjuryactionphp)
  - [2. Componente Livewire Volt `listed.blade.php` (`resources/views/livewire/organization/design/contest-jury/listed.blade.php`)](#2-componente-livewire-volt-listedbladephp-resourcesviewslivewireorganizationdesigncontest-jurylistedbladephp)
  - [3. Test Pest (`tests/Feature/m007/i0071/*` e `ContestJuryAddTest.php`)](#3-test-pest-testsfeaturem007i0071-e-contestjuryaddtestphp)
  - [4. Manuale Utente (`docs/1.0/contest_design/jury/add.md`)](#4-manuale-utente-docs10contest_designjuryaddmd)
- [🗄️ Modifiche al Database](#️-modifiche-al-database)
- [👮‍♂️ Pre Merge check](#️-pre-merge-check)
- [🚀 Note per il Deploy](#-note-per-il-deploy)

---

## 📝 Logica Tecnica

### Contesto

Alcuni concorsi hanno una sola giuria per tutti i temi e sezioni, ma la piattaforma associa una giuria a ciascuna sezione concorso, potendo essere distinte. Al fine di evitare di reinserire N volte gli stessi giurati, è stato introdotto nella lista delle giurie un pulsante per copiare i giurati dalla prima sezione già configurata verso ciascuna delle altre sezioni dello stesso concorso.

---

### 1. Action `ApplyJuryFromJuryAction` (`app/Actions/Yapcp/ApplyJuryFromJuryAction.php`)

Classe di azione dedicata alla copia dei giurati da una sezione sorgente (`$fromSection`) a una sezione destinazione (`$toSection`) tramite il metodo `execute(ContestSection $toSection, ContestSection $fromSection): ContestSection`:

- **Validazioni iniziali:**
  - Verifica che entrambe le sezioni appartengano allo stesso concorso (`$toSection->contest_id !== $fromSection->contest_id`), sollevando `InvalidArgumentException` in caso contrario.
  - Se `$toSection->is($fromSection)`, termina subito restituendo `$toSection`.
  - Recupera i record attivi di `ContestJury` della sezione sorgente (`where('section_id', $fromSection->id)->get()`); se la giuria sorgente è vuota, termina restituendo `$toSection`.
- **Transazione atomica (`DB::transaction`):**
  - Carica tutti i `ContestJury::withTrashed()` già presenti su `$toSection` indicizzati per `user_id`.
  - Per ogni giurato sorgente (`$fromJury`):
    - se esiste già un record attivo nella sezione destinazione (`! $existingJury->trashed()`), lo salta senza sovrascrivere `is_president` né `qualify`;
    - se esiste un record soft-deleted (`$existingJury->trashed()`), lo ripristina con `restore()` e aggiorna `contest_id`, `is_president` e `qualify` dai dati sorgente;
    - altrimenti crea un nuovo record `ContestJury` su `$toSection->id`.
  - Invoca il metodo privato `ensureJurorRole(...)` per garantire che l'utente abbia un `UserRole` con `role = UserRole::JUROR` per quel `contest_id`:
    - se assente, crea il ruolo con `role_opening = $contest->day_3_jury_opening` e `role_closing = $contest->day_4_jury_closing` (`organization_id = null`, `federation_id = null`);
    - se già presente e con `role_closing < $roleClosing`, aggiorna `role_opening` e `role_closing` senza creare duplicati.
  - Restituisce `$toSection->load('contestJuries')`.

---

### 2. Componente Livewire Volt `listed.blade.php` (`resources/views/livewire/organization/design/contest-jury/listed.blade.php`)

- **Rotta:** `organization.design.contest-jury.listed` (`/organization/design/contest-jury/listed/{contest}`)
- **Logica PHP del componente:**
  - Aggiunta la proprietà pubblica `public ?ContestSection $firstSectionWithJury = null;` e il metodo `protected function loadContestData(): void`, richiamato sia in `mount(Contest $contest)` sia dopo la copia.
  - `loadContestData()` esegue l'eager loading `Contest::with(['contestSections.contestJuries.userContact.country'])->find($this->contest->id)` e valorizza `$this->firstSectionWithJury` con la prima `ContestSection` del concorso che possiede almeno un giurato (`$section->contestJuries->isNotEmpty()`).
  - Aggiunta l'azione `applyJuryFromFirstSection(string $toSectionId): void`:
    - ricarica i dati del concorso tramite `loadContestData()`;
    - verifica che `$this->firstSectionWithJury` sia valorizzata e che `$toSection` appartenga a `$this->contestWithData->contestSections` e non coincida con `$this->firstSectionWithJury` (ignorando richieste non valide o verso sezioni di altri concorsi);
    - invoca `app(ApplyJuryFromJuryAction::class)->execute($toSection, $this->firstSectionWithJury)`;
    - ricarica i dati aggiornati e imposta il flash message `session()->flash('success', __('Jury copied from :section.', ['section' => trim($this->firstSectionWithJury->code.' '.$this->firstSectionWithJury->name_en)]))`.
- **Aggiornamenti al template Blade:**
  - Corretto il titolo nell'header da `{{ __('Modify Contest infos') }}` a `{{ __('Contest Jury/Juries') }}`.
  - Aggiunti gli attributi `wire:key="section-{{ $section->id }}"` e `wire:key="juror-{{ $juror->id }}"` nei cicli `@foreach`.
  - Affiancato al link `Add Juror` (in un wrapper `flex flex-wrap items-center gap-4`) un `<x-secondary-button>` visibile quando `$firstSectionWithJury && $section->isNot($firstSectionWithJury)`, associato a `wire:click="applyJuryFromFirstSection('{{ $section->id }}')"` con `wire:loading.attr="disabled"` e testo `Copy jury from :section`.
  - Reso null-safe l'accesso alle relazioni del giurato (`$juror->userContact?->country?->flag_code`, `country`, `last_name`, `first_name`).

---

### 3. Test Pest (`tests/Feature/m007/i0071/*` e `ContestJuryAddTest.php`)

- **`tests/Feature/m007/i0071/ApplyJuryFromJuryActionTest.php`:**
  - copia di tutti i giurati da una sezione a un'altra dello stesso concorso con creazione di `UserRole::JUROR` senza duplicazione dei ruoli già esistenti;
  - salto dei giurati già attivi nella sezione destinazione preservandone `is_president` e `qualify`;
  - comportamento no-op quando la sezione sorgente è vuota o tutti i giurati sono già presenti nella destinazione;
  - ripristino dei record soft-deleted nella sezione destinazione con aggiornamento dei relativi campi;
  - lancio di `InvalidArgumentException` se le due sezioni appartengono a concorsi diversi.
- **`tests/Feature/m007/i0071/ContestJuryListedCopyTest.php`:**
  - `$firstSectionWithJury` impostato a `null` e azione `Copy jury from` nascosta quando nessuna sezione ha giurati;
  - individuazione della prima sezione con giurati, esposizione del pulsante di copia sulle altre sezioni del concorso ed esecuzione della copia tramite `applyJuryFromFirstSection`;
  - verifica che richieste verso `section_id` appartenenti a un altro concorso vengano ignorate.
- **`tests/Feature/m004/i0285/ContestJuryAddTest.php`:**
  - aggiunto docblock di riferimento `@see https://github.com/mrai64/yapcp/issues/285`.

---

### 4. Manuale Utente (`docs/1.0/contest_design/jury/add.md`)

- Aggiornato `docs/1.0/contest_design/jury/add.md` aggiungendo la voce di indice `Add a Jury to Section` (`add.md#add-same-jury-to-sections`) e la sezione `## Add same Jury to sections` con le istruzioni operative e gli screenshot `add_img12.png`, `add_img13.png`, `add_img14.png`, `add_img15.png`, `add_img16.png` in `docs/1.0/contest_design/jury/`.

## 🗄️ Modifiche al Database

Nessuna modifica necessaria al database

## 👮‍♂️ Pre Merge check

> <!-- to avoid index in Larecipe -->
- [ ] **Test:** Tutti i test (nuovi ed esistenti) passano in verde (`php artisan test`)?
- [x] **Docs:** Il file in `/docs/dev/` è aggiornato?
- [x] **Manual:** Il manuale utente riflette le modifiche introdotte?
- [x] **Cleanup:** Ho rimosso eventuali `dd()` o `dump()` dimenticati?
- [x] **Commit:** I messaggi dei commit sono chiari?

## 🚀 Note per il Deploy

Niente di particolare, nessuna migrazione o azione speciale richiesta al deploy.
