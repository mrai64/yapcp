---
title: 'Feature: Nome Funzione'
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
- [👮‍♂️ Pre Merge check](#️-pre-merge-check)
- [🚀 Note per il Deploy](#-note-per-il-deploy)

---

## 📝 Logica Tecnica

Nella definizione e progetto di un concorso inserito nel circuito i premi sono
abitualmente gli stessi tranne qualche eccezione, ed allo scopo di velocizzare
e facilitare l'inserimento dei premi nei concorsi a circuito viene realizzata
la copia dei premi da uno dei concorsi in cui sono già stati inseriti in un altro
concorso.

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
