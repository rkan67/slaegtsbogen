# Slægtsbogen 5.0


Dansk, selvhostet slægtsforskningsprogram skrevet i PHP, SQLite, HTML,
CSS og almindelig JavaScript. GitHub-udgaven leveres uden personlige
adgangskoder, databaser eller familieoplysninger.

## Opdatering fra 1.0, 2.0, 3.0 eller 4.0


1. Stop midlertidigt adgang til appen. Tag en komplet sikkerhedskopi
   af både programfiler, config.php og din eksisterende database.
2. Udpak den nye version og kopiér de nye public/-filer samt bootstrap.php,
   tree-store.php, validation.php og backup-cli.php til din eksisterende installation.
   Opdatér også beskyttelsesfilerne (.htaccess), hvis du bruger Apache.
   **Behold config.php og data/-mappen.** Overskriv ikke databasen.
3. Åbn appen med HTTPS og log ind igen (gamle administratorsessioner udløber).
   Ved første request oprettes V5-tabellen ai_usage automatisk. Ved opgradering
   fra før V4 migreres dit gamle

   træ, historik, mediefiler og tidligere brugeres adgangsrettigheder til
   et selvstændigt hovedtræ. Migrationen er transaktionel og kører én gang.
4. Kontrollér data, historiske versioner, billeder og adgangskonti.
   Genindlæs browseren (Ctrl+F5) efter opgradering.
5. Tag en ny komplet backup.

De gamle enkelttræstabeller er bevaret til inspektion, men V4 skriver til
de nye trætabeller. En nedgradering ved blot at kopiere gamle programfiler
tilbage vil derfor ikke vise nye V4-ændringer. Gendan i stedet din
backup fra før opgraderingen, hvis du vil rulle tilbage.

## Ny installation

### Krav

- PHP 8.2 eller nyere med PDO, pdo_sqlite og fileinfo til upload.
- SQLite 3.27+ til komplet databasebackup.
- PHP-kompatibel webserver, HTTPS og moderne browser.
- PHP skal kunne skrive til data/-mappen uden for dokumentroden.
- Ved upload på op til 12 MB: upload_max_filesize mindst 12M,
  post_max_size mindst 14M og memory_limit mindst 128M anbefales.

Mappeopbygning:

    config.example.php      # offentlig skabelon
    config.php              # oprettes privat og gitignored
    bootstrap.php
    tree-store.php
    validation.php

    backup-cli.php
    data/                   # private databaser og backups
    public/                 # eneste offentlige dokumentrod
    tests/
    .github/workflows/ci.yml

1. Upload filerne, og sæt serverens dokumentrod til public/.
2. Kopiér config.example.php til config.php (aldrig commit til Git).
3. Vælg en unik administratoradgangskode. Generér et sikkert hash via Bash:

       read -r -s -p "Vælg adgangskode: " PW; printf '\n'
       printf '%s' "$PW" | php -r 'echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT), PHP_EOL;'
       unset PW

   Indsæt resultatet i password_hash i config.php. Lad password være tomt.
   Hvis PHP-kommandolinjen ikke findes, kan du sætte en unik kode på
   mindst 16 tegn i det private password-felt (hash anbefales).
4. Sørg for nødvendige skriverettigheder til data/. Giv ikke 777.
5. Åbn domænet via HTTPS, log ind som admin (eller tomt brugernavn).

På delt hosting kan public/-filerne placeres i public_html/, mens
config.php, bootstrap.php, tree-store.php, backup-cli.php og data/
placeres én mappe over. Appen afviser offentligt tilgængelige
konfigurations- og datamapper. Bevar require_https=true på internet,
medmindre du tester lokalt. Ved en betroet reverse proxy, der reelt
håndhæver HTTPS, kan behind_https_proxy sættes til true.

## Docker (valgfri installation)

Kopiér config.example.php til config.php og vælg en unik adgangskode,
som beskrevet ovenfor. Til lokal test sæt require_https=false.

    docker compose up -d --build

Besøg http://127.0.0.1:8080. Docker Compose binder kun til loopback, og
bruger en persistent navngiven volume til databasen. Til internetadgang
skal du konfigurere egen HTTPS reverse proxy og passende
serverindstillinger; udbred ikke den lokale HTTP-port på internettet.
Docker-pakken er medleveret, men image er ikke bygget i testmiljøet.

## Nyt i version 5.0

- **Dokumentanalyse:** opret, redigér, søg og godkend dokumentnotater,
  knyt dem til personer og billeder, og kopiér godkendte noter til
  forskningscenteret. Lokale tekstmønstre finder mulige datoer, årstal
  og relevante linjer uden at sende noget til en ekstern tjeneste.
