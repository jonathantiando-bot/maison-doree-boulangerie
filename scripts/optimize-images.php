<?php
declare(strict_types=1);

/**
 * Script CLI : optimisation et création de la bibliothèque locale de 18 images WebP.
 * Usage : php scripts/optimize-images.php [--force] [--only=slug1,slug2] [--skip=slug=N]
 *
 * - boutique-interieur.webp provient de l'image générée par IA en Phase 2.
 * - Les 17 autres visuels proviennent de photographies libres de droits
 *   (Openverse / Wikimedia Commons), téléchargées localement, recadrées,
 *   harmonisées dans une tonalité chaude et converties en WebP.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Exécution CLI uniquement.\n");
}

$rootDir = dirname(__DIR__);
$editorialDir = $rootDir . '/assets/images/editorial';
$produitsDir = $rootDir . '/assets/images/produits';
$uploadsDir = $rootDir . '/assets/images/uploads';
$scratchDir = 'C:\\Users\\USER\\.gemini\\antigravity\\brain\\95413a30-39bd-4ae9-a99d-90cb71c78ca2\\scratch';
$aiInteriorPath = 'C:\\Users\\USER\\.gemini\\antigravity\\brain\\95413a30-39bd-4ae9-a99d-90cb71c78ca2\\french_bakery_interior_1797902812564.jpg';

foreach ([$editorialDir, $produitsDir, $uploadsDir, $scratchDir] as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
}

$args = getopt('', ['force', 'only:', 'skip:', 'query:']);
$force = isset($args['force']);
$onlyList = isset($args['only']) ? array_filter(array_map('trim', explode(',', (string)$args['only']))) : [];
$skipMap = [];
if (isset($args['skip'])) {
    foreach (explode(',', (string)$args['skip']) as $pair) {
        if (str_contains($pair, '=')) {
            [$k, $v] = explode('=', $pair, 2);
            $skipMap[trim($k)] = max(0, (int)$v);
        }
    }
}
$customQueries = [];
if (isset($args['query'])) {
    foreach (explode('|', (string)$args['query']) as $pair) {
        if (str_contains($pair, '=')) {
            [$k, $v] = explode('=', $pair, 2);
            $customQueries[trim($k)] = trim($v);
        }
    }
}

$targets = [
    // Éditorial (6 visuels)
    [
        'slug' => 'hero-boulangerie',
        'dest' => $editorialDir . '/hero-boulangerie.webp',
        'w' => 1440,
        'h' => 810,
        'label' => 'Hero Boulangerie',
        'queries' => ['artisan sourdough bread loaves bakery', 'french bakery bread table', 'sourdough bread loaf crust'],
        'avoid' => ['sign', 'logo', 'map', 'diagram', 'sandwich', 'burger', 'pizza', 'supermarket'],
    ],
    [
        'slug' => 'boutique-interieur',
        'dest' => $editorialDir . '/boutique-interieur.webp',
        'w' => 1200,
        'h' => 900,
        'label' => 'Boutique Interieur (IA)',
        'local' => $aiInteriorPath,
    ],
    [
        'slug' => 'savoir-faire-petrissage',
        'dest' => $editorialDir . '/savoir-faire-petrissage.webp',
        'w' => 1200,
        'h' => 900,
        'label' => 'Petrisssage Artisanal',
        'queries' => ['kneading bread dough hands flour', 'baker kneading dough', 'bread dough flour hands'],
        'avoid' => ['pizza', 'pasta', 'cookie', 'diagram', 'logo', 'sign'],
    ],
    [
        'slug' => 'savoir-faire-four',
        'dest' => $editorialDir . '/savoir-faire-four.webp',
        'w' => 1200,
        'h' => 900,
        'label' => 'Four a Sole',
        'queries' => ['baking bread wood oven bakery', 'bread oven peel baker', 'artisan bread oven'],
        'avoid' => ['pizza', 'logo', 'diagram', 'microwave', 'toaster', 'recipe'],
    ],
    [
        'slug' => 'petit-dejeuner-table',
        'dest' => $editorialDir . '/petit-dejeuner-table.webp',
        'w' => 1200,
        'h' => 900,
        'label' => 'Petit-Dejeuner',
        'queries' => ['croissant coffee french breakfast', 'breakfast croissant coffee table', 'french breakfast pastry coffee'],
        'avoid' => ['egg', 'bacon', 'sausage', 'pancake', 'waffle', 'menu', 'logo'],
    ],
    [
        'slug' => 'vitrine-patisseries',
        'dest' => $editorialDir . '/vitrine-patisseries.webp',
        'w' => 1200,
        'h' => 900,
        'label' => 'Vitrine Patisseries',
        'queries' => ['french patisserie pastry display', 'patisserie tarts display case', 'french pastries bakery window'],
        'avoid' => ['logo', 'sign', 'street', 'exterior', 'building'],
    ],

    // Produits (12 visuels strictement uniques)
    [
        'slug' => 'pain-campagne-levain',
        'dest' => $produitsDir . '/pain-campagne-levain.webp',
        'w' => 900,
        'h' => 675,
        'label' => 'Pain Campagne Levain',
        'queries' => ['round sourdough boule bread loaf', 'pain de campagne sourdough loaf', 'artisan sourdough bread sliced'],
        'avoid' => ['sandwich', 'toast', 'egg', 'avocado', 'diagram', 'logo'],
    ],
    [
        'slug' => 'pain-seigle-noix',
        'dest' => $produitsDir . '/pain-seigle-noix.webp',
        'w' => 900,
        'h' => 675,
        'label' => 'Pain Seigle Noix',
        'queries' => ['walnut bread loaf', 'rye walnut bread sliced', 'pain aux noix bread'],
        'avoid' => ['cake', 'muffin', 'banana', 'zucchini', 'sandwich'],
    ],
    [
        'slug' => 'baguette-tradition',
        'dest' => $produitsDir . '/baguette-tradition.webp',
        'w' => 900,
        'h' => 675,
        'label' => 'Baguette Tradition',
        'queries' => ['french baguettes bread', 'baguette de tradition bread', 'fresh baked baguettes'],
        'avoid' => ['sandwich', 'hotdog', 'sub', 'shop', 'street', 'person', 'logo'],
    ],
    [
        'slug' => 'baguette-graines',
        'dest' => $produitsDir . '/baguette-graines.webp',
        'w' => 900,
        'h' => 675,
        'label' => 'Baguette Graines',
        'queries' => ['seeded baguette sesame bread', 'multigrain bread loaf seeds', 'sesame seed bread baguette'],
        'avoid' => ['burger', 'bun', 'sandwich', 'bagel', 'pizza'],
    ],
    [
        'slug' => 'croissant-beurre',
        'dest' => $produitsDir . '/croissant-beurre.webp',
        'w' => 900,
        'h' => 675,
        'label' => 'Croissant Beurre',
        'queries' => ['butter croissant pastry close up', 'fresh golden croissant plate', 'french croissant flaky'],
        'avoid' => ['sandwich', 'ham', 'cheese', 'chocolate', 'miniature', 'toy', 'drawing'],
    ],
    [
        'slug' => 'pain-chocolat',
        'dest' => $produitsDir . '/pain-chocolat.webp',
        'w' => 900,
        'h' => 675,
        'label' => 'Pain au Chocolat',
        'queries' => ['pain au chocolat bakery', 'chocolate croissant pastry', 'chocolatine pastry'],
        'avoid' => ['miniature', 'toy', 'drawing', 'illustration', 'wrapper'],
    ],
    [
        'slug' => 'tarte-citron-meringuee',
        'dest' => $produitsDir . '/tarte-citron-meringuee.webp',
        'w' => 900,
        'h' => 675,
        'label' => 'Tarte Citron Meringuee',
        'queries' => ['tarte au citron meringuee', 'lemon meringue tart', 'lemon meringue tartlet'],
        'avoid' => ['pie box', 'drawing', 'recipe', 'diagram', 'cocktail'],
    ],
    [
        'slug' => 'paris-brest-noisette',
        'dest' => $produitsDir . '/paris-brest-noisette.webp',
        'w' => 900,
        'h' => 675,
        'label' => 'Paris-Brest Noisette',
        'queries' => ['paris brest pastry', 'paris-brest dessert praline', 'paris brest patisserie'],
        'avoid' => ['city', 'bridge', 'bicycle', 'race', 'train', 'map', 'poster', 'logo'],
    ],
    [
        'slug' => 'entremet-chocolat-noisette',
        'dest' => $produitsDir . '/entremet-chocolat-noisette.webp',
        'w' => 900,
        'h' => 675,
        'label' => 'Entremet Chocolat',
        'queries' => ['chocolate entremet cake glaze', 'chocolate ganache tart cake patisserie', 'french chocolate mousse cake'],
        'avoid' => ['cupcake', 'brownie box', 'birthday candle', 'cartoon', 'drawing'],
    ],
    [
        'slug' => 'gateau-fraisier-vanille',
        'dest' => $produitsDir . '/gateau-fraisier-vanille.webp',
        'w' => 900,
        'h' => 675,
        'label' => 'Gateau Fraisier',
        'queries' => ['fraisier cake strawberry', 'french strawberry cake patisserie', 'gateau fraisier'],
        'avoid' => ['plant', 'garden', 'farm', 'fruit field', 'smoothie', 'drawing'],
    ],
    [
        'slug' => 'sandwich-baguette-poulet',
        'dest' => $produitsDir . '/sandwich-baguette-poulet.webp',
        'w' => 900,
        'h' => 675,
        'label' => 'Sandwich Baguette Poulet',
        'queries' => ['chicken baguette sandwich', 'baguette sandwich gourmet', 'french baguette sandwich'],
        'avoid' => ['subway', 'wrapper', 'menu', 'fast food', 'hot dog', 'logo'],
    ],
    [
        'slug' => 'sandwich-focaccia-legumes',
        'dest' => $produitsDir . '/sandwich-focaccia-legumes.webp',
        'w' => 900,
        'h' => 675,
        'label' => 'Sandwich Focaccia',
        'queries' => ['focaccia sandwich vegetables', 'roasted vegetable focaccia sandwich', 'focaccia sandwich'],
        'avoid' => ['logo', 'menu', 'wrapper', 'diagram'],
    ],
];

$sourcesPath = $rootDir . '/assets/images/sources.json';
$sources = file_exists($sourcesPath) ? (json_decode((string)file_get_contents($sourcesPath), true) ?: []) : [];
$usedUrls = [];
foreach ($sources as $slug => $meta) {
    if (!empty($meta['url']) && !in_array($slug, $onlyList, true)) {
        $usedUrls[$meta['url']] = true;
    }
}

function httpGet(string $url, int $timeout = 20): ?string
{
    $ctx = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => $timeout,
            'header' => "User-Agent: MaisonDoreeDemo/1.0 (https://example.test; contact@example.test)\r\nAccept: */*\r\n",
            'ignore_errors' => true,
        ],
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
        ],
    ]);
    $data = @file_get_contents($url, false, $ctx);
    if ($data === false || strlen($data) < 1000) {
        return null;
    }
    if (isset($http_response_header[0]) && !preg_match('/\s(200|201)\s/', $http_response_header[0])) {
        return null;
    }
    return $data;
}

