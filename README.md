# Mekar Lombok Property

Website for **CV. Mekar Lombok Property**, a property and real estate company in Central Lombok, Indonesia.
Live at [mekarlombokproperty.com](https://mekarlombokproperty.com).

- Villa, house and land listings with search, filters and area pages
- English and Bahasa Indonesia, prices in IDR with an automatic USD guide
- WhatsApp as the main contact channel
- Admin panel (also in English and Indonesian): listings and photos, areas, site texts and contact details, tracking scripts (Google Ads, Analytics, Tag Manager, Meta Pixel), users with admin or editor roles

## Stack

Plain PHP 8.1+ with SQLite, no framework and no build step.
Needs the PHP extensions `pdo_sqlite`, `gd` and `mbstring`.

## Folders

```
public_html/   web root: front controller, CSS, JS, fonts, uploaded photos
private/       everything else, kept outside the web root
  app/         routing, database, listings, admin
  views/       page templates
  config.php   timezone, listings per page, demo data switch
```

## Install

1. Upload the contents of `public_html/` to the web root of the domain.
2. Upload `private/` **next to** `public_html/` (not inside it), so it cannot be reached from the web.
   If the host only allows files inside the web root, put it at `public_html/private/`; the included `.htaccess` blocks access to it.
3. Open `/admin` and create the first login. The database (`private/storage/site.sqlite`) is created automatically.

Not in this repository: the database, uploaded photos (`public_html/uploads/`) and the demo listing photos.

## Local preview

```
php -S 127.0.0.1:8090 -t public_html public_html/index.php
```

Set `MLP_STORAGE=/some/folder` to keep the local database and sessions outside the project folder.
