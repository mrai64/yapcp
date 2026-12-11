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
- [👮‍♂️ Pre Merge check](#️-pre-merge-check)
- [🚀 Note per il Deploy](#-note-per-il-deploy)

---

## 📝 Logica Tecnica

Talvolta i premi sono numerosi e quasi uguali tra le sezionin dei concorsi, per cui vale la pena fare una copia dei premi da una section all'altra e in seguito andare a modificare i premi che vanno modificati. Obbligatorio che i codici premio abbiano al loro interno, meglio ancora come prefisso, il codice sezione. Es. VRA per un tema obbligato a patrocinio FIAF, premi VRA01 VRA02 VRA03, se copiati in una sezione Open M con codice BN diventeranno i premi BN01, BN02, BN03.

Si procede quindi a creare una Action `ApplyAwardFromSectionToSectionAction` che 
sarà richiamata da un bottone alle section senza premi. L'uso consigliato sarà di assegnare i premi alla prima sezione dell'elenco, di usare nei codici premio il prefisso della sezione e di usare nomi di premi chiari ma condivisibil. Se a seguito della copia di dovessero cambiare tutti i nomi de premi si perderebbe il vantaggio della funzione.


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
