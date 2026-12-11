---
title: 'Feature: Copia premi da sezione a sezione'
---

> **Branch:** `feat/0460-contest-award-copy`  
> **Project/issue link:** [#460](https://github.com/mrai64/yapcp/issues/460)  
> **Stato:** In Corso  
> **priorità:** B  
> **id assegnato:** 2026-12-09.01  
> **Titolo e urgenza:** (B) feat: Organization / Contest Design / ContestAward copy from another Section  
> **Milestone link:** [M5](https://github.com/mrai64/yapcp/milestones/5)
> **Autori:** mrai64, antigravity / copilot / gemini / claude

- [📝 Logica Tecnica](#-logica-tecnica)
- [🗄️ Modifiche al Database](#️-modifiche-al-database)
- [📚 Manuale e modifiche correlate](#-manuale-e-modifiche-correlate)
- [👮‍♂️ Pre Merge check](#️-pre-merge-check)
- [🚀 Note per il Deploy](#-note-per-il-deploy)

---

## 📝 Logica Tecnica

Rispetto a `main-2026`, il branch introduce la copia dei premi tra sezioni dello stesso concorso, con un'azione dedicata e i relativi comandi nella pagina di gestione dei premi. Non è prevista la copia tra concorsi diversi.

### Interfaccia

La pagina `resources/views/livewire/organization/design/contest-award/listed.blade.php` mostra i premi del concorso raggruppati per sezione e rende visibili anche le sezioni senza premi. La sezione sorgente è la prima, nell'ordine restituito dalla relazione `contestSections`, che contiene almeno un premio attivo. Su ciascuna delle altre sezioni compare il pulsante **Copy Awards from ...**; il pulsante è disponibile anche se la sezione di destinazione ha già premi.

Al click, `applyAwardFromFirstSection()` ricarica i dati, verifica sorgente e destinazione e invoca `App\\Actions\\Yapcp\\ApplyAwardFromSectionToSectionAction`. A operazione conclusa ricarica l'elenco e mostra un messaggio di conferma. Se non esiste una sorgente o la destinazione non è valida, non esegue la copia.

### Comportamento dell'azione

`ApplyAwardFromSectionToSectionAction::execute($toSection, $fromSection)`:

- rifiuta sezioni appartenenti a concorsi diversi con `InvalidArgumentException`; la stessa sezione come sorgente e destinazione e una sorgente senza premi sono casi senza modifiche;
- opera in una transazione e copia ogni premio della sorgente nella destinazione;
- genera il codice sostituendo, senza distinzione tra maiuscole e minuscole, ogni occorrenza del codice sorgente nel `award_code` con il codice della destinazione (`str_ireplace`). Per esempio, `VRA01` diventa `BN01` se `VRA` è il codice sorgente e `BN` quello di destinazione;
- copia `award_name` e `is_award`. Non trasferisce dal premio sorgente vincitore, opera, utente vincitore o citazione;
- cerca i possibili duplicati nella destinazione usando il codice originale del premio sorgente. Se trova un record attivo lo salta; se trova un record eliminato logicamente lo ripristina e aggiorna concorso, sezione, codice trasformato, nome e tipo. In assenza di una corrispondenza crea un nuovo record.

La ricerca dei duplicati usa quindi il codice sorgente prima della sostituzione, non il codice risultante: tenere conto di questa regola quando i codici di destinazione possono già esistere. In caso di ripristino vengono aggiornati solo i campi elencati; eventuali altri valori già presenti nel record ripristinato non sono azzerati dall'azione.

L'uso consigliato è inserire i premi in una sezione sorgente, includere il codice di sezione nei codici premio (preferibilmente come prefisso) e usare nomi chiari e riutilizzabili. La copia non è vantaggiosa se in seguito occorre modificare la maggior parte dei nomi.

## 🗄️ Modifiche al Database

Nessuna modifica allo schema e nessuna migrazione: l'azione usa i modelli e il soft delete già presenti per `ContestAward`.

## 📚 Manuale e modifiche correlate

Rispetto a `main-2026`, il manuale `docs/1.0/contest_design/award/add.md` aggiunge una sezione in inglese sulla copia di gruppi di premi e due immagini di esempio (`add_img03.png` e `add_img04.png`). È inoltre stato rimosso un `@endif` non corrispondente dal template `resources/views/livewire/organization/design/contest/modify-name.blade.php` ed è stata aggiornata la versione in `storage/app/private/version.json` da `2026.12.12` a `2026.12.14`.

## 👮‍♂️ Pre Merge check

> <!-- to avoid index in Larecipe -->
- [ ] **Test:** Tutti i test (nuovi ed esistenti) passano in verde (`php artisan test`)?
- [ ] **Docs:** Il file in `/docs/dev/` è aggiornato?
- [ ] **Manual:** Il manuale utente riflette le modifiche introdotte?
- [ ] **Cleanup:** Ho rimosso eventuali `dd()` o `dump()` dimenticati?
- [ ] **Commit:** I messaggi dei commit sono chiari?

## 🚀 Note per il Deploy

Nessuna migrazione o azione speciale richiesta al deploy. È incluso l'aggiornamento della versione applicativa in `storage/app/private/version.json`.