<?php
declare(strict_types=1);

function ml_default_settings(PDO $db): void
{
    $s = [
        'site_name' => 'Mekar Lombok Property',
        'tagline_en' => 'Land, villas and property services in Lombok',
        'tagline_id' => 'Tanah, villa & jasa properti di Lombok',
        'whatsapp' => '6281902122026',
        'phone' => '',
        'email' => 'mekarlombokproperty@gmail.com',
        'address' => 'Desa Mekarsari, Lombok Tengah, Nusa Tenggara Barat, Indonesia',
        'hours_en' => 'Mon – Sat, 08:00 – 18:00 (WITA)',
        'hours_id' => 'Senin – Sabtu, 08.00 – 18.00 WITA',
        'map_query' => '-8.875468,116.177524',
        'map_link' => 'https://goo.gl/maps/wbLR5sp76dH3B6aY9',
        'usd_rate' => '16500',
        'hero_image' => '',
        'hero_title_en' => 'Find your place on Lombok',
        'hero_title_id' => 'Temukan tempat Anda di Lombok',
        'hero_sub_en' => 'Hand-picked villas, homes and land, from the surf beaches of the south to the quiet hills of Senggigi.',
        'hero_sub_id' => 'Villa, rumah, dan tanah pilihan, dari pantai selancar di selatan hingga perbukitan Senggigi yang tenang.',
        'about_en' => 'CV. Mekar Lombok Property is a property and real estate company based in Desa Mekarsari, Central Lombok. We work on one island, and we know it well.

We buy and sell land, sell and rent out villas and houses, and act as the broker between owners and buyers. Alongside that, we advise on investment and development, check the legal status of a property before you commit, and support you through the contract and the transaction itself.

Our aim is simple: to connect property owners, buyers, investors and developers through professional service, transparent transactions and local knowledge you can trust.',
        'about_id' => 'CV. Mekar Lombok Property adalah perusahaan properti dan real estate yang berkantor di Desa Mekarsari, Lombok Tengah. Kami hanya fokus di Lombok, dan kami mengenal pulau ini dengan baik.

Layanan kami meliputi jual beli tanah, penjualan dan penyewaan villa maupun rumah, serta jasa perantara antara pemilik dan pembeli. Kami juga memberikan konsultasi investasi dan pengembangan, memeriksa legalitas properti sebelum Anda memutuskan, dan mendampingi proses kontrak hingga transaksi selesai.

Tujuan kami sederhana: mempertemukan pemilik properti, pembeli, investor, dan pengembang melalui layanan yang profesional, transaksi yang transparan, dan pemahaman lokal yang bisa dipercaya.',
        'meta_desc_en' => 'Villas, houses and land for sale and lease in Lombok, Indonesia. Freehold and leasehold listings in Kuta Mandalika, Selong Belanak, Senggigi, Gili Islands and more.',
        'meta_desc_id' => 'Villa, rumah, dan tanah dijual dan disewakan di Lombok. Listing hak milik dan hak sewa di Kuta Mandalika, Selong Belanak, Senggigi, Gili, dan lainnya.',
        'instagram' => '',
        'facebook' => '',
        'youtube' => '',
        'tiktok' => '',
    ];
    $st = $db->prepare('INSERT OR IGNORE INTO settings(k, v) VALUES(?, ?)');
    foreach ($s as $k => $v) {
        $st->execute([$k, $v]);
    }

    $areas = [
        ['Kuta Mandalika', 'South Lombok', 'The heart of South Lombok: white-sand bays, world-class surf and the Mandalika circuit. The most active villa market on the island.', 'Jantung Lombok Selatan: teluk berpasir putih, ombak kelas dunia, dan sirkuit Mandalika. Pasar villa paling aktif di pulau ini.'],
        ['Selong Belanak', 'South Lombok', 'A wide, calm crescent beach with rolling green hills, popular with families and beginner surfers.', 'Pantai lengkung yang luas dan tenang dengan bukit hijau, favorit keluarga dan peselancar pemula.'],
        ['Tanjung Aan', 'South Lombok', 'Twin bays with powder-soft sand east of Kuta. Prime beachfront and hillside land.', 'Dua teluk dengan pasir halus di timur Kuta. Tanah tepi pantai dan perbukitan yang premium.'],
        ['Gerupuk', 'South Lombok', 'A fishing village on a sheltered bay, known for its surf breaks and dramatic sea-view hills.', 'Desa nelayan di teluk yang terlindung, terkenal dengan ombak dan bukit berpemandangan laut.'],
        ['Mawun', 'South Lombok', 'A quiet horseshoe bay west of Kuta, surrounded by protected hills.', 'Teluk berbentuk tapal kuda yang tenang di barat Kuta, dikelilingi perbukitan.'],
        ['Ekas Bay', 'East Lombok', 'Remote and peaceful, with clifftop views across the bay to Sumbawa.', 'Terpencil dan damai, dengan pemandangan tebing ke arah Sumbawa.'],
        ['Senggigi', 'West Lombok', 'Lombok\'s original resort coast: sunset views over Bali, restaurants and easy access to Mataram.', 'Pesisir wisata pertama di Lombok: pemandangan matahari terbenam ke arah Bali, restoran, dan dekat Mataram.'],
        ['Sekotong', 'Southwest Lombok', 'Untouched white beaches and the southern Gilis. Large land plots at early-stage prices.', 'Pantai putih yang masih alami dan gili-gili selatan. Lahan luas dengan harga tahap awal.'],
        ['Gili Islands', 'North West Lombok', 'Car-free islands with turquoise water. Strong rental demand all year.', 'Pulau bebas kendaraan bermotor dengan air biru toska. Permintaan sewa tinggi sepanjang tahun.'],
        ['Mataram', 'City', 'The provincial capital: schools, hospitals, shopping and everyday family life.', 'Ibu kota provinsi: sekolah, rumah sakit, pusat belanja, dan kehidupan keluarga sehari-hari.'],
    ];
    $st = $db->prepare('INSERT OR IGNORE INTO areas(name, slug, region, intro_en, intro_id, sort) VALUES(?, ?, ?, ?, ?, ?)');
    foreach ($areas as $i => $a) {
        $st->execute([$a[0], slugify($a[0]), $a[1], $a[2], $a[3], $i + 1]);
    }
}

