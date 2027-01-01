<?php
declare(strict_types=1);

return [
    // Udfyld én af felterne. Et hash fra password_hash() anbefales.
    // Ingen standardadgangskode: appen er låst indtil du har konfigureret den.
    'password_hash' => '',
    'password' => '', // Alternativ: mindst 16 tegn, kun i denne private fil.
    'database' => __DIR__ . '/data/slaegtsbogen.sqlite',
    // Kræv HTTPS ved normal installation. Sæt kun false ved lokal udvikling.
    'require_https' => true,
    // Ændr kun til true, hvis din egen betroede reverse proxy håndhæver HTTPS.
    'behind_https_proxy' => false,
];