function searchOpenverse(string $query): array
{
    $url = 'https://api.openverse.org/v1/images/?q=' . urlencode($query)
        . '&page_size=18&aspect_ratio=wide&license_type=commercial';
    $raw = httpGet($url, 15);
    if (!$raw) {
        return [];
    }
    $json = json_decode($raw, true);
    if (!isset($json['results']) || !is_array($json['results'])) {
        return [];
    }
    $items = [];
    foreach ($json['results'] as $r) {
        $imgUrl = (string)($r['url'] ?? '');
        $w = (int)($r['width'] ?? 0);
        $h = (int)($r['height'] ?? 0);
        if (!$imgUrl || $w < 700 || $h < 420 || $w < $h) {
            continue;
        }
        $items[] = [
            'url' => $imgUrl,
            'title' => strtolower((string)($r['title'] ?? '')),
            'width' => $w,
            'height' => $h,
            'source' => 'Openverse/' . ($r['source'] ?? 'web'),
            'license' => (string)($r['license'] ?? 'CC'),
            'creator' => (string)($r['creator'] ?? ''),
        ];
    }
    return $items;
}

function searchWikimedia(string $query): array
{
    $url = 'https://commons.wikimedia.org/w/api.php?action=query&generator=search&gsrnamespace=6'
        . '&gsrsearch=' . urlencode($query . ' filetype:bitmap')
        . '&gsrlimit=15&prop=imageinfo&iiprop=url|size|mime|extmetadata&iiurlwidth=1280&format=json';
    $raw = httpGet($url, 15);
    if (!$raw) {
        return [];
    }
    $json = json_decode($raw, true);
    $pages = $json['query']['pages'] ?? [];
    if (!is_array($pages)) {
        return [];
    }
    $items = [];
    foreach ($pages as $p) {
        $ii = $p['imageinfo'][0] ?? null;
        if (!$ii) {
            continue;
        }
        $mime = (string)($ii['mime'] ?? '');
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            continue;
        }
        $w = (int)($ii['width'] ?? 0);
        $h = (int)($ii['height'] ?? 0);
        if ($w < 700 || $h < 450 || $w < $h) {
            continue;
        }
        $dlUrl = (string)($ii['thumburl'] ?? $ii['url'] ?? '');
        if (!$dlUrl) {
            continue;
        }
        $items[] = [
            'url' => $dlUrl,
            'title' => strtolower((string)($p['title'] ?? '')),
            'width' => $w,
            'height' => $h,
            'source' => 'Wikimedia Commons',
            'license' => strip_tags((string)($ii['extmetadata']['LicenseShortName']['value'] ?? 'CC')),
            'creator' => strip_tags((string)($ii['extmetadata']['Artist']['value'] ?? '')),
        ];
    }
    return $items;
}

