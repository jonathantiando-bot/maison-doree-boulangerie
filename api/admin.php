<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/image_helper.php';

sendSecurityHeaders();
requireAdmin();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$resource = (string)($_GET['resource'] ?? 'dashboard');
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$pdo = getDb();

if ($method !== 'GET') {
    verifyCsrf();
}

// ------------------------------------------------------------
// 1. DASHBOARD / LECTURE GLOBALE
// ------------------------------------------------------------
if ($method === 'GET' && $resource === 'dashboard') {
    $categories = $pdo->query(
        'SELECT c.*, COUNT(p.id) AS product_count
         FROM categories c
         LEFT JOIN products p ON p.category_id = c.id
         GROUP BY c.id
         ORDER BY c.sort_order ASC, c.name ASC'
    )->fetchAll();
    foreach ($categories as &$c) {
        $c['id'] = (int)$c['id'];
        $c['sort_order'] = (int)$c['sort_order'];
        $c['product_count'] = (int)$c['product_count'];
        $c['is_active'] = (bool)$c['is_active'];
    }
    unset($c);

    $products = $pdo->query(
        'SELECT p.*, c.name AS category_name
         FROM products p
         INNER JOIN categories c ON c.id = p.category_id
         ORDER BY p.sort_order ASC, p.id DESC'
    )->fetchAll();
    foreach ($products as &$p) {
        $p['id'] = (int)$p['id'];
        $p['category_id'] = (int)$p['category_id'];
        $p['price'] = (float)$p['price'];
        $p['promo_price'] = $p['promo_price'] !== null ? (float)$p['promo_price'] : null;
        $p['is_featured'] = (bool)$p['is_featured'];
        $p['is_active'] = (bool)$p['is_active'];
        $p['sort_order'] = (int)$p['sort_order'];
    }
    unset($p);

    $promotions = $pdo->query(
        'SELECT pr.*, c.name AS category_name
         FROM promotions pr
         LEFT JOIN categories c ON c.id = pr.category_id
         ORDER BY pr.id DESC'
    )->fetchAll();
    foreach ($promotions as &$pr) {
        $pr['id'] = (int)$pr['id'];
        $pr['category_id'] = $pr['category_id'] !== null ? (int)$pr['category_id'] : null;
        $pr['discount_percent'] = (float)$pr['discount_percent'];
        $pr['is_active'] = (bool)$pr['is_active'];
    }
    unset($pr);

    $orders = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC, id DESC')->fetchAll();
    $newOrders = 0;
    $revenueEstimate = 0.0;
    foreach ($orders as &$o) {
        $o['id'] = (int)$o['id'];
        $o['estimated_total'] = (float)$o['estimated_total'];
        $o['is_demo'] = (bool)$o['is_demo'];
        $o['items'] = json_decode((string)$o['items_json'], true) ?: [];
        unset($o['items_json']);
        if ($o['status'] === 'new') {
            $newOrders++;
        }
        if ($o['status'] !== 'cancelled') {
            $revenueEstimate += $o['estimated_total'];
        }
    }
    unset($o);

    $settings = getAllSettings($pdo);

    jsonResponse([
        'ok' => true,
        'stats' => [
            'products_total' => count($products),
            'products_active' => count(array_filter($products, fn($x) => $x['is_active'])),
            'categories_total' => count($categories),
            'promotions_active' => count(array_filter($promotions, fn($x) => $x['is_active'])),
            'orders_total' => count($orders),
            'orders_new' => $newOrders,
            'estimated_revenue' => round($revenueEstimate, 2),
        ],
        'categories' => $categories,
        'products' => $products,
        'promotions' => $promotions,
        'orders' => $orders,
        'settings' => $settings,
        'media' => listMediaLibrary(),
    ]);
}

// ------------------------------------------------------------
// 2. UPLOAD IMAGE WEBP
// ------------------------------------------------------------
if ($method === 'POST' && $resource === 'upload') {
    if (!isset($_FILES['image'])) {
        jsonResponse(['ok' => false, 'error' => 'Aucun fichier reçu (champ image).'], 422);
    }
    $result = handleImageUpload($_FILES['image']);
    if (!$result['ok']) {
        jsonResponse($result, 422);
    }
    jsonResponse($result, 201);
}

