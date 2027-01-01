# Slægtsbogen 2.0 – selvhostet PHP-udgave

Dansk slægtsforskningsprogram. Ingen abonnement, Composer, Node.js eller
eksterne API-nøgler er nødvendige. Alle oplysninger og mediefiler gemmes
privat på din egen server.

## Opdatering fra version 1.0 – BEVAR DINE DATA

1. Tag sikkerhedskopi af den eksisterende installation og database
   (især data/slaegtsbogen.sqlite). Stop midlertidigt adgang til appen
   under udskiftningen. Tag eventuelt også en JSON-sikkerhedskopi.
2. Udpak den nye ZIP. Kopiér den nye bootstrap.php og samtlige nye filer
   i public/ til de tilsvarende placeringer i din eksisterende installation.
3. **Behold din eksisterende config.php og data/-mappe.** Overskriv ikke
   databasen, adgangskodeindstillinger eller dine egne serverindstillinger.
4. Åbn appen og log ind. De nye tabeller oprettes automatisk, mens dit
   gamle træ, kilder, revisionsnummer og adgangskode bevares.
5. Hvis du oplever cacheproblemer, genindlæs siden med Ctrl+F5.
   Kontrollér træ og kilder før du erstatter den gamle sikkerhedskopi.

Den konfigurerede helt nye installation i ZIP-filen har også den tidligere
selvvalgte adgangskode indlagt som bcrypt-hash. Der er ingen klartekst-
adgangskode i pakken.

## Ny installation

### Serverkrav

- PHP 8.2 eller nyere, PDO og pdo_sqlite.
- fileinfo til filupload; SQLite 3.27+ til komplet databasebackup.
- Apache eller nginx med PHP-FPM, eller anden PHP-kompatibel webserver.
- HTTPS og en moderne browser med JavaScript.
- PHP skal kunne skrive til den private data/-mappe.
- Ved upload af 12 MB: sæt PHP upload_max_filesize til mindst 12M og
  post_max_size til mindst 14M (serveren kan have lavere grænser).
  Anbefalet memory_limit på mindst 128M.

Struktur:

    slaegtsbogen-php/
        config.php
        bootstrap.php
        README.md
        data/                 <- privat database, oprettes ved første besøg
        public/               <- eneste offentlige dokumentrod
            index.php
            api.php
            media.php
            backup.php
            app.js
            v2.js
            style.css

1. Upload mappen til serveren.
2. Sæt domænets dokumentrod til slaegtsbogen-php/public/.
3. Kontrollér config.php og skriverettigheder til data/. Giv ikke 777.
4. Besøg dit domæne via HTTPS, og log ind. Adgangskoden er konfigureret.

På delt hosting kan public/-filerne placeres direkte i public_html/,
mens bootstrap.php, config.php og data/ placeres én mappe over
public_html/. Bevar de relative placeringer. **Kun public/-filerne må
være webtilgængelige.** Appen afviser installationsplaceringer, hvor
konfigurationen eller databasen ligger under dokumentroden.

## Adgangskode

Den valgte adgangskode er allerede gemt som hash i config.php.
Hvis du en dag vil ændre den, kan du generere et nyt hash via Bash:

    read -r -s -p "Vælg adgangskode: " PW; printf '\n'
    printf '%s' "$PW" | php -r 'echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT), PHP_EOL;'
    unset PW

Indsæt resultatet i password_hash i config.php. Lad password være tomt.
Et unikt, langt kodeord anbefales. Brug aldrig en adgangskode fra en
anden tjeneste. Behold require_https=true på internetvendte servere.
Hvis en betroet reverse proxy håndhæver HTTPS, kan behind_https_proxy
eventuelt sættes til true.

## Nyt i version 2.0

- **Personprofiler:** fødselsnavne, alternative navne, portrætter, mange
  livsbegivenheder (dåb, vielse, bopæl, begravelse osv.) med dato, sted,
  kildehenvisning og dokumentationssikkerhed.
