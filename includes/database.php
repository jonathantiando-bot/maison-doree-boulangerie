<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

/**
 * Connexion PDO SQLite + migration automatique + seed idempotent.
 */
function getDb(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dataDir = dirname(DB_PATH);
    if (!is_dir($dataDir)) {
        mkdir($dataDir, 0775, true);
    }

    $pdo = new PDO('sqlite:' . DB_PATH, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec('PRAGMA busy_timeout = 5000');

    initSchema($pdo);
    seedDatabaseIfNeeded($pdo);

    return $pdo;
}

function initSchema(PDO $pdo): void
{
    $pdo->exec(<<<SQL
        CREATE TABLE IF NOT EXISTS admins (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            display_name TEXT NOT NULL DEFAULT 'Administrateur',
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            slug TEXT NOT NULL UNIQUE,
            description TEXT NOT NULL DEFAULT '',
            image_path TEXT NOT NULL DEFAULT '',
            sort_order INTEGER NOT NULL DEFAULT 0,
            is_active INTEGER NOT NULL DEFAULT 1,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            category_id INTEGER NOT NULL,
            name TEXT NOT NULL,
            slug TEXT NOT NULL UNIQUE,
            short_description TEXT NOT NULL DEFAULT '',
            description TEXT NOT NULL DEFAULT '',
            weight TEXT NOT NULL DEFAULT '',
            ingredients TEXT NOT NULL DEFAULT '',
            allergens TEXT NOT NULL DEFAULT '',
            price REAL NOT NULL DEFAULT 0,
            promo_price REAL NULL,
            availability TEXT NOT NULL DEFAULT 'available',
            image_path TEXT NOT NULL DEFAULT '',
            is_featured INTEGER NOT NULL DEFAULT 0,
            is_active INTEGER NOT NULL DEFAULT 1,
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
        );

        CREATE TABLE IF NOT EXISTS promotions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            subtitle TEXT NOT NULL DEFAULT '',
            badge_text TEXT NOT NULL DEFAULT 'Offre',
            discount_percent REAL NOT NULL DEFAULT 0,
            category_id INTEGER NULL,
            starts_at TEXT NULL,
            ends_at TEXT NULL,
            is_active INTEGER NOT NULL DEFAULT 1,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
        );

        CREATE TABLE IF NOT EXISTS orders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            reference TEXT NOT NULL UNIQUE,
            customer_name TEXT NOT NULL,
            customer_phone TEXT NOT NULL,
            desired_date TEXT NOT NULL,
            items_json TEXT NOT NULL,
            estimated_total REAL NOT NULL DEFAULT 0,
            currency_symbol TEXT NOT NULL DEFAULT '€',
            instructions TEXT NOT NULL DEFAULT '',
            status TEXT NOT NULL DEFAULT 'new',
            admin_notes TEXT NOT NULL DEFAULT '',
            is_demo INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS settings (
            setting_key TEXT PRIMARY KEY,
            setting_value TEXT NOT NULL DEFAULT '',
            updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS login_attempts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            ip_address TEXT NOT NULL,
            attempted_at INTEGER NOT NULL
        );
        CREATE INDEX IF NOT EXISTS idx_login_attempts_ip_time ON login_attempts(ip_address, attempted_at);
    SQL);
}

