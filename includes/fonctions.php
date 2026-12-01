<?php
/** Fonctions utilitaires : sécurité, catalogue, panier, commandes, affichage. */

declare(strict_types=1);

require_once __DIR__ . '/icons.php';

/* ------------------------------------------------------------------ */
/* Sécurité et utilitaires                                             */
/* ------------------------------------------------------------------ */

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function prix($value): string
{
    return number_format((float)$value, 0, ',', '.') . ' FC';
}

function date_fr(string $date): string
{
    $timestamp = strtotime($date);
    return $timestamp === false ? $date : date('d/m/Y à H:i', $timestamp);
}

function redirect(string $path): void
{
    if (preg_match('#^https?://#i', $path)) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . BASE_URL . ltrim($path, '/'));
    }
    exit;
}

function flash_add(string $type, string $message): void
{
    $key = 'flash_' . $type;
    if (!isset($_SESSION[$key]) || !is_array($_SESSION[$key])) {
        $_SESSION[$key] = [];
    }
    $_SESSION[$key][] = $message;
}

function flash_render(string $type): string
{
    $key = 'flash_' . $type;
    $messages = $_SESSION[$key] ?? [];
    unset($_SESSION[$key]);
    if (!$messages) {
        return '';
    }
    $html = '<div class="alert alert-' . e($type) . '">';
    foreach ($messages as $message) {
        $html .= '<div>' . icon($type === 'error' ? 'close' : 'check', '', 16)
            . '<span>' . e($message) . '</span></div>';
    }
    return $html . '</div>';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verifier_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        echo '<!doctype html><html lang="fr"><meta charset="utf-8"><title>Accès refusé</title>'
            . '<body style="font-family:Arial,sans-serif;text-align:center;padding:60px;color:#7b1626">'
            . '<h1>Accès refusé</h1><p>Le jeton de sécurité du formulaire est invalide ou a expiré.</p>'
            . '<a href="' . e(BASE_URL) . 'index.php">Retour à l’accueil</a></body></html>';
        exit;
    }
}

function nettoyer($value, int $max = 500): string
{
    $value = is_string($value) ? trim($value) : '';
    $value = strip_tags($value);
    return function_exists('mb_substr') ? mb_substr($value, 0, $max) : substr($value, 0, $max);
}

function post(string $key, string $default = '', int $max = 500): string
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? nettoyer($_POST[$key], $max) : $default;
}

function get(string $key, string $default = ''): string
{
    return isset($_GET[$key]) && is_string($_GET[$key]) ? nettoyer($_GET[$key], 120) : $default;
}

function valider_telephone(string $tel): bool
{
    return (bool)preg_match('/^\+?[0-9][0-9\s\-\.()]{7,24}$/', $tel);
}

function valider_email(string $email): bool
{
    return $email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function slugify(string $texte): string
{
    $map = ['à'=>'a','á'=>'a','â'=>'a','ä'=>'a','ã'=>'a','ç'=>'c','è'=>'e','é'=>'e','ê'=>'e','ë'=>'e',
            'ì'=>'i','í'=>'i','î'=>'i','ï'=>'i','ò'=>'o','ó'=>'o','ô'=>'o','ö'=>'o','ù'=>'u','ú'=>'u',
            'û'=>'u','ü'=>'u','ñ'=>'n','ý'=>'y','ÿ'=>'y','œ'=>'oe'];
    $texte = strtr(mb_strtolower($texte), $map);
    $texte = preg_replace('/[^a-z0-9]+/', '-', $texte) ?? '';
    return trim($texte, '-');
}

function image_url(string $image): string
{
    $image = basename($image);
    if ($image === '') {
        $image = 'default.svg';
    }
    if (is_file(UPLOAD_PATH . $image)) {
        return UPLOAD_URL . rawurlencode($image);
    }
    return BASE_URL . 'assets/images/' . rawurlencode($image);
}

function upload_image(string $field, string $prefix): ?string
{
    if (!isset($_FILES[$field]) || !is_array($_FILES[$field])
        || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $file = $_FILES[$field];
    if ((int)$file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string)$file['tmp_name'])) {
        flash_add('error', 'Le téléversement de l’image a échoué.');
        return null;
    }
    if ((int)$file['size'] > MAX_UPLOAD_SIZE) {
        flash_add('error', 'L’image ne doit pas dépasser 2 Mo.');
        return null;
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string)$finfo->file((string)$file['tmp_name']);
    $allowed = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/gif'=>'gif', 'image/webp'=>'webp'];
    if (!isset($allowed[$mime])) {
        flash_add('error', 'Format d’image non autorisé (JPG, PNG, GIF ou WebP uniquement).');
        return null;
    }
    if (!is_dir(UPLOAD_PATH)) {
        @mkdir(UPLOAD_PATH, 0755, true);
    }
    $name = $prefix . '-' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    if (!move_uploaded_file((string)$file['tmp_name'], UPLOAD_PATH . $name)) {
        flash_add('error', 'Impossible d’enregistrer l’image.');
        return null;
    }
    return $name;
}

/* ------------------------------------------------------------------ */
/* Catalogue                                                           */
/* ------------------------------------------------------------------ */

function categories(): array
{
    return db()->query('SELECT c.*, (SELECT COUNT(*) FROM repas r WHERE r.categorie_id = c.id) AS nb_repas
                        FROM categories c ORDER BY c.id ASC')->fetchAll();
}

function categorie(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM categories WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    return $stmt->fetch() ?: null;
}

function repas_populaires(int $limit = 4): array
{
    $stmt = db()->prepare('SELECT r.*, c.nom AS categorie_nom FROM repas r
                           JOIN categories c ON c.id = r.categorie_id
                           WHERE r.disponible = 1 AND r.populaire = 1
                           ORDER BY r.id ASC LIMIT :limit');
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function repas(int $id): ?array
{
    $stmt = db()->prepare('SELECT r.*, c.nom AS categorie_nom FROM repas r
                           LEFT JOIN categories c ON c.id = r.categorie_id WHERE r.id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    return $stmt->fetch() ?: null;
}

function rechercher_repas(string $recherche = '', int $categorieId = 0): array
{
    $sql = 'SELECT r.*, c.nom AS categorie_nom FROM repas r
            LEFT JOIN categories c ON c.id = r.categorie_id WHERE 1=1';
    $params = [];
    if ($categorieId > 0) {
        $sql .= ' AND r.categorie_id = :cat';
        $params[':cat'] = $categorieId;
    }
    if ($recherche !== '') {
        $sql .= ' AND (r.nom LIKE :q1 OR r.description LIKE :q2 OR c.nom LIKE :q3)';
        $motif = '%' . $recherche . '%';
        $params[':q1'] = $motif;
        $params[':q2'] = $motif;
        $params[':q3'] = $motif;
    }
    $sql .= ' ORDER BY r.categorie_id ASC, r.id ASC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/* ------------------------------------------------------------------ */
/* Panier en session                                                   */
/* ------------------------------------------------------------------ */

function panier(): array
{
    if (!isset($_SESSION['panier']) || !is_array($_SESSION['panier'])) {
        $_SESSION['panier'] = [];
    }
    return $_SESSION['panier'];
}

function panier_ajouter(int $repasId, int $quantite = 1): array
{
    $meal = repas($repasId);
    if (!$meal) {
        return ['ok' => false, 'message' => 'Repas introuvable.'];
    }
    if (!(int)$meal['disponible']) {
        return ['ok' => false, 'message' => 'Ce repas est momentanément indisponible.'];
    }
    $quantite = max(1, min(20, $quantite));
    $panier = panier();
    $panier[$repasId] = min(20, (int)($panier[$repasId] ?? 0) + $quantite);
    $_SESSION['panier'] = $panier;
    return ['ok' => true, 'message' => $meal['nom'] . ' ajouté au panier.'];
}

function panier_modifier(int $repasId, int $quantite): void
{
    $panier = panier();
    if ($quantite <= 0) {
        unset($panier[$repasId]);
    } else {
        $panier[$repasId] = min(20, $quantite);
    }
    $_SESSION['panier'] = $panier;
}

function panier_retirer(int $repasId): void
{
    $panier = panier();
    unset($panier[$repasId]);
    $_SESSION['panier'] = $panier;
}

function panier_vider(): void
{
    $_SESSION['panier'] = [];
}

function panier_lignes(): array
{
    $panier = panier();
    if (!$panier) {
        return [];
    }
    $ids = array_map('intval', array_keys($panier));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare("SELECT r.*, c.nom AS categorie_nom FROM repas r
                           LEFT JOIN categories c ON c.id = r.categorie_id
                           WHERE r.id IN ($placeholders)");
    $stmt->execute($ids);
    $lignes = [];
    foreach ($stmt->fetchAll() as $meal) {
        $id = (int)$meal['id'];
        $lignes[] = [
            'id'         => $id,
            'nom'        => $meal['nom'],
            'image'      => $meal['image'],
            'categorie'  => $meal['categorie_nom'],
            'prix'       => (float)$meal['prix'],
            'quantite'   => (int)$panier[$id],
            'disponible' => (int)$meal['disponible'],
            'sous_total' => (float)$meal['prix'] * (int)$panier[$id],
        ];
    }
    return $lignes;
}

function panier_nb_articles(): int
{
    return array_sum(array_map('intval', panier()));
}

function panier_total(): float
{
    $total = 0.0;
    foreach (panier_lignes() as $ligne) {
        if ($ligne['disponible']) {
            $total += $ligne['sous_total'];
        }
    }
    return $total;
}

function panier_a_indisponible(): bool
{
    foreach (panier_lignes() as $ligne) {
        if (!$ligne['disponible']) {
            return true;
        }
    }
    return false;
}

/* ------------------------------------------------------------------ */
/* Commandes                                                           */
/* ------------------------------------------------------------------ */

const STATUTS_COMMANDE = ['en attente', 'confirmée', 'en préparation', 'prête', 'livrée', 'annulée'];

function nouveau_numero_commande(): string
{
    $prefix = 'LV-' . date('Ymd') . '-';
    $stmt = db()->prepare('SELECT COUNT(*) FROM commandes WHERE numero LIKE :prefix');
    $stmt->execute([':prefix' => $prefix . '%']);
    $n = (int)$stmt->fetchColumn() + 1;
    do {
        $numero = $prefix . str_pad((string)$n, 4, '0', STR_PAD_LEFT);
        $check = db()->prepare('SELECT 1 FROM commandes WHERE numero = :numero LIMIT 1');
        $check->execute([':numero' => $numero]);
        $exists = (bool)$check->fetchColumn();
        $n++;
    } while ($exists);
    return $numero;
}

function commande_par_numero(string $numero, ?int $utilisateurId = null): ?array
{
    $sql = 'SELECT * FROM commandes WHERE numero = :numero';
    $params = [':numero' => $numero];
    if ($utilisateurId !== null) {
        $sql .= ' AND utilisateur_id = :uid';
        $params[':uid'] = $utilisateurId;
    }
    $stmt = db()->prepare($sql . ' LIMIT 1');
    $stmt->execute($params);
    return $stmt->fetch() ?: null;
}

function details_commande(int $commandeId): array
{
    $stmt = db()->prepare('SELECT * FROM details_commande WHERE commande_id = :id ORDER BY id ASC');
    $stmt->execute([':id' => $commandeId]);
    return $stmt->fetchAll();
}

function statut_timeline(string $statut): string
{
    if ($statut === 'annulée') {
        return '<div class="alert alert-error"><div>' . icon('close', '', 16)
            . '<span>Cette commande a été annulée.</span></div></div>';
    }
    $etapes = ['en attente', 'confirmée', 'en préparation', 'prête', 'livrée'];
    $index = (int)array_search($statut, $etapes, true);
    $html = '<div class="status-timeline">';
    foreach ($etapes as $i => $etape) {
        $classe = $i < $index ? 'done' : ($i === $index ? 'current' : 'todo');
        $html .= '<div class="timeline-step ' . $classe . '"><span class="timeline-dot">'
            . ($i < $index ? icon('check', '', 13) : (string)($i + 1)) . '</span>'
            . '<small>' . e($etape) . '</small></div>';
    }
    return $html . '</div>';
}

function badge_statut(string $statut): string
{
    $classes = [
        'en attente'    => 'badge-attente',
        'confirmée'     => 'badge-confirmee',
        'en préparation'=> 'badge-preparation',
        'prête'         => 'badge-prete',
        'livrée'        => 'badge-livree',
        'annulée'       => 'badge-annulee',
    ];
    $classe = $classes[$statut] ?? 'badge-attente';
    return '<span class="badge-statut ' . $classe . '">' . e($statut) . '</span>';
}
