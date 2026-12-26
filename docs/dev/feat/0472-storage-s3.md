---
title: 'Feature: Storage S3'
---

> **Branch:** `feat/0472-storage-s3`  
> **Branch base:** `main-2026`  
> **Project/issue link:** [#472](https://github.com/mrai64/yapcp/issues/472)  
> **Stato:** Revisione  
> **Priorità:** B  
> **ID assegnato:** 2026-12-24.01  
> **Titolo e urgenza:** (B) feat: Storage prod config  
> **Milestone link:** [M5](https://github.com/mrai64/yapcp/milestones/5)  
> **Autori:** mrai64, antigravity / copilot / gemini / claude

- [📝 Logica Tecnica](#-logica-tecnica)
- [🗄️ Modifiche al Database](#️-modifiche-al-database)
- [👮‍♂️ Pre Merge check](#️-pre-merge-check)
- [🚀 Note per il Deploy](#-note-per-il-deploy)

---

## 📝 Logica Tecnica

Il branch separa l'esecuzione dell'applicazione dalla memorizzazione dei contenuti pubblici. I file privati continuano a usare il disk `local`; foto, immagini, YAML pubblici, pagine HTML generate e documenti scaricabili passano dal disk `public`, la cui implementazione cambia in base a `FILESYSTEM_DISK`.

### Comportamento per ambiente

| Ambiente | `FILESYSTEM_DISK` | Disk `public` | Istruzioni |
|---|---|---|---|
| Sviluppo locale | `local` | Locale, radice `storage/app/public` | Servire `public/storage` tramite il link simbolico Laravel; usare `APP_URL` locale. |
| Produzione su VPS con filesystem locale | `local` | Locale, radice `storage/app/public` | Il storage rimane sul VPS; occorre preservare `storage/app/public` nei backup/deploy o usare storage persistente. |
| Produzione con S3 | `s3` | S3, configurato con le variabili `AWS_*` | Nessun `public/storage` locale è fonte dei contenuti pubblici; bucket e URL devono essere configurati correttamente. |

In `config/filesystems.php`, il valore `FILESYSTEM_DISK=s3` sostituisce la configurazione del disk `public` con quella S3. Il disk `local` resta invece sempre locale e privato. Questa distinzione deve essere esplicita nei file `.env`: cambiare solo `FILESYSTEM_DISK` non abilita da solo il provider S3.

Variabili da definire in produzione:

- `FILESYSTEM_DISK=s3`
- `AWS_ACCESS_KEY_ID`
- `AWS_SECRET_ACCESS_KEY`
- `AWS_DEFAULT_REGION`
- `AWS_BUCKET`
- `AWS_URL`, se i contenuti vengono esposti tramite un URL pubblico o CDN
- `AWS_ENDPOINT`, per provider S3 compatibili
- `AWS_USE_PATH_STYLE_ENDPOINT=true|false`

La configurazione S3 usa `AWS_URL` e `AWS_ENDPOINT`, ma il template `.env.example` attuale non contiene queste due chiavi. Devono essere documentate prima del deploy.

### Modifiche introdotte nel branch

- `config/filesystems.php`: definisce separatamente i disk `local`, `public` e `s3`; con `FILESYSTEM_DISK=s3` associa il disk `public` alla configurazione S3.
- Import/restore YAML: sostituisce `path()`/`parseFile()` con `exists()`, `get()` e `Yaml::parse()`, rendendo possibile la lettura remota.
- Import immagini: scarica il contenuto, ne ricava dimensioni e miniature senza richiedere un file locale temporaneo.
- `Contest::existsStaticParticipationResults()` usa il disk `public` anziché verificare direttamente `public_path()`.
- La pagina HTML della partecipazione e gli URL delle notifiche vengono prodotti tramite il disk `public` e `Storage::url()`, non tramite percorsi/URL locali.
- I backup rimangono sul disk `local`; il branch non sposta i backup privati su S3.

### Voci da correggere prima del merge

1. **Dipendenza S3 assente.** `composer.lock` non contiene `league/flysystem-aws-s3-v3`/`aws/aws-sdk-php` come pacchetti installati. Senza dichiararle e installarle, S3 non è utilizzabile in PHP.
2. **Variabili incomplete.** `.env.example` deve includere `AWS_URL` e `AWS_ENDPOINT`, oltre alle chiavi già presenti.
3. **Bug nella pagina partecipanti.** In `app/Jobs/WriteParticipantBoardResultJob.php` rimane `$directory` non definito nel `put()`; va sostituito con il path relativo basato su `$contestDir`. Verificare inoltre il supporto di `makeDirectory()` su S3: per Flysystem/S3 normalmente non è necessario creare cartelle fisiche.
4. **Assunzione locale residua.** In `app/Jobs/Imports/ImportUserAndRelatedJob.php` rimane una chiamata `Storage::disk('public')->path(...)`, anche se il resto del job è stato convertito a `exists()/get()`. Va rimossa o isolata al solo disk locale.
5. **Precedenza/URL pubblici.** Verificare che `AWS_URL` punti direttamente al bucket/CDN o che sia configurato un endpoint pubblico. Il visibility `public` va gestito esplicitamente dalla policy/CORS del provider.
6. **Ambiente locale.** La regressione nel nome dell'URL locale è legata a `config/app.php` e deve essere mantenuta coerente con `.env` e con il dominio reale dell'ambiente. L'URL dell'app non deve assumere HTTPS in tutti i casi.

## 🗄️ Modifiche al Database

Nessuna modifica necessaria al database.

## 👮‍♂️ Pre Merge check

- [ ] **Test:** non eseguiti su richiesta.
- [ ] **Dipendenze:** aggiungere e installare il driver S3 e aggiornare il lockfile.
- [ ] **Code review:** correggere i punti bloccanti elencati sopra.
- [ ] **Docs:** il file in `/docs/dev/` riflette configurazione e deploy.
- [ ] **Env:** `.env.example` contiene tutti i parametri S3 e non contiene segreti reali.
- [ ] **Manual:** il manuale utente chiarisce cosa resta locale e cosa va sul storage.
- [ ] **Cleanup:** rimuovere eventuali `dd()`/`dump()` presenti nel branch.
- [ ] **Commit:** i messaggi dei commit sono chiari.

## 🚀 Note per il Deploy

Nessuna migrazione richiesta.

Per l'ambiente locale o VPS locale:

- mantenere persistenti `storage/app/private` e `storage/app/public`;
- creare il link `public/storage` se non già presente;
- configurare `FILESYSTEM_DISK=local`;
- verificare permessi di scrittura e backup.

Per l'ambiente S3:

- configurare bucket, credenziali, regione, endpoint, `AWS_URL` e policy pubblica;
- aggiungere il dipendente Flysystem S3 prima dell'installazione;
- configurare `FILESYSTEM_DISK=s3`;
- svuotare la cache di configurazione dopo il deploy;
- verificare che URL, CORS e autorizzazioni consentano download e visualizzazione;
- confermare che i contenuti privati restino sul disk `local` del VPS.
