<?php
declare(strict_types=1);

function ml_public_route(string $path): void
{
    if ($path === '') {
        ml_page_home();
        return;
    }
    if ($path === 'listings') {
        ml_page_listings();
        return;
    }
    if (preg_match('~^listing/([a-z0-9\-]+)$~', $path, $m)) {
        ml_page_listing($m[1]);
        return;
    }
    switch ($path) {
        case 'areas':
            ml_page_areas();
            return;
        case 'about':
            ml_render('about', [], ['title' => t('About us'), 'description' => excerpt(setting_l('about'), 160)]);
            return;
        case 'services':
            ml_render('services', [], ['title' => t('Services'), 'description' => t('Land, villa and property services in Lombok: sales, rentals, brokerage, investment advice, legal checks and contract support.')]);
            return;
        case 'contact':
            ml_render('contact', [], ['title' => t('Contact'), 'description' => t('Talk to us on WhatsApp about villas, houses and land in Lombok.')]);
            return;
        case 'count.json':
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            header('X-Robots-Tag: noindex');
            echo json_encode(['n' => (int) ml_search(ml_listing_filters(), 1, 1)['total']]);
            return;
        case 'sitemap.xml':
            ml_sitemap();
            return;
        case 'robots.txt':
            header('Content-Type: text/plain; charset=utf-8');
            echo "User-agent: *\nDisallow: /admin\nSitemap: " . abs_url(ml_base() . '/sitemap.xml') . "\n";
            return;
    }
    ml_not_found();
}

/** Renders a view inside the public layout. */
function ml_render(string $view, array $vars, array $meta): void
{
    header('Content-Type: text/html; charset=utf-8');
    // Keep the host's page cache (SiteGround Dynamic Cache) from serving old pages after admin edits.
    header('Cache-Control: private, no-cache');
    $content = ml_view($view, $vars);
    echo ml_view('layout', ['content' => $content, 'meta' => $meta, 'view' => $view]);
}

function ml_not_found(): void
{
    http_response_code(404);
    ml_render('404', [], ['title' => t('Page not found'), 'noindex' => true]);
}

