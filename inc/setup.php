<?php
declare(strict_types=1);

/**
 * Idempotent schema + first-run content. Safe to call on every request;
 * it exits early once the schema version is current.
 */
function bf_setup(): void
{
    $pdo = DB::pdo();
    $sqlite = DB::isSqlite();
    $pk = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';

    $tables = [
        "CREATE TABLE IF NOT EXISTS admins (
            id $pk,
            username VARCHAR(60) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            name VARCHAR(120) NOT NULL DEFAULT '',
            must_change_password INTEGER NOT NULL DEFAULT 1,
            last_login VARCHAR(30) NULL,
            created_at VARCHAR(30) NOT NULL
        )",
        "CREATE TABLE IF NOT EXISTS settings (
            skey VARCHAR(80) PRIMARY KEY,
            svalue TEXT NULL
        )",
        "CREATE TABLE IF NOT EXISTS packages (
            id $pk,
            type VARCHAR(20) NOT NULL DEFAULT 'holiday',
            name VARCHAR(160) NOT NULL,
            region VARCHAR(80) NOT NULL DEFAULT '',
            duration VARCHAR(80) NOT NULL DEFAULT '',
            route VARCHAR(160) NOT NULL DEFAULT '',
            airline VARCHAR(80) NOT NULL DEFAULT '',
            price_from DECIMAL(10,2) NOT NULL DEFAULT 0,
            price_old DECIMAL(10,2) NULL,
            badge VARCHAR(60) NOT NULL DEFAULT '',
            image VARCHAR(255) NOT NULL DEFAULT '',
            highlights TEXT NULL,
            featured INTEGER NOT NULL DEFAULT 0,
            active INTEGER NOT NULL DEFAULT 1,
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at VARCHAR(30) NOT NULL,
            updated_at VARCHAR(30) NOT NULL
        )",
        "CREATE TABLE IF NOT EXISTS offers (
            id $pk,
            title VARCHAR(160) NOT NULL,
            subtitle VARCHAR(255) NOT NULL DEFAULT '',
            discount_label VARCHAR(40) NOT NULL DEFAULT '',
            description TEXT NULL,
            image VARCHAR(255) NOT NULL DEFAULT '',
            valid_until VARCHAR(20) NULL,
            cta_label VARCHAR(60) NOT NULL DEFAULT 'Enquire now',
            active INTEGER NOT NULL DEFAULT 1,
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at VARCHAR(30) NOT NULL
        )",
        "CREATE TABLE IF NOT EXISTS leads (
            id $pk,
            type VARCHAR(20) NOT NULL DEFAULT 'signup',
            name VARCHAR(120) NOT NULL,
            email VARCHAR(160) NOT NULL,
            phone VARCHAR(40) NOT NULL DEFAULT '',
            city VARCHAR(120) NOT NULL DEFAULT '',
            destination VARCHAR(120) NOT NULL DEFAULT '',
            trip_type VARCHAR(40) NOT NULL DEFAULT '',
            travel_date VARCHAR(40) NOT NULL DEFAULT '',
            travellers VARCHAR(40) NOT NULL DEFAULT '',
            budget VARCHAR(40) NOT NULL DEFAULT '',
            message TEXT NULL,
            passport VARCHAR(40) NOT NULL DEFAULT '',
            status VARCHAR(20) NOT NULL DEFAULT 'new',
            source VARCHAR(60) NOT NULL DEFAULT 'website',
            ip VARCHAR(64) NOT NULL DEFAULT '',
            user_agent VARCHAR(255) NOT NULL DEFAULT '',
            sheet_synced INTEGER NOT NULL DEFAULT 0,
            created_at VARCHAR(30) NOT NULL
        )",
        "CREATE TABLE IF NOT EXISTS gallery (
            id $pk,
            title VARCHAR(160) NOT NULL DEFAULT '',
            image VARCHAR(255) NOT NULL,
            active INTEGER NOT NULL DEFAULT 1,
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at VARCHAR(30) NOT NULL
        )",
        "CREATE TABLE IF NOT EXISTS activity (
            id $pk,
            admin_id INTEGER NULL,
            action VARCHAR(120) NOT NULL,
            detail VARCHAR(255) NOT NULL DEFAULT '',
            created_at VARCHAR(30) NOT NULL
        )",
        "CREATE TABLE IF NOT EXISTS login_attempts (
            id $pk,
            ip VARCHAR(64) NOT NULL,
            username VARCHAR(60) NOT NULL DEFAULT '',
            ok INTEGER NOT NULL DEFAULT 0,
            created_at VARCHAR(30) NOT NULL
        )",
    ];

    foreach ($tables as $sql) {
        $pdo->exec($sql);
    }

    $indexes = [
        'idx_leads_created' => 'leads (created_at)',
        'idx_packages_type' => 'packages (type)',
    ];
    foreach ($indexes as $name => $target) {
        try {
            $pdo->exec($sqlite
                ? "CREATE INDEX IF NOT EXISTS $name ON $target"
                : "CREATE INDEX $name ON $target");
        } catch (Throwable $e) {
            // index already exists
        }
    }

    // Runs before the content check so an imported database that already holds
    // settings (but no admin row) still gets a login.
    bf_ensure_admin();

    if ((int) DB::value("SELECT COUNT(*) FROM settings") > 0) {
        return;
    }

    bf_seed();
}