function ml_seed_demo(PDO $db): void
{
    $dir = ML_PRIVATE . '/demo-photos';
    if (!is_dir($dir) || !defined('ML_PUBLIC')) {
        return;
    }
    @set_time_limit(180);
    $saved = [];
    $photo = function (string $n) use ($dir, &$saved): ?string {
        if (!isset($saved[$n])) {
            $f = $dir . '/' . $n . '.jpg';
            $saved[$n] = is_file($f) ? ml_save_image($f, 'listings', 1800) : null;
        }
        return $saved[$n];
    };

    // Homepage hero
    $hero = is_file($dir . '/12.jpg') ? ml_save_image($dir . '/12.jpg', 'site', 2200) : null;
    if ($hero) {
        $db->prepare("INSERT OR REPLACE INTO settings(k, v) VALUES('hero_image', ?)")->execute([$hero]);
    }

    $areaId = function (string $name) use ($db): ?int {
        $st = $db->prepare('SELECT id FROM areas WHERE slug = ?');
        $st->execute([slugify($name)]);
        $id = $st->fetchColumn();
        return $id ? (int) $id : null;
    };

    $demo = [
        [
            'title_en' => 'Modern 3-Bedroom Pool Villa near Kuta Beach',
            'title_id' => 'Villa Modern 3 Kamar dengan Kolam Renang dekat Pantai Kuta',
            'type' => 'villa', 'offer' => 'sale', 'area' => 'Kuta Mandalika', 'featured' => 1,
            'price' => 4200000000, 'price_unit' => 'total', 'tenure' => 'leasehold', 'lease_years' => 25, 'certificate' => 'lease_deed', 'zoning' => 'tourism',
            'land_m2' => 400, 'building_m2' => 250, 'bedrooms' => 3, 'bathrooms' => 3, 'year_built' => 2024,
            'lat' => -8.8895, 'lng' => 116.2810, 'address' => 'Jl. Pariwisata Pantai Kuta, Kuta, Lombok Tengah',
            'features' => 'pool,furnished,garden,ac,open_kitchen,parking,walk_beach,internet,rental_license',
            'summary_en' => 'A light-filled villa five minutes from Kuta beach, finished in 2024 and ready to rent out.',
            'summary_id' => 'Villa terang lima menit dari Pantai Kuta, selesai dibangun 2024 dan siap disewakan.',
            'desc_en' => "Set on a quiet lane just behind Kuta's main road, this modern villa opens fully onto a 10-metre pool and a tropical garden. The open-plan living area, kitchen and dining space flow out to a shaded terrace.\n\nAll three bedrooms have their own bathroom, air conditioning and built-in wardrobes. The villa is sold fully furnished with an active rental licence, so it can earn income from day one.\n\nThe lease runs for 25 years with an option to extend.",
            'desc_id' => "Berada di jalan yang tenang tepat di belakang jalan utama Kuta, villa modern ini terbuka penuh ke kolam renang 10 meter dan taman tropis. Ruang keluarga, dapur, dan ruang makan menyatu dengan teras yang teduh.\n\nKetiga kamar tidur memiliki kamar mandi sendiri, AC, dan lemari tanam. Villa dijual lengkap dengan perabot dan izin sewa yang aktif, sehingga bisa langsung menghasilkan.\n\nMasa sewa 25 tahun dengan opsi perpanjangan.",
            'photos' => ['01', '13', '12'],
        ],
        [
            'title_en' => 'Ocean-View Hillside Villa, Selong Belanak',
            'title_id' => 'Villa Perbukitan dengan Pemandangan Laut, Selong Belanak',
            'type' => 'villa', 'offer' => 'sale', 'area' => 'Selong Belanak', 'featured' => 1,
            'price' => 7500000000, 'price_unit' => 'total', 'tenure' => 'freehold', 'certificate' => 'shm', 'zoning' => 'tourism',
            'land_m2' => 1200, 'building_m2' => 380, 'bedrooms' => 4, 'bathrooms' => 4, 'year_built' => 2023,
            'lat' => -8.8705, 'lng' => 116.1640, 'address' => 'Selong Belanak, Praya Barat, Lombok Tengah',
            'features' => 'pool,ocean_view,furnished,garden,ac,open_kitchen,parking,staff_room,solar',
            'summary_en' => 'Four-bedroom villa with an infinity pool looking over Selong Belanak bay.',
            'summary_id' => 'Villa empat kamar dengan kolam infinity menghadap teluk Selong Belanak.',
            'desc_en' => "High on the hill above Selong Belanak, this villa has one of the best views on the south coast. The infinity pool lines up with the bay, and every bedroom faces the ocean.\n\nThe 12-are plot (freehold, SHM) includes a separate staff house, solar panels and space for a second building.",
            'desc_id' => "Berada tinggi di bukit atas Selong Belanak, villa ini memiliki salah satu pemandangan terbaik di pesisir selatan. Kolam infinity sejajar dengan teluk, dan setiap kamar menghadap laut.\n\nLahan 12 are (hak milik, SHM) dilengkapi rumah staf terpisah, panel surya, dan ruang untuk bangunan kedua.",
            'photos' => ['05', '13', '02'],
        ],
        [
            'title_en' => 'Beachfront Land 25 Are, Tanjung Aan',
            'title_id' => 'Tanah Tepi Pantai 25 Are, Tanjung Aan',
            'type' => 'land', 'offer' => 'sale', 'area' => 'Tanjung Aan', 'featured' => 1,
            'price' => 350000000, 'price_unit' => 'per_are', 'tenure' => 'freehold', 'certificate' => 'shm', 'zoning' => 'tourism',
            'land_m2' => 2500, 'lat' => -8.9085, 'lng' => 116.3215, 'address' => 'Tanjung Aan, Pujut, Lombok Tengah',
            'features' => 'beachfront,ocean_view,road_access,electricity,flat_land',
            'summary_en' => 'Rare flat beachfront plot with direct sand access and a tourism zoning.',
            'summary_id' => 'Kavling tepi pantai datar yang langka, akses langsung ke pasir dan zonasi pariwisata.',
            'desc_en' => "A flat, 25-are beachfront plot on one of Lombok's most beautiful bays. The land has a clean SHM certificate, tourism (pink) zoning, a paved access road and electricity at the boundary.\n\nIdeal for a boutique hotel, beach club or private estate.",
            'desc_id' => "Kavling tepi pantai datar seluas 25 are di salah satu teluk terindah di Lombok. Sertifikat SHM bersih, zonasi pariwisata (pink), akses jalan aspal, dan listrik sudah sampai di batas tanah.\n\nCocok untuk hotel butik, beach club, atau hunian pribadi.",
            'photos' => ['08', '20'],
        ],
        [
            'title_en' => 'Rice-Field View Land 10 Are, Kuta Outskirts',
            'title_id' => 'Tanah 10 Are View Sawah, Pinggiran Kuta',
            'type' => 'land', 'offer' => 'sale', 'area' => 'Kuta Mandalika', 'featured' => 0,
            'price' => 95000000, 'price_unit' => 'per_are', 'tenure' => 'freehold', 'certificate' => 'shm', 'zoning' => 'residential',
            'land_m2' => 1000, 'lat' => -8.8720, 'lng' => 116.2900, 'address' => 'Desa Sengkol, Pujut, Lombok Tengah',
            'features' => 'ricefield_view,mountain_view,road_access,electricity,water,flat_land',
            'summary_en' => 'Peaceful plot with open rice-field views, 10 minutes from Kuta.',
            'summary_id' => 'Kavling tenang dengan pemandangan sawah terbuka, 10 menit dari Kuta.',
            'desc_en' => "A flat, ready-to-build plot overlooking green rice fields and the hills behind Kuta. Residential (yellow) zoning, electricity and a well nearby.\n\nA good size for a private home or two small rental villas.",
            'desc_id' => "Kavling datar siap bangun menghadap sawah hijau dan perbukitan di belakang Kuta. Zonasi permukiman (kuning), listrik dan sumur di dekat lokasi.\n\nUkuran yang pas untuk rumah pribadi atau dua villa sewa kecil.",
            'photos' => ['07'],
        ],
        [
            'title_en' => 'Family House with Garden, Mataram',
            'title_id' => 'Rumah Keluarga dengan Taman, Mataram',
            'type' => 'house', 'offer' => 'sale', 'area' => 'Mataram', 'featured' => 0,
            'price' => 1850000000, 'price_unit' => 'total', 'tenure' => 'freehold', 'certificate' => 'shm', 'zoning' => 'residential',
            'land_m2' => 300, 'building_m2' => 210, 'bedrooms' => 3, 'bathrooms' => 2, 'year_built' => 2019,
            'lat' => -8.5850, 'lng' => 116.1050, 'address' => 'Cakranegara, Mataram',
            'features' => 'garden,ac,parking,security,internet',
            'summary_en' => 'A modern two-storey family home in a quiet, secure neighbourhood.',
            'summary_id' => 'Rumah keluarga dua lantai yang modern di lingkungan yang tenang dan aman.',
            'desc_en' => "Close to international schools, hospitals and shopping, this two-storey house is made for everyday family life. Three bedrooms, a home office corner, a covered carport for two cars and a private garden.\n\nFreehold with SHM certificate.",
            'desc_id' => "Dekat sekolah internasional, rumah sakit, dan pusat belanja, rumah dua lantai ini cocok untuk kehidupan keluarga sehari-hari. Tiga kamar tidur, sudut kerja, carport untuk dua mobil, dan taman pribadi.\n\nHak milik dengan sertifikat SHM.",
            'photos' => ['14', '04'],
        ],
        [
            'title_en' => 'Boutique Resort with 8 Bungalows, Gili Trawangan',
            'title_id' => 'Resor Butik dengan 8 Bungalow, Gili Trawangan',
            'type' => 'commercial', 'offer' => 'sale', 'area' => 'Gili Islands', 'featured' => 1,
            'price' => 18000000000, 'price_unit' => 'total', 'tenure' => 'leasehold', 'lease_years' => 30, 'certificate' => 'lease_deed', 'zoning' => 'tourism',
            'land_m2' => 1800, 'building_m2' => 900, 'bedrooms' => 8, 'bathrooms' => 8, 'year_built' => 2018,
            'lat' => -8.3510, 'lng' => 116.0390, 'address' => 'Gili Trawangan, Pemenang, Lombok Utara',
            'features' => 'pool,furnished,garden,ac,walk_beach,internet,rental_license,staff_room',
            'summary_en' => 'Operating resort with restaurant, pool and strong year-round occupancy.',
            'summary_id' => 'Resor yang sudah beroperasi dengan restoran, kolam renang, dan okupansi tinggi sepanjang tahun.',
            'desc_en' => "A running business on Lombok's most famous island: eight air-conditioned bungalows around a central pool, a restaurant and bar, and staff housing. Two minutes on foot to the beach.\n\nSold as a going concern with a 30-year lease, licences and booking accounts. Financials are available on request.",
            'desc_id' => "Bisnis yang sudah berjalan di pulau paling terkenal di Lombok: delapan bungalow ber-AC mengelilingi kolam renang, restoran dan bar, serta mes staf. Dua menit jalan kaki ke pantai.\n\nDijual sebagai usaha berjalan dengan masa sewa 30 tahun, izin, dan akun pemesanan. Laporan keuangan tersedia atas permintaan.",
            'photos' => ['09', '19', '12'],
        ],
        [
            'title_en' => 'Contemporary 2-Bedroom Villa, Senggigi',
            'title_id' => 'Villa Kontemporer 2 Kamar, Senggigi',
            'type' => 'villa', 'offer' => 'sale', 'area' => 'Senggigi', 'featured' => 0,
            'price' => 2900000000, 'price_unit' => 'total', 'tenure' => 'freehold', 'certificate' => 'shm', 'zoning' => 'residential',
            'land_m2' => 350, 'building_m2' => 160, 'bedrooms' => 2, 'bathrooms' => 2, 'year_built' => 2022,
            'lat' => -8.4950, 'lng' => 116.0450, 'address' => 'Batu Layar, Senggigi, Lombok Barat',
            'features' => 'pool,furnished,ac,open_kitchen,parking,ocean_view',
            'summary_en' => 'Compact, stylish villa with sunset views towards Bali.',
            'summary_id' => 'Villa ringkas dan bergaya dengan pemandangan matahari terbenam ke arah Bali.',
            'desc_en' => "A low-maintenance villa with clean lines, a plunge pool and a roof terrace made for sunsets over the Lombok Strait.\n\nWalking distance to Senggigi's restaurants and 30 minutes to Mataram.",
            'desc_id' => "Villa minim perawatan dengan desain bersih, kolam renang kecil, dan teras atap untuk menikmati matahari terbenam di Selat Lombok.\n\nBisa jalan kaki ke restoran Senggigi dan 30 menit ke Mataram.",
            'photos' => ['03', '12', '13'],
        ],
        [
            'title_en' => 'Hilltop Land with 180° Sea View, Gerupuk',
            'title_id' => 'Tanah Puncak Bukit View Laut 180°, Gerupuk',
            'type' => 'land', 'offer' => 'sale', 'area' => 'Gerupuk', 'featured' => 0,
            'price' => 120000000, 'price_unit' => 'per_are', 'tenure' => 'freehold', 'certificate' => 'shm', 'zoning' => 'tourism',
            'land_m2' => 5000, 'lat' => -8.9120, 'lng' => 116.3470, 'address' => 'Gerupuk, Pujut, Lombok Tengah',
            'features' => 'ocean_view,sloped_land,road_access',
            'summary_en' => 'Half a hectare on the ridge above Gerupuk bay, perfect for a villa complex.',
            'summary_id' => 'Setengah hektar di punggung bukit atas teluk Gerupuk, cocok untuk kompleks villa.',
            'desc_en' => "Panoramic views over Gerupuk bay and the surf breaks. Gently sloping land that allows several villas to share the view.\n\nAccess by a compacted road; electricity is 300 m away.",
            'desc_id' => "Pemandangan panorama ke teluk Gerupuk dan titik-titik selancar. Tanah berkontur landai sehingga beberapa villa bisa menikmati pemandangan yang sama.\n\nAkses jalan tanah yang sudah dipadatkan; listrik berjarak 300 m.",
            'photos' => ['16', '20'],
        ],
        [
            'title_en' => 'Luxury 5-Bedroom Estate, Senggigi Hills',
            'title_id' => 'Hunian Mewah 5 Kamar, Perbukitan Senggigi',
            'type' => 'villa', 'offer' => 'sale', 'area' => 'Senggigi', 'featured' => 1,
            'price' => 12500000000, 'price_unit' => 'total', 'tenure' => 'freehold', 'certificate' => 'shm', 'zoning' => 'residential',
            'land_m2' => 2000, 'building_m2' => 620, 'bedrooms' => 5, 'bathrooms' => 6, 'year_built' => 2021,
            'lat' => -8.4800, 'lng' => 116.0480, 'address' => 'Senggigi Hills, Batu Layar, Lombok Barat',
            'features' => 'pool,ocean_view,furnished,garden,ac,open_kitchen,parking,staff_room,security,solar,internet',
            'summary_en' => 'A private estate with a 20-metre pool, gym and panoramic sea views.',
            'summary_id' => 'Hunian pribadi dengan kolam 20 meter, gym, dan pemandangan laut panorama.',
            'desc_en' => "Designed by an award-winning architect, this estate combines tropical modern design with complete privacy. Five en-suite bedrooms, a cinema room, gym and a 20-metre pool overlooking the sea.\n\nThe 20-are freehold plot is fully landscaped with mature trees.",
            'desc_id' => "Dirancang oleh arsitek pemenang penghargaan, hunian ini memadukan desain tropis modern dengan privasi penuh. Lima kamar dengan kamar mandi dalam, ruang bioskop, gym, dan kolam 20 meter menghadap laut.\n\nLahan hak milik 20 are dengan taman yang sudah tertata dan pohon-pohon besar.",
            'photos' => ['11', '13', '01', '12'],
        ],
        [
            'title_en' => 'Villa for Long-Term Lease, Ekas Bay',
            'title_id' => 'Villa Disewakan Jangka Panjang, Teluk Ekas',
            'type' => 'villa', 'offer' => 'lease', 'area' => 'Ekas Bay', 'featured' => 0,
            'price' => 180000000, 'price_unit' => 'per_year', 'tenure' => 'leasehold', 'lease_years' => 5, 'certificate' => 'lease_deed', 'zoning' => 'tourism',
            'land_m2' => 600, 'building_m2' => 180, 'bedrooms' => 2, 'bathrooms' => 2, 'year_built' => 2020,
            'lat' => -8.8660, 'lng' => 116.4400, 'address' => 'Ekas, Jerowaru, Lombok Timur',
            'features' => 'pool,ocean_view,furnished,ac,garden,solar',
            'summary_en' => 'Clifftop villa available for a minimum 5-year lease.',
            'summary_id' => 'Villa di atas tebing, disewakan minimal 5 tahun.',
            'desc_en' => "Peaceful clifftop living with views across Ekas Bay. Two bedrooms, a pool and a large deck.\n\nAvailable for a minimum lease of 5 years, paid yearly.",
            'desc_id' => "Hunian tenang di atas tebing dengan pemandangan Teluk Ekas. Dua kamar tidur, kolam renang, dan dek yang luas.\n\nDisewakan minimal 5 tahun, dibayar per tahun.",
            'photos' => ['02', '13'],
        ],
        [
            'title_en' => 'Sekotong Bay Land, 1.2 Hectare',
            'title_id' => 'Tanah Teluk Sekotong, 1,2 Hektar',
            'type' => 'land', 'offer' => 'sale', 'area' => 'Sekotong', 'featured' => 0,
            'price' => 45000000, 'price_unit' => 'per_are', 'tenure' => 'freehold', 'certificate' => 'shm', 'zoning' => 'tourism',
            'land_m2' => 12000, 'lat' => -8.7450, 'lng' => 115.9400, 'address' => 'Sekotong Barat, Lombok Barat',
            'features' => 'ocean_view,walk_beach,road_access,flat_land',
            'summary_en' => 'Large plot near the southern Gilis, ideal for an eco-resort.',
            'summary_id' => 'Lahan luas dekat gili-gili selatan, ideal untuk eco-resort.',
            'desc_en' => "1.2 hectares of mostly flat land a short walk from a white-sand beach in Sekotong. Views to Gili Nanggu and Gili Sudak.\n\nAn early-stage area with strong growth potential.",
            'desc_id' => "Lahan 1,2 hektar yang sebagian besar datar, dekat pantai berpasir putih di Sekotong. Pemandangan ke Gili Nanggu dan Gili Sudak.\n\nKawasan tahap awal dengan potensi pertumbuhan tinggi.",
            'photos' => ['20', '07'],
        ],
        [
            'title_en' => 'Pool Villa, Mawun',
            'title_id' => 'Villa dengan Kolam Renang, Mawun',
            'type' => 'villa', 'offer' => 'sale', 'area' => 'Mawun', 'featured' => 0, 'availability' => 'sold',
            'price' => 3600000000, 'price_unit' => 'total', 'tenure' => 'leasehold', 'lease_years' => 30, 'certificate' => 'lease_deed', 'zoning' => 'tourism',
            'land_m2' => 500, 'building_m2' => 200, 'bedrooms' => 3, 'bathrooms' => 3, 'year_built' => 2021,
            'lat' => -8.9060, 'lng' => 116.2350, 'address' => 'Mawun, Pujut, Lombok Tengah',
            'features' => 'pool,furnished,garden,ac,walk_beach',
            'summary_en' => 'Recently sold. Contact us for similar villas near Mawun.',
            'summary_id' => 'Baru saja terjual. Hubungi kami untuk villa serupa di sekitar Mawun.',
            'desc_en' => "A Mediterranean-style villa a few minutes from Mawun beach.\n\nThis villa has been sold. Send us a WhatsApp message and we will show you similar properties.",
            'desc_id' => "Villa bergaya Mediterania beberapa menit dari Pantai Mawun.\n\nVilla ini sudah terjual. Kirim pesan WhatsApp dan kami akan menunjukkan properti serupa.",
            'photos' => ['19', '06'],
        ],
    ];

    $ins = $db->prepare('INSERT INTO listings (ref, slug, published, availability, offer, type, area_id, address, lat, lng,
        title_en, title_id, summary_en, summary_id, desc_en, desc_id, price, price_unit, price_total, tenure, lease_years,
        certificate, zoning, land_m2, building_m2, bedrooms, bathrooms, year_built, features, featured, is_demo, views, created_at, updated_at)
        VALUES (?, ?, 1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?)');
    $ph = $db->prepare('INSERT INTO photos (listing_id, file, position, created_at) VALUES (?, ?, ?, ?)');

    $n = count($demo);
    foreach ($demo as $i => $d) {
        $created = date('Y-m-d H:i:s', time() - ($n - $i) * 86400 * 3);
        $total = ml_price_total((int) $d['price'], $d['price_unit'], $d['land_m2'] ?? null, $d['lease_years'] ?? null);
        $ins->execute([
            sprintf('MLP-%04d', $i + 1), slugify($d['title_en']), $d['availability'] ?? 'available', $d['offer'], $d['type'],
            $areaId($d['area']), $d['address'], $d['lat'], $d['lng'],
            $d['title_en'], $d['title_id'], $d['summary_en'], $d['summary_id'], $d['desc_en'], $d['desc_id'],
            $d['price'], $d['price_unit'], $total, $d['tenure'], $d['lease_years'] ?? null,
            $d['certificate'], $d['zoning'], $d['land_m2'] ?? null, $d['building_m2'] ?? null, $d['bedrooms'] ?? null,
            $d['bathrooms'] ?? null, $d['year_built'] ?? null, $d['features'], $d['featured'], random_int(20, 400), $created, $created,
        ]);
        $id = (int) $db->lastInsertId();
        foreach ($d['photos'] as $pos => $code) {
            $file = $photo($code);
            if ($file) {
                // Each listing gets its own copy so deleting one listing never breaks another.
                $copy = 'listings/' . pathinfo($file, PATHINFO_FILENAME) . '-' . $id . '.jpg';
                @copy(ML_PUBLIC . '/uploads/' . $file, ML_PUBLIC . '/uploads/' . $copy);
                @copy(ML_PUBLIC . '/uploads/' . ml_thumb_name($file), ML_PUBLIC . '/uploads/' . ml_thumb_name($copy));
                $ph->execute([$id, $copy, $pos, $created]);
            }
        }
    }
    // Remove the shared originals (each listing now has its own copy).
    foreach ($saved as $file) {
        ml_delete_image($file);
    }
}