// ------------------------------------------------------------
// 3. CRUD PRODUITS
// ------------------------------------------------------------
if ($resource === 'products') {
    if ($method === 'POST' || $method === 'PUT') {
        $in = getJsonInput();
        $name = trim((string)($in['name'] ?? ''));
        $catId = (int)($in['category_id'] ?? 0);
        $price = (float)($in['price'] ?? 0);
        $promoPriceRaw = $in['promo_price'] ?? null;
        $promoPrice = ($promoPriceRaw !== '' && $promoPriceRaw !== null && (float)$promoPriceRaw > 0)
            ? round((float)$promoPriceRaw, 2)
            : null;
        $shortDesc = trim((string)($in['short_description'] ?? ''));
        $desc = trim((string)($in['description'] ?? ''));
        $weight = trim((string)($in['weight'] ?? ''));
        $ingredients = trim((string)($in['ingredients'] ?? ''));
        $allergens = trim((string)($in['allergens'] ?? ''));
        $availability = in_array($in['availability'] ?? 'available', ['available', 'preorder', 'unavailable'], true)
            ? (string)$in['availability']
            : 'available';
        $imagePath = sanitizeImagePath((string)($in['image_path'] ?? ''));
        $isFeatured = !empty($in['is_featured']) ? 1 : 0;
        $isActive = !isset($in['is_active']) || !empty($in['is_active']) ? 1 : 0;
        $sortOrder = (int)($in['sort_order'] ?? 0);

        if (mb_strlen($name) < 2) {
            jsonResponse(['ok' => false, 'error' => 'Le nom du produit est requis (min 2 caractères).'], 422);
        }
        if ($catId <= 0) {
            jsonResponse(['ok' => false, 'error' => 'Veuillez choisir une catégorie valide.'], 422);
        }
        if ($price <= 0) {
            jsonResponse(['ok' => false, 'error' => 'Le prix doit être supérieur à 0.'], 422);
        }
        if ($promoPrice !== null && $promoPrice >= $price) {
            jsonResponse(['ok' => false, 'error' => 'Le prix promotionnel doit être inférieur au prix normal.'], 422);
        }
        if ($imagePath === '') {
            $imagePath = 'assets/images/produits/pain-campagne-levain.webp';
        }

        if ($method === 'POST') {
            $baseSlug = slugify($name);
            $slug = $baseSlug;
            $check = $pdo->prepare('SELECT COUNT(*) FROM products WHERE slug = ?');
            $n = 2;
            while (true) {
                $check->execute([$slug]);
                if ((int)$check->fetchColumn() === 0) {
                    break;
                }
                $slug = $baseSlug . '-' . $n++;
            }
            $stmt = $pdo->prepare(
                'INSERT INTO products (
                    category_id, name, slug, short_description, description, weight,
                    ingredients, allergens, price, promo_price, availability, image_path,
                    is_featured, is_active, sort_order
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $catId, $name, $slug, $shortDesc, $desc, $weight,
                $ingredients, $allergens, round($price, 2), $promoPrice, $availability, $imagePath,
                $isFeatured, $isActive, $sortOrder,
            ]);
            jsonResponse(['ok' => true, 'id' => (int)$pdo->lastInsertId(), 'message' => 'Produit créé avec succès.'], 201);
        }

        if ($id <= 0) {
            jsonResponse(['ok' => false, 'error' => 'Identifiant de produit manquant.'], 422);
        }
        $stmt = $pdo->prepare(
            'UPDATE products SET
                category_id = ?, name = ?, short_description = ?, description = ?, weight = ?,
                ingredients = ?, allergens = ?, price = ?, promo_price = ?, availability = ?,
                image_path = ?, is_featured = ?, is_active = ?, sort_order = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ?'
        );
        $stmt->execute([
            $catId, $name, $shortDesc, $desc, $weight,
            $ingredients, $allergens, round($price, 2), $promoPrice, $availability,
            $imagePath, $isFeatured, $isActive, $sortOrder, $id,
        ]);
        jsonResponse(['ok' => true, 'message' => 'Produit mis à jour.']);
    }

    if ($method === 'DELETE' && $id > 0) {
        $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
        jsonResponse(['ok' => true, 'message' => 'Produit supprimé.']);
    }
}

