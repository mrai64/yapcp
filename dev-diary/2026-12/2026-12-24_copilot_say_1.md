# Chiedi a copilot del 24 dicembre 2026

## Domanda 1

Ignora le chat precedenti, per questa issue devo configurare il sistema a
utilizzare in sviluppo il disco locale e in produzione un servizio di storage
basato su Cloudflare R2, con un plugin. Devi trovare nel codice presente quello
in cui è usato Storage e di questi il codice che può andare in conflitto con
l'uso di un servizio di storage esterno.
Importante: devi solo indicarmi cosa va sistemato e dove, non modificarlo
di tua iniziativa.

## Risposta 1

Non ho modificato il codice.
Per l’issue [#472](https://github.com/mrai64/yapcp/issues/472),
i punti da sistemare sono:

- **Configurazione del disco**  
  `config/filesystems.php`: il disco `public` è fissato su `local` (root `storage/app/public`, URL `/storage`), mentre il disco `s3` è già dichiarato ma il codice usa esplicitamente `Storage::disk('public')`; cambiare solo `FILESYSTEM_DISK` in `.env` non instrada quelle chiamate verso R2. Definire quindi il disco usato dall’app per file pubblici in modo selezionabile per ambiente (o aggiornare le chiamate). `.env.example` imposta `FILESYSTEM_DISK=local` e non espone `AWS_ENDPOINT`/`AWS_URL`, che `filesystems.php` invece legge. Inoltre `composer.lock` non include `league/flysystem-aws-s3-v3`, necessario al driver S3.

- **URL delle immagini**  
  le view costruiscono URL con `asset('storage/...')`, quindi presuppongono il symlink locale: `resources/views/livewire/user/{contact/modify1:171,work/add:183,work/modify:112,work/listed2:94,work/remove:85,contest/participate:151,192}.blade.php`, `juror/contest/{modify-vote:72,in-out-vote:107,114,voted-board:101,section:100,107}.blade.php`, `organization/contest-award/{candidate:157,contest-work:145,listed:102,158}.blade.php` e `organization/contest-work/review.blade.php:121,124`. Usare URL ricavati dal disco configurato, non dal percorso locale.

- **Accesso a percorsi locali, incompatibile con R2**  
  gli import YAML usano `Storage::disk('public')->path()` e `Yaml::parseFile()` in `app/Jobs/Imports/ImportUserAndRelatedJob.php:53-66`, `UserWorkAndRelatedRestoreJob.php:57-78`, `ContestAndRelated1stRestoreJob.php:56-69` e `UserWorkAndRelatedImportYamlJob.php:175-180`. Quest’ultimo usa anche `path()` seguito da `getimagesize()`, `filesize()` e `ImageManager::read()` alle righe 493-506. Sono operazioni su file locali: leggere dal disco/stream o materializzare temporaneamente i file in locale. In `UserWorkAndRelatedRestoreJob.php:69`, anche `file_exists($this->yamlPath)` presuppone un path locale. Le chiamate a `path()` usate come test di esistenza, inoltre, non verificano che l’oggetto esista.
- **File statici fuori da Storage**  
  `app/Jobs/WriteParticipantBoardResultJob.php:115-122` scrive l’HTML direttamente in `public/contests`; `app/Models/Contest.php:410` ne controlla la presenza sul filesystem. Se la pagina deve stare sullo storage esterno, scrittura e controllo vanno spostati sullo stesso disco. Anche `Fiaf1ParticipantsExportJob.php:63` e `Fiaf2WorksExportJob.php:58` salvano sul disco `public`, ma le rispettive notifiche (`Fiaf1ParticipantsReadyNotification.php:38-39`, `Fiaf2WorksReadyNotification.php:38-39`) generano link con `asset('contests/...')`: il link non segue il disco e non corrisponde al percorso `/storage` locale.
- **Verifiche**  
  `tests/Feature/WriteContestCatalogPagesJobTest.php:71` si aspetta un URL locale `/storage/...`; va reso coerente con il disco configurato. Gli altri usi di `Storage::disk('public')` basati su `put`, `storeAs`, `url`, `download`, `exists`, `copy` e `move` (upload, documenti, cataloghi e observer) non richiedono di per sé accesso al filesystem locale, ma devono usare il disco R2 configurato; verificare le operazioni di cartella, che su object storage sono prefissi virtuali. I backup e gli altri dati su `Storage::disk('local')` sono separati e possono restare locali se non rientrano nello scope.
