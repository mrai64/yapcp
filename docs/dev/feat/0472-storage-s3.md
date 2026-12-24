---
title: 'Feature: Nome Funzione'
---

> **Branch:** `feat/0472-nome-funzione`  
> **Project/issue link:** [#472](https://github.com/mrai64/yapcp/issues/472)  
> **Stato:** In Corso / Revisione / Chiuso  
> **priorità:** B  
> **id assegnato:** 2026-12-24.01  
> **Titolo e urgenza:** (B) feat: Storage prod config  
> **Milestone link:** [M5](https://github.com/mrai64/yapcp/milestones/5)
> **Autori:** mrai64, antigravity / copilot / gemini / claude

- [📝 Logica Tecnica](#-logica-tecnica)
- [🗄️ Modifiche al Database](#️-modifiche-al-database)
- [👮‍♂️ Pre Merge check](#️-pre-merge-check)
- [🚀 Note per il Deploy](#-note-per-il-deploy)

---

## 📝 Logica Tecnica

In prospettiva di un uso reale, vanno separate la parte di esecuzione
della piattaforma, destinata a un VPS, dalla parte di memorizzazione
delle immagini, di deposito e di concorso, destinata a un
gestore di storage. Questo comporta una revisione parziale del codice
già prodotto e delle impostazioni di env e di configurazione.

## 🗄️ Modifiche al Database

Nessuna modifica necessaria al database

oppure

> <!-- to avoid index in Larecipe -->
- [x] Creata migration `create_xxx_table`
- [ ] Lorem ipsum

## 👮‍♂️ Pre Merge check

> <!-- to avoid index in Larecipe -->
- [ ] **Test:** Tutti i test (nuovi ed esistenti) passano in verde (`php artisan test`)?
- [ ] **Docs:** Il file in `/docs/dev/` è aggiornato?
- [ ] **Manual:** Il manuale utente riflette le modifiche introdotte?
- [ ] **Cleanup:** Ho rimosso eventuali `dd()` o `dump()` dimenticati?
- [ ] **Commit:** I messaggi dei commit sono chiari?

## 🚀 Note per il Deploy

Niente di particolare, nessuna migrazione o azione speciale richiesta al deploy.

oppure

> <!-- to avoid index in Larecipe -->
- Eseguire `php artisan migrate`
- Lorem ipsum
