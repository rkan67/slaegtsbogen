# Slægtsbogen 3.0 – selvhostet PHP-udgave (GitHub)

Dansksproget slægtsforskningsprogram til din egen webserver.
Alle data ligger i din private SQLite-database. Ingen abonnement, Composer,
Node.js eller eksterne API-nøgler er nødvendige.

## Opdatering fra 1.0 eller 2.0 – bevar data

1. Tag sikkerhedskopi af hele den eksisterende installation og især
   config.php og data/slaegtsbogen.sqlite. Stop midlertidigt adgang til appen.
2. Udpak den nye ZIP. Kopiér den nye bootstrap.php, backup-cli.php og
   samtlige nye filer i public/ til din eksisterende installation.
3. **Behold din eksisterende config.php og data/-mappe.** De må ikke
   overskrives. Nye tabeller oprettes automatisk, uden at det eksisterende
   træ eller mediefiler ændres.
4. Genåbn appen med Ctrl+F5, log ind som admin (eller lad brugernavn stå
   tomt), og kontrollér dine data. Brug den eksisterende adgangskode.
5. Tag en ny komplet SQLite-backup efter en succesfuld opgradering.

GitHub-udgaven er en ren kildekodepakke uden personlige adgangskoder, adgangskodehashes, databaser eller familieoplysninger. Ved opgradering bevares din private config.php.

## Ny installation

### Krav

- PHP 8.2+, PDO, pdo_sqlite; fileinfo til upload.
- SQLite 3.27+ til komplet databasebackup.
- Apache eller nginx med PHP-FPM, eller anden PHP-kompatibel webserver.
- HTTPS og en moderne browser med JavaScript.
- PHP skal kunne skrive til den private data/-mappe.
- Filupload: upload_max_filesize mindst 12M og post_max_size mindst 14M
  for fuld uploadgrænse. memory_limit mindst 128M anbefales.

Mappeopbygning:

    slaegtsbogen-php/
        config.example.php        <- offentlig skabelon
        config.php                <- privat, oprettes lokalt (gitignored)
        bootstrap.php
        backup-cli.php
        README.md
        data/                     <- private database og backups
        public/                   <- eneste offentlige dokumentrod
            index.php
            api.php
            media.php
            backup.php
            users.php
            app.js
            v2.js
            v3.js
            style.css

1. Upload mappen til din server.
2. Sæt dokumentroden til slaegtsbogen-php/public/.
3. Kopiér config.example.php til config.php på serveren. Generér et
   personligt password_hash (se nedenfor). Commit aldrig config.php.
4. Kontrollér ret til at skrive i data/. Giv ikke 777-rettigheder.
5. Besøg dit domæne via HTTPS og log ind med brugernavnet admin (eller
   lad brugernavnet stå tomt) og den kode, du selv har valgt.

Ved delt hosting kan public/-filerne placeres direkte i public_html/,
mens bootstrap.php, config.php, backup-cli.php og data/ placeres én
mappe over public_html/. Kun public/-filerne må være webtilgængelige.
Appen nægter at starte hvis konfiguration eller data ligger under den
offentlige dokumentrod.

## Adgang og brugere

Ved opgradering bevares den eksisterende adgangskode. Ved ny installation skal du selv konfigurere den. Administrator opretter nye brugere i menuen Brugere.

- admin: ejerkonto med konfigureret adgangskode, fuld adgang.
- Redaktør: kan læse og redigere hele træet og tilføje filer.
- Læser: kan se hele træet, filer og rapporter, men ikke ændre data via API.
- Administrator alene: brugerkonti, ændringshistorik, aktivitetslog og
  komplet SQLite-backup.

Konti kan deaktiveres; ændring af konto/adgangskode gør gamle sessioner
ugyldige ved næste request. Adgangskoder til nye konti skal være 16–72
bytes. Adgangskontrollen håndhæves også i PHP, ikke kun i brugerfladen.

**Bemærk:** alle tildelte brugere kan se levende personers oplysninger,
papirkurvens underliggende trædata og mediefiler i databasen. Invitér
kun betroede personer. Der er ikke offentlig gæsteadgang, skjulning
pr. person, tofaktorgodkendelse eller separate træer i version 3.

