---
title: 'Feature: Organization / Contest Design / Giuria del Circuito'
---

> **Branch:** `feat/0450-contest-jury-circuit`  
> **Project/issue link:** [#450](https://github.com/mrai64/yapcp/issues/450)  
> **Stato:** In Corso  
> **priorità:** A  
> **id assegnato:** 2026-11-28.01  
> **Titolo e urgenza:** (A) feat: Organization / Contest Design / Contest - Circuit Add / 6 ContestJury CRUD  
> **Milestone link:** [M7](https://github.com/mrai64/yapcp/milestones/7)  
> **Autori:** mrai64, antigravity

- [📝 Logica Tecnica](#-logica-tecnica)
  - [Contesto e Scelta Architetturale](#contesto-e-scelta-architetturale)
  - [1. Modello `ContestJury` (`app/Models/ContestJury.php`)](#1-modello-contestjury-appmodelscontestjuryphp)
  - [2. Componenti Livewire Volt CRUD Circuit Jury (`circuit-jury/*`)](#2-componenti-livewire-volt-crud-circuit-jury-circuit-jury)
- [🗄️ Modifiche al Database](#️-modifiche-al-database)
- [👮‍♂️ Pre Merge check](#️-pre-merge-check)
- [🚀 Note per il Deploy](#-note-per-il-deploy)

---

## 📝 Logica Tecnica

### Contesto e Scelta Architetturale

Il Circuito fa da linea guida per i concorsi che lo costituiscono riguardo ad alcuni aspetti, come calendario, temi e sezioni.
Non è lo stesso per le definizioni delle giurie, in cui ogni concorso ha le proprie; tuttavia anche il circuito — quando assegna uno o più premi di Circuito (Miglior Autrice / Miglior Autore) o premi dello sponsor — necessita di una propria giuria generale non legata a una singola sezione (`section_id` valorizzato a `null` nella tabella `contest_juries`).

In coerenza con la separazione adottata per le altre schermate di configurazione circuito (`circuit/*`, `circuit-patronage/*`, `circuit-section/*`), il CRUD della giuria di circuito è implementato tramite componenti Livewire Volt dedicati in `resources/views/livewire/organization/design/circuit-jury/`, completando lo stub `listed.blade.php` già presente su `main-2026` e aggiungendo `add1.blade.php`, `add2.blade.php`, `add3.blade.php`, `modify.blade.php`, `remove.blade.php` e `jury-nav.blade.php`.

---

### 1. Modello `ContestJury` (`app/Models/ContestJury.php`)

- Aggiornato il PHPDoc di classe per documentare che `section_id` è `string|null` (`null` per la giuria generale di circuito) e dichiarati i metodi statici di scope per l'IDE.
- Aggiunti due query scope Eloquent:
  - `scopeGeneral(Builder $query): Builder` — filtra i record con `section_id` `NULL` (`$query->whereNull('section_id')`);
  - `scopeForSection(Builder $query): Builder` — filtra i record associati a una sezione (`$query->whereNotNull('section_id')`).
- *Nota sullo stato del codice:* è presente un import non utilizzato (`Symfony\Component\Serializer\Context\Normalizer\BackedEnumNormalizerContextBuilder`).

---

### 2. Componenti Livewire Volt CRUD Circuit Jury (`circuit-jury/*`)

- **`resources/views/livewire/organization/design/circuit-jury/listed.blade.php`**
  - Rotta: `organization.design.circuit-jury.listed` (`/organization/design/circuit-jury/listed/{contest}`).
  - Sostituito lo stub precedente (`//`) caricando in `mount(Contest $contest)` il `Contest` (con `loadMissing('organization')`) e l'organizzazione associata.
  - Nel metodo `with()` estrae i giurati generali tramite `$this->contest->contestJuries()->general()->with('userContact.country')->orderByDesc('is_president')->get()`.
  - Header con `<x-yapcp.organization.design.circuit-nav :circuit="$contest" active="juries" />`, `<livewire:organization.design.circuit-jury.jury-nav :contest="$contest" />` e collegamenti alle dashboard utente e organizzazione.
  - Mostra i giurati in una griglia responsive (`grid-cols-1 md:grid-cols-2 lg:grid-cols-3`) con ruolo (`Jury President` / `Juror`), nazionalità (bandiera e nome paese), nominativo, qualifica (`qualify`) e azioni `Modify` (`organization.design.circuit-jury.modify`) e `Remove` (`organization.design.circuit-jury.remove`), oltre al link `Add General Juror` verso `organization.design.circuit-jury.add1`.

- **`resources/views/livewire/organization/design/circuit-jury/jury-nav.blade.php`**
  - Sotto-componente con `@props(['contest'])` che espone il collegamento `Listed` verso `organization.design.circuit-jury.listed`.

- **`resources/views/livewire/organization/design/circuit-jury/add1.blade.php`**
  - Rotta: `organization.design.circuit-jury.add1` (`/organization/design/circuit-jury/add1/{contest}/{contest_section?}`).
  - Step 1 di 3: in `mount(Contest $contest, ?ContestSection $contest_section = null)` imposta `$isGeneral` (in assenza di `$contest_section`) e pulisce dalla sessione `contest_juror_id` e `contest_juror_email`.
  - `checkEmail()` valida `contestJurorEmail` (`required|email|max:255`), memorizza l'email in sessione e verifica l'esistenza di un record in `UserContact`:
    - se trovato, salva `contest_juror_id` in sessione e reindirizza direttamente a `organization.design.circuit-jury.add3` (saltando `add2`);
    - se assente, reindirizza a `organization.design.circuit-jury.add2`.
  - *Note sullo stato del codice:* l'header usa `<x-yapcp.organization.design.contest-nav :contest="$contest" active="juries" />` anziché `circuit-nav` e il titolo `Add Contest Juror / 1st of 3`.

- **`resources/views/livewire/organization/design/circuit-jury/add2.blade.php`**
  - Rotta: `organization.design.circuit-jury.add2` (`/organization/design/circuit-jury/add2/{contest}/{contest_section?}`).
  - Step 2 di 3 (raggiunto solo se l'email non è registrata): in `mount()` legge `contest_juror_email` dalla sessione e imposta `contestJurorCountryId = 'ITA'` come default.
  - Valida `contestJurorEmail` (`required|email|unique:users,email`), `contestJurorFirstName`, `contestJurorLastName` e `contestJurorCountryId` (`required|exists:countries,id`).
  - `addUserContact()` registra il nuovo giurato tramite `app(RegisterContestJuror::class)->execute([...])`, salva `contest_juror_id` in sessione e reindirizza a `organization.design.circuit-jury.add3`.

- **`resources/views/livewire/organization/design/circuit-jury/add3.blade.php`**
  - Rotta: `organization.design.circuit-jury.add3` (`/organization/design/circuit-jury/add3/{contest}/{contest_section?}`).
  - Step 3 di 3: in `mount()` carica `UserContact` tramite `session()->get('contest_juror_id')` e determina `$isGeneral`.
  - Valida `contestJurorIsPresident` (`nullable|boolean`) e `contestJurorQualify` (`required|string|min:2|max:255`).
  - `addContestJury()` esegue una `DB::transaction` atomica che:
    1. crea `ContestJury` omettendo `section_id` (`null`) quando `$isGeneral` è `true` (oppure valorizzandolo con `$this->contestSection->id`);
    2. crea `UserRole` con `role => 'juror'`, `contest_id`, `role_opening => $this->contest->day_3_jury_opening`, `role_closing => $this->contest->day_4_jury_closing`.
  - Pulisce `contest_juror_id` e `contest_juror_email` dalla sessione e reindirizza a `organization.design.circuit-jury.listed` con messaggio `__('Juror added.')`.
  - *Note sullo stato del codice:* l'header utilizza `contest-nav` e `livewire:organization.design.contest-jury.jury-nav` anziché `circuit-nav` e `circuit-jury.jury-nav`; `$contestJurorIsPresident` è tipizzato `string` ma inizializzato a `false`.

- **`resources/views/livewire/organization/design/circuit-jury/modify.blade.php`**
  - Rotta: `organization.design.circuit-jury.modify` (`/organization/design/circuit-jury/modify/{contest_jury}`).
  - In `mount(ContestJury $contest_jury)` verifica l'autorizzazione tramite `$this->authorize('update', [ContestJury::class, $contest_jury])` e inizializza `$contestJury`, `$contestSection`, `$contest`, `$organization`, `$userContact`, `$contestJurorIsPresident` e `$contestJurorQualify`.
  - Espone due azioni:
    - `resignContestJury()`: dentro `DB::transaction` individua il `UserRole` (`role = 'juror'`), aggiorna `role_closing` a `now()->format('Y-m-d\TH:i')` ed esegue soft-delete su `UserRole` e `ContestJury`;
    - `modifyContestJury()`: valida e aggiorna `is_president` e `qualify` su `$this->contestJury`.
  - *Note sullo stato del codice:* la proprietà `public ContestSection $contestSection` non è nullable (`?ContestSection`) e il titolo della vista accede a `$contestSection->code` e `$contestSection->name_en`, causando un errore quando `section_id` è `null` (giuria generale di circuito); inoltre header (`contest-nav`, `contest-jury.jury-nav`) e redirect finali (`organization.design.contest-jury.listed`) puntano ancora ai componenti `contest-jury`.

- **`resources/views/livewire/organization/design/circuit-jury/remove.blade.php`**
  - Rotta: `organization.design.circuit-jury.remove` (`/organization/design/circuit-jury/remove/{contest_jury}`).
  - In `mount(ContestJury $contest_jury)` carica `$contestJury`, `?ContestSection $section`, `$contest` e `$organization` (senza chiamata `$this->authorize(...)`).
  - `removeContestJury()` esegue una `DB::transaction` che aggiorna il `UserRole` (`role = 'juror'`, `firstOrFail()`) impostando `role_closing` (e `role_opening` se successivo) a `now()->subSecond()`, elimina via soft-delete `$this->contestJury` e reindirizza a `organization.design.circuit-jury.listed` con `__('Juror removed, as confirmed.')`.
  - *Note sullo stato del codice:* l'header utilizza `contest-nav` e `livewire:organization.design.contest-jury.jury-nav` anziché `circuit-nav` e `circuit-jury.jury-nav`.

---

## 🗄️ Modifiche al Database

Aggiunta la migrazione `database/migrations/2026_11_28_133547_mod_col_in_contest_juries_table.php` sulla tabella `contest_juries`:

- **`up()`:** modifica la colonna `section_id` (`char(36)`, charset `ascii`, collation `ascii_general_ci`) rendendola `nullable()` con commento `'fk: contest_sections.id, null for general contest-circuit'` per consentire l'associazione di giurati generali di circuito non legati a una sezione specifica (la ridefinizione del vincolo di foreign key con `nullOnDelete()` è lasciata commentata).
- **`down()`:** rimuove la foreign key su `section_id` (`dropForeign(['section_id'])`) e ripristina `nullable(false)` con commento `'fk: contest_sections.id'`.

## 👮‍♂️ Pre Merge check

> <!-- to avoid index in Larecipe -->
- [ ] **Test:** Tutti i test (nuovi ed esistenti) passano in verde (`php artisan test`)?
- [x] **Docs:** Il file in `/docs/dev/` è aggiornato?
- [x] **Manual:** Il manuale utente riflette le modifiche introdotte?
- [x] **Cleanup:** Ho rimosso eventuali `dd()` o `dump()` dimenticati?
- [x] **Commit:** I messaggi dei commit sono chiari?

## 🚀 Note per il Deploy

Eseguire la migrazione del database (`php artisan migrate`) per rendere `nullable` la colonna `contest_juries.section_id`.
