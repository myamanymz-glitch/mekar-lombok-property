<?php
declare(strict_types=1);

/* ---------- Option lists (labels are translated with t()) ---------- */

function ml_types(): array
{
    return ['villa' => 'Villa', 'house' => 'House', 'apartment' => 'Apartment', 'commercial' => 'Commercial', 'land' => 'Land'];
}

function ml_types_plural(): array
{
    return ['villa' => 'Villas', 'house' => 'Houses', 'apartment' => 'Apartments', 'commercial' => 'Commercial', 'land' => 'Land'];
}

/** Company services (English; Indonesian is in i18n.php). [title, short description] */
function ml_services(): array
{
    return [
        ['Land sales & acquisition', 'Buying or selling land, or sourcing plots for a project. We find, check and negotiate.'],
        ['Villa & property sales', 'Villas, homes and commercial property, presented in English and Indonesian to serious buyers.'],
        ['Villa & property rentals', 'Long-stay and yearly leases for villas and houses, with clear terms for both sides.'],
        ['Real estate brokerage', 'We represent owners and buyers, from the first viewing to the final handover.'],
        ['Investment & development advice', 'Where to buy, what you can build and what it may return, before you commit.'],
        ['Legal due diligence', 'Certificate, ownership, zoning and access checked before any money changes hands.'],
        ['Legal consultation', 'Freehold, leasehold, PT PMA and permits, explained in plain words.'],
        ['Contract & transaction support', 'We prepare and review the agreement and stay with you through to the notary.'],
    ];
}

function ml_offers(): array
{
    return ['sale' => 'For Sale', 'lease' => 'For Lease'];
}

function ml_availabilities(): array
{
    return ['available' => 'Available', 'under_offer' => 'Under Offer', 'sold' => 'Sold'];
}

function ml_tenures(): array
{
    return ['freehold' => 'Freehold', 'leasehold' => 'Leasehold'];
}

function ml_certificates(): array
{
    return [
        'shm' => 'SHM (Hak Milik)',
        'shgb' => 'SHGB (Hak Guna Bangunan)',
        'hak_pakai' => 'Hak Pakai',
        'lease_deed' => 'Notarial lease agreement',
        'other' => 'Other',
    ];
}

function ml_zonings(): array
{
    return [
        'tourism' => 'Tourism (pink zone)',
        'residential' => 'Residential (yellow zone)',
        'agricultural' => 'Agricultural (green zone)',
        'commercial' => 'Commercial',
        'mixed' => 'Mixed use',
    ];
}

function ml_price_units(): array
{
    return ['total' => 'Total price', 'per_are' => 'Per are (100 m²)', 'per_year' => 'Per year'];
}

function ml_features(): array
{
    return [
        'pool' => 'Private pool',
        'ocean_view' => 'Ocean view',
        'beachfront' => 'Beachfront',
        'walk_beach' => 'Walk to the beach',
        'mountain_view' => 'Mountain view',
        'ricefield_view' => 'Rice-field view',
        'furnished' => 'Fully furnished',
        'garden' => 'Tropical garden',
        'ac' => 'Air conditioning',
        'open_kitchen' => 'Open kitchen',
        'parking' => 'Parking',
        'staff_room' => 'Staff quarters',
        'security' => '24h security',
        'solar' => 'Solar panels',
        'internet' => 'Fibre internet',
        'road_access' => 'Road access',
        'electricity' => 'Electricity connected',
        'water' => 'Water / well',
        'flat_land' => 'Flat land',
        'sloped_land' => 'Sloping land',
        'rental_license' => 'Rental licence',
    ];
}

function label(array $map, ?string $key): string
{
    return isset($map[(string) $key]) ? t($map[(string) $key]) : '';
}

function availability_label(array $l): string
{
    if (($l['availability'] ?? '') === 'sold' && ($l['offer'] ?? '') === 'lease') {
        return t('Leased');
    }
    return label(ml_availabilities(), $l['availability'] ?? '');
}

/* ---------- Queries ---------- */

const ML_LISTING_COLS = "l.*, a.name AS area_name, a.slug AS area_slug,
    (SELECT file FROM photos p WHERE p.listing_id = l.id ORDER BY p.position, p.id LIMIT 1) AS cover,
    (SELECT COUNT(*) FROM photos p WHERE p.listing_id = l.id) AS photo_count";

/** Total price in IDR used for filtering/sorting (per-are prices x land size, etc.). */
function ml_price_total(int $price, string $unit, ?float $landM2, ?int $years): int
{
    return match ($unit) {
        'per_are' => $landM2 ? (int) round($price * $landM2 / 100) : $price,
        'per_year' => $years ? $price * $years : $price,
        default => $price,
    };
}