// ------------------------------------------------------------
// 4. CRUD CATÉGORIES
// ------------------------------------------------------------
if ($resource === 'categories') {
    if ($method === 'POST' || $method === 'PUT') {
        $in = getJsonInput();
        $name = trim((string)($in['name'] ?? ''));
        $desc = trim((string)($in['description'] ?? ''));
        $imagePath = sanitizeImagePath((string)($in['image_path'] ?? ''));
        $sortOrder = (int)($in['sort_order'] ?? 0);
        $isActive = !isset($in['is_active']) || !empty($in['is_active']) ? 1 : 0;

        if (mb_strlen($name) < 2) {
            jsonResponse(['ok' => false, 'error' => 'Le nom de la catégorie est requis.'], 422);
        }

        if ($method === 'POST') {
            $baseSlug = slugify($name);
            $slug = $baseSlug;
            $check = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE slug = ?');
            $n = 2;
            while (true) {
                $check->execute([$slug]);
                if ((int)$check->fetchColumn() === 0) {
                    break;
                }
                $slug = $baseSlug . '-' . $n++;
            }
            $stmt = $pdo->prepare(
                'INSERT INTO categories (name, slug, description, image_path, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$name, $slug, $desc, $imagePath, $sortOrder, $isActive]);
            jsonResponse(['ok' => true, 'id' => (int)$pdo->lastInsertId(), 'message' => 'Catégorie créée.'], 201);
        }

        if ($id <= 0) {
            jsonResponse(['ok' => false, 'error' => 'Identifiant de catégorie manquant.'], 422);
        }
        $stmt = $pdo->prepare(
            'UPDATE categories SET name = ?, description = ?, image_path = ?, sort_order = ?, is_active = ? WHERE id = ?'
        );
        $stmt->execute([$name, $desc, $imagePath, $sortOrder, $isActive, $id]);
        jsonResponse(['ok' => true, 'message' => 'Catégorie mise à jour.']);
    }

    if ($method === 'DELETE' && $id > 0) {
        $chk = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
        $chk->execute([$id]);
        if ((int)$chk->fetchColumn() > 0) {
            jsonResponse([
                'ok' => false,
                'error' => 'Impossible de supprimer cette catégorie car des produits y sont rattachés. Déplacez ou supprimez d\'abord ces produits.',
            ], 409);
        }
        $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
        jsonResponse(['ok' => true, 'message' => 'Catégorie supprimée.']);
    }
}

// ------------------------------------------------------------
// 5. CRUD PROMOTIONS
// ------------------------------------------------------------
if ($resource === 'promotions') {
    if ($method === 'POST' || $method === 'PUT') {
        $in = getJsonInput();
        $title = trim((string)($in['title'] ?? ''));
        $subtitle = trim((string)($in['subtitle'] ?? ''));
        $badge = trim((string)($in['badge_text'] ?? 'Offre'));
        $discount = max(0, min(90, (float)($in['discount_percent'] ?? 0)));
        $catId = !empty($in['category_id']) ? (int)$in['category_id'] : null;
        $startsAt = trim((string)($in['starts_at'] ?? '')) ?: null;
        $endsAt = trim((string)($in['ends_at'] ?? '')) ?: null;
        $isActive = !isset($in['is_active']) || !empty($in['is_active']) ? 1 : 0;

        if (mb_strlen($title) < 2) {
            jsonResponse(['ok' => false, 'error' => 'Le titre de la promotion est requis.'], 422);
        }

        if ($method === 'POST') {
            $stmt = $pdo->prepare(
                'INSERT INTO promotions (title, subtitle, badge_text, discount_percent, category_id, starts_at, ends_at, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$title, $subtitle, $badge, $discount, $catId, $startsAt, $endsAt, $isActive]);
            jsonResponse(['ok' => true, 'id' => (int)$pdo->lastInsertId(), 'message' => 'Promotion ajoutée.'], 201);
        }

        if ($id <= 0) {
            jsonResponse(['ok' => false, 'error' => 'Identifiant de promotion manquant.'], 422);
        }
        $stmt = $pdo->prepare(
            'UPDATE promotions SET title = ?, subtitle = ?, badge_text = ?, discount_percent = ?, category_id = ?, starts_at = ?, ends_at = ?, is_active = ?
             WHERE id = ?'
        );
        $stmt->execute([$title, $subtitle, $badge, $discount, $catId, $startsAt, $endsAt, $isActive, $id]);
        jsonResponse(['ok' => true, 'message' => 'Promotion mise à jour.']);
    }

    if ($method === 'DELETE' && $id > 0) {
        $pdo->prepare('DELETE FROM promotions WHERE id = ?')->execute([$id]);
        jsonResponse(['ok' => true, 'message' => 'Promotion supprimée.']);
    }
}

// ------------------------------------------------------------
// 6. GESTION COMMANDES
// ------------------------------------------------------------
if ($resource === 'orders') {
    if ($method === 'PUT' && $id > 0) {
        $in = getJsonInput();
        $allowedStatuses = ['new', 'confirmed', 'preparing', 'ready', 'completed', 'cancelled'];
        $status = (string)($in['status'] ?? 'new');
        if (!in_array($status, $allowedStatuses, true)) {
            jsonResponse(['ok' => false, 'error' => 'Statut de commande invalide.'], 422);
        }
        $notes = mb_substr(trim((string)($in['admin_notes'] ?? '')), 0, 1000);
        $stmt = $pdo->prepare('UPDATE orders SET status = ?, admin_notes = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
        $stmt->execute([$status, $notes, $id]);
        jsonResponse(['ok' => true, 'message' => 'Commande mise à jour.']);
    }

    if ($method === 'DELETE' && $id > 0) {
        $pdo->prepare('DELETE FROM orders WHERE id = ?')->execute([$id]);
        jsonResponse(['ok' => true, 'message' => 'Commande supprimée.']);
    }
}

// ------------------------------------------------------------
// 7. PARAMÈTRES DE MARQUE & BOUTIQUE
// ------------------------------------------------------------
if ($resource === 'settings' && $method === 'PUT') {
    $in = getJsonInput();
    $allowedKeys = [
        'brand_name', 'brand_monogram', 'brand_tagline', 'is_demo_mode', 'currency_symbol',
        'hero_kicker', 'hero_title', 'hero_subtitle', 'brand_story_title', 'brand_story',
        'whatsapp_enabled', 'whatsapp_number', 'whatsapp_message',
        'phone', 'email', 'address', 'city', 'opening_hours',
        'map_lat', 'map_lng', 'meta_description',
        'instagram_url', 'facebook_url', 'custom_order_lead_time',
    ];

    $stmt = $pdo->prepare(
        'INSERT INTO settings (setting_key, setting_value, updated_at)
         VALUES (?, ?, CURRENT_TIMESTAMP)
         ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value, updated_at = CURRENT_TIMESTAMP'
    );
    foreach ($allowedKeys as $key) {
        if (!array_key_exists($key, $in)) {
            continue;
        }
        $val = (string)$in[$key];
        if ($key === 'whatsapp_number') {
            $val = preg_replace('/\D+/', '', $val) ?: '';
        }
        if ($key === 'is_demo_mode' || $key === 'whatsapp_enabled') {
            $val = ($val === '1' || $val === 'true' || $in[$key] === true) ? '1' : '0';
        }
        $stmt->execute([$key, trim($val)]);
    }

    jsonResponse(['ok' => true, 'message' => 'Paramètres de la marque enregistrés.']);
}

jsonResponse(['ok' => false, 'error' => 'Ressource ou méthode invalide.'], 400);
