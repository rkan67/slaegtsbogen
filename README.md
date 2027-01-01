# Slægtsbogen – version 1.0, PHP-udgave

Dansk, selvhostet slægtsforskningsapp. Appen er bygget som PHP, SQLite,
HTML, CSS og almindelig JavaScript. Der kræves hverken Node.js,
Composer, MySQL, abonnement eller eksterne API-nøgler.

## Krav

- PHP 8.2 eller nyere med PDO og pdo_sqlite aktiveret.
- En webserver, der kan køre PHP (fx Apache eller nginx med PHP-FPM).
- HTTPS på domænet.
- En privat mappe, som PHP kan skrive til, uden for webstedets offentlige
  dokumentrod.
- En moderne browser med JavaScript.

## Installation på din egen server

### 1. Pak ZIP-filen ud

Mappen indeholder:

    slaegtsbogen-php/
        config.php
        bootstrap.php
        README.md
        data/
        public/
            index.php
            api.php
            app.js
            style.css

Konfigurer din webserver eller dit subdomæne til at bruge
`slaegtsbogen-php/public/` som dokumentrod (DocumentRoot).

På almindelig delt hosting kan du placere config.php, bootstrap.php og
data/ i en privat mappe og bruge public/ som domænets dokumentrod.
Hvis hosten ikke tillader at ændre dokumentroden, kan public/-filerne
placeres i den offentlige mappe (fx public_html/), mens config.php,
bootstrap.php og data/ placeres direkte i mappen ovenover. De to PHP-filer
i public/ forventer nemlig bootstrap.php én mappe over sig. Bevar samme
relative struktur.

**Vigtigt:** upload ikke hele pakken til en offentligt tilgængelig
mappe. Kun indholdet af public/ må være webtilgængeligt. Appen afviser
installationer, hvor den private mappe eller databasen ligger under
webserverens dokumentrod.

### 2. Vælg din adgangskode

Åbn den private config.php. Udfyld enten password_hash eller password.
Der er ingen standardadgangskode.

Anbefalet: generér et PHP-adgangskodehash lokalt eller på serveren. Hvis
du har kommandolinjeadgang (Bash), kan du gøre det uden at skrive
adgangskoden i kommandohistorikken:

    read -r -s -p "Vælg adgangskode: " PW; printf '\n'
    printf '%s' "$PW" | php -r 'echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT), PHP_EOL;'
    unset PW

Kopier det resulterende hash (inklusive alle dollartegn) ind mellem
enkeltanførselstegnene i password_hash i config.php. Lad password være
tomt.

Hvis din hosting ikke tilbyder en PHP-kommandolinje, kan du i stedet
udfylde password i den private config.php med en unik adgangskode på
mindst 16 tegn. Brug et hash, når du har mulighed for det. Beskyt
config.php mod andre serverbrugere (fx 600, hvis PHP kører som ejeren).

Eksempel (brug din egen, ikke en eksempeladgangskode):

    'password_hash' => '',
    'password' => 'DIN-UNIKKE-LANGE-ADGANGSKODE',

Behold require_https = true på internettet. Hvis din egen reverse proxy
terminerer TLS, skal du sikre at almindelig HTTP ikke er offentligt
tilgængelig og derefter evt. sætte behind_https_proxy = true.

### 3. Rettigheder

PHP-processen skal kunne oprette og skrive SQLite-filen i data/.
Giv PHP-brugeren de nødvendige skriverettigheder (typisk 700 for mappen,
hvis PHP kører som ejeren). Giv ikke mappen 777-rettigheder.
Appen opretter databasen automatisk ved første besøg.

### 4. Åbn appen

Besøg dit domæne via HTTPS, log ind og vælg Ny person. Træet er tomt fra
start. Under Data og indstillinger kan du indlæse et fiktivt eksempeltræ.

## Lokal test (uden HTTPS)

Kun til udvikling på egen maskine: vælg en adgangskode i config.php,
sæt require_https til false og kør i projektmappen:

    php -S 127.0.0.1:8080 -t public

Åbn http://127.0.0.1:8080 i browseren. Skift require_https tilbage til
true før installation på internettet.

## Funktioner

- Interaktiv visning af aner og efterkommere, zoom og personvalg.
- Personprofiler med livsdatoer, fødesteder, dødssted, erhverv og noter.
- Opret og fjern relationer (forælder, barn, partner).
- Søgning, tidslinje og kildearkiv med personhenvisninger og links.
- GEDCOM 5.5.1: grundlæggende import og eksport af personer, familier,
  fødsler, dødsfald og nogle noter. Ikke en fuld GEDCOM-implementering;
  fx overføres kilder, medier og avancerede relationstyper ikke komplet.
- JSON-import og -eksport til sikkerhedskopi af hele appens datasæt.
- Automatisk serverlagring med revisionskontrol, som afviser
  overskrivning ved samtidige ændringer fra forskellige faner/enheder.
- Adgangskode, session, CSRF-beskyttelse, begrænsning af loginforsøg,
  og servervalidering af gemte data.

## Daglig brug og sikkerhedskopi

Appen viser, når ændringerne er gemt på serveren. Vent på bekræftelsen
før du lukker siden. Ved konflikt skal du først eksportere ændringerne
som JSON og derefter genindlæse. En import erstatter hele det eksisterende
træ og beder om bekræftelse; den fletter ikke træer.

Tag jævnligt en JSON-sikkerhedskopi via Data og indstillinger. Du kan
også tage en SQLite-konsistent serverbackup af data/slaegtsbogen.sqlite
(med SQLite-backupværktøjet eller når appen ikke skriver). Opbevar
sikkerhedskopier privat.

For at migrere fra den tidligere browserbaserede version:
Åbn den tidligere app, eksportér JSON under Data og indstillinger, og
importér filen i denne PHP-udgave. Dine eksisterende data følger ikke
automatisk med ZIP-filen.

## Begrænsninger

Første udgave har én fælles adgangskode og ét slægtstræ, ikke individuelle
brugerkonti eller forskellige adgangsniveauer.
Der er ikke upload af fotografier/dokumentfiler, automatiske arkivsøgninger,
AI, eller understøttelse af fuld GEDCOM-specifikation. Kilder kan gemmes
som henvisninger og links. Maksimalt 10 MB per servergemning; store træer
kan kræve optimering. Trævisningen viser op til 7 generationer/ca. 140
knuder ad gangen.

Brug HTTPS, hold PHP og serveren opdaterede, og del ikke levende
personers følsomme oplysninger uden tilladelse. Dette er en første
version, ikke en uafhængigt sikkerhedsrevideret hostingløsning.