function seedDatabaseIfNeeded(PDO $pdo): void
{
    // Admin initial (uniquement si aucun admin n'existe)
    $adminCount = (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
    if ($adminCount === 0) {
        $stmt = $pdo->prepare('INSERT INTO admins (username, password_hash, display_name) VALUES (?, ?, ?)');
        $stmt->execute([
            'admin',
            password_hash('Boulangerie2026!', PASSWORD_BCRYPT),
            'Direction — Maison Dorée',
        ]);
    }

    // Paramètres de marque & coordonnées (clairement marqués comme démonstration personnalisable)
    $defaultSettings = [
        'brand_name' => 'Maison Dorée',
        'brand_monogram' => 'MD',
        'brand_tagline' => 'Boulangerie & Pâtisserie Artisanale au Levain',
        'is_demo_mode' => '1',
        'currency_symbol' => '€',
        'hero_kicker' => 'Fournil artisanal · Fermentation lente au levain naturel',
        'hero_title' => 'Le goût du temps, façonné chaque matin.',
        'hero_subtitle' => 'Des pains de caractère cuits sur sole de pierre, des viennoiseries pur beurre AOP et une pâtisserie fine pensée comme un moment d\'exception.',
        'brand_story_title' => 'L\'exigence du geste, la chaleur de la matière.',
        'brand_story' => 'Née autour d\'un levain vivant et de farines rigoureusement sélectionnées, notre maison (identité de démonstration personnalisable) défend une boulangerie sincère : peu d\'ingrédients, des fermentations longues de 24 à 48 heures et des cuissons dorées sorties du four tout au long de la journée. Chaque création, du pain de campagne aux entremets sur commande, célèbre le vrai goût du blé et du beurre.',
        'whatsapp_enabled' => '1',
        'whatsapp_number' => '33600000000',
        'whatsapp_message' => 'Bonjour, je souhaite obtenir des renseignements ou passer une commande à la boulangerie.',
        'phone' => '+33 1 00 00 00 00 (exemple à personnaliser)',
        'email' => 'contact@exemple-boulangerie.test',
        'address' => '12, Rue des Artisans — Adresse de démonstration à personnaliser',
        'city' => 'Ville à personnaliser',
        'opening_hours' => "Mar – Sam : 07h00 – 19h30\nDim : 07h30 – 13h30\nLun : Fermé",
        'map_lat' => '48.8566',
        'map_lng' => '2.3522',
        'meta_description' => 'Boulangerie et pâtisserie artisanale au levain naturel : pains de campagne, baguettes tradition, viennoiseries pur beurre, pâtisseries fines et commandes personnalisées.',
        'instagram_url' => '',
        'facebook_url' => '',
        'custom_order_lead_time' => '48h à l\'avance recommandées pour les gâteaux et grandes commandes',
    ];

    $checkSetting = $pdo->prepare('SELECT COUNT(*) FROM settings WHERE setting_key = ?');
    $insertSetting = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)');
    foreach ($defaultSettings as $k => $v) {
        $checkSetting->execute([$k]);
        if ((int)$checkSetting->fetchColumn() === 0) {
            $insertSetting->execute([$k, $v]);
        }
    }

    // Catégories
    $catCount = (int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    if ($catCount === 0) {
        $categories = [
            ['Pains artisanaux', 'pains-artisanaux', 'Miches rustiques au levain naturel, croûte caramélisée et mie alvéolée.', 'assets/images/produits/pain-campagne-levain.webp', 1],
            ['Baguettes', 'baguettes', 'Croûte fine et cloquée, façonnage manuel et cuisson sur sole de pierre.', 'assets/images/produits/baguette-tradition.webp', 2],
            ['Viennoiseries', 'viennoiseries', 'Feuilletage pur beurre AOP façonné à froid pour un croustillant incomparable.', 'assets/images/produits/croissant-beurre.webp', 3],
            ['Pâtisseries', 'patisseries', 'Créations individuelles équilibrées, peu sucrées et dressées chaque matin.', 'assets/images/produits/tarte-citron-meringuee.webp', 4],
            ['Gâteaux', 'gateaux', 'Entremets signature et gâteaux de fête disponibles sur commande personnalisée.', 'assets/images/produits/entremet-chocolat-noisette.webp', 5],
            ['Sandwichs', 'sandwichs', 'Pains du jour garnis à la minute de produits frais et savoureux.', 'assets/images/produits/sandwich-baguette-poulet.webp', 6],
        ];
        $stmtCat = $pdo->prepare(
            'INSERT INTO categories (name, slug, description, image_path, sort_order, is_active) VALUES (?, ?, ?, ?, ?, 1)'
        );
        foreach ($categories as $c) {
            $stmtCat->execute($c);
        }
    }

    // Map slug -> id
    $catMap = [];
    foreach ($pdo->query('SELECT id, slug FROM categories') as $row) {
        $catMap[$row['slug']] = (int)$row['id'];
    }

    // 12 produits (1 image strictement unique par produit)
    $prodCount = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
    if ($prodCount === 0) {
        $products = [
            [
                $catMap['pains-artisanaux'],
                'Pain de Campagne au Levain',
                'pain-campagne-levain',
                'Miche rustique fermentée 36h sur levain naturel, croûte dorée et mie crème.',
                'Façonné à la main avec un assemblage de farine de blé T80 et de pointe de seigle, ce pain de campagne repose longuement au froid avant d\'être cuit sur sole de pierre. Il révèle des notes lactées et grillées qui s\'accordent autant au petit-déjeuner qu\'à table.',
                '800 g',
                'Farine de blé T80, levain naturel de blé, farine de seigle, eau filtrée, sel de mer.',
                'Gluten (blé, seigle)',
                4.90,
                null,
                'available',
                'assets/images/produits/pain-campagne-levain.webp',
                1,
                1,
            ],
            [
                $catMap['pains-artisanaux'],
                'Tourte de Seigle aux Noix',
                'pain-seigle-noix',
                'Caractère boisé du seigle marié au croquant des cerneaux de noix torréfiés.',
                'Une miche généreuse à la mie fondante et légèrement ambrée, enrichie de noix torréfiées au four pour sublimer les arômes. Idéale avec un fromage affiné, du beurre demi-sel ou une confiture de figues.',
                '600 g',
                'Farine de seigle T130, farine de blé, levain naturel, cerneaux de noix, eau, sel marin.',
                'Gluten (seigle, blé), fruits à coque (noix)',
                5.80,
                null,
                'available',
                'assets/images/produits/pain-seigle-noix.webp',
                0,
                2,
            ],
            [
                $catMap['baguettes'],
                'Baguette de Tradition',
                'baguette-tradition',
                'Croûte ambrée chantante, grignes nettes et mie souple au goût de noisette.',
                'Élaborée sans additif à partir de farine de tradition française, d\'eau, de sel et d\'une pointe de levain naturel. Fermentation lente de 24 heures pour une digestibilité optimale et des arômes profonds.',
                '250 g',
                'Farine de blé de tradition T65, eau, levain naturel, levure boulangère, sel fin.',
                'Gluten (blé)',
                1.40,
                null,
                'available',
                'assets/images/produits/baguette-tradition.webp',
                1,
                3,
            ],
            [
                $catMap['baguettes'],
                'Baguette aux Graines Torréfiées',
                'baguette-graines',
                'Enrobée d\'un mélange parfumé de lin, sésame, pavot et courge.',
                'Sur notre base de pâte tradition fermentée lentement, nous intégrons et roulons la baguette dans quatre graines préalablement torréfiées. Résultat : une croûte intensément croustillante et une mie moelleuse pleine de caractère.',
                '270 g',
                'Farine de blé T65, graines de lin doré, sésame, pavot bleu, courge, eau, levain, sel.',
                'Gluten (blé), sésame',
                1.80,
                null,
                'available',
                'assets/images/produits/baguette-graines.webp',
                0,
                4,
            ],
            [
                $catMap['viennoiseries'],
                'Croissant Pur Beurre AOP',
                'croissant-beurre',
                'Feuilletage aérien doré au four, cœur fondant et arôme délicat de beurre noisette.',
                'Réalisé sur trois jours avec du beurre de baratte AOP à 84 % de matière grasse. La détrempe au levain doux est tourée avec précision pour offrir un alvéolage régulier, croustillant à l\'extérieur et fondant à l\'intérieur.',
                '75 g',
                'Farine de blé de gruau, beurre AOP Charentes-Poitou, lait entier, sucre, levain doux, sel, œuf (dorure).',
                'Gluten (blé), lait, œufs',
                1.50,
                null,
                'available',
                'assets/images/produits/croissant-beurre.webp',
                1,
                5,
            ],
            [
                $catMap['viennoiseries'],
                'Pain au Chocolat Artisanal',
                'pain-chocolat',
                'Pâte feuilletée pur beurre renfermant deux barres de chocolat noir 60 %.',
                'Un classique élevé au rang de gourmandise de dégustation : feuilletage inversé doré, légère pointe de sel et deux bâtons de chocolat noir fondant au goût intense de cacao.',
                '85 g',
                'Farine de blé de gruau, beurre AOP, chocolat noir 60 % (cacao, sucre, beurre de cacao), lait, sucre, sel, œuf.',
                'Gluten (blé), lait, œufs, soja (traces)',
                1.70,
                null,
                'available',
                'assets/images/produits/pain-chocolat.webp',
                1,
                6,
            ],
            [
                $catMap['patisseries'],
                'Tartelette Citron Meringuée',
                'tarte-citron-meringuee',
                'Pâte sucrée amande, crémeux citron acidulé et meringue italienne caramélisée.',
                'Un jeu de contrastes précis entre le croquant d\'une pâte sucrée vanillée, la vivacité d\'un crémeux au jus de citron frais et la douceur aérienne d\'une meringue italienne délicatement brûlée au chalumeau.',
                '110 g',
                'Citron frais, œufs, beurre, farine de blé, poudre d\'amande, sucre, gousse de vanille.',
                'Gluten (blé), lait, œufs, fruits à coque (amande)',
                4.80,
                null,
                'available',
                'assets/images/produits/tarte-citron-meringuee.webp',
                1,
                7,
            ],
            [
                $catMap['patisseries'],
                'Paris-Brest Noisette',
                'paris-brest-noisette',
                'Couronne de pâte à choux craquante, crème mousseline pralinée et cœur coulant.',
                'Inspiré de la grande tradition pâtissière : un chou légèrement sucré et parsemé de noisettes torréfiées, garni d\'une crème mousseline légère au praliné maison peu sucré et d\'éclats de noisettes caramélisées.',
                '125 g',
                'Farine de blé, beurre, œufs, noisettes torréfiées, lait entier, crème, sucre, fleur de sel.',
                'Gluten (blé), lait, œufs, fruits à coque (noisette)',
                5.40,
                null,
                'available',
                'assets/images/produits/paris-brest-noisette.webp',
                0,
                8,
            ],
            [
                $catMap['gateaux'],
                'Entremet Chocolat Grand Cru',
                'entremet-chocolat-noisette',
                'Mousse chocolat noir 70 %, croustillant praliné et glaçage miroir cacao.',
                'Pensé pour les grandes tables et célébrations (format 6 à 8 parts). Un biscuit moelleux cacao surmonté d\'un feuilleté praliné croquant et d\'une mousse intense au chocolat noir, nappé d\'un glaçage satiné. Commande recommandée 48h à l\'avance.',
                '6–8 parts',
                'Chocolat noir grand cru 70 %, crème liquide entière, praliné noisette, œufs, sucre, cacao pur.',
                'Gluten, lait, œufs, fruits à coque (noisette)',
                38.00,
                null,
                'preorder',
                'assets/images/produits/entremet-chocolat-noisette.webp',
                1,
                9,
            ],
            [
                $catMap['gateaux'],
                'Fraisier Vanille & Pistache',
                'gateau-fraisier-vanille',
                'Fraises fraîches de saison, crème diplomate vanille et biscuit moelleux.',
                'L\'élégance d\'un classique revisité avec légèreté : une crème diplomate infusée à la vanille Bourbon, des fraises fraîches soigneusement calibrées et un biscuit léger amande-pistache. Disponible sur commande (6 à 8 parts).',
                '6–8 parts',
                'Fraises fraîches, crème entière, lait, vanille Bourbon, œufs, poudre d\'amande et pistache, farine, sucre.',
                'Gluten, lait, œufs, fruits à coque (amande, pistache)',
                36.00,
                null,
                'preorder',
                'assets/images/produits/gateau-fraisier-vanille.webp',
                0,
                10,
            ],
            [
                $catMap['sandwichs'],
                'Baguette Poulet Rôti & Estragon',
                'sandwich-baguette-poulet',
                'Baguette croustillante, filet de poulet rôti, crème aux herbes et jeunes pousses.',
                'Assemblé chaque midi dans notre baguette de tradition encore tiède. Poulet mariné puis rôti au four, sauce yaourt-moutarde à l\'estragon frais, pousses croquantes et fines lamelles d\'oignon rouge.',
                '260 g',
                'Baguette de tradition, filet de poulet rôti, yaourt grec, moutarde à l\'ancienne, estragon frais, salade, pickles.',
                'Gluten (blé), lait, moutarde',
                6.90,
                null,
                'available',
                'assets/images/produits/sandwich-baguette-poulet.webp',
                0,
                11,
            ],
            [
                $catMap['sandwichs'],
                'Focaccia Légumes Grillés',
                'sandwich-focaccia-legumes',
                'Focaccia moelleuse au romarin, courgettes et poivrons rôtis, basilic frais.',
                'Une pause végétarienne généreuse dans une focaccia maison à l\'huile d\'olive vierge extra. Garnie de légumes méditerranéens rôtis au thym, fromage frais crémeux et feuilles de basilic fraîchement ciselées.',
                '280 g',
                'Farine de blé, huile d\'olive vierge extra, romarin, courgettes, poivrons rouges, fromage frais, basilic, sel de mer.',
                'Gluten (blé), lait',
                6.50,
                null,
                'available',
                'assets/images/produits/sandwich-focaccia-legumes.webp',
                0,
                12,
            ],
        ];

        $stmtProd = $pdo->prepare(
            'INSERT INTO products (
                category_id, name, slug, short_description, description, weight,
                ingredients, allergens, price, promo_price, availability, image_path,
                is_featured, sort_order, is_active
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)'
        );
        foreach ($products as $p) {
            $stmtProd->execute($p);
        }
    }

    // Promotions de démonstration
    $promoCount = (int)$pdo->query('SELECT COUNT(*) FROM promotions')->fetchColumn();
    if ($promoCount === 0) {
        $stmtPromo = $pdo->prepare(
            'INSERT INTO promotions (title, subtitle, badge_text, discount_percent, category_id, starts_at, ends_at, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, 1)'
        );
        $today = date('Y-m-d');
        $inSixtyDays = date('Y-m-d', strtotime('+60 days'));
        $stmtPromo->execute([
            'Douceur Matinale — Viennoiseries',
            'Profitez de -15 % sur nos croissants et pains au chocolat (offre exemple configurable dans l\'admin).',
            '-15 %',
            15,
            $catMap['viennoiseries'] ?? null,
            $today,
            $inSixtyDays,
        ]);
        $stmtPromo->execute([
            'Célébrations sur Commande',
            'Remise de -10 % sur les gâteaux et entremets réservés 48h à l\'avance (offre exemple configurable).',
            '-10 %',
            10,
            $catMap['gateaux'] ?? null,
            $today,
            $inSixtyDays,
        ]);
    }

    // Commandes exemples de démonstration (clairement identifiées comme démo)
    $orderCount = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    if ($orderCount === 0) {
        $stmtOrder = $pdo->prepare(
            'INSERT INTO orders (
                reference, customer_name, customer_phone, desired_date, items_json,
                estimated_total, currency_symbol, instructions, status, admin_notes, is_demo
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)'
        );
        $items1 = [
            ['product_id' => 1, 'name' => 'Pain de Campagne au Levain', 'unit_price' => 4.90, 'quantity' => 2, 'line_total' => 9.80],
            ['product_id' => 5, 'name' => 'Croissant Pur Beurre AOP', 'unit_price' => 1.28, 'quantity' => 4, 'line_total' => 5.12],
        ];
        $stmtOrder->execute([
            'CMD-DEMO-001',
            '[Exemple démo] Claire M.',
            '+33 6 00 00 00 01',
            date('Y-m-d', strtotime('+2 days')),
            json_encode($items1, JSON_UNESCAPED_UNICODE),
            14.92,
            '€',
            'Retrait souhaité vers 09h00, trancher un des deux pains de campagne.',
            'new',
            'Commande fictive pré-chargée pour illustrer le tableau de bord.',
        ]);

        $items2 = [
            ['product_id' => 9, 'name' => 'Entremet Chocolat Grand Cru', 'unit_price' => 34.20, 'quantity' => 1, 'line_total' => 34.20],
        ];
        $stmtOrder->execute([
            'CMD-DEMO-002',
            '[Exemple démo] Julien R.',
            '+33 6 00 00 00 02',
            date('Y-m-d', strtotime('+4 days')),
            json_encode($items2, JSON_UNESCAPED_UNICODE),
            34.20,
            '€',
            'Inscription discrète « Bon anniversaire » sur plaque chocolat si possible.',
            'confirmed',
            'Exemple de commande confirmée.',
        ]);
    }
}

