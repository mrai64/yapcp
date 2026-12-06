---
title: 'Fix: Modifica Premi li mette in premi di concorso'
---

> **Branch:** `fix/0457-contest-award`  
> **Project/issue link:** [#457](https://github.com/mrai64/yapcp/issues/457)  
> **Stato:** In Corso / Revisione / Chiuso  
> **priorità:** A  
> **id assegnato:** 2026-12-06.01  
> **Titolo e urgenza:** (A) bug: Organization / Contest Design / ContestAward modify miss section code  
> **Milestone link:** [M7](https://github.com/mrai64/yapcp/milestones/7)
> **Autori:** mrai64, antigravity / copilot / gemini / claude

- [📝 Logica Tecnica](#-logica-tecnica)
  - [Origine del Bug](#origine-del-bug)
  - [1. `modify.blade.php` — Aggiornamento in-place del premio](#1-modifybladephp--aggiornamento-in-place-del-premio)
  - [2. `listed.blade.php` — Ordinamento elenco premi](#2-listedbladephp--ordinamento-elenco-premi)
- [🗄️ Modifiche al Database](#️-modifiche-al-database)
- [👮‍♂️ Pre Merge check](#️-pre-merge-check)
- [🚀 Note per il Deploy](#-note-per-il-deploy)

---

## 📝 Logica Tecnica

### Origine del Bug

Nella modifica di un premio di concorso/sezione (`ContestAward`), la variazione del campo `award_code` causava la perdita del valore `section_code` sul record risultante.

Nel branch `feat/0422-contest-catalog-page`, il componente `listed.blade.php` raggruppa i premi per `section_code ?? '..'`, mostrando i record con chiave `'..'` sotto la sezione generale `__('Contest Awards')`. Di conseguenza, un premio associato a una sezione ma rimasto con `section_code = null` finiva visivamente tra i premi generali del concorso anziché sotto la propria sezione.

---

### 1. `modify.blade.php` — Aggiornamento in-place del premio

- **File:** `resources/views/livewire/organization/design/contest-award/modify.blade.php`
- **Rotta:** `organization.design.contest-award.modify` (`/organization/design/contest-award/modify/{contest_award}`)

**Prima (`feat/0422-contest-catalog-page`):**
In `modifyContestAward()`, se `$this->contestAward->award_code <> $validated['contestAwardAwardCode']`, il componente eseguiva il soft-delete del record corrente (`$this->contestAward->delete()`) e poi invocava `ContestAward::withTrashed()->updateOrCreate(...)` cercando per `contest_id`, `section_id` e `award_code`. Poiché nei valori passati a `updateOrCreate()` mancava `'section_code'`, l'eventuale nuovo record creato risultava con `section_id` valorizzato ma `section_code = null` (oltre a rigenerare inutilmente la chiave UUID `id`).

**Dopo (`fix/0457-contest-award`):**
Rimossi il soft-delete condizionale e la `updateOrCreate()`. Il metodo `modifyContestAward()` aggiorna direttamente il record esistente tramite `$this->contestAward->update(...)`:

```php
$this->contestAward->update(
    [
        'award_code' => $validated['contestAwardAwardCode'],
        'award_name' => $validated['contestAwardAwardName'],
        'is_award'   => (bool) $validated['contestAwardIsAward'],
    ]
);
```

In questo modo `id`, `contest_id`, `section_id` e `section_code` vengono preservati invariati (il form modifica solo `award_code`, `award_name` e `is_award`, mentre `rules()` verifica già l'unicità di `award_code` su `contest_id` e `section_id` escludendo i record soft-deleted e ignorando `$this->contestAward->id`).

---

### 2. \[EXTRA] `listed.blade.php` — Ordinamento elenco premi

- **File:** `resources/views/livewire/organization/design/contest-award/listed.blade.php`
- **Rotta:** `organization.design.contest-award.listed` (`/organization/design/contest-award/listed/{contest}`)

**Prima (`feat/0422-contest-catalog-page`):**
In `mount(Contest $contest)` la query su `ContestAward` ordinava per:
`->orderBy('section_id', 'asc')->orderBy('is_award', 'desc')->orderBy('section_code', 'asc')`
ordinando cioè per UUID `section_id` e per `is_award` prima di `section_code`, senza ordinamento per `award_code`.

**Dopo (`fix/0457-contest-award`):**
La query in `mount(Contest $contest)` è stata aggiornata a:

```php
$contestAwardsSet = ContestAward::where('contest_id', $this->contest->id)
    ->orderBy('section_code', 'asc')
    ->orderBy('is_award', 'desc')
    ->orderBy('award_code', 'asc')
    ->get();
```

I premi vengono ora ordinati alfabeticamente per `section_code` (con i premi di concorso a `section_code = null` raggruppati in `'..'`), poi per tipologia di premio (`is_award` decrescente: premi principali `🏆` prima dei secondi/menzioni `📜`) e infine per `award_code` crescente.

## 🗄️ Modifiche al Database

Nessuna modifica necessaria al database (la colonna `section_code` su `contest_awards` esiste già ed è preservata dall'update in-place).

## 👮‍♂️ Pre Merge check

> <!-- to avoid index in Larecipe -->
- [ ] **Test:** Tutti i test (nuovi ed esistenti) passano in verde (`php artisan test`)?
- [x] **Docs:** Il file in `/docs/dev/` è aggiornato?
- [ ] **Manual:** Il manuale utente riflette le modifiche introdotte?
- [ ] **Cleanup:** Ho rimosso eventuali `dd()` o `dump()` dimenticati?
- [x] **Commit:** I messaggi dei commit sono chiari?

## 🚀 Note per il Deploy

Niente di particolare, nessuna migrazione o azione speciale richiesta al deploy.