Ved ny installation eller ændring af admin-adgangskoden, generér et hash i Bash:

    read -r -s -p "Vælg adgangskode: " PW; printf '\n'
    printf '%s' "$PW" | php -r 'echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT), PHP_EOL;'
    unset PW

Indsæt resultatet i password_hash i private config.php. Lad password
være tomt. Anvend et unikt kodeord og HTTPS. Ved en betroet reverse proxy
der håndhæver HTTPS kan behind_https_proxy sættes til true.

## Nyt i version 3.0

- **Kontrolpanel:** personfavoritter, senest tilføjede, forskningsopgaver,
  kommende fødselsdage (baseret på personer uden dødsdato), manglende data.
- **Slægtstræ:** aner, efterkommere, familie, vifte og timeglastræ. Justér
  generationer i de almindelige anetavler (op til 10, højst ca. 180 knuder).
  Vifte 4 generationer, timeglas 3 generationer til hver side, op til
  60 personer pr. række. Fuldskærm og SVG-eksport af grafisk træ uden fotos.
- **Slægtsbog:** vælg udgangspunkt, familiegren, titel, forord og generationer.
  Automatisk bog med biografier, portrætter, fakta, familie, dokumenterede
  livsbegivenheder, kilderegister og personregister. Forhåndsvisning og
  browserens Udskriv / Gem som PDF (op til 250 personer, 7 generationer).
  Bogen opfinder ikke manglende oplysninger.
- **Historisk forskningscenter:** adgang til nordiske arkiver via links.
  Gem søgninger, arkivsignaturer, personer, forskningsresultater,
  transskriptioner og henvisninger manuelt.
- **Mediearkiv:** billeder, PDF, MP3, WAV, OGG, MP4 og WebM, underlagt
  filtypekontrol og 12 MB pr. fil. Album, tags, fuldtekstsøgning i
  metadata/transskription og lyd/videoafspilning (browserafhængige codecs).
  En gruppefoto-fil kan knyttes til flere personer, ikke individuelle
  ansigtsmarkeringer.
- **Koordinatkort:** registrér bredde-/længdegrader for steder. Interaktivt
  filter efter person og årstal, markører og forbindelseslinje for valgt
  persons daterede begivenheder. Det er et koordinatplot uden geografisk
  baggrund; linjer er ikke dokumenterede migrationsruter.
  Eksterne OpenStreetMap-links åbner det rigtige kort på brugerens klik.
  Ingen automatisk geokodning eller afsendelse af personoplysninger.
- **Papirkurv:** gendan slettede personer og forbindelser til øvrige
  eksisterende personer, kilder, medier og opgaver. Fjernelse fra
  papirkurv er ikke fuldstændig sikker sletning fra historik og backup.
- **Dubletsammenlægning:** vælg den person, der skal bevares, og den
  dublet, der skal sammenlægges. Overfører relationer, kilder, medier,
  begivenheder, opgaver og arkivnotater; konfliktfelter gemmes som noter.
  Tjek altid resultatet. Gendan fra historik ved fejl.
- **Brugerstyring og aktivitetslog:** individuelle login, redaktør/læser,
  rollegates, log over trægemninger og kontohandlinger (1000 poster).
- **Backup:** komplet konsistent SQLite-download og CLI-backup med
  mulighed for daglig cron-kørsel.

Alle funktioner fra 1.0 og 2.0 er bevaret: grundlæggende GEDCOM,
JSON-import/eksport, kildearkiv, forskningslog, statistik, personrapporter,
livsbegivenheder med kildestatus, historik for 50 tidligere gemninger.

## Backup

Når appen viser Gemt på serveren, kan administrator hente komplet
SQLite-backup under Data og indstillinger. Den indeholder træ, medier,
historik, konto-hashes og aktivitetslog og skal derfor opbevares privat.

JSON- og GEDCOM-eksport indeholder ikke uploadede filers bytes; brug
SQLite-backup ved flytning til en anden server. GEDCOM er stadig
grundlæggende, ikke komplet.

### Planlagte backups (valgfri)