function isBadTitle(string $title, array $avoid): bool
{
    foreach ($avoid as $word) {
        if (str_contains($title, strtolower($word))) {
            return true;
        }
    }
    return false;
}

function createImageFromStringSafe(string $bytes): ?GdImage
{
    $info = @getimagesizefromstring($bytes);
    if (!$info || empty($info['mime'])) {
        return null;
    }
    $im = @imagecreatefromstring($bytes);
    if (!$im instanceof GdImage) {
        return null;
    }
    return $im;
}

function renderWebp(GdImage $src, string $destPath, int $targetW, int $targetH, bool $warmGrade = true): array
{
    $srcW = imagesx($src);
    $srcH = imagesy($src);
    $srcRatio = $srcW / max(1, $srcH);
    $dstRatio = $targetW / max(1, $targetH);

    if ($srcRatio > $dstRatio) {
        $cropH = $srcH;
        $cropW = (int)round($srcH * $dstRatio);
        $cropX = (int)round(($srcW - $cropW) / 2);
        $cropY = 0;
    } else {
        $cropW = $srcW;
        $cropH = (int)round($srcW / $dstRatio);
        $cropX = 0;
        $cropY = (int)round(($srcH - $cropH) / 2);
    }

    $dst = imagecreatetruecolor($targetW, $targetH);
    imagealphablending($dst, true);
    imagesavealpha($dst, true);
    imagecopyresampled($dst, $src, 0, 0, $cropX, $cropY, $targetW, $targetH, $cropW, $cropH);

    if ($warmGrade) {
        // Harmonisation subtile vers des tons chauds crème/dorés
        imagefilter($dst, IMG_FILTER_COLORIZE, 8, 3, -5, 0);
        imagefilter($dst, IMG_FILTER_CONTRAST, -4);
    }

    $ok = imagewebp($dst, $destPath, 84);
    imagedestroy($dst);
    if (!$ok || !file_exists($destPath) || filesize($destPath) < 3000) {
        throw new RuntimeException("Échec de génération WebP : $destPath");
    }
    return [
        'width' => $targetW,
        'height' => $targetH,
        'bytes' => (int)filesize($destPath),
    ];
}

