# Kodegennemgang – 5.0

Gennemgangen er en udviklerkontrol, ikke en uafhængig sikkerhedsrevision.
Udgangspunktet er den eksisterende GitHub-pakke 4.0. Der er bevaret
PHP/SQLite og klientbaseret JavaScript; ingen nye krav til AI for normal drift.

## Rettelser

| Område | Ændring |
|---|---|
| Import og relationer | Cirkulære anerækker afvises i klient og server. Iterativ algoritme undgår rekursionsfejl på lange anerækker. |
| GEDCOM | Almindelige GEDCOM-datoer konverteres til ISO; omtrentlige datoer bevares. NOTE/CONT/CONC læses, dublerede person-id'er afvises. |
| Kildedata | Ugyldige referencer fjernes ved normalisering, og dokumentationsstatus nedjusteres. Dublerede poster og relationer normaliseres; serveren afviser ugyldige relationer og kildereferencer. |
| Papirkurv og sammenlægning | Dokumentnotater følger den valgte person; gendannelse forsøger at bevare forældretypen. Fejlformede lister i importeret papirkurv normaliseres. |
| Administrator | Sessionens fingeraftryk kontrolleres mod den aktuelle private adgangskodekonfiguration; gamle sessioner skal logge ind igen. |
| Adgang og gemning | Aktuel brugergeneration og rolle kontrolleres på træadgang, inkl. ny kontrol inden skriveoperation. Brugerændringer og logning i samme transaktion. |
| Dokumenter | Eksplicit status, validering af dokumentstørrelse og id'er samt HTML-escaping af tekst. Redigering nulstiller status til kladde. |
| AI | Deaktiveret som standard, kun admin, POST/CSRF, eksplicit samtykke, valideret billedadgang i træet, størrelses-/forespørgselsgrænser; fast endpoint, ingen modelværktøjer. |
| Drift | GitHub Actions udvidet med særskilte PHP-, JS- og SQL-tests. Dockerfil inkluderer ny valideringsfil og curl. |

## Kontroller, gennemført her

- Node-syntakskontrol: alle fem JavaScript-filer bestod.
- Node-modeltest: ni testgrupper bestod, bl.a. legacy-normalisering,
  20.000-leddet graf, datoer, GEDCOM, kildeintegritet, slægtskab,
  dubletscore, escaping, scoped medie-URL, sidegeneratorer,
  sammenlægninger, læserrolle og revisionskonflikt/gemmekø.
- SQLite-modeltest med Python: bestod migration, historikgrænse,
  træisolation, live brugeradgang og AI-forbrugstæller. Den tester
  SQL fra PHP-kilden, men ikke PDO eller PHP-runtime.
- Python-smoketest: syntakskontrol bestod. HTTP-testen blev ikke kørt.

## Inkluderede, endnu ikke udførte kontroller

- PHP-lint og servervalidering (tests/validation-test.php).
- Rigtige HTTP-tests for login, CSRF, revisionskonflikt, cyklus,
  AI deaktiveret/rolle, upload, download, adgang pr. træ, backup,
  deaktivering og administratorsession efter adgangskodeskift.
- CI er konfigureret til at køre ovenstående på PHP 8.2, 8.3 og 8.4.
  Den er ikke kørt på GitHub fra dette miljø.

PHP, fungerende Chromium og Docker var ikke tilgængelige i
udviklingsmiljøet. Der er derfor ikke kørt PHP-lint, integrationstest,
reel browsertest, Docker-build eller live AI-kald. Det betyder, at
PHP-syntaks, serverkonfiguration, visning og ekstern integration
stadig skal bekræftes i et rigtigt driftsmiljø.

## Resterende risici og begrænsninger

- Ingen garanti for fejlfrihed. Med følsomme familieoplysninger skal
  installationen altid testes på en kopi; behold en fuld backup.
- Kun en enkel delmængde af GEDCOM er understøttet. Import kan miste
  felter, som ikke findes i datamodellen. JSON er den bedste native backup.
- JSON-import reparerer visse ugyldige referencer. Ældre træer med
  cirkulære aner kan indlæses, men skal rettes før ny gemning.
- Kontroller, dubletscorer, slægtskabsberegninger og AI-kladder
  er vejledende; ingen automatisk bevisbedømmelse.
- Ekstern AI kan fejllæse historiske håndskrifter og producere ukorrekt
  tekst. Der er ingen lokal OCR-motor. OpenAI API er ikke live-testet.
- Lagret data er ikke krypteret af appen. Brug HTTPS og beskyt private
  mapper samt sikkerhedskopier. Ingen 2FA, offentlig portal eller
  realtids-samarbejde. Store træer skal belastningstestes.
- Ved direkte deling af private arkivlinks, eksterne kort eller AI
  forlader det valgte materiale eventuelt serveren; vurder privatliv.