function getAllSettings(PDO $pdo): array
{
    $out = [];
    foreach ($pdo->query('SELECT setting_key, setting_value FROM settings') as $row) {
        $out[$row['setting_key']] = $row['setting_value'];
    }
    return $out;
}

function getActivePromotions(PDO $pdo): array
{
    $today = date('Y-m-d');
    $stmt = $pdo->prepare(
        'SELECT p.*, c.name AS category_name, c.slug AS category_slug
         FROM promotions p
         LEFT JOIN categories c ON c.id = p.category_id
         WHERE p.is_active = 1
           AND (p.starts_at IS NULL OR p.starts_at = "" OR p.starts_at <= ?)
           AND (p.ends_at IS NULL OR p.ends_at = "" OR p.ends_at >= ?)
         ORDER BY p.id DESC'
    );
    $stmt->execute([$today, $today]);
    return $stmt->fetchAll();
}

function enrichProductsWithPromotions(array $products, array $activePromos): array
{
    $byCategory = [];
    $globalDiscount = 0.0;
    foreach ($activePromos as $promo) {
        $pct = (float)$promo['discount_percent'];
        if ($pct <= 0) {
            continue;
        }
        if (!empty($promo['category_id'])) {
            $cid = (int)$promo['category_id'];
            if (!isset($byCategory[$cid]) || $pct > $byCategory[$cid]['percent']) {
                $byCategory[$cid] = ['percent' => $pct, 'title' => $promo['title'], 'badge' => $promo['badge_text']];
            }
        } elseif ($pct > $globalDiscount) {
            $globalDiscount = $pct;
            $globalMeta = ['percent' => $pct, 'title' => $promo['title'], 'badge' => $promo['badge_text']];
        }
    }

    foreach ($products as &$p) {
        $basePrice = (float)$p['price'];
        $effective = $basePrice;
        $promoBadge = '';
        $promoTitle = '';

        if ($p['promo_price'] !== null && (float)$p['promo_price'] > 0 && (float)$p['promo_price'] < $basePrice) {
            $effective = (float)$p['promo_price'];
            $pct = round((1 - $effective / max(0.01, $basePrice)) * 100);
            $promoBadge = '-' . $pct . ' %';
            $promoTitle = 'Prix promotionnel';
        } elseif (isset($byCategory[(int)$p['category_id']])) {
            $meta = $byCategory[(int)$p['category_id']];
            $effective = round($basePrice * (1 - $meta['percent'] / 100), 2);
            $promoBadge = $meta['badge'] ?: ('-' . (int)$meta['percent'] . ' %');
            $promoTitle = $meta['title'];
        } elseif ($globalDiscount > 0 && isset($globalMeta)) {
            $effective = round($basePrice * (1 - $globalMeta['percent'] / 100), 2);
            $promoBadge = $globalMeta['badge'] ?: ('-' . (int)$globalMeta['percent'] . ' %');
            $promoTitle = $globalMeta['title'];
        }

        $p['price'] = $basePrice;
        $p['effective_price'] = $effective;
        $p['has_promo'] = $effective < $basePrice;
        $p['promo_badge'] = $promoBadge;
        $p['promo_title'] = $promoTitle;
        $p['is_featured'] = (bool)$p['is_featured'];
        $p['is_active'] = (bool)$p['is_active'];
    }
    unset($p);

    return $products;
}