- **Datakontrol:** registrerer mulige kalenderfejl, usædvanlige
  forældrealder, modstridende datoer, ensidige partnerrelationer og
  utilstrækkelig dokumentation.
- **Dubletsøgning:** sammenligner normaliserede navne, årstal og
  fødesteder. Resultater er forslag, aldrig automatiske sammenlægninger.
- **Slægtskabsberegning:** nærmeste fælles registrerede ane, afstand
  og relationstype. Biologiske og uklassificerede relationer medregnes;
  adoptiv-, pleje- og stedforældre medregnes ikke i denne beregning.
- **Valgfri AI:** kladder til transskription, oversættelse, faktaudtræk,
  biografi og forskningsforslag. Ingen automatisk ændring af persondata.
- **Kodekvalitet:** strengere validering i PHP og JavaScript,
  cyklusbeskyttelse, oprydning i kildereferencer, sessionsbeskyttelse,
  forbedret GEDCOM-import og regressionstests. Se CODE_REVIEW.md.

### Valgfri AI-integration (kun administrator)

Alt andet fungerer med AI slået fra. Hvis du ønsker at anvende AI, tilføj
følgende indstillinger til det eksisterende array i din private config.php:

    'ai_enabled' => true,
    'ai_model' => 'DIN_MODEL',
    'ai_api_key' => '',

Vælg en model, der er tilgængelig på din OpenAI API-konto, med
billedinput hvis du vil analysere billeder. Sæt OPENAI_API_KEY i serverens
private miljø, eller angiv nøglen i den private config.php. PHP curl skal
være aktiveret. Nøglen må aldrig lægges i GitHub eller i frontend-kode.
En API-konto og mulig API-betaling er adskilt fra denne app.

På dokumentanalyse-siden vælger du en opgave, tekst og eventuelt ét JPG-,
PNG- eller WebP-billede (maks. 4 MB). Der sendes kun det valgte materiale
efter en udtrykkelig bekræftelse; svar vises som redigerbare kladder.
Serveren begrænser forespørgsler til 10 pr. time og 20 KB tekst pr.
forespørgsel. Tjenesten er ekstern: send ikke fortrolige personoplysninger
eller materiale, du ikke har ret til at dele. Selv godkendte resultater
bør kontrolleres mod originalkilden. Der foretages ikke automatisk OCR
lokalt; faktatjekket bruger kun tekstmønstre. Ingen live API-kald er testet.

## Nyt i version 4.0

- **Flere separate slægtstræer.** Opret, omdøb, skift og kopiér hele træer.
  Hvert træ har sin egen revision, historik, data og medieadgang.
  Administrator tildeler adgang pr. træ; læsere og redaktører er kun
  autoriseret til tildelte træer. Et træskift afventer, at gemning er færdig.
  Kopiér også en enkelt persons stamdata, noter og livsbegivenheder til
  et andet træ; kilder, relationer og foto kopieres ikke ved enkeltkopi.
- **Personprofil med faner.** Overblik, familie, livsbegivenheder,
  dokumentation, foto/dokumenter og forskning. Forældretyper:
  biologisk, adoptiv, pleje, sted eller ukendt. De tidligere generiske
  relationer migreres til ukendt, indtil brugeren selv klassificerer dem.
- **Dokumentation pr. stamdatafelt.** Tilknyt kilde, sikkerhed og
  begrundelse til navn, fødsel, død, sted, erhverv og alternative navne.
- **Trævisning:** panorering på fri flade, navigationsminikort (viser
  viewportens placering, ikke miniaturepersoner), sammenfoldning af
  grene, op til 20 generationer i de almindelige anetavler (ca. 300
  knuder pr. visning), PNG- og SVG-eksport, PDF via browseren.
- **Forskningsværktøjer:** dokumentationsstatus, grundlæggende
  Kekulé-anenumre, fælles registrerede aner og navnedubletforslag.
  Anenumre bruger registrerede biologiske/ukendte fædre og mødre med
  køn; alder, kilde og afvigende familieforhold bør kontrolleres manuelt.
- **Geografisk kort:** eksisterende koordinatplot og filter plus indlejret
  OpenStreetMap for et valgt sted, med panorering og zoom. Brugeren skal
  aktivt vælge et sted; koordinater sendes da til OpenStreetMap.
  Der er endnu ikke et fælles geografisk kort med samtlige markører.
- **Drift:** migrationssystem med V4-markør, Docker-konfiguration,
  GitHub Actions og udvidede smoke tests for træadgang, revisionskonflikt,
  kopiering og isolering af mediefiler.