function bf_ensure_admin(): void
{
    if (DB::one("SELECT id FROM admins LIMIT 1")) {
        return;
    }

    $b = bf_config('bootstrap_admin');
    $password = (string) ($b['password'] ?? '');
    $generated = $password === '';
    if ($generated) {
        $password = bf_random_password();
    }
    DB::insert('admins', [
        'username' => $b['username'],
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'name' => $b['name'],
        'must_change_password' => 1,
        'created_at' => bf_now(),
    ]);
    if ($generated) {
        $file = bf_config('data_dir') . '/first-login.txt';
        @file_put_contents($file, "username: {$b['username']}\npassword: {$password}\n\nSign in at /admin/, change the password, then delete this file.\n");
        @chmod($file, 0600);
    }
}

function bf_seed(): void
{
    $now = bf_now();

    $defaults = [
        'site_name' => 'Australia Brightfly Travel',
        'tagline' => 'Fly. Sail. Explore.',
        'hero_title' => 'Your Journey Starts Here',
        'hero_subtitle' => 'Handpicked holidays, cruises and flight deals from Australia — planned by real people who answer the phone.',
        'hero_image' => 'assets/img/beach.jpg',
        'logo' => 'assets/img/logo.png',
        'favicon' => 'assets/img/logo.png',
        'currency' => 'AUD',
        'phone' => '+61 000 000 000',
        'whatsapp' => '+61 000 000 000',
        'email' => 'info@brightfly.com',
        'address' => 'New South Wales, Australia',
        'abn' => '36 620 122 956',
        'acn' => '620 122 956',
        'since' => '2017',
        'hours_weekdays' => '9am – 6pm',
        'hours_saturday' => '10am – 4pm',
        'hours_sunday' => 'Closed',
        'facebook' => 'https://www.facebook.com/share/1HAwbooqBp/',
        'instagram' => '',
        'topbar_left' => 'Friendly travel help from Australia',
        'topbar_right' => 'Open Monday to Friday · 9am to 6pm',
        'sheet_mode' => 'off',
        'sheet_webhook_url' => '',
        'sheet_webhook_secret' => bin2hex(random_bytes(8)),
        'sheet_id' => '',
        'sheet_tab' => 'Leads',
        'sheet_last_sync' => '',
        'admin_notice' => '',
        'theme_gold' => '#E0A526',
        'theme_sky' => '#7FB6D9',
    ];
    foreach ($defaults as $k => $v) {
        DB::q('INSERT INTO settings (skey, svalue) VALUES (?, ?)', [$k, (string) $v]);
    }

    $holidays = [
        ['Bali, Indonesia', 'Asia', '5 Nights / 6 Days', 1299, 1599, 'bali', 'Most booked', 1,
            ['Ubud rice terraces', 'Kuta Beach day', 'Seminyak sunset dinner', 'Temple tour']],
        ['Baku, Azerbaijan', 'Asia', '6 Nights / 7 Days', 1749, 0, 'sea', '', 0,
            ['Flame Towers', 'Old City (Icherisheher)', 'Gobustan mud volcanoes', 'Caspian Sea walk']],
        ['Thailand', 'Asia', '6 Nights / 7 Days', 1399, 1699, 'beach', 'Save $300', 1,
            ['Phi Phi Islands boat trip', 'Floating markets', 'Grand Palace', 'Thai cooking class']],
        ['Vietnam', 'Asia', '7 Nights / 8 Days', 1499, 0, 'sea', '', 0,
            ['Ha Long Bay cruise', 'Hoi An old town', 'Street food tour', 'Cu Chi Tunnels']],
        ['Fiji', 'Pacific', '5 Nights / 6 Days', 1599, 1899, 'fiji', 'Family favourite', 1,
            ['Island resort stay', 'Snorkelling trip', 'Kava ceremony', 'Beach day']],
        ['New Zealand', 'Pacific', '6 Nights / 7 Days', 1699, 0, 'mountain', '', 0,
            ['Milford Sound', 'Queenstown adventure sports', 'Hobbiton tour', 'Lake Wakatipu']],
        ['Japan', 'Asia', '8 Nights / 9 Days', 2499, 2899, 'japan', 'Cherry blossom', 1,
            ['Mt Fuji day trip', 'Kyoto temples', 'Bullet train ride', 'Tokyo city tour']],
        ['Singapore', 'Asia', '4 Nights / 5 Days', 1099, 0, 'singapore', '', 0,
            ['Gardens by the Bay', 'Sentosa Island', 'Marina Bay light show', 'Night Safari']],
        ['Malaysia', 'Asia', '6 Nights / 7 Days', 1199, 0, 'beach', '', 0,
            ['Petronas Towers', 'Langkawi island hopping', 'Night markets', 'Batu Caves']],
        ['Dubai, UAE', 'Middle East', '5 Nights / 6 Days', 1899, 2199, 'dubai', 'Winter sun', 0,
            ['Burj Khalifa', 'Desert safari', 'Palm Jumeirah', 'Dubai Mall fountain show']],
        ['Maldives', 'Asia', '5 Nights / 6 Days', 2299, 2699, 'fiji', 'Honeymoon', 0,
            ['Overwater villa', 'Snorkelling', 'Private beach dinner', 'Sunset cruise']],
        ['Turkey', 'Europe', '8 Nights / 9 Days', 2099, 0, 'turkey', '', 0,
            ['Cappadocia hot air balloon', 'Hagia Sophia', 'Bosphorus cruise', 'Grand Bazaar']],
    ];

    $cruises = [
        ['Bali, Indonesia', '7–10 Nights', 'Round trip from Singapore', 1149, 'cruise', 'Island hopping, onboard pools and shows, Benoa Bay stop, sea days to relax'],
        ['Fiji', '7 Nights', 'Round trip from Sydney or Brisbane', 1249, 'fiji', 'Private island days, snorkelling, water sports, island culture shows'],
        ['New Zealand', '12 Nights', 'Round trip from Sydney', 1799, 'mountain', 'Milford Sound scenic cruising, Auckland, Bay of Islands, Wellington'],
        ['Japan', '10 Nights', 'Round trip from Tokyo', 1999, 'japan', 'Mt Fuji views, Kyoto shore trip, cherry blossom season sailings, Osaka'],
        ['Malaysia', '5–7 Nights', 'Round trip from Singapore', 899, 'sea', 'Penang food tours, Langkawi beaches, Port Klang for Kuala Lumpur'],
        ['Thailand', '7 Nights', 'Round trip from Singapore', 1049, 'beach', 'Phuket beaches, Bangkok shore trip, Koh Samui, island snorkelling'],
        ['Vietnam', '7–10 Nights', 'Round trip from Singapore', 1099, 'sea', 'Ha Long Bay, Ho Chi Minh City, Da Nang and Hoi An, Nha Trang'],
        ['Singapore', '3–5 Nights', 'Short getaway cruise', 649, 'singapore', 'Onboard entertainment, quick escape, family friendly, great for first timers'],
        ['Dubai, UAE', '7 Nights', 'Round trip from Dubai', 1449, 'dubai', 'Abu Dhabi stop, onboard luxury, desert trip add-ons, warm winter sailing'],
        ['Maldives', '7 Nights', 'Small ship cruise', 1699, 'fiji', 'Private lagoons, snorkelling every day, all-inclusive dining, sunset decks'],
        ['Turkey', '7–10 Nights', 'Mediterranean cruise calling at Istanbul', 1899, 'turkey', 'Hagia Sophia shore trip, Bosphorus views, Greek island stops, Grand Bazaar'],
    ];

    $sort = 10;
    foreach ($holidays as $h) {
        DB::insert('packages', [
            'type' => 'holiday', 'name' => $h[0], 'region' => $h[1], 'duration' => $h[2],
            'route' => '', 'airline' => '',
            'price_from' => $h[3], 'price_old' => $h[4] ?: null, 'badge' => $h[6],
            'image' => 'assets/img/' . $h[5] . '.jpg',
            'highlights' => json_encode($h[8]),
            'featured' => $h[7], 'active' => 1, 'sort_order' => $sort,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $sort += 10;
    }
    $sort = 10;
    foreach ($cruises as $c) {
        DB::insert('packages', [
            'type' => 'cruise', 'name' => $c[0], 'region' => 'Cruise', 'duration' => $c[1],
            'route' => $c[2], 'airline' => '',
            'price_from' => $c[3], 'price_old' => null, 'badge' => '',
            'image' => 'assets/img/' . $c[4] . '.jpg',
            'highlights' => json_encode(array_map('trim', explode(',', $c[5]))),
            'featured' => 0, 'active' => 1, 'sort_order' => $sort,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $sort += 10;
    }

    $flights = [
        ['Qantas', 'Bali', 'Sydney', 649, 'bali'],
        ['Qantas', 'Japan', 'Sydney', 899, 'japan'],
        ['Qantas', 'New Zealand', 'Melbourne', 429, 'mountain'],
        ['Virgin Australia', 'Fiji', 'Brisbane', 559, 'fiji'],
        ['Virgin Australia', 'Bali', 'Melbourne', 619, 'bali'],
        ['Jetstar Airways', 'Thailand', 'Melbourne', 589, 'beach'],
        ['Jetstar Airways', 'Vietnam', 'Sydney', 639, 'sea'],
        ['Jetstar Airways', 'Singapore', 'Perth', 499, 'singapore'],
        ['Qantas', 'Singapore', 'Sydney', 749, 'singapore'],
    ];
    $sort = 10;
    foreach ($flights as $f) {
        DB::insert('packages', [
            'type' => 'flight', 'name' => $f[1], 'region' => 'Flight', 'duration' => 'Return',
            'route' => $f[2] . ' → ' . $f[1], 'airline' => $f[0],
            'price_from' => $f[3], 'price_old' => round($f[3] * 1.42), 'badge' => 'Up to 30% off',
            'image' => 'assets/img/' . $f[4] . '.jpg',
            'highlights' => json_encode(['Return airfare', 'Checked baggage included', 'Flexible date options']),
            'featured' => 0, 'active' => 1, 'sort_order' => $sort,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $sort += 10;
    }

    $offers = [
        ['Cruises — up to 30% off', 'Sail from Australia and nearby ports', '30% OFF', 'Cruise',
            'Limited-time savings on selected sailings. Ask us for the best available cabin price on your dates.', 'cruise-offer', 0, 1],
        ['Flights — up to 30% off', 'Discounted airline tickets from Australia', 'UP TO 30% OFF', 'Flights',
            'Discounted fares on Qantas, Virgin Australia and Jetstar routes. Tell us your dates and we will check the lowest fare.', 'flights', 0, 2],
        ['Holiday packages — save $300', 'Book early and pay less', 'SAVE $300', 'Holiday',
            'Early-bird saving on selected Asia and Pacific holiday packages when you book 60 days ahead.', 'beach', 0, 3],
        ['Family of four — kids stay free', 'Selected Fiji and Bali resorts', 'KIDS FREE', 'Family',
            'Two adults and two children under 12. Subject to resort availability and travel dates.', 'port', 0, 4],
    ];
    foreach ($offers as $o) {
        DB::insert('offers', [
            'title' => $o[0], 'subtitle' => $o[1], 'discount_label' => $o[2], 'cta_label' => $o[3],
            'description' => $o[4], 'image' => 'assets/img/' . $o[5] . '.jpg',
            'valid_until' => '', 'active' => 1, 'sort_order' => $o[7], 'created_at' => $now,
        ]);
    }

    $gallery = [
        ['Island escape', 'fiji'], ['Sunset over the water', 'sea'], ['City lights', 'singapore'],
        ['Mountain air', 'mountain'], ['Ship days', 'cruise-offer'], ['Poolside', 'pool'],
        ['Old streets', 'turkey'], ['Desert views', 'dubai'],
    ];
    $sort = 10;
    foreach ($gallery as $g) {
        DB::insert('gallery', [
            'title' => $g[0], 'image' => 'assets/img/' . $g[1] . '.jpg',
            'active' => 1, 'sort_order' => $sort, 'created_at' => $now,
        ]);
        $sort += 10;
    }

    bf_log(null, 'install', 'First-run content seeded');
}