foreach ($targets as $t) {
    $slug = $t['slug'];
    if ($onlyList && !in_array($slug, $onlyList, true)) {
        continue;
    }
    if (!$force && !$onlyList && file_exists($t['dest']) && filesize($t['dest']) > 5000 && isset($sources[$slug])) {
        echo "[SKIP] $slug (déjà présent)\n";
        continue;
    }

    if (!empty($t['local'])) {
        if (!file_exists($t['local'])) {
            echo "[ERR ] $slug fichier local introuvable: {$t['local']}\n";
            continue;
        }
        $bytes = (string)file_get_contents($t['local']);
        $im = createImageFromStringSafe($bytes);
        if (!$im) {
            echo "[ERR ] $slug image locale invalide\n";
            continue;
        }
        $res = renderWebp($im, $t['dest'], $t['w'], $t['h'], false);
        imagedestroy($im);
        $sources[$slug] = [
            'source' => 'IA générée (local)',
            'license' => 'Propriétaire projet',
            'creator' => 'image-generator',
            'url' => 'local-ai',
            'bytes' => $res['bytes'],
            'width' => $res['width'],
            'height' => $res['height'],
        ];
        echo sprintf("[OK  ] %-28s %6.1f Ko  (IA locale)\n", $slug, $res['bytes'] / 1024);
        continue;
    }

    $queries = $t['queries'];
    if (isset($customQueries[$slug])) {
        array_unshift($queries, $customQueries[$slug]);
    }
    $avoid = $t['avoid'] ?? [];
    $skip = $skipMap[$slug] ?? 0;

    $candidates = [];
    foreach ($queries as $q) {
        $ov = searchOpenverse($q);
        $wm = searchWikimedia($q);
        $candidates = array_merge($candidates, $ov, $wm);
        if (count($candidates) >= 12 + $skip) {
            break;
        }
    }

    $chosen = null;
    $seenLocal = [];
    $idx = 0;
    foreach ($candidates as $cand) {
        $u = $cand['url'];
        if (isset($usedUrls[$u]) || isset($seenLocal[$u])) {
            continue;
        }
        $seenLocal[$u] = true;
        if (isBadTitle($cand['title'], $avoid)) {
            continue;
        }
        // Favoriser des formats proches de 4:3 ou 16:9
        $ratio = $cand['width'] / max(1, $cand['height']);
        if ($ratio < 1.15 || $ratio > 2.2) {
            continue;
        }
        if ($idx < $skip) {
            $idx++;
            continue;
        }
        $bytes = httpGet($u, 20);
        if (!$bytes) {
            continue;
        }
        $im = createImageFromStringSafe($bytes);
        if (!$im) {
            continue;
        }
        if (imagesx($im) < 600 || imagesy($im) < 400) {
            imagedestroy($im);
            continue;
        }
        $res = renderWebp($im, $t['dest'], $t['w'], $t['h'], true);
        imagedestroy($im);
        $usedUrls[$u] = true;
        $sources[$slug] = [
            'source' => $cand['source'],
            'license' => $cand['license'],
            'creator' => $cand['creator'],
            'title' => $cand['title'],
            'url' => $u,
            'bytes' => $res['bytes'],
            'width' => $res['width'],
            'height' => $res['height'],
        ];
        $chosen = $cand;
        echo sprintf(
            "[OK  ] %-28s %6.1f Ko  (%s | %s)\n",
            $slug,
            $res['bytes'] / 1024,
            $cand['source'],
            substr($cand['title'], 0, 42)
        );
        break;
    }

    if (!$chosen) {
        echo "[FAIL] $slug — aucun visuel valide trouvé!\n";
    }
}