V1–V3-funktioner er bevaret: dashboard, foto/dokument/lyd/videoarkiv,
slægtsbogsgenerator, søgning, GEDCOM, kildearkiv, forskningslog,
personrapporter, koordinatplot, papirkurv, dubletsammenlægning,
aktivitetslog og 50 tidligere gemninger pr. træ.

## Adgangsstyring


Administrator opretter brugere under Brugere og tildeler en trærolle
under Mine slægtstræer. Nye brugere har **ingen træadgang**, før den
er tildelt. Global læserrolle kan aldrig få redaktørrettigheder.
Eksisterende V3-konti bevarer deres adgang til det migrerede hovedtræ.

Administrator har adgang til alle træer, konti, historik og komplet
databasebackup. Redaktører kan ændre tildelte træer, læsere kan læse
de tildelte træers data og mediefiler. Serveren kontrollerer træ-id
og rolletildeling ved API- og medieforespørgsler; URL'ens træ-id i sig
selv giver ingen adgang. Adgang fjernes ved næste request efter
tilbagekaldelse. Kopiering af et helt træ kopierer også dets medieadgang,
men ikke andre brugeres adgang.

Alle med adgang til et træ kan se dets registrerede oplysninger, også
levende personers data og underliggende papirkurvsdata. Ingen offentlige
profiler eller særskilt beskyttelse pr. person. Del kun med betroede
personer. Kontoadgang og trærettigheder er ikke det samme.

## Backup

Administrator kan hente en komplet SQLite-backup under Data og
indstillinger. Den indeholder alle træer, historikker, mediefiler,
kontohashes, adgangsrettigheder og aktivitetslog. Opbevar den privat.

JSON- og GEDCOM-eksport vedrører det aktive træ alene og indeholder
ikke uploadede mediefilers bytes. Ved flytning af hele installationen
brug SQLite-backup og behold config.php.

Valgfri daglig backup via serverens cron (tilpas absolutte stier):

    php /sti/til/slaegtsbogen/backup-cli.php
    30 2 * * * /usr/bin/php /sti/til/slaegtsbogen/backup-cli.php

De seneste 14 script-genererede backups beholdes i data/backups/.
Cron opsættes ikke automatisk. Tag også backup uden for serveren.
Gendannelse: stop appen, kopiér eksisterende database til et sikkert
sted, erstat den konfigurerede databasefil med den ønskede backup,
kontrollér skriverettigheder og genstart.

Slettede mediefiler beholdes fysisk til historikken. Papirkurv og gamle
backups kan fortsat indeholde tidligere personoplysninger.

## GitHub

Udpak pakken i en mappe, og upload dens indhold, inklusive .gitignore
og .github. Repositoryet indeholder ingen privat config.php eller data.
GitHub Pages kan ikke afvikle PHP; installér på en PHP-server.

    git init
    git add .
    git status
    git commit -m "Slægtsbogen 5.0"

    git branch -M main
    git remote add origin https://github.com/DIT-BRUGERNAVN/DIT-REPOSITORY.git
    git push -u origin main

Kontrollér git status før commit. .gitignore beskytter ikke filer,
der allerede har været commit'et. Ingen open source-licens er valgt;
ejeren kan selv vælge den ønskede licens.

## Test og begrænsninger

GitHub Actions kører PHP 8.2, 8.3 og 8.4 med pdo_sqlite/fileinfo/curl, PHP/JS
syntakskontrol, modeltests, valideringstest og smoke test. Testen bruger fiktive data og en isoleret

midlertidig database. Lokalt:

    find . -name '*.php' -print0 | xargs -0 -n1 php -l
    node --check public/app.js
    node --check public/v2.js
    node --check public/v3.js
    node --check public/v4.js
    node --check public/v5.js
    node tests/models.cjs
    python3 tests/sql-model.py
    php tests/validation-test.php
    python3 tests/smoke.py

JavaScript-model og SQL-scenarier er testet i udviklingsmiljøet.
PHP-syntakskontrol og PHP-runtime, Docker, live AI og visuel browsertest
har ikke kunnet køres her.

GitHub-workflow er inkluderet, men endnu ikke kørt. Afprøv derfor
på en testinstallation før opgradering af en vigtig database.
Appen er ikke uafhængigt sikkerhedsrevideret.

Begrænsninger: én SQLite-database, ingen MySQL/MariaDB, to-faktor,
lokal OCR, automatiske arkivsøgninger, automatisk geokodning, fuld

GEDCOM-standard, avanceret sammenlægning af hele træer, familieportal
eller offline synkronisering. Trægemning maks. 10 MB per træ,
mediefiler 12 MB per fil. Større træer kan kræve optimering.