function ml_search(array $f, int $page = 1, int $per = 12): array
{
    $w = ['l.published = 1'];
    $p = [];
    if (($f['kind'] ?? '') === 'land') {
        $w[] = "l.type = 'land'";
    } elseif (($f['kind'] ?? '') === 'property') {
        $w[] = "l.type <> 'land'";
    }
    if (!empty($f['type']) && isset(ml_types()[$f['type']])) {
        $w[] = 'l.type = ?';
        $p[] = $f['type'];
    }
    if (!empty($f['area'])) {
        $w[] = 'a.slug = ?';
        $p[] = $f['area'];
    }
    if (!empty($f['offer']) && isset(ml_offers()[$f['offer']])) {
        $w[] = 'l.offer = ?';
        $p[] = $f['offer'];
    }
    if (!empty($f['tenure']) && isset(ml_tenures()[$f['tenure']])) {
        $w[] = 'l.tenure = ?';
        $p[] = $f['tenure'];
    }
    if (!empty($f['min'])) {
        $w[] = 'l.price_total >= ?';
        $p[] = (int) $f['min'];
    }
    if (!empty($f['max'])) {
        $w[] = 'l.price_total > 0 AND l.price_total <= ?';
        $p[] = (int) $f['max'];
    }
    if (!empty($f['beds'])) {
        $w[] = 'l.bedrooms >= ?';
        $p[] = (int) $f['beds'];
    }
    if (!empty($f['land'])) {
        $w[] = 'l.land_m2 >= ?';
        $p[] = (float) $f['land'] * 100;
    }
    if (!empty($f['q'])) {
        $w[] = '(l.title_en LIKE ? OR l.title_id LIKE ? OR l.ref LIKE ? OR l.address LIKE ? OR a.name LIKE ?)';
        $like = '%' . $f['q'] . '%';
        array_push($p, $like, $like, $like, $like, $like);
    }
    $where = implode(' AND ', $w);
    $order = match ($f['sort'] ?? '') {
        'price_asc' => '(l.price_total = 0), l.price_total ASC',
        'price_desc' => 'l.price_total DESC',
        'land_desc' => 'l.land_m2 DESC',
        default => 'l.featured DESC, l.created_at DESC, l.id DESC',
    };
    $from = 'FROM listings l LEFT JOIN areas a ON a.id = l.area_id';
    $total = (int) ml_q("SELECT COUNT(*) $from WHERE $where", $p)->fetchColumn();
    $pages = max(1, (int) ceil($total / $per));
    $page = min(max(1, $page), $pages);
    $rows = ml_q(
        'SELECT ' . ML_LISTING_COLS . " $from WHERE $where ORDER BY (l.availability = 'sold'), $order LIMIT $per OFFSET " . (($page - 1) * $per),
        $p
    )->fetchAll();
    return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
}

function ml_listing_by_slug(string $slug): ?array
{
    $r = ml_q('SELECT ' . ML_LISTING_COLS . ', a.intro_en AS area_intro_en, a.intro_id AS area_intro_id FROM listings l LEFT JOIN areas a ON a.id = l.area_id WHERE l.slug = ?', [$slug])->fetch();
    return $r ?: null;
}

function ml_listing_by_id(int $id): ?array
{
    $r = ml_q('SELECT ' . ML_LISTING_COLS . ' FROM listings l LEFT JOIN areas a ON a.id = l.area_id WHERE l.id = ?', [$id])->fetch();
    return $r ?: null;
}

function ml_listings_where(string $where, array $params = [], string $order = 'l.created_at DESC', int $limit = 6): array
{
    return ml_q('SELECT ' . ML_LISTING_COLS . " FROM listings l LEFT JOIN areas a ON a.id = l.area_id WHERE $where ORDER BY $order LIMIT $limit", $params)->fetchAll();
}

function ml_photos(int $listingId): array
{
    return ml_q('SELECT * FROM photos WHERE listing_id = ? ORDER BY position, id', [$listingId])->fetchAll();
}

function ml_areas(bool $withCounts = false): array
{
    if (!$withCounts) {
        return ml_q('SELECT * FROM areas ORDER BY sort, name')->fetchAll();
    }
    return ml_q("SELECT a.*,
        (SELECT COUNT(*) FROM listings l WHERE l.area_id = a.id AND l.published = 1) AS cnt,
        (SELECT p.file FROM listings l JOIN photos p ON p.listing_id = l.id
            WHERE l.area_id = a.id AND l.published = 1 ORDER BY l.featured DESC, l.created_at DESC, p.position LIMIT 1) AS cover
        FROM areas a ORDER BY a.sort, a.name")->fetchAll();
}

function ml_area_by_slug(string $slug): ?array
{
    $r = ml_q('SELECT * FROM areas WHERE slug = ?', [$slug])->fetch();
    return $r ?: null;
}

function ml_unique_slug(string $title, int $exceptId = 0): string
{
    $base = slugify($title);
    $slug = $base;
    $i = 2;
    while ((int) ml_q('SELECT COUNT(*) FROM listings WHERE slug = ? AND id <> ?', [$slug, $exceptId])->fetchColumn() > 0) {
        $slug = $base . '-' . $i++;
    }
    return $slug;
}

function ml_next_ref(): string
{
    $max = (int) ml_q("SELECT MAX(CAST(SUBSTR(ref, 5) AS INTEGER)) FROM listings WHERE ref LIKE 'MLP-%'")->fetchColumn();
    return sprintf('MLP-%04d', $max + 1);
}

function ml_delete_listing(int $id): void
{
    foreach (ml_photos($id) as $ph) {
        ml_delete_image($ph['file']);
    }
    ml_q('DELETE FROM photos WHERE listing_id = ?', [$id]);
    ml_q('DELETE FROM listings WHERE id = ?', [$id]);
}

/** Short spec items for cards: [icon, text]. */
function ml_specs(array $l): array
{
    $s = [];
    if ($l['type'] !== 'land') {
        if ((int) $l['bedrooms'] > 0) {
            $s[] = ['bed', $l['bedrooms'] . ' ' . t((int) $l['bedrooms'] === 1 ? 'bed' : 'beds')];
        }
        if ((int) $l['bathrooms'] > 0) {
            $s[] = ['bath', $l['bathrooms'] . ' ' . t((int) $l['bathrooms'] === 1 ? 'bath' : 'baths')];
        }
        if ((float) $l['building_m2'] > 0) {
            $s[] = ['home', fmt_m2((float) $l['building_m2'])];
        }
    }
    if ((float) $l['land_m2'] > 0) {
        $s[] = ['land', fmt_land((float) $l['land_m2'])];
    }
    return $s;
}

function listing_url(array $l, ?string $lang = null): string
{
    return url('listing/' . $l['slug'], [], $lang);
}
