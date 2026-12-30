<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/database.php';

sendSecurityHeaders();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = (string)($_GET['action'] ?? 'bootstrap');
$pdo = getDb();

if ($method === 'GET' && $action === 'bootstrap') {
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

    jsonResponse([
        'ok' => true,
        'settings' => $settings,
        'categories' => $categories,
        'products' => $products,
        'promotions' => $activePromos,
        'gallery' => getGalleryItems(),
        'csrf_token' => getCsrfToken(),
    ]);
}

if ($method === 'POST' && $action === 'order') {
    $input = getJsonInput();
    if (!$input) {
        $input = $_POST;
    }

    $customerName = trim((string)($input['customer_name'] ?? ''));
    $customerPhone = trim((string)($input['customer_phone'] ?? ''));
    $desiredDate = trim((string)($input['desired_date'] ?? ''));
    $instructions = trim((string)($input['instructions'] ?? ''));
    $itemsInput = $input['items'] ?? [];

    if (mb_strlen($customerName) < 2 || mb_strlen($customerName) > 120) {
        jsonResponse(['ok' => false, 'error' => 'Veuillez renseigner votre nom (minimum 2 caractères).'], 422);
    }

    $digitsOnly = preg_replace('/\D+/', '', $customerPhone);
    if (mb_strlen($customerPhone) < 6 || strlen((string)$digitsOnly) < 6 || mb_strlen($customerPhone) > 40) {
        jsonResponse(['ok' => false, 'error' => 'Veuillez renseigner un numéro de téléphone valide.'], 422);
    }

    $today = date('Y-m-d');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $desiredDate) || $desiredDate < $today) {
        jsonResponse(['ok' => false, 'error' => 'Veuillez choisir une date souhaitée valide (aujourd\'hui ou ultérieure).'], 422);
    }

    if (!is_array($itemsInput) || count($itemsInput) === 0) {
        jsonResponse(['ok' => false, 'error' => 'Veuillez sélectionner au moins un produit et une quantité.'], 422);
    }

    // Recalcul strict côté serveur depuis la base SQLite
    $settings = getAllSettings($pdo);
    $currency = (string)($settings['currency_symbol'] ?? '€');
    $activePromos = getActivePromotions($pdo);

    $prodRows = $pdo->query(
        'SELECT p.*, c.name AS category_name, c.slug AS category_slug
         FROM products p
         INNER JOIN categories c ON c.id = p.category_id
         WHERE p.is_active = 1'
    )->fetchAll();
    $enriched = enrichProductsWithPromotions($prodRows, $activePromos);
    $prodById = [];
    foreach ($enriched as $pr) {
        $prodById[(int)$pr['id']] = $pr;
    }

    $validatedItems = [];
    $estimatedTotal = 0.0;
    foreach ($itemsInput as $row) {
        if (!is_array($row)) {
            continue;
        }
        $pid = (int)($row['product_id'] ?? 0);
        $qty = (int)($row['quantity'] ?? 0);
        if ($pid <= 0 || $qty <= 0 || $qty > 200) {
            continue;
        }
        if (!isset($prodById[$pid])) {
            jsonResponse(['ok' => false, 'error' => 'Un des produits sélectionnés n\'est plus disponible.'], 422);
        }
        $product = $prodById[$pid];
        $unitPrice = (float)$product['effective_price'];
        $lineTotal = round($unitPrice * $qty, 2);
        $estimatedTotal += $lineTotal;
        $validatedItems[] = [
            'product_id' => $pid,
            'name' => (string)$product['name'],
            'base_price' => (float)$product['price'],
            'unit_price' => $unitPrice,
            'quantity' => $qty,
            'line_total' => $lineTotal,
        ];
    }

    if (count($validatedItems) === 0) {
        jsonResponse(['ok' => false, 'error' => 'Aucun produit valide avec quantité ≥ 1 n\'a été fourni.'], 422);
    }

    $estimatedTotal = round($estimatedTotal, 2);
    $reference = 'CMD-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
    $instructions = mb_substr($instructions, 0, 1200);

    $stmt = $pdo->prepare(
        'INSERT INTO orders (
            reference, customer_name, customer_phone, desired_date, items_json,
            estimated_total, currency_symbol, instructions, status, is_demo
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'new\', 0)'
    );
    $stmt->execute([
        $reference,
        $customerName,
        $customerPhone,
        $desiredDate,
        json_encode($validatedItems, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        $estimatedTotal,
        $currency,
        $instructions,
    ]);

    jsonResponse([
        'ok' => true,
        'order' => [
            'id' => (int)$pdo->lastInsertId(),
            'reference' => $reference,
            'customer_name' => $customerName,
            'customer_phone' => $customerPhone,
            'desired_date' => $desiredDate,
            'items' => $validatedItems,
            'estimated_total' => $estimatedTotal,
            'currency_symbol' => $currency,
            'instructions' => $instructions,
            'status' => 'new',
        ],
    ], 201);
}

jsonResponse(['ok' => false, 'error' => 'Action ou méthode non supportée.'], 405);