file_put_contents($sourcesPath, json_encode($sources, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

// Générer la planche-contact 3 x 6
$cols = 3;
$rows = 6;
$cellW = 420;
$cellH = 315;
$labelH = 30;
$sheet = imagecreatetruecolor($cols * $cellW, $rows * ($cellH + $labelH));
$bg = imagecolorallocate($sheet, 250, 246, 240);
$fg = imagecolorallocate($sheet, 42, 27, 18);
$band = imagecolorallocate($sheet, 231, 216, 195);
imagefill($sheet, 0, 0, $bg);

foreach ($targets as $i => $t) {
    $col = $i % $cols;
    $row = intdiv($i, $cols);
    $x = $col * $cellW;
    $y = $row * ($cellH + $labelH);
    imagefilledrectangle($sheet, $x, $y + $cellH, $x + $cellW - 2, $y + $cellH + $labelH - 2, $band);
    if (file_exists($t['dest']) && filesize($t['dest']) > 1000) {
        $im = @imagecreatefromwebp($t['dest']);
        if ($im) {
            imagecopyresampled($sheet, $im, $x + 2, $y + 2, 0, 0, $cellW - 6, $cellH - 4, imagesx($im), imagesy($im));
            imagedestroy($im);
        }
    }
    $text = sprintf('%02d. %s', $i + 1, $t['slug']);
    imagestring($sheet, 4, $x + 10, $y + $cellH + 7, $text, $fg);
}

$sheetPath = $scratchDir . '\\contact-sheet.jpg';
imagejpeg($sheet, $sheetPath, 85);
imagedestroy($sheet);
echo "\nPlanche-contact générée : $sheetPath\n";