- **Slægtstræ:** aner, efterkommere, familieoversigt og cirkulær vifte
  (4 generationer, maksimalt to forældre pr. person i viften). Zoom.
  Hovedpersonen kan angives eksplicit i personprofilen.
- **Foto- og dokumentarkiv:** JPG, PNG, GIF, WebP og PDF op til 12 MB per
  fil. Flere personer kan tilknyttes ét dokument; billeder kan vises
  som profilportræt. PDF downloades, så indlejret indhold ikke køres.
- **Forskningslog:** opgaver med status, dato, person og resultater.
  Forskningstjek finder mulige dubletter, manglende forældre og
  fødselsår samt enkelte tidsmæssige uoverensstemmelser.
- **Statistik:** fødselsårhundreder, hyppige fødesteder og efternavne,
  gennemsnitlig levealder (beregnet ud fra registrerede årstal).
- **Slægtskabsfinder:** korteste registrerede forbindelsesvej via
  forældre, børn og partnere; ikke en automatisk juridisk slægtskabsbetegnelse.
- **Steder:** geografisk register med eksterne kortlinks. Ved klik
  sendes stednavnet til OpenStreetMap; ingen personoplysninger sendes
  automatisk. Ingen automatisk geokodning eller indbygget geografisk kort.
- **Udskriv / PDF:** personrapporter, generationslister og statistik via
  browserens dialog (vælg Gem som PDF). Generationslister op til 7.
- **Historik:** de seneste 50 tidligere gemte træversioner kan gendannes.
  Den nuværende version gemmes også ved gendannelse.
- **Backup:** komplet konsistent SQLite-download med mediefiler og
  historik. JSON-backup og grundlæggende GEDCOM er fortsat tilgængelige.

## Backup og gendannelse

JSON er et portabelt format til træ, kilder, forskningslog og
mediereferencer. Selve uploadede filer følger IKKE med i JSON eller
GEDCOM. Brug komplet SQLite-backup til at bevare hele arkivet. Filen
indeholder alle følsomme familieoplysninger; opbevar den privat.

Under Data og indstillinger: vælg Hent komplet SQLite-backup, når
appens status viser, at data er gemt. Download kræver login, CSRF-token
og SQLite VACUUM INTO. Ved gendannelse på serveren: stop adgang til
appen, gem eksisterende database som kopi, erstat den konfigurerede
databasefil med din backup, kontrollér skriverettigheder, start igen.

Når et medie fjernes fra arkivet, beholdes den bagvedliggende fil i
databasen, så historiske træversioner kan genfinde den. Gamle, fjernede
mediefiler optager derfor fortsat diskplads. En JSON-import på en ny
server skaber ikke de manglende mediefiler. Brug komplet SQLite-backup.

## Begrænsninger

Én privat adgangskode og ét træ. Ingen delte konti, avancerede roller,
to-faktor, automatisk planlagt backup, indbyggede geografiske kort,
automatisk arkivopslag eller AI-assistent endnu. GEDCOM-udveksling er
grundlæggende; avancerede oplysninger, mediefiler og kilder overføres
ikke komplet. Trævisningen har grænser på ca. 140 knuder/7 generationer,
viftevisningen 4 generationer; data bevares uanset visningsgrænsen.
SQLite-historik gemmer hele træet pr. revision, op til 50 versioner;
store træer og filer kan kræve mere serverplads. Maks. 10 MB per
trægemning, 12 MB per mediefil (underlagt PHP/servergrænser).

JavaScript-logik og migrations-/backup-SQL er kontrolleret programmatisk.
PHP-runtime og end-to-end browsertest har ikke kunnet køres i dette miljø,
så test gerne på et ikke-produktionsmiljø før opgradering. Dette er ikke
en uafhængigt sikkerhedsrevideret hostingløsning. Hold serveren opdateret.

## Lokal test

På egen maskine: sæt midlertidigt require_https=false i en testkopis
config.php og kør i projektmappen:

    php -S 127.0.0.1:8080 -t public

Besøg http://127.0.0.1:8080. Skift require_https tilbage til true ved
offentlig hosting.