function getGalleryItems(): array
{
    return [
        [
            'src' => 'assets/images/editorial/boutique-interieur.webp',
            'title' => 'L\'atmosphère de la boutique',
            'caption' => 'Pierre claire, bois cintré et lumière matinale autour du comptoir.',
            'theme' => 'boutique',
            'span' => 'wide',
        ],
        [
            'src' => 'assets/images/editorial/savoir-faire-petrissage.webp',
            'title' => 'Façonnage au levain naturel',
            'caption' => 'Pétrissage doux et rabats successifs pour respecter la structure de la pâte.',
            'theme' => 'atelier',
            'span' => 'normal',
        ],
        [
            'src' => 'assets/images/editorial/petit-dejeuner-table.webp',
            'title' => 'L\'instant petit-déjeuner',
            'caption' => 'Croissant feuilleté pur beurre, café fraîchement coulé et tartines dorées.',
            'theme' => 'petit-dejeuner',
            'span' => 'normal',
        ],
        [
            'src' => 'assets/images/editorial/savoir-faire-four.webp',
            'title' => 'Cuisson sur sole de pierre',
            'caption' => 'Les miches sortent chantantes et dorées, portées par une buée maîtrisée.',
            'theme' => 'atelier',
            'span' => 'normal',
        ],
        [
            'src' => 'assets/images/editorial/vitrine-patisseries.webp',
            'title' => 'La vitrine pâtissière',
            'caption' => 'Tartelettes de saison, choux pralinés et entremets dressés chaque matin.',
            'theme' => 'boutique',
            'span' => 'wide',
        ],
        [
            'src' => 'assets/images/produits/croissant-beurre.webp',
            'title' => 'Feuilletage pur beurre',
            'caption' => 'Alvéolage régulier et robe dorée issue de trois jours de travail.',
            'theme' => 'creations',
            'span' => 'normal',
        ],
        [
            'src' => 'assets/images/produits/entremet-chocolat-noisette.webp',
            'title' => 'Entremet chocolat grand cru',
            'caption' => 'Glaçage miroir cacao et praliné noisette croquant pour les grandes occasions.',
            'theme' => 'creations',
            'span' => 'normal',
        ],
        [
            'src' => 'assets/images/produits/pain-campagne-levain.webp',
            'title' => 'Mie alvéolée de campagne',
            'caption' => 'Fermentation lente de 36 heures pour des arômes riches et digestes.',
            'theme' => 'creations',
            'span' => 'normal',
        ],
    ];
}