function ml_page_home(): void
{
    $featured = ml_listings_where("l.published = 1 AND l.featured = 1 AND l.availability <> 'sold'", [], 'l.created_at DESC', 6);
    if (count($featured) < 3) {
        $featured = ml_listings_where("l.published = 1 AND l.availability <> 'sold'", [], 'l.featured DESC, l.created_at DESC', 6);
    }
    if (count($featured) > 3) {
        $featured = array_slice($featured, 0, count($featured) >= 6 ? 6 : 3); // keep full rows of 3
    }
    $land = ml_listings_where("l.published = 1 AND l.type = 'land' AND l.availability <> 'sold'", [], 'l.created_at DESC', 3);
    $latest = ml_listings_where("l.published = 1 AND l.type <> 'land' AND l.availability <> 'sold'", [], 'l.created_at DESC', 3);

    $counts = [];
    foreach (ml_q("SELECT type, COUNT(*) c FROM listings WHERE published = 1 AND availability <> 'sold' GROUP BY type")->fetchAll() as $r) {
        $counts[$r['type']] = (int) $r['c'];
    }
    $typeCovers = [];
    foreach (array_keys(ml_types()) as $t) {
        $typeCovers[$t] = ml_q("SELECT p.file FROM listings l JOIN photos p ON p.listing_id = l.id
            WHERE l.published = 1 AND l.type = ? ORDER BY l.featured DESC, l.created_at DESC, p.position LIMIT 1", [$t])->fetchColumn() ?: '';
    }
    // Areas with listings first; areas without listings still show (with their standard picture)
    $areas = ml_areas(true);
    usort($areas, fn($x, $y) => ((int) $y['cnt'] > 0) <=> ((int) $x['cnt'] > 0));

    // Two inside/extra photos (not covers) for the "why us" and owner sections
    $extra = ml_q("SELECT p.file FROM photos p JOIN listings l ON l.id = p.listing_id
        WHERE l.published = 1 AND l.type <> 'land' AND p.position = 1
        ORDER BY l.featured DESC, l.id LIMIT 2")->fetchAll(PDO::FETCH_COLUMN);
    // Pictures chosen in Admin -> Settings come first, then listing photos, then the hero picture
    $whyImg = setting('why_image') ?: ($extra[0] ?? ($typeCovers['villa'] ?? '') ?: setting('hero_image'));
    $ctaImg = setting('cta_image') ?: ($extra[1] ?? setting('hero_image'));

    ml_render('home', compact('featured', 'land', 'latest', 'counts', 'typeCovers', 'areas', 'whyImg', 'ctaImg'), [
        'title' => setting('site_name') . ' · ' . setting_l('tagline'),
        'raw_title' => true,
        'description' => setting_l('meta_desc'),
        'image' => setting('hero_image') ? abs_url(thumb_url(setting('hero_image'))) : '', // 800px copy: small enough for WhatsApp link previews
        'hero' => true,
    ]);
}

function ml_listing_filters(): array
{
    $f = [];
    foreach (['kind', 'type', 'area', 'offer', 'tenure', 'min', 'max', 'beds', 'land', 'q', 'sort'] as $k) {
        $v = g($k);
        if ($v !== '') {
            $f[$k] = mb_substr($v, 0, 80);
        }
    }
    if (isset($f['type'])) {
        // A type implies its kind
        $f['kind'] = $f['type'] === 'land' ? 'land' : 'property';
    }
    return $f;
}

function ml_page_listings(): void
{
    $f = ml_listing_filters();
    $page = max(1, (int) g('page', '1'));
    $res = ml_search($f, $page, (int) ml_cfg('per_page', 12));
    $area = !empty($f['area']) ? ml_area_by_slug($f['area']) : null;

    if ($area) {
        $title = t('Property & land in :area', [':area' => $area['name']]);
    } elseif (($f['kind'] ?? '') === 'land') {
        $title = t('Land for sale in Lombok');
    } elseif (!empty($f['type']) && isset(ml_types_plural()[$f['type']])) {
        $title = t(ml_types_plural()[$f['type']]) . ' ' . t('in Lombok');
    } elseif (($f['kind'] ?? '') === 'property') {
        $title = t('Villas & houses in Lombok');
    } else {
        $title = t('All listings');
    }

    // Landing pages (only kind / type / area chosen) point to themselves, so Google can rank
    // "Land for sale in Lombok" or "Property & land in Kuta Mandalika" as pages of their own.
    $noindex = count(array_diff(array_keys($f), ['kind', 'type', 'area'])) > 0;
    $canon = [];
    if (!$noindex) {
        if (in_array(g('kind'), ['property', 'land'], true)) {
            $canon['kind'] = g('kind');
        }
        if (isset(ml_types()[g('type')])) {
            $canon['type'] = g('type');
        }
        if ($area) {
            $canon['area'] = $area['slug'];
        }
        if ($res['page'] > 1) {
            $canon['page'] = $res['page'];
        }
    }

    ml_render('listings', ['f' => $f, 'res' => $res, 'area' => $area, 'heading' => $title], [
        'title' => $title . ($res['page'] > 1 ? ' · ' . t('Page :n', [':n' => $res['page']]) : ''),
        'description' => $area ? L($area, 'intro') : setting_l('meta_desc'),
        'noindex' => $noindex,
        'canonical_query' => http_build_query($canon),
    ]);
}

function ml_page_listing(string $slug): void
{
    $l = ml_listing_by_slug($slug);
    $isAdmin = ml_admin_peek();
    if (!$l || (!(int) $l['published'] && !$isAdmin)) {
        ml_not_found();
        return;
    }
    if (!$isAdmin && !is_bot()) {
        ml_q('UPDATE listings SET views = views + 1 WHERE id = ?', [$l['id']]);
    }
    $photos = ml_photos((int) $l['id']);
    $similar = ml_listings_where(
        "l.published = 1 AND l.id <> ? AND l.availability <> 'sold' AND " . ($l['type'] === 'land' ? "l.type = 'land'" : "l.type <> 'land'"),
        [$l['id']],
        '(l.area_id = ' . (int) $l['area_id'] . ') DESC, l.featured DESC, l.created_at DESC',
        3
    );
    $title = L($l, 'title');
    ml_render('listing', compact('l', 'photos', 'similar', 'isAdmin'), [
        'title' => $title,
        'description' => excerpt(L($l, 'summary') ?: L($l, 'desc'), 160),
        'image' => $l['cover'] ? abs_url(thumb_url($l['cover'])) : '', // 800px copy: small enough for WhatsApp link previews
        'type' => 'product',
        'noindex' => !(int) $l['published'],
    ]);
}

function ml_page_areas(): void
{
    $areas = ml_areas(true);
    ml_render('areas', ['areas' => $areas], [
        'title' => t('Areas of Lombok'),
        'description' => t('Explore Lombok area by area: from Kuta Mandalika and Selong Belanak in the south to Senggigi and the Gili Islands.'),
    ]);
}

function ml_sitemap(): void
{
    header('Content-Type: application/xml; charset=utf-8');
    $o = ml_origin();
    $items = [['', null], ['listings', null], ['listings?kind=property', null], ['listings?kind=land', null], ['areas', null], ['services', null], ['about', null], ['contact', null]];
    foreach (ml_areas(true) as $a) {
        if ((int) $a['cnt'] > 0) {
            $items[] = ['listings?area=' . $a['slug'], null];
        }
    }
    foreach (ml_q('SELECT slug, updated_at FROM listings WHERE published = 1 ORDER BY id DESC')->fetchAll() as $r) {
        $items[] = ['listing/' . $r['slug'], substr((string) $r['updated_at'], 0, 10)];
    }
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
    foreach ($items as [$path, $mod]) {
        $en = $o . ml_base() . '/' . $path;
        $id = $o . ml_base() . '/id/' . $path;
        foreach ([$en, $id] as $loc) {
            echo '<url><loc>' . e($loc) . '</loc>' . ($mod ? '<lastmod>' . e($mod) . '</lastmod>' : '')
                . '<xhtml:link rel="alternate" hreflang="en" href="' . e($en) . '"/>'
                . '<xhtml:link rel="alternate" hreflang="id" href="' . e($id) . '"/></url>' . "\n";
        }
    }
    echo '</urlset>';
}

/** Same page in the other language (keeps the query string). */
function ml_lang_switch_url(string $lang): string
{
    $path = (string) ($GLOBALS['ml_route_path'] ?? '');
    $qs = (string) ($_SERVER['QUERY_STRING'] ?? '');
    return url($path, [], $lang) . ($qs !== '' ? '?' . $qs : '');
}
