---
title: 'Feature: Organization / Contest Design / Circuit Awards'
---

> **Branch:** `feat/0452-contest-award-circuit`  
> **Project/issue link:** [#452](https://github.com/mrai64/yapcp/issues/452)  
> **Stato:** In Corso  
> **priorità:** A  
> **id assegnato:** 2026-11-30.01  
> **Titolo e urgenza:** (A) feat: Organization / Contest Design / Contest - Circuit Add / 7 ContestAwards CRUD
> **Milestone link:** [M7](https://github.com/mrai64/yapcp/milestones/7)  
> **Autori:** mrai64, antigravity

- [📝 Logica Tecnica](#-logica-tecnica)
  - [Contesto e Scelta Architetturale](#contesto-e-scelta-architetturale)
  - [1. Modello `ContestAward` (`app/Models/ContestAward.php`)](#1-modello-contestaward-appmodelscontestawardphp)
  - [2. Componenti Livewire Volt CRUD Circuit Award (`circuit-award/*`)](#2-componenti-livewire-volt-crud-circuit-award-circuit-award)
- [🗄️ Modifiche al Database](#️-modifiche-al-database)
- [👮‍♂️ Pre Merge check](#️-pre-merge-check)
- [🚀 Note per il Deploy](#-note-per-il-deploy)

---

## 📝 Logica Tecnica

### Contesto e Scelta Architetturale

Anche un Circuito può assegnare premi generali di circuito (es. Miglior Autore / Miglior Autrice o premi speciali non legati a una singola sezione), modellati sulla tabella `contest_awards` tramite record con `section_id = null` e `section_code = null`.

In coerenza con la separazione già adottata per le altre schermate di configurazione del circuito (`circuit/*`, `circuit-patronage/*`, `circuit-section/*`, `circuit-jury/*`), il CRUD dei premi di circuito è implementato tramite componenti Livewire Volt dedicati in `resources/views/livewire/organization/design/circuit-award/`, completando lo stub `listed.blade.php` già presente su `main-2026` e aggiungendo `award-nav.blade.php`, `add.blade.php`, `modify.blade.php`, `remove.blade.php` e `details.blade.php`.

---

### 1. Modello `ContestAward` (`app/Models/ContestAward.php`)

- Aggiornato esclusivamente il commento inline su `'section_id'` in `$fillable` (`null|fk contest_sections.id`) e il tag PHPDoc `@property string $id` (`real pk si contest_id + award_code`). Nessuna modifica funzionale al modello.

---

### 2. Componenti Livewire Volt CRUD Circuit Award (`circuit-award/*`)

- **`resources/views/livewire/organization/design/circuit-award/listed.blade.php`**
  - Rotta: `organization.design.circuit-award.listed` (`/organization/design/circuit-award/listed/{contest}`).
  - Sostituito lo stub precedente (`//`). In `mount(Contest $contest)` verifica l'autorizzazione tramite `$this->authorize('create', [ContestAward::class, $contest])`, imposta `$contest` e `$organization`, ed estrae i premi globali di circuito (`where('contest_id', $this->contest->id)->whereNull('section_id')->orderBy('is_award', 'desc')->orderBy('section_code', 'asc')->get()`), salvati in `$contestAwardsSet` come array.
  - Header con `<x-yapcp.organization.design.circuit-nav :circuit="$contest" active="awards" />`, `<livewire:organization.design.circuit-award.award-nav :contest="$contest" />` e collegamenti alle dashboard utente e organizzazione.
  - Se l'elenco è vuoto mostra l'invito ad aggiungere il primo premio con il link `Add Award` verso `organization.design.circuit-award.add`; in caso contrario mostra il link `Add Another Award`, l'elenco con icona (`🏆` se `is_award == 'true'`, altrimenti `📜`), `award_code`, `award_name`, i link inline `Modify` (`organization.design.circuit-award.modify`) e `Remove` (`organization.design.circuit-award.remove`), e la legenda finale.
  - *Note sullo stato del codice:* nel blocco PHP iniziale il docblock e gli import `use App\Models\{Contest, ContestAward, Organization}` risultano duplicati; l'ordinamento usa `orderBy('section_code', 'asc')` anziché `award_code` (quando `section_code` è `null`); la vista usa la chiave `__('Add first Award to your Circuit')` mentre nei file di traduzione è stata aggiunta `"Add first Award to your Circuit (Best Author?)"`.

- **`resources/views/livewire/organization/design/circuit-award/award-nav.blade.php`**
  - Nuovo componente di navigazione secondaria con `@props(['contest'])` che espone i collegamenti `Award List` (`organization.design.circuit-award.listed`) e `Add Award` (`organization.design.circuit-award.add`).

- **`resources/views/livewire/organization/design/circuit-award/add.blade.php`**
  - Rotta: `organization.design.circuit-award.add` (`/organization/design/circuit-award/add/{contest}`).
  - In `mount(Contest $contest)` autorizza l'accesso e inizializza i campi `contestAwardSectionId`, `contestAwardSectionCode`, `contestAwardAwardCode`, `contestAwardAwardName` e `contestAwardIsAward` (`false`). Include inoltre la computed property `getSectionsSet()` (`#[Computed]`), al momento non utilizzata nel form poiché i premi di circuito sono definiti senza sezione.
  - Regole di validazione (`rules()`):
    - `contestAwardSectionId`: `nullable|exists:contest_sections,id`
    - `contestAwardAwardCode`: `required|uppercase|max:10` con `Rule::unique(ContestAward::TABLENAME, 'award_code')` filtrata per `contest_id`, `section_id` (`whereNull('section_id')` se assente) e `whereNull('deleted_at')`
    - `contestAwardAwardName`: `required|string|max:255`
    - `contestAwardIsAward`: `nullable|boolean`
  - `addContestAward()` forza `contestAwardSectionId` e `contestAwardSectionCode` a `null`, esegue `ContestAward::withTrashed()->updateOrCreate(...)` (ripristinando un eventuale record soft-deleted con `deleted_at => null` e convertendo `award_code` con `strtoupper()`) e reindirizza a `organization.design.circuit-award.listed` con messaggio `__('Award added')`.
  - *Note sullo stato del codice:* in `mount()` viene chiamato `$this->authorize('create', [Organization::class, $contest->organization])` anziché `[ContestAward::class, $contest]`; tra le proprietà pubbliche è dichiarata `$contestAwardSectionName` mentre `mount()` valorizza `$this->contestAwardSectionCode`.

- **`resources/views/livewire/organization/design/circuit-award/modify.blade.php`**
  - Rotta: `organization.design.circuit-award.modify` (`/organization/design/circuit-award/modify/{contest_award}`).
  - In `mount(ContestAward $contest_award)` verifica `$this->authorize('update', [ContestAward::class, $contest_award])` e popola lo stato iniziale dal modello `ContestAward`.
  - `rules()` applica la validazione su `contestAwardAwardCode` (`required|uppercase|max:10`, `Rule::unique` con `->ignore($this->contestAward->id ?? null)`), `contestAwardAwardName` e `contestAwardIsAward`.
  - `modifyContestAward()` aggiorna `award_code`, `award_name`, `is_award` e `deleted_at => null` su `$this->contestAward` e reindirizza a `organization.design.circuit-award.listed` con `__('Award Modified')`.
  - *Note sullo stato del codice:* nell'header `<x-yapcp.organization.design.circuit-nav :contest="$contest" active="general" />` passa l'attributo `:contest` anziché `:circuit` e imposta `active="general"` anziché `active="awards"`.

- **`resources/views/livewire/organization/design/circuit-award/remove.blade.php`**
  - Rotta: `organization.design.circuit-award.remove` (`/organization/design/circuit-award/remove/{contest_award}`).
  - In `mount(ContestAward $contest_award)` carica `$contestAward`, `$contest`, `$organization` e i campi in sola lettura (`contestAwardAwardCode`, `contestAwardAwardName`, `contestAwardIsAward`), senza chiamata a `$this->authorize(...)`.
  - `removeContestAward()` esegue il soft-delete con `$this->contestAward->delete()` e reindirizza a `organization.design.circuit-award.listed` con `__('Award Removed')`.
  - *Note sullo stato del codice:* l'header usa ancora titolo e barre di navigazione del concorso singolo (`__('Modify Contest infos')`, `<x-yapcp.organization.design.contest-nav :contest="$contest" active="general" />`, `<livewire:organization.design.contest-award.award-nav :contest="$contest" />`) anziché `circuit-nav` e `circuit-award.award-nav`.

- **`resources/views/livewire/organization/design/circuit-award/details.blade.php`**
  - Nuovo componente Volt per la visualizzazione raggruppata dei premi di un concorso/circuito (non esposto tramite rotta in `routes/web.php`).
  - Carica `ContestAward::where('contest_id', $this->contest->id)->orderBy('section_id', 'asc')->orderBy('is_award', 'desc')->orderBy('section_code', 'asc')->get()` raggruppandoli per `section_code ?? '..'`.
  - *Note sullo stato del codice:* contiene un import non utilizzato `use App\Models\ContestAwards;` e usa l'etichetta `__('Contest Awards')` per il gruppo `'..'`.

## 🗄️ Modifiche al Database

Nessuna modifica necessaria al database: la tabella `contest_awards` (creata in `database/migrations/2026_02_05_000008_create_contest_awards_table.php`) prevede già `section_id` e `section_code` `nullable` per i premi generali di concorso/circuito.

## 👮‍♂️ Pre Merge check

> <!-- to avoid index in Larecipe -->
- [ ] **Test:** Tutti i test (nuovi ed esistenti) passano in verde (`php artisan test`)?
- [x] **Docs:** Il file in `/docs/dev/` è aggiornato?
- [ ] **Manual:** Il manuale utente riflette le modifiche introdotte?
- [x] **Cleanup:** Ho rimosso eventuali `dd()` o `dump()` dimenticati?
- [x] **Commit:** I messaggi dei commit sono chiari?

## 🚀 Note per il Deploy

Niente di particolare, nessuna migrazione o azione speciale richiesta al deploy.
