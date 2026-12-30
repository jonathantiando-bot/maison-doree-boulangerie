<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/database.php';

sendSecurityHeaders();

$pdo = getDb();
$settings = getAllSettings($pdo);
$activePromos = getActivePromotions($pdo);

$categories = $pdo->query(
    'SELECT c.*, COUNT(CASE WHEN p.is_active = 1 THEN 1 END) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id
     WHERE c.is_active = 1
     GROUP BY c.id
     ORDER BY c.sort_order ASC, c.name ASC'
)->fetchAll();
foreach ($categories as &$cat) {
    $cat['id'] = (int)$cat['id'];
    $cat['product_count'] = (int)$cat['product_count'];
    $cat['is_active'] = (bool)$cat['is_active'];
}
unset($cat);

$products = $pdo->query(
    'SELECT p.*, c.name AS category_name, c.slug AS category_slug
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1 AND c.is_active = 1
     ORDER BY p.is_featured DESC, p.sort_order ASC, p.name ASC'
)->fetchAll();
$products = enrichProductsWithPromotions($products, $activePromos);
$gallery = getGalleryItems();

$brandName = $settings['brand_name'] ?? 'Maison Dorée';
$brandMonogram = $settings['brand_monogram'] ?? 'MD';
$brandTagline = $settings['brand_tagline'] ?? 'Boulangerie & Pâtisserie Artisanale au Levain';
$isDemoMode = ($settings['is_demo_mode'] ?? '1') === '1';
$currency = $settings['currency_symbol'] ?? '€';
$metaDesc = $settings['meta_description'] ?? $brandTagline;
$waEnabled = ($settings['whatsapp_enabled'] ?? '1') === '1' && !empty($settings['whatsapp_number']);
$waNumber = preg_replace('/\D+/', '', (string)($settings['whatsapp_number'] ?? ''));
$waDefaultMsg = (string)($settings['whatsapp_message'] ?? 'Bonjour, je souhaite passer une commande.');
$waHref = $waEnabled ? 'https://wa.me/' . $waNumber . '?text=' . rawurlencode($waDefaultMsg) : '#contact';

$mapLat = (float)($settings['map_lat'] ?? 48.8566);
$mapLng = (float)($settings['map_lng'] ?? 2.3522);
$bbox = sprintf('%.4f,%.4f,%.4f,%.4f', $mapLng - 0.012, $mapLat - 0.008, $mapLng + 0.012, $mapLat + 0.008);
$osmEmbed = 'https://www.openstreetmap.org/export/embed.html?bbox=' . rawurlencode($bbox) . '&layer=mapnik&marker=' . rawurlencode($mapLat . ',' . $mapLng);
$osmLink = 'https://www.openstreetmap.org/?mlat=' . rawurlencode((string)$mapLat) . '&mlon=' . rawurlencode((string)$mapLng) . '#map=15/' . $mapLat . '/' . $mapLng;

$hoursLines = array_filter(array_map('trim', explode("\n", (string)($settings['opening_hours'] ?? ''))));

$bootstrapPayload = [
    'settings' => $settings,
    'categories' => $categories,
    'products' => $products,
    'promotions' => $activePromos,
    'gallery' => $gallery,
    'csrf_token' => getCsrfToken(),
];

