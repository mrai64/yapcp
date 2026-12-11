---
title: 'Feature: Copia premi tra concorsi dello stesso circuito'
---

> **Branch:** `feat/0459-contest-award-copy`  
> **Project/issue link:** [#459](https://github.com/mrai64/yapcp/issues/459)  
> **Stato:** In Corso  
> **priorità:** B  
> **id assegnato:** 2026-12-06.03  
> **Titolo e urgenza:** (B) feat: Organization / Contest Design / ContestAward copy from another ContestInCircuit  
> **Milestone link:** [M5](https://github.com/mrai64/yapcp/milestones/5)
> **Autori:** mrai64, antigravity / copilot / gemini / claude

- [📝 Logica Tecnica](#-logica-tecnica)
- [🗄️ Modifiche al Database](#️-modifiche-al-database)
- [📚 Manuale e modifiche correlate](#-manuale-e-modifiche-correlate)
- [👮‍♂️ Pre Merge check](#️-pre-merge-check)
- [🚀 Note per il Deploy](#-note-per-il-deploy)

---

## 📝 Logica Tecnica

Rispetto a `main-2026`, il branch aggiunge la copia dei premi tra concorsi appartenenti allo stesso circuito. È distinta dalla copia tra sezioni dello stesso concorso: qui si seleziona un altro concorso del circuito e si copiano i suoi premi nel concorso corrente.

### Interfaccia

La pagina `resources/views/livewire/organization/design/contest-award/listed.blade.php` cerca un concorso sorgente diverso da quello corrente, nello stesso circuito, che abbia almeno un premio attivo. Se il concorso corrente non appartiene a un circuito, o non esiste un altro concorso del circuito con premi, il pulsante non viene mostrato.

La sorgente è il primo concorso trovato ordinando per `id`. Il pulsante **Copy Awards from :contest** avvia `applyAwardFromFirstContest()`, che ricarica la sorgente, invoca `App\\Actions\\Yapcp\\ApplyAwardFromContestToContestAction`, quindi aggiorna i dati visualizzati e mostra un messaggio di conferma.

### Comportamento dell'azione

`ApplyAwardFromContestToContestAction::execute($toContest, $fromContest)`:

- richiede che entrambi i concorsi abbiano lo stesso `circuit_id` non nullo; altrimenti lancia `InvalidArgumentException`. Se sorgente e destinazione sono lo stesso concorso, o la sorgente non ha premi attivi, non modifica nulla;
- copia i premi attivi della sorgente in una transazione. Mantiene `award_code` senza trasformazioni e copia `award_name`, `is_award` e `section_code`;
- per i premi associati a una sezione (`section_id` non nullo), cerca nel concorso di destinazione la sezione con lo stesso `code` e assegna il suo ID. I premi a livello di concorso, senza sezione, restano senza `section_id`;
- se manca nel concorso di destinazione una sezione corrispondente a una sezione sorgente, lancia `InvalidArgumentException`. Poiché la copia è transazionale, gli inserimenti o ripristini precedenti vengono annullati;
- individua i premi già presenti nel concorso di destinazione tramite `award_code`, includendo quelli eliminati logicamente. Un premio attivo con lo stesso codice viene saltato; un premio eliminato viene ripristinato e aggiornato con i dati di destinazione; se non esiste viene creato;
- non copia assegnazioni di vincitori, opere, utenti o citazioni: crea e aggiorna soltanto i campi descritti sopra.

La selezione dei duplicati si basa sul codice premio, che viene mantenuto identico: se un codice esiste già attivo nella destinazione, il relativo premio sorgente non ne sostituisce i dati.

## 🗄️ Modifiche al Database

Nessuna modifica allo schema e nessuna migrazione: l'azione usa i modelli `Contest`, `ContestSection` e `ContestAward` esistenti, inclusa la gestione dei record eliminati logicamente.

## 📚 Manuale e modifiche correlate

Rispetto a `main-2026`, il manuale `docs/1.0/contest_design/award/add.md` documenta la copia dei premi da un concorso a un altro nello stesso circuito e include gli esempi illustrati da `add_img05.png` a `add_img11.png`. La pagina dei premi è stata aggiornata per mostrare il comando di copia quando è disponibile un concorso sorgente.

Il branch aggiorna inoltre `storage/app/private/version.json` dalla versione `2026.12.17` alla `2026.12.19`.

## 👮‍♂️ Pre Merge check

> <!-- to avoid index in Larecipe -->
- [ ] **Test:** Tutti i test (nuovi ed esistenti) passano in verde (`php artisan test`)?
- [ ] **Docs:** Il file in `/docs/dev/` è aggiornato?
- [ ] **Manual:** Il manuale utente riflette le modifiche introdotte?
- [ ] **Cleanup:** Ho rimosso eventuali `dd()` o `dump()` dimenticati?
- [ ] **Commit:** I messaggi dei commit sono chiari?

## 🚀 Note per il Deploy

Nessuna migrazione o azione speciale richiesta al deploy. È incluso l'aggiornamento della versione applicativa in `storage/app/private/version.json`.