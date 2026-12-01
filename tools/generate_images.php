<?php
/** Génère les illustrations SVG locales (aucun téléchargement requis). */

declare(strict_types=1);

$dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images';
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}

function escxml(string $s): string
{
    return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function grains(string $color): string
{
    $out = '';
    for ($i = 0; $i < 26; $i++) {
        $x = 120 + ($i * 37) % 165;
        $y = 112 + (($i * 53) % 70);
        $out .= '<ellipse cx="' . $x . '" cy="' . $y . '" rx="7" ry="3.5" fill="' . $color . '" opacity=".85"/>';
    }
    return $out;
}

function chicken(string $color): string
{
    return '<rect x="145" y="118" width="105" height="62" rx="24" fill="' . $color . '"/>'
        . '<path d="M150 150h95" stroke="#fff" stroke-width="7" opacity=".35"/>'
        . '<circle cx="170" cy="138" r="8" fill="#fff" opacity=".25"/>';
}

function fish(string $color): string
{
    return '<path d="M132 150c25-38 78-42 112 0-34 42-87 38-112 0Z" fill="' . $color . '"/>'
        . '<path d="m244 150 34-24v48Z" fill="' . $color . '"/>'
        . '<circle cx="165" cy="145" r="5" fill="#2b1b1b"/>';
}

function banana(string $color): string
{
    return '<path d="M128 178c36 34 96 30 132-28-16 62-86 78-132 28Z" fill="' . $color . '"/>'
        . '<path d="M132 174c34 28 86 24 122-20" stroke="#fff" stroke-width="6" opacity=".35" fill="none"/>';
}

function drink(string $color): string
{
    return '<path d="M168 100h64l-8 96h-48Z" fill="' . $color . '" opacity=".9"/>'
        . '<rect x="163" y="94" width="74" height="12" rx="6" fill="#fff" opacity=".75"/>'
        . '<path d="M198 94l22-38" stroke="#fff" stroke-width="8" stroke-linecap="round"/>';
}

function dessert(string $color): string
{
    return '<rect x="142" y="132" width="116" height="58" rx="10" fill="' . $color . '"/>'
        . '<path d="M142 150c20-18 36 14 58 0s38 16 58 0v18H142Z" fill="#fff" opacity=".35"/>'
        . '<circle cx="200" cy="122" r="13" fill="#a33b4a"/>';
}

function triangleFood(string $color): string
{
    $out = '';
    foreach ([[150,130],[200,126],[178,166]] as $p) {
        $out .= '<path d="M' . $p[0] . ' ' . $p[1] . 'l30 0-15 34Z" fill="' . $color . '"/>';
    }
    return $out;
}

function pizza(): string
{
    $out = '<circle cx="200" cy="150" r="68" fill="#e8a83c"/><circle cx="200" cy="150" r="56" fill="#f6d27a"/>';
    foreach ([[178,132],[218,130],[200,170],[176,166],[224,166]] as $p) {
        $out .= '<circle cx="' . $p[0] . '" cy="' . $p[1] . '" r="10" fill="#a33b4a"/>';
    }
    return $out;
}

function burger(): string
{
    return '<path d="M140 138a60 34 0 0 1 120 0Z" fill="#e7a94a"/>'
        . '<rect x="138" y="138" width="124" height="16" rx="8" fill="#6f9c4b"/>'
        . '<rect x="136" y="154" width="128" height="18" rx="8" fill="#7b3f2b"/>'
        . '<path d="M140 172h120a60 24 0 0 1-120 0Z" fill="#d9953d"/>';
}

function salad(string $color): string
{
    $out = '';
    foreach ([[168,142,20],[205,132,24],[230,158,18],[186,166,22]] as $p) {
        $out .= '<circle cx="' . $p[0] . '" cy="' . $p[1] . '" r="' . $p[2] . '" fill="' . $color . '"/>';
    }
    return $out;
}

function svg_meal(string $file, string $label, string $bg, string $accent, string $kind): string
{
    $drawing = '';
    switch ($kind) {
        case 'grains':   $drawing = grains($accent); break;
        case 'chicken':  $drawing = chicken($accent); break;
        case 'fish':     $drawing = fish($accent); break;
        case 'banana':   $drawing = banana($accent); break;
        case 'drink':    $drawing = drink($accent); break;
        case 'dessert':  $drawing = dessert($accent); break;
        case 'snack':    $drawing = triangleFood($accent); break;
        case 'pizza':    $drawing = pizza(); break;
        case 'burger':   $drawing = burger(); break;
        case 'salad':    $drawing = salad($accent); break;
        default:         $drawing = chicken($accent);
    }

    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 300" role="img" aria-label="' . escxml($label) . '">'
        . '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">'
        . '<stop offset="0" stop-color="' . $bg . '"/><stop offset="1" stop-color="#fffaf2"/>'
        . '</linearGradient></defs>'
        . '<rect width="400" height="300" fill="url(#g)"/>'
        . '<circle cx="200" cy="150" r="104" fill="#fff" opacity=".82"/>'
        . '<circle cx="200" cy="150" r="92" fill="none" stroke="#e7d7c5" stroke-width="3"/>'
        . $drawing
        . '<rect x="0" y="252" width="400" height="48" fill="#7b1626" opacity=".94"/>'
        . '<text x="200" y="282" text-anchor="middle" font-family="Segoe UI,Arial,sans-serif" font-size="20" font-weight="700" fill="#fff">' . escxml($label) . '</text>'
        . '</svg>';
}

$meals = [
    'riz-viande'      => ['Riz et viande', '#f6e2c8', '#b9793f', 'grains'],
    'riz-haricots'    => ['Riz et haricots', '#f5e7d0', '#8a5a32', 'grains'],
    'poulet-frites'   => ['Poulet-frites', '#fde8c4', '#d58932', 'chicken'],
    'poulet-grille'   => ['Poulet grillé', '#f8dfc8', '#a95627', 'chicken'],
    'poulet-creme'    => ['Poulet à la crème', '#f7eddf', '#c79a5b', 'chicken'],
    'poisson-grille'  => ['Poisson grillé', '#dceef0', '#3f8b96', 'fish'],
    'poisson-frit'    => ['Poisson frit', '#e8f0df', '#4b8b5a', 'fish'],
    'banane-plantain' => ['Banane plantain', '#fff1b8', '#e0a92c', 'banana'],
    'frites'          => ['Frites maison', '#fff0c9', '#e2a32f', 'banana'],
    'salade'          => ['Salade fraîche', '#e4f3df', '#6aa65a', 'salad'],
    'sambusa'         => ['Sambusa', '#f9e6c5', '#c07c2e', 'snack'],
    'pizza'           => ['Pizza', '#fde3cf', '#c0443a', 'pizza'],
    'hamburger'       => ['Hamburger', '#f9e1c6', '#8a4a2a', 'burger'],
    'jus-naturel'     => ['Jus naturel', '#fff0cd', '#e49b2c', 'drink'],
    'eau-minerale'    => ['Eau minérale', '#e3f3fb', '#59a8c9', 'drink'],
    'gateau'          => ['Gâteau au chocolat', '#f3e0d5', '#7b3f2b', 'dessert'],
    'glace'           => ['Glace vanille', '#f7efe2', '#d8b77a', 'dessert'],
];

foreach ($meals as $file => $data) {
    file_put_contents($dir . DIRECTORY_SEPARATOR . $file . '.svg', svg_meal($file, $data[0], $data[1], $data[2], $data[3]));
}

file_put_contents($dir . DIRECTORY_SEPARATOR . 'default.svg', svg_meal('default', 'LV-RESTAURANT', '#f6e6d8', '#8a6a55', 'chicken'));

file_put_contents($dir . DIRECTORY_SEPARATOR . 'hero-restaurant.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 480">'
    . '<defs><linearGradient id="h" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#7b1626"/><stop offset="1" stop-color="#b1283f"/></linearGradient></defs>'
    . '<rect width="640" height="480" rx="28" fill="url(#h)"/>'
    . '<circle cx="320" cy="225" r="160" fill="#fff" opacity=".10"/>'
    . '<circle cx="320" cy="225" r="132" fill="#fffaf2"/>'
    . '<circle cx="320" cy="225" r="116" fill="none" stroke="#e7d7c5" stroke-width="4"/>'
    . chicken('#c47b32')
    . grains('#e2b85c')
    . '<path d="M60 60h150M60 84h100" stroke="#fff" stroke-width="8" opacity=".25" stroke-linecap="round"/>'
    . '<text x="320" y="415" text-anchor="middle" font-family="Segoe UI,Arial,sans-serif" font-size="30" font-weight="800" fill="#fff">Le goût de chez nous</text>'
    . '</svg>');

file_put_contents($dir . DIRECTORY_SEPARATOR . 'favicon.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">'
    . '<rect width="64" height="64" rx="14" fill="#7b1626"/>'
    . '<text x="32" y="43" text-anchor="middle" font-family="Arial,sans-serif" font-size="30" font-weight="800" fill="#fff">LV</text>'
    . '</svg>');

echo "Images générées dans : " . $dir . DIRECTORY_SEPARATOR . PHP_EOL;