Hvis din server tilbyder PHP CLI og cron, prøv først:

    php /absolut/sti/til/slaegtsbogen-php/backup-cli.php

Der oprettes en konsistent kopi i data/backups/. Seneste 14
script-genererede kopier bevares. Planlæg derefter fx en daglig
cron-opgave kl. 02.30 (tilpas absolut PHP- og projektsti):

    30 2 * * * /usr/bin/php /absolut/sti/til/slaegtsbogen-php/backup-cli.php

Scriptet sætter ikke automatisk cron op. Sørg for tilstrækkelig diskplads
og en ekstra sikkerhedskopi på et sikkert sted uden for serveren.
Gendannelse: stop appen, tag kopi af eksisterende database, erstat den
konfigurerede databasefil med den ønskede backup, kontrollér
skriverettigheder, start igen.

Fjernede mediefiler beholdes fysisk i databasen af hensyn til historik.
De kan fortsat optage plads. Eksisterende historik/appdata migreres
automatisk, men selve backupplanlægningen skal sættes op af serverejeren.

## Begrænsninger og test

AI-assistent og automatiske arkivsøgninger er ikke inkluderet: de kræver
eksterne tjenester og eventuelt API-nøgler. Transskriptioner kan
registreres manuelt. Ingen MySQL/MariaDB, to-faktor, separate træer,
indbygget kort med geografisk baggrund eller beskyttelse af specifikke
levende personers profiler. JSON-gemninger er maks. 10 MB, medier 12 MB
per fil, rapporter underlagt de nævnte begrænsninger.

JavaScript-modeller og funktioner samt SQL til migration, historik,
kontodeaktivering og backup er programmatisk kontrolleret. PHP er ikke
installeret i udviklingsmiljøet; serverens PHP-runtime og den visuelle
brugerflade er derfor ikke blevet testet end-to-end. Test på egen
testinstallation før du opgraderer en vigtig database. Dette er ikke en
uafhængigt sikkerhedsrevideret hostingløsning.

## Lokal test

På egen maskine: ændr require_https=false midlertidigt i config.php
i en testkopi. Start PHP fra projektmappen:

    php -S 127.0.0.1:8080 -t public

Åbn http://127.0.0.1:8080. Skift require_https tilbage til true ved
offentlig hosting.

## GitHub

Udpak kildekodepakken, og læg **indholdet** af mappen i roden af dit
GitHub-repository. Inkludér de skjulte mapper/filer (bl.a. .github og
.gitignore). Vælg privat repository, hvis du ønsker at holde kildekoden
privat; uanset synlighed skal familieoplysninger og adgangskoder aldrig
uploades. GitHub Pages kan ikke afvikle PHP; installér appen på en
PHP-kompatibel server.

Eksempel med Git, fra den udpakkede projektmappe, efter at du har oprettet
et tomt repository:

    git init
    git add .
    git status
    git commit -m "Slægtsbogen 3.0"
    git branch -M main
    git remote add origin https://github.com/DIT-BRUGERNAVN/DIT-REPOSITORY.git
    git push -u origin main

Kontrollér git status før commit. .gitignore beskytter ikke filer, der
allerede er blevet commit'et. Del kun kildekoden, ikke en eksisterende
installation eller dens database. Den private config.php oprettes på
webserveren; config.example.php er beregnet til repository'et.

### Tests

GitHub Actions-workflowet .github/workflows/ci.yml er klar til at køre
PHP-syntakskontrol, JavaScript-syntakskontrol og en serverbaseret smoke
test på PHP 8.2, 8.3 og 8.4 ved push og pull request. Testen bruger en
midlertidig kopi, en tilfældig adgangskode og fiktive testdata; den rører
ikke ved en eksisterende installation.

Kør lokalt, hvis PHP med pdo_sqlite/fileinfo, Node.js og Python 3 er
tilgængelige:

    find . -name '*.php' -print0 | xargs -0 -n1 php -l
    node --check public/app.js
    node --check public/v2.js
    node --check public/v3.js
    python3 tests/smoke.py

Der er bevidst ikke valgt en åben kildekodelicens. Repositoryets ejer
skal selv beslutte, hvilken licens der eventuelt skal tilføjes.