$jsonLd = [
    '@context' => 'https://schema.org',
    '@type' => 'Bakery',
    'name' => $brandName,
    'description' => $metaDesc,
    'image' => 'assets/images/editorial/hero-boulangerie.webp',
    'servesCuisine' => 'Boulangerie et pâtisserie artisanale',
    'priceRange' => '€',
    'address' => [
        '@type' => 'PostalAddress',
        'streetAddress' => $settings['address'] ?? '',
        'addressLocality' => $settings['city'] ?? '',
    ],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($brandName) ?> — <?= e($brandTagline) ?></title>
    <meta name="description" content="<?= e($metaDesc) ?>">
    <meta property="og:title" content="<?= e($brandName) ?> — <?= e($brandTagline) ?>">
    <meta property="og:description" content="<?= e($metaDesc) ?>">
    <meta property="og:type" content="website">
    <meta property="og:image" content="assets/images/editorial/hero-boulangerie.webp">
    <meta name="theme-color" content="#2A1B12">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=1.0">

    <script type="application/ld+json"><?= json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
</head>
<body>
    <a class="skip-link" href="#main-content">Aller au contenu principal</a>

    <!-- HEADER STICKY -->
    <header class="site-header" id="site-header">
        <div class="container header-inner">
            <a href="#accueil" class="brand-lockup" aria-label="<?= e($brandName) ?> — Accueil">
                <span class="brand-emblem" aria-hidden="true">
                    <svg viewBox="0 0 44 48" width="38" height="42" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M4 44V22C4 12.059 12.059 4 22 4C31.941 4 40 12.059 40 22V44H4Z" stroke="currentColor" stroke-width="1.5"/>
                        <path d="M9 44V22.5C9 15.044 14.82 9 22 9C29.18 9 35 15.044 35 22.5V44" stroke="#B89352" stroke-width="1.1"/>
                        <path d="M22 14V37" stroke="#B89352" stroke-width="1.1"/>
                        <path d="M22 19C19.5 18 18 16.5 18 14.5C20 14.5 21.5 16 22 19Z" fill="#B89352" opacity="0.85"/>
                        <path d="M22 19C24.5 18 26 16.5 26 14.5C24 14.5 22.5 16 22 19Z" fill="#B89352" opacity="0.85"/>
                        <path d="M22 25C19 24 17.5 22.2 17.5 20C19.8 20 21.3 21.8 22 25Z" fill="#B89352" opacity="0.85"/>
                        <path d="M22 25C25 24 26.5 22.2 26.5 20C24.2 20 22.7 21.8 22 25Z" fill="#B89352" opacity="0.85"/>
                        <text x="22" y="38.5" text-anchor="middle" font-family="Cormorant Garamond, serif" font-size="8.5" font-weight="600" letter-spacing="0.8" fill="currentColor"><?= e($brandMonogram) ?></text>
                    </svg>
                </span>
                <span class="brand-text">
                    <span class="brand-name" data-setting="brand_name"><?= e($brandName) ?></span>
                    <span class="brand-sub" data-setting="brand_tagline"><?= e($brandTagline) ?></span>
                </span>
            </a>

            <nav class="main-nav" aria-label="Navigation principale">
                <a href="#maison">La Maison</a>
                <a href="#categories">Catégories</a>
                <a href="#catalogue">Catalogue</a>
                <a href="#savoir-faire">Savoir-faire</a>
                <a href="#galerie">Galerie</a>
                <a href="#contact">Contact</a>
            </nav>

            <div class="header-actions">
                <button type="button" class="cart-trigger" id="btn-header-cart" aria-label="Ouvrir ma pré-commande">
                    <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path d="M6 7h12l1.2 13H4.8L6 7Z"/>
                        <path d="M9 7V6a3 3 0 0 1 6 0v1"/>
                    </svg>
                    <span class="cart-label">Panier</span>
                    <span class="cart-count" id="header-cart-count">0</span>
                </button>
                <a href="#commander" class="btn btn-primary btn-sm header-cta">Commander</a>
                <button type="button" class="mobile-menu-toggle" id="btn-mobile-menu" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="mobile-drawer">
                    <span></span><span></span><span></span>
                </button>
            </div>
        </div>
    </header>

    <!-- TIROIR MOBILE -->
    <div class="mobile-drawer" id="mobile-drawer" aria-hidden="true">
        <div class="mobile-drawer-inner">
            <div class="mobile-drawer-top">
                <span class="drawer-brand"><?= e($brandName) ?></span>
                <button type="button" class="drawer-close" id="btn-drawer-close" aria-label="Fermer le menu">&times;</button>
            </div>
            <nav class="mobile-nav" aria-label="Navigation mobile">
                <a href="#accueil">Accueil</a>
                <a href="#maison">La Maison</a>
                <a href="#categories">Catégories</a>
                <a href="#catalogue">Catalogue</a>
                <a href="#savoir-faire">Savoir-faire</a>
                <a href="#galerie">Galerie</a>
                <a href="#commander">Commander</a>
                <a href="#contact">Contact & Localisation</a>
                <a href="admin/" class="mobile-admin-link">Espace Administration</a>
            </nav>
            <?php if ($waEnabled): ?>
                <a href="<?= e($waHref) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-whatsapp btn-block">Écrire sur WhatsApp</a>
            <?php endif; ?>
        </div>
    </div>

    <main id="main-content">
        <!-- 1. HERO IMMERSIF -->
        <section class="hero" id="accueil">
            <div class="hero-media">
                <img src="assets/images/editorial/hero-boulangerie.webp" alt="Pains artisanaux au levain, baguettes croustillantes et viennoiseries dorées sur table en pierre et bois" fetchpriority="high" decoding="async">
                <div class="hero-overlay"></div>
            </div>
            <div class="container hero-content">
                <p class="eyebrow hero-eyebrow" data-hero-anim><?= e($settings['hero_kicker'] ?? 'Fournil artisanal · Fermentation lente au levain naturel') ?></p>
                <h1 class="hero-title" data-hero-anim><?= e($settings['hero_title'] ?? 'Le goût du temps, façonné chaque matin.') ?></h1>
                <p class="hero-subtitle" data-hero-anim><?= e($settings['hero_subtitle'] ?? '') ?></p>
                <div class="hero-actions" data-hero-anim>
                    <a href="#catalogue" class="btn btn-primary btn-lg">Découvrir le catalogue</a>
                    <a href="#commander" class="btn btn-outline-light btn-lg">Passer une commande</a>
                </div>
                <div class="hero-metrics" data-hero-anim>
                    <div class="hero-metric">
                        <span class="metric-num">24–48h</span>
                        <span class="metric-label">Fermentation lente au levain</span>
                    </div>
                    <div class="hero-metric">
                        <span class="metric-num">100 %</span>
                        <span class="metric-label">Beurre AOP &amp; façonnage main</span>
                    </div>
                    <div class="hero-metric">
                        <span class="metric-num">Sole</span>
                        <span class="metric-label">Cuisson sur pierre chaque matin</span>
                    </div>
                </div>
            </div>
            <a href="#maison" class="scroll-indicator" aria-label="Découvrir la maison">
                <span></span>
            </a>
        </section>

        <!-- RUBAN PROMOTIONS ACTIVES -->
        <?php if (!empty($activePromos)): ?>
        <section class="promo-ribbon" id="promotions-ribbon" aria-label="Promotions en cours">
            <div class="container promo-ribbon-inner">
                <?php foreach ($activePromos as $promo): ?>
                    <button type="button" class="promo-pill" data-promo-category="<?= e($promo['category_slug'] ?? '') ?>">
                        <span class="promo-badge"><?= e($promo['badge_text'] ?: ('-' . (int)$promo['discount_percent'] . ' %')) ?></span>
                        <span class="promo-text"><strong><?= e($promo['title']) ?></strong> — <?= e($promo['subtitle']) ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- 2. PRÉSENTATION DE LA MARQUE -->
        <section class="section section-ivory" id="maison">
            <div class="container story-grid">
                <div class="story-copy reveal">
                    <p class="eyebrow">La Maison</p>
                    <h2 class="section-title"><?= e($settings['brand_story_title'] ?? 'L\'exigence du geste, la chaleur de la matière.') ?></h2>
                    <p class="story-lead"><?= e($settings['brand_story'] ?? '') ?></p>

                    <div class="story-pillars">
                        <article class="pillar-item">
                            <span class="pillar-num">01</span>
                            <div>
                                <h3>Farines &amp; levain vivant</h3>
                                <p>Sélection exigeante de blés anciens, seigle et traditions sans additif, nourris d'un levain naturel maison.</p>
                            </div>
                        </article>
                        <article class="pillar-item">
                            <span class="pillar-num">02</span>
                            <div>
                                <h3>Fournées tout au long du jour</h3>
                                <p>Des cuissons rythmées sur pierre pour offrir une croûte chantante et une fraîcheur irréprochable du matin au soir.</p>
                            </div>
                        </article>
                        <article class="pillar-item">
                            <span class="pillar-num">03</span>
                            <div>
                                <h3>Pâtisserie de mesure</h3>
                                <p>Des créations élégantes et peu sucrées qui mettent en lumière le goût pur du chocolat, du praliné et du fruit.</p>
                            </div>
                        </article>
                    </div>

                    <?php if ($isDemoMode): ?>
                        <div class="demo-notice" role="note">
                            <span class="demo-dot" aria-hidden="true"></span>
                            <span><strong>Présentation de démonstration :</strong> le nom, le logo, les prix, les promotions et les coordonnées sont 100 % personnalisables depuis l'<a href="admin/">interface d'administration</a>.</span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="story-visuals reveal">
                    <figure class="story-photo-main image-reveal">
                        <img src="assets/images/editorial/boutique-interieur.webp" alt="Intérieur chaleureux de la boutique de boulangerie artisanale" loading="lazy" decoding="async">
                    </figure>
                    <figure class="story-photo-inset image-reveal">
                        <img src="assets/images/editorial/petit-dejeuner-table.webp" alt="Table de petit-déjeuner gourmand avec croissant, tartines et café" loading="lazy" decoding="async">
                    </figure>
                </div>
            </div>
        </section>

        <!-- 3. CATÉGORIES DE PRODUITS -->
        <section class="section section-cream" id="categories">
            <div class="container">
                <div class="section-head reveal">
                    <div>
                        <p class="eyebrow">Nos univers</p>
                        <h2 class="section-title">Six collections nées du fournil.</h2>
                    </div>
                    <p class="section-desc">Explorez chaque famille de créations en un geste. Cliquez sur une catégorie pour filtrer instantanément le catalogue.</p>
                </div>

                <div class="categories-grid" id="categories-grid">
                    <?php foreach ($categories as $cat): ?>
                        <button type="button" class="category-card reveal" data-category-jump="<?= e($cat['slug']) ?>">
                            <div class="category-media">
                                <img src="<?= e($cat['image_path']) ?>" alt="<?= e($cat['name']) ?>" loading="lazy" decoding="async">
                            </div>
                            <div class="category-body">
                                <div class="category-meta">
                                    <span class="category-count"><?= (int)$cat['product_count'] ?> création<?= (int)$cat['product_count'] > 1 ? 's' : '' ?></span>
                                    <span class="category-arrow" aria-hidden="true">→</span>
                                </div>
                                <h3><?= e($cat['name']) ?></h3>
                                <p><?= e($cat['description']) ?></p>
                            </div>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- 4. CATALOGUE INTERACTIF -->
        <section class="section section-ivory" id="catalogue">
            <div class="container">
                <div class="section-head reveal">
                    <div>
                        <p class="eyebrow">Le Catalogue</p>
                        <h2 class="section-title">Nos pains, viennoiseries &amp; pâtisseries.</h2>
                    </div>
                    <p class="section-desc">Prix indicatifs de démonstration personnalisables. Cliquez sur une création pour consulter sa fiche complète et l'ajouter à votre commande.</p>
                </div>

                <div class="catalog-toolbar reveal">
                    <div class="search-field">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/>
                            <path d="m20 20-3.5-3.5"/>
                        </svg>
                        <input type="search" id="catalog-search" placeholder="Rechercher un pain, une baguette, un gâteau, un ingrédient..." aria-label="Rechercher dans le catalogue">
                    </div>
                    <div class="toolbar-selects">
                        <select id="catalog-availability" aria-label="Filtrer par disponibilité">
                            <option value="all">Toutes disponibilités</option>
                            <option value="available">Disponible chaque jour</option>
                            <option value="preorder">Sur commande</option>
                            <option value="promo">En promotion</option>
                        </select>
                        <select id="catalog-sort" aria-label="Trier les produits">
                            <option value="featured">Sélection de la maison</option>
                            <option value="price-asc">Prix croissant</option>
                            <option value="price-desc">Prix décroissant</option>
                            <option value="name-asc">Nom A–Z</option>
                        </select>
                    </div>
                </div>

                <div class="filter-chips reveal" id="category-chips" role="tablist" aria-label="Filtrer par catégorie">
                    <button type="button" class="chip is-active" data-category-filter="all" role="tab" aria-selected="true">Tout voir</button>
                    <?php foreach ($categories as $cat): ?>
                        <button type="button" class="chip" data-category-filter="<?= e($cat['slug']) ?>" role="tab" aria-selected="false"><?= e($cat['name']) ?></button>
                    <?php endforeach; ?>
                </div>

                <div class="catalog-status-line">
                    <span id="catalog-results-count"><?= count($products) ?> création<?= count($products) > 1 ? 's' : '' ?> affichée<?= count($products) > 1 ? 's' : '' ?></span>
                    <button type="button" class="btn-link" id="btn-reset-filters" hidden>Réinitialiser les filtres</button>
                </div>

                <div class="products-grid" id="products-grid">
                    <?php foreach ($products as $p): ?>
                        <article class="product-card" data-product-id="<?= (int)$p['id'] ?>">
                            <button type="button" class="product-media" data-open-product="<?= (int)$p['id'] ?>" aria-label="Voir la fiche de <?= e($p['name']) ?>">
                                <img src="<?= e($p['image_path']) ?>" alt="<?= e($p['name']) ?>" decoding="async">
                                <div class="product-badges">
                                    <?php if (!empty($p['has_promo'])): ?>
                                        <span class="badge badge-promo"><?= e($p['promo_badge']) ?></span>
                                    <?php endif; ?>
                                    <?php if ($p['availability'] === 'preorder'): ?>
                                        <span class="badge badge-preorder">Sur commande</span>
                                    <?php elseif ($p['availability'] === 'unavailable'): ?>
                                        <span class="badge badge-muted">Momentanément indisponible</span>
                                    <?php else: ?>
                                        <span class="badge badge-available">En boutique</span>
                                    <?php endif; ?>
                                </div>
                            </button>
                            <div class="product-body">
                                <div class="product-meta">
                                    <span><?= e($p['category_name']) ?></span>
                                    <?php if (!empty($p['weight'])): ?><span><?= e($p['weight']) ?></span><?php endif; ?>
                                </div>
                                <h3><button type="button" class="product-title-btn" data-open-product="<?= (int)$p['id'] ?>"><?= e($p['name']) ?></button></h3>
                                <p class="product-desc"><?= e($p['short_description']) ?></p>
                                <div class="product-footer">
                                    <div class="price-group">
                                        <?php if (!empty($p['has_promo'])): ?>
                                            <span class="price-old"><?= e(formatPrice((float)$p['price'], $currency)) ?></span>
                                        <?php endif; ?>
                                        <span class="price-current"><?= e(formatPrice((float)$p['effective_price'], $currency)) ?></span>
                                    </div>
                                    <div class="product-btns">
                                        <button type="button" class="btn-icon-soft" data-open-product="<?= (int)$p['id'] ?>" aria-label="Détails de <?= e($p['name']) ?>">Détails</button>
                                        <button type="button" class="btn-add" data-add-cart="<?= (int)$p['id'] ?>" <?= $p['availability'] === 'unavailable' ? 'disabled' : '' ?> aria-label="Ajouter <?= e($p['name']) ?> à la commande">+</button>
                                    </div>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <div class="empty-state" id="catalog-empty" hidden>
                    <p>Aucune création ne correspond à votre recherche.</p>
                    <button type="button" class="btn btn-outline-dark" id="btn-empty-reset">Afficher tout le catalogue</button>
                </div>
            </div>
        </section>

        <!-- 5. SAVOIR-FAIRE ET FABRICATION (SECTION CHOCOLAT) -->
        <section class="section section-dark" id="savoir-faire">
            <div class="container">
                <div class="craft-header reveal">
                    <p class="eyebrow eyebrow-gold">Savoir-faire &amp; fabrication</p>
                    <h2 class="section-title section-title-light">Le respect absolu du temps et du geste.</h2>
                    <p class="section-desc section-desc-light">Avant même que la ville ne s'éveille, le fournil s'anime autour de quatre temps précis qui signent la texture, la conservation et la gourmandise de nos produits.</p>
                </div>

                <div class="craft-layout">
                    <div class="craft-steps reveal">
                        <div class="craft-step">
                            <span class="step-num">01</span>
                            <div>
                                <h3>Sélection des farines &amp; levain</h3>
                                <p>Blés de tradition, seigle rustique et levain naturel entretenu quotidiennement pour une signature aromatique authentique.</p>
                            </div>
                        </div>
                        <div class="craft-step">
                            <span class="step-num">02</span>
                            <div>
                                <h3>Pétrissage doux &amp; hydratation</h3>
                                <p>Des vitesses lentes pour préserver la couleur crème de la mie, ses caroténoïdes et la finesse de sa mâche.</p>
                            </div>
                        </div>
                        <div class="craft-step">
                            <span class="step-num">03</span>
                            <div>
                                <h3>Fermentation lente à froid</h3>
                                <p>24 à 48 heures de repos maîtrisé permettant de développer une palette d'arômes subtils et une excellente digestibilité.</p>
                            </div>
                        </div>
                        <div class="craft-step">
                            <span class="step-num">04</span>
                            <div>
                                <h3>Cuisson sur sole de pierre</h3>
                                <p>Une chaleur franche et une buée dosée offrent cette croûte ambrée, fine et croustillante qui chante à la sortie du four.</p>
                            </div>
                        </div>
                    </div>

                    <div class="craft-gallery reveal">
                        <figure class="craft-photo image-reveal">
                            <img src="assets/images/editorial/savoir-faire-petrissage.webp" alt="Mains d'artisan boulanger pétrissant et rabattant la pâte au levain" loading="lazy" decoding="async">
                            <figcaption>Pétrissage doux et rabats manuels sur établi</figcaption>
                        </figure>
                        <figure class="craft-photo image-reveal">
                            <img src="assets/images/editorial/savoir-faire-four.webp" alt="Cuisson des pains artisanaux sur sole de pierre devant le four" loading="lazy" decoding="async">
                            <figcaption>Enfournement et cuisson dorée sur sole de pierre</figcaption>
                        </figure>
                    </div>
                </div>
            </div>
        </section>

        <!-- 6. GALERIE PHOTOGRAPHIQUE -->
        <section class="section section-cream" id="galerie">
            <div class="container">
                <div class="section-head reveal">
                    <div>
                        <p class="eyebrow">Galerie éditoriale</p>
                        <h2 class="section-title">Instants du fournil &amp; de la boutique.</h2>
                    </div>
                    <div class="gallery-filters" role="tablist" aria-label="Filtrer la galerie">
                        <button type="button" class="chip is-active" data-gallery-filter="all" role="tab" aria-selected="true">Tout</button>
                        <button type="button" class="chip" data-gallery-filter="boutique" role="tab" aria-selected="false">Boutique</button>
                        <button type="button" class="chip" data-gallery-filter="atelier" role="tab" aria-selected="false">Atelier</button>
                        <button type="button" class="chip" data-gallery-filter="creations" role="tab" aria-selected="false">Créations</button>
                        <button type="button" class="chip" data-gallery-filter="petit-dejeuner" role="tab" aria-selected="false">Petit-déjeuner</button>
                    </div>
                </div>

                <div class="gallery-grid" id="gallery-grid">
                    <?php foreach ($gallery as $idx => $item): ?>
                        <button type="button" class="gallery-item <?= $item['span'] === 'wide' ? 'gallery-wide' : '' ?> reveal" data-lightbox-index="<?= (int)$idx ?>" data-theme="<?= e($item['theme']) ?>" aria-label="Agrandir : <?= e($item['title']) ?>">
                            <img src="<?= e($item['src']) ?>" alt="<?= e($item['title']) ?>" loading="lazy" decoding="async">
                            <span class="gallery-caption">
                                <strong><?= e($item['title']) ?></strong>
                                <span><?= e($item['caption']) ?></span>
                            </span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- 7. COMMANDES PERSONNALISÉES -->
        <section class="section section-ivory" id="commander">
            <div class="container">
                <div class="section-head reveal">
                    <div>
                        <p class="eyebrow">Commandes personnalisées</p>
                        <h2 class="section-title">Réservez vos pains, coffrets &amp; gâteaux.</h2>
                    </div>
                    <p class="section-desc"><?= e($settings['custom_order_lead_time'] ?? '48h à l\'avance recommandées pour les gâteaux et grandes commandes.') ?></p>
                </div>

                <div class="order-layout">
                    <form id="order-form" class="order-form-card reveal" novalidate>
                        <div class="form-grid-2">
                            <div class="form-group">
                                <label for="order-name">Nom du client <span class="req">*</span></label>
                                <input type="text" id="order-name" name="customer_name" required placeholder="Votre nom complet" autocomplete="name">
                            </div>
                            <div class="form-group">
                                <label for="order-phone">Téléphone <span class="req">*</span></label>
                                <input type="tel" id="order-phone" name="customer_phone" required placeholder="Ex. : +33 6 00 00 00 00" autocomplete="tel">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="order-date">Date souhaitée <span class="req">*</span></label>
                            <input type="date" id="order-date" name="desired_date" required min="<?= date('Y-m-d') ?>">
                        </div>

                        <div class="form-group">
                            <div class="items-label-row">
                                <label for="order-product-picker">Produits souhaités &amp; quantités <span class="req">*</span></label>
                                <span class="items-hint">Synchronisé avec votre panier</span>
                            </div>
                            <div class="product-picker-row">
                                <select id="order-product-picker" aria-label="Choisir un produit à ajouter">
                                    <option value="">— Sélectionner un produit —</option>
                                    <?php foreach ($products as $p): if ($p['availability'] === 'unavailable') continue; ?>
                                        <option value="<?= (int)$p['id'] ?>"><?= e($p['name']) ?> (<?= e(formatPrice((float)$p['effective_price'], $currency)) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="number" id="order-picker-qty" min="1" max="100" value="1" aria-label="Quantité">
                                <button type="button" class="btn btn-outline-dark" id="btn-picker-add">Ajouter</button>
                            </div>

                            <div class="selected-items-list" id="selected-items-list" aria-live="polite">
                                <p class="selected-empty">Aucun produit sélectionné pour le moment. Ajoutez des créations ci-dessus ou depuis le catalogue.</p>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="order-instructions">Instructions complémentaires</label>
                            <textarea id="order-instructions" name="instructions" rows="3" placeholder="Heure de retrait souhaitée, tranchage du pain, message sur un gâteau, allergies..."></textarea>
                        </div>

                        <div class="form-feedback" id="order-feedback" role="alert" hidden></div>

                        <div class="order-submit-row">
                            <button type="submit" class="btn btn-primary btn-lg" id="btn-order-submit">Envoyer ma commande</button>
                            <?php if ($waEnabled): ?>
                                <button type="button" class="btn btn-whatsapp btn-lg" id="btn-order-whatsapp">Commander via WhatsApp</button>
                            <?php endif; ?>
                        </div>
                    </form>

                    <aside class="order-summary-card reveal" aria-label="Récapitulatif de la commande">
                        <h3>Récapitulatif estimatif</h3>
                        <p class="summary-note">Les prix promotionnels actifs sont appliqués automatiquement. Le règlement s'effectue directement en boutique ou selon l'échange avec l'équipe.</p>
                        <div class="summary-lines" id="summary-lines">
                            <p class="summary-empty">Votre sélection apparaîtra ici.</p>
                        </div>
                        <div class="summary-total-row">
                            <span>Total estimé</span>
                            <strong id="summary-total"><?= e(formatPrice(0, $currency)) ?></strong>
                        </div>
                        <div class="summary-meta-box">
                            <p><strong>Besoin d'un gâteau sur mesure ?</strong></p>
                            <p>Indiquez le nombre de parts, vos parfums préférés et la date : nous vous recontactons pour valider les détails.</p>
                        </div>
                    </aside>
                </div>

                <!-- CONFIRMATION DE COMMANDE -->
                <div class="order-confirmation" id="order-confirmation" hidden>
                    <div class="confirmation-icon" aria-hidden="true">✓</div>
                    <p class="eyebrow">Demande enregistrée</p>
                    <h3>Merci pour votre commande, <span id="confirm-name"></span> !</h3>
                    <p>Votre référence est <strong class="confirm-ref" id="confirm-ref"></strong>. Notre équipe reviendra vers vous très rapidement pour confirmer le retrait.</p>
                    <div class="confirm-summary" id="confirm-summary"></div>
                    <div class="confirm-actions">
                        <?php if ($waEnabled): ?>
                            <a href="#" target="_blank" rel="noopener noreferrer" class="btn btn-whatsapp" id="confirm-whatsapp-link">Transmettre ce récapitulatif sur WhatsApp</a>
                        <?php endif; ?>
                        <button type="button" class="btn btn-outline-dark" id="btn-new-order">Passer une nouvelle commande</button>
                    </div>
                </div>
            </div>
        </section>

        <!-- 8. CONTACT & LOCALISATION -->
        <section class="section section-cream" id="contact">
            <div class="container">
                <div class="section-head reveal">
                    <div>
                        <p class="eyebrow">Contact &amp; localisation</p>
                        <h2 class="section-title">Venir à la boutique.</h2>
                    </div>
                    <?php if ($isDemoMode): ?>
                        <span class="demo-chip">Coordonnées de démonstration — modifiables dans l'admin</span>
                    <?php endif; ?>
                </div>

                <div class="contact-grid">
                    <div class="contact-info-card reveal">
                        <div class="contact-block">
                            <h3>Adresse</h3>
                            <p id="contact-address"><?= e($settings['address'] ?? '') ?><br><?= e($settings['city'] ?? '') ?></p>
                            <button type="button" class="btn-link" id="btn-copy-address">Copier l'adresse</button>
                        </div>

                        <div class="contact-block">
                            <h3>Horaires d'ouverture</h3>
                            <ul class="hours-list">
                                <?php foreach ($hoursLines as $line): ?>
                                    <li><?= e($line) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>

                        <div class="contact-block">
                            <h3>Nous joindre</h3>
                            <p><strong>Téléphone :</strong> <?= e($settings['phone'] ?? '') ?></p>
                            <p><strong>E-mail :</strong> <a href="mailto:<?= e($settings['email'] ?? '') ?>"><?= e($settings['email'] ?? '') ?></a></p>
                        </div>

                        <div class="contact-actions">
                            <?php if ($waEnabled): ?>
                                <a href="<?= e($waHref) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-whatsapp">Discuter sur WhatsApp</a>
                            <?php endif; ?>
                            <a href="<?= e($osmLink) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-dark">Ouvrir la carte</a>
                        </div>
                    </div>

                    <div class="contact-map-card reveal">
                        <iframe
                            src="<?= e($osmEmbed) ?>"
                            title="Carte de localisation de <?= e($brandName) ?>"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade">
                        </iframe>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- 9. FOOTER COMPLET -->
    <footer class="site-footer">
        <div class="container footer-grid">
            <div class="footer-brand-col">
                <div class="footer-logo">
                    <span class="footer-monogram"><?= e($brandMonogram) ?></span>
                    <div>
                        <strong><?= e($brandName) ?></strong>
                        <span><?= e($brandTagline) ?></span>
                    </div>
                </div>
                <p class="footer-about">Boulangerie et pâtisserie artisanale dédiée au levain naturel, aux cuissons sur sole et à la gourmandise exigeante.</p>
                <?php if ($isDemoMode): ?>
                    <p class="footer-demo-note">Site de démonstration : remplacez le nom, les coordonnées et les tarifs depuis l'administration.</p>
                <?php endif; ?>
            </div>

            <div class="footer-col">
                <h4>Navigation</h4>
                <ul>
                    <li><a href="#accueil">Accueil</a></li>
                    <li><a href="#maison">La Maison</a></li>
                    <li><a href="#catalogue">Catalogue</a></li>
                    <li><a href="#savoir-faire">Savoir-faire</a></li>
                    <li><a href="#galerie">Galerie</a></li>
                    <li><a href="#commander">Commander</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4>Catégories</h4>
                <ul>
                    <?php foreach ($categories as $cat): ?>
                        <li><button type="button" class="footer-link-btn" data-category-jump="<?= e($cat['slug']) ?>"><?= e($cat['name']) ?></button></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="footer-col">
                <h4>Boutique &amp; Gestion</h4>
                <ul class="footer-contact-list">
                    <li><?= e($settings['phone'] ?? '') ?></li>
                    <li><?= e($settings['email'] ?? '') ?></li>
                    <li><?= e($settings['city'] ?? '') ?></li>
                </ul>
                <div class="footer-socials">
                    <?php if (!empty($settings['instagram_url'])): ?>
                        <a href="<?= e($settings['instagram_url']) ?>" target="_blank" rel="noopener noreferrer">Instagram</a>
                    <?php endif; ?>
                    <?php if (!empty($settings['facebook_url'])): ?>
                        <a href="<?= e($settings['facebook_url']) ?>" target="_blank" rel="noopener noreferrer">Facebook</a>
                    <?php endif; ?>
                    <a href="admin/" class="footer-admin-link">Espace Admin</a>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <div class="container footer-bottom-inner">
                <span>&copy; <?= date('Y') ?> <?= e($brandName) ?> — Concept vitrine personnalisable.</span>
                <div class="footer-bottom-links">
                    <button type="button" class="footer-link-btn" id="btn-open-legal">Mentions légales &amp; Confidentialité</button>
                    <button type="button" class="footer-link-btn" id="btn-back-top">Haut de page ↑</button>
                </div>
            </div>
        </div>
    </footer>

    <!-- BOUTON WHATSAPP FLOTTANT CONFIGURABLE -->
    <?php if ($waEnabled): ?>
    <a href="<?= e($waHref) ?>" target="_blank" rel="noopener noreferrer" class="whatsapp-fab" id="whatsapp-fab" aria-label="Nous contacter sur WhatsApp">
        <svg viewBox="0 0 24 24" width="26" height="26" fill="currentColor" aria-hidden="true">
            <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.25-1.38c1.45.79 3.08 1.21 4.79 1.21 5.46 0 9.91-4.45 9.91-9.91C21.95 6.45 17.5 2 12.04 2Zm5.76 14.2c-.24.68-1.41 1.3-1.94 1.38-.5.07-1.13.1-1.82-.11-.42-.13-.96-.31-1.65-.61-2.9-1.25-4.79-4.17-4.94-4.37-.14-.2-1.18-1.57-1.18-2.99 0-1.42.74-2.12 1-2.41.26-.29.57-.36.76-.36h.55c.18 0 .42-.07.65.5.24.58.82 2 .89 2.14.07.15.12.32.02.51-.1.2-.14.32-.29.49-.14.17-.3.38-.43.51-.14.14-.29.3-.12.59.17.29.74 1.22 1.6 1.98 1.1.98 2.02 1.28 2.31 1.43.29.14.46.12.63-.07.17-.19.72-.84.91-1.13.19-.29.38-.24.65-.14.26.1 1.68.79 1.97.94.29.14.48.22.55.34.07.12.07.7-.17 1.38Z"/>
        </svg>
    </a>
    <?php endif; ?>

    <!-- MODALE FICHE PRODUIT -->
    <div class="modal" id="product-modal" role="dialog" aria-modal="true" aria-labelledby="pm-title" hidden>
        <div class="modal-backdrop" data-close-modal="product-modal"></div>
        <div class="modal-panel modal-product">
            <button type="button" class="modal-close" data-close-modal="product-modal" aria-label="Fermer la fiche produit">&times;</button>
            <div class="pm-media">
                <img id="pm-img" src="" alt="">
            </div>
            <div class="pm-body">
                <p class="eyebrow" id="pm-category"></p>
                <h3 id="pm-title"></h3>
                <div class="pm-price-row">
                    <span class="price-old" id="pm-price-old" hidden></span>
                    <strong class="price-current" id="pm-price"></strong>
                    <span class="badge badge-promo" id="pm-promo-badge" hidden></span>
                    <span class="pm-weight" id="pm-weight"></span>
                </div>
                <p class="pm-desc" id="pm-desc"></p>
                <div class="pm-detail-grid">
                    <div>
                        <h4>Ingrédients</h4>
                        <p id="pm-ingredients"></p>
                    </div>
                    <div>
                        <h4>Allergènes</h4>
                        <p id="pm-allergens"></p>
                    </div>
                </div>
                <div class="pm-actions">
                    <div class="qty-control">
                        <button type="button" id="pm-qty-minus" aria-label="Diminuer la quantité">−</button>
                        <input type="number" id="pm-qty" min="1" max="50" value="1" aria-label="Quantité">
                        <button type="button" id="pm-qty-plus" aria-label="Augmenter la quantité">+</button>
                    </div>
                    <button type="button" class="btn btn-primary" id="pm-add-btn">Ajouter à la commande</button>
                </div>
                <?php if ($waEnabled): ?>
                    <a href="#" target="_blank" rel="noopener noreferrer" class="btn btn-whatsapp btn-sm pm-wa-link" id="pm-wa-link">Demander ce produit sur WhatsApp</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- LIGHTBOX GALERIE -->
    <div class="modal" id="lightbox-modal" role="dialog" aria-modal="true" aria-label="Galerie photographique" hidden>
        <div class="modal-backdrop" data-close-modal="lightbox-modal"></div>
        <div class="lightbox-panel">
            <button type="button" class="modal-close lightbox-close" data-close-modal="lightbox-modal" aria-label="Fermer la galerie">&times;</button>
            <button type="button" class="lightbox-nav lightbox-prev" id="lb-prev" aria-label="Image précédente">‹</button>
            <figure class="lightbox-figure">
                <img id="lb-img" src="" alt="">
                <figcaption>
                    <strong id="lb-title"></strong>
                    <span id="lb-caption"></span>
                    <em id="lb-counter"></em>
                </figcaption>
            </figure>
            <button type="button" class="lightbox-nav lightbox-next" id="lb-next" aria-label="Image suivante">›</button>
        </div>
    </div>

    <!-- MODALE MENTIONS LÉGALES -->
    <div class="modal" id="legal-modal" role="dialog" aria-modal="true" aria-labelledby="legal-title" hidden>
        <div class="modal-backdrop" data-close-modal="legal-modal"></div>
        <div class="modal-panel modal-simple">
            <button type="button" class="modal-close" data-close-modal="legal-modal" aria-label="Fermer">&times;</button>
            <p class="eyebrow">Informations &amp; Transparence</p>
            <h3 id="legal-title">Mentions légales &amp; Confidentialité</h3>
            <p>Ce site web est un <strong>modèle vitrine artisanal personnalisable</strong>. Les informations commerciales (raison sociale, adresse, téléphone, e-mail, numéro WhatsApp, horaires, prix et commandes exemples) présentées en mode démonstration ne constituent pas une offre réelle et peuvent être modifiées à tout moment depuis l'interface d'administration sécurisée.</p>
            <p><strong>Données de commande :</strong> Les informations saisies dans le formulaire de commande (nom, téléphone, date et instructions) sont enregistrées localement dans la base SQLite du site uniquement pour traiter la demande client.</p>
            <p><strong>Bibliothèque visuelle :</strong> Photographies stockées localement et optimisées au format WebP. Chaque visuel produit est unique et remplaçable directement depuis l'administration.</p>
        </div>
    </div>

    <!-- TOAST NOTIFICATION -->
    <div class="toast-container" id="toast-container" aria-live="polite" aria-atomic="true"></div>

    <script>
        window.__INITIAL_DATA__ = <?= json_encode($bootstrapPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    </script>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js" defer></script>
    <script src="assets/js/app.js?v=1.0" defer></script>
</body>
</html>
