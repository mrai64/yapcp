---
title: 'Feature: Caricamento ContestCatalogPage'
---

> **Branch:** `feat/0427-contest-catalog-page`  
> **Project/issue link:** [#427](https://github.com/mrai64/yapcp/issues/427)  
> **Stato:** In Corso  
> **priorità:** B  
> **id assegnato:** 2026-11-13.02  
> **Titolo e urgenza:** (B) feat: ContestCatalogPage / CreateCatalogBookJob  
> **Milestone link:** [M5](https://github.com/mrai64/yapcp/milestones/5)
> **Autori:** mrai64, antigravity / copilot / gemini / claude

- [📝 Logica Tecnica](#-logica-tecnica)
- [🗄️ Modifiche al Database](#️-modifiche-al-database)
- [👮‍♂️ Pre Merge check](#️-pre-merge-check)
- [🚀 Note per il Deploy](#-note-per-il-deploy)

---

## 📝 Logica Tecnica

Dopo la Revelation day serve passare alla costruzione del catalogo, che può essere 
fatto in autonomia e collegato dai dati del concorso con l'apposito campo 
`url_4_catalogue`. ovvero generato dalla piattaforma. È disponibile un kit base
di pagine minimal suddivise pre tipologia: copertina, cartello di tema - sezione,
immagine con didascalia sotto, a sinistra, a destra, e pagina vuota.


## 🗄️ Modifiche al Database

Nessuna modifica necessaria al database

## 👮‍♂️ Pre Merge check

> <!-- to avoid index in Larecipe -->
- [ ] **Test:** Tutti i test (nuovi ed esistenti) passano in verde (`php artisan test`)?
- [ ] **Docs:** Il file in `/docs/dev/` è aggiornato?
- [ ] **Manual:** Il manuale utente riflette le modifiche introdotte?
- [ ] **Cleanup:** Ho rimosso eventuali `dd()` o `dump()` dimenticati?
- [ ] **Commit:** I messaggi dei commit sono chiari?

## 🚀 Note per il Deploy

Niente di particolare, nessuna migrazione o azione speciale richiesta al deploy.

