<?php
/*
 * Mekar Lombok Property - basic configuration.
 * Almost everything else (WhatsApp number, USD rate, texts...) is changed in the admin panel:
 *   https://mekarlombokproperty.com/admin  ->  Settings
 */
return [
    // Lombok time (WITA)
    'timezone' => 'Asia/Makassar',

    // The database is created automatically on first visit, in private/storage/site.sqlite.

    // Add the demo listings when the database is first created (you can remove them in Admin -> Settings).
    'seed_demo' => true,

    // Listings per page on the search page.
    'per_page' => 12,
];
