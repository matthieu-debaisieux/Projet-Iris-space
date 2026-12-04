<?php

declare(strict_types=1);

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UploadedFileInterface;
use Psr\Http\Server\RequestHandlerInterface;

// Motif d'un uuid dans une route : '/documents/{id:' . UUID . '}'
const UUID = '[0-9a-fA-F]{8}-(?:[0-9a-fA-F]{4}-){3}[0-9a-fA-F]{12}';
const ID_MAX = 2147483647; // limite d'un int PostgreSQL

// Fichiers envoyés : hors de public/, donc jamais servis directement par Apache
const DOSSIER_FICHIERS = __DIR__ . '/../uploads';
const TAILLE_MAX_FICHIER = 10 * 1024 * 1024; // 10 Mo
const EXTENSIONS_AUTORISEES = [
    'pdf', 'txt', 'csv', 'zip',
    'doc', 'docx', 'odt', 'xls', 'xlsx', 'ods', 'ppt', 'pptx', 'odp',
    'jpg', 'jpeg', 'png', 'gif', 'webp',
];
const EXTENSIONS_IMAGES = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

// Erreur renvoyée au front en JSON { "error": message }, avec le code HTTP en 2e argument :
// throw new ApiException('Devoir introuvable', 404);
class ApiException extends RuntimeException
{
}

// ---------------------------------------------------------------------
// RÉPONSES
// ---------------------------------------------------------------------

function json(ResponseInterface $response, mixed $data, int $status = 200): ResponseInterface
{
    $response->getBody()->write(json_encode($data));
    return $response->withStatus($status)->withHeader('Content-Type', 'application/json');
}

// ---------------------------------------------------------------------
// SESSION ET RÔLES
// ---------------------------------------------------------------------

// Middleware à poser sur un groupe : ->add(requireRole('eleve'))
// 401 si personne n'est connecté, 403 si le rôle ne correspond pas.
function requireRole(string ...$roles): callable
{
    return function (ServerRequestInterface $request, RequestHandlerInterface $handler) use ($roles): ResponseInterface {
        if (empty($_SESSION['user_id'])) {
            throw new ApiException('Non connecté', 401);
        }

        // Relire le compte en base : il a pu être désactivé depuis la connexion
        $stmt = db()->prepare('SELECT role, actif FROM utilisateur WHERE id = :id');
        $stmt->execute(['id' => $_SESSION['user_id']]);
        $user = $stmt->fetch();

        if (!$user || !$user['actif']) {
            $_SESSION = [];
            session_destroy();
            throw new ApiException('Non connecté', 401);
        }
        if (!in_array($user['role'], $roles, true)) {
            throw new ApiException('Accès refusé', 403);
        }

        $_SESSION['role'] = $user['role'];

        return $handler->handle($request);
    };
}

// Middleware : n'importe quel utilisateur connecté, quel que soit son rôle
function requireConnecte(): callable
{
    return requireRole('eleve', 'professeur', 'administrateur', 'direction', 'dev');
}

// SEC-05 : protection CSRF en plus du cookie SameSite=Lax, posée sur tout le groupe /api (index.php).
// Le front appelle toujours l'API depuis la même origine (nginx ou proxy Vite sur /api) : une requête qui modifie
// des données (POST, PUT, PATCH, DELETE) et que le navigateur dit venir d'un autre site (Sec-Fetch-Site
// « cross-site », ou « same-site » pour un sous-domaine voisin, que SameSite=Lax ne bloque pas) est refusée en 403.
// Sans cet en-tête (curl, Postman, vieux navigateurs), rien ne change.
function refuserRequeteInterSite(): callable
{
    return function (ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface {
        $site = strtolower($request->getHeaderLine('Sec-Fetch-Site'));
        if (!in_array($request->getMethod(), ['GET', 'HEAD', 'OPTIONS'], true)
            && in_array($site, ['cross-site', 'same-site'], true)) {
            throw new ApiException('Requête refusée : elle ne vient pas du site Iris Space', 403);
        }
        return $handler->handle($request);
    };
}

// Id de l'utilisateur connecté (le middleware requireRole a déjà vérifié qu'il existe)
function moi(): string
{
    return $_SESSION['user_id'];
}

// Droits associés à chaque rôle, alignés sur frontend/src/mocks/users.js
function droitsPourRole(string $role): array
{
    $droits = match ($role) {
        'dev' => [
            'menu_lateral',
            'tableau_de_bord',
            'comptes_gerer',
            'absences',
            'actualites',
            'actualites_gerer',
            'actualites_gerer_tout',
            'emploi_du_temps',
            'emploi_du_temps_gerer',
            'documents',
            'documents_gerer',
            'messagerie',
            'notifications',
            'programme_gerer',
            'classe_voir',
            'classe_voir_tout',
            'double_authentification',
        ],
        'administrateur', 'direction' => [
            'menu_lateral',
            'tableau_de_bord',
            'absences',
            'actualites',
            'actualites_gerer',
            'actualites_gerer_tout',
            'emploi_du_temps',
            'emploi_du_temps_gerer',
            'documents',
            'documents_gerer',
            'messagerie',
            'notifications',
            'programme_gerer',
            'classe_voir',
            'classe_voir_tout',
            'double_authentification',
        ],
        'professeur' => [
            'journee',
            'devoirs',
            'devoirs_gerer',
            'notes',
            'notes_gerer',
            'actualites',
            'actualites_gerer',
            'emploi_du_temps',
            'documents',
            'documents_deposer',
            'messagerie',
            'notifications',
            'classe_voir',
            'classe_voir_ses_classes',
            'double_authentification',
        ],
        'eleve' => [
            'journee',
            'devoirs',
            'notes',
            'absences',
            'actualites',
            'emploi_du_temps',
            'documents',
            'messagerie',
            'profil_modifier',
            'notifications', 'classe_voir',
        ],
        default => [],
    };

    if (appEnDev() && in_array($role, ['dev', 'administrateur', 'direction', 'professeur'], true)) {
        $droits[] = 'outils_dev';
    }

    return $droits;
}

// ---------------------------------------------------------------------
// LECTURE ET VALIDATION DES CHAMPS
// Chaque fonction lit $data[$cle] (corps JSON, formulaire ou paramètres d'URL),
// renvoie null si le champ est absent et facultatif, ou lève une ApiException 400.
// ---------------------------------------------------------------------

function corps(ServerRequestInterface $request): array
{
    $data = $request->getParsedBody();
    if (is_array($data)) {
        return $data;
    }
    // Corps envoyé en JSON mais illisible : le dire plutôt que de répondre « champ requis »
    if (str_contains($request->getHeaderLine('Content-Type'), 'json') && trim((string) $request->getBody()) !== '') {
        throw new ApiException('Corps JSON invalide', 400);
    }
    return [];
}

function absent(array $data, string $cle): bool
{
    $valeur = $data[$cle] ?? null;
    return $valeur === null || (is_string($valeur) && trim($valeur) === '');
}

function texte(array $data, string $cle, int $max, bool $requis = false): ?string
{
    if (absent($data, $cle)) {
        if ($requis) {
            throw new ApiException("Le champ « $cle » est requis", 400);
        }
        return null;
    }
    if (!is_string($data[$cle]) || !mb_check_encoding($data[$cle], 'UTF-8')) {
        throw new ApiException("Le champ « $cle » doit être du texte UTF-8", 400);
    }
    if (str_contains($data[$cle], "\0")) {
        throw new ApiException("Le champ « $cle » contient un caractère interdit", 400);
    }
    $valeur = trim($data[$cle]);
    if (mb_strlen($valeur) > $max) {
        throw new ApiException("Le champ « $cle » dépasse $max caractères", 400);
    }
    return $valeur;
}

function entier(array $data, string $cle, bool $requis = false): ?int
{
    if (absent($data, $cle)) {
        if ($requis) {
            throw new ApiException("Le champ « $cle » est requis", 400);
        }
        return null;
    }
    $valeur = filter_var($data[$cle], FILTER_VALIDATE_INT);
    if ($valeur === false || is_bool($data[$cle]) || $valeur < -2147483648 || $valeur > ID_MAX) {
        throw new ApiException("Le champ « $cle » doit être un nombre entier entre -2147483648 et 2147483647", 400);
    }
    return $valeur;
}

function nombre(array $data, string $cle, bool $requis = false): ?float
{
    if (absent($data, $cle)) {
        if ($requis) {
            throw new ApiException("Le champ « $cle » est requis", 400);
        }
        return null;
    }
    $valeur = filter_var($data[$cle], FILTER_VALIDATE_FLOAT);
    if ($valeur === false || is_bool($data[$cle])) {
        throw new ApiException("Le champ « $cle » doit être un nombre", 400);
    }
    return $valeur;
}

// Accepte true/false (JSON) et "true"/"false"/"1"/"0" (formulaire multipart)
function booleen(array $data, string $cle, ?bool $defaut = null): ?bool
{
    if (absent($data, $cle)) {
        return $defaut;
    }
    $valeur = filter_var($data[$cle], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    if ($valeur === null) {
        throw new ApiException("Le champ « $cle » doit valoir true ou false", 400);
    }
    return $valeur;
}

function uuid(array $data, string $cle, bool $requis = false): ?string
{
    if (absent($data, $cle)) {
        if ($requis) {
            throw new ApiException("Le champ « $cle » est requis", 400);
        }
        return null;
    }
    if (!is_string($data[$cle]) || !preg_match('/^' . UUID . '$/', $data[$cle])) {
        throw new ApiException("Le champ « $cle » n'est pas un identifiant valide", 400);
    }
    return $data[$cle];
}

// Date au format AAAA-MM-JJ
function dateJour(array $data, string $cle, bool $requis = false): ?string
{
    if (absent($data, $cle)) {
        if ($requis) {
            throw new ApiException("Le champ « $cle » est requis", 400);
        }
        return null;
    }
    $annee = is_string($data[$cle]) && preg_match('/^(\d{4})-/', $data[$cle], $correspondance)
        ? (int) $correspondance[1]
        : 0;
    $date = is_string($data[$cle]) ? DateTimeImmutable::createFromFormat('!Y-m-d', $data[$cle]) : false;
    if ($annee < 1900 || $annee > 2100 || !$date || $date->format('Y-m-d') !== $data[$cle]) {
        throw new ApiException("Le champ « $cle » doit être une date valide entre 1900 et 2100", 400);
    }
    return $data[$cle];
}

// Date et heure ISO 8601 (ex. 2026-10-21T18:00 ou 2026-10-21T18:00:00+02:00)
function dateHeure(array $data, string $cle, bool $requis = false): ?string
{
    if (absent($data, $cle)) {
        if ($requis) {
            throw new ApiException("Le champ « $cle » est requis", 400);
        }
        return null;
    }
    try {
        if (!is_string($data[$cle]) || !preg_match('/^(\d{4})-\d{2}-\d{2}T\d{2}:\d{2}/', $data[$cle], $correspondance)
            || (int) $correspondance[1] < 1900 || (int) $correspondance[1] > 2100) {
            throw new Exception();
        }
        return (new DateTimeImmutable($data[$cle]))->format(DATE_ATOM);
    } catch (Exception) {
        throw new ApiException("Le champ « $cle » doit être une date et heure ISO valide entre 1900 et 2100", 400);
    }
}

function choix(array $data, string $cle, array $valeurs, ?string $defaut = null): ?string
{
    if (absent($data, $cle)) {
        return $defaut;
    }
    if (!in_array($data[$cle], $valeurs, true)) {
        throw new ApiException("Le champ « $cle » doit valoir : " . implode(', ', $valeurs), 400);
    }
    return $data[$cle];
}

// Liste d'entiers JSON → tableau PostgreSQL '{1,2,3}' (à utiliser avec ::int[])
function tableauEntiers(array $valeurs, string $cle): string
{
    foreach ($valeurs as $valeur) {
        $entier = filter_var($valeur, FILTER_VALIDATE_INT);
        if ($entier === false || is_bool($valeur) || $entier < -2147483648 || $entier > ID_MAX) {
            throw new ApiException("Le champ « $cle » doit être une liste d'entiers", 400);
        }
    }
    return '{' . implode(',', array_map('intval', $valeurs)) . '}';
}

// Identifiant de route numérique, avec une erreur introuvable avant toute requête SQL hors int4.
function idRoute(string $valeur, string $ressource): int
{
    $normalise = ltrim($valeur, '0');
    if ($normalise === '' || !ctype_digit($valeur)
        || strlen($normalise) > strlen((string) ID_MAX)
        || (strlen($normalise) === strlen((string) ID_MAX) && strcmp($normalise, (string) ID_MAX) > 0)) {
        throw new ApiException("$ressource introuvable", 404);
    }
    return (int) $normalise;
}

// Identifiant numérique positif (classe, matière, salle, campus), utilisé en corps et query.
function idPositif(array $data, string $cle, bool $requis = false): ?int
{
    $id = entier($data, $cle, $requis);
    if ($id !== null && $id < 1) {
        throw new ApiException("Le champ « $cle » n'est pas un identifiant valide", 400);
    }
    return $id;
}

// ?limit=N (1 à 100), null si absent
function limite(array $query): ?int
{
    $limite = entier($query, 'limit');
    if ($limite !== null && ($limite < 1 || $limite > 100)) {
        throw new ApiException('Le paramètre « limit » doit être entre 1 et 100', 400);
    }
    return $limite;
}

// ?du=AAAA-MM-JJ&au=AAAA-MM-JJ (par défaut : aujourd'hui), bornes incluses
function periode(array $query): array
{
    $du = dateJour($query, 'du') ?? date('Y-m-d');
    $au = dateJour($query, 'au') ?? $du;
    if ($au < $du) {
        throw new ApiException('La date « au » doit être après la date « du »', 400);
    }
    return [$du, $au];
}

// Mot de passe en clair : 8 caractères minimum, 72 octets maximum (limite de bcrypt).
// Pas de trim : les espaces font partie du mot de passe.
function motDePasse(array $data, string $cle): string
{
    $valeur = $data[$cle] ?? null;
    if (!is_string($valeur) || $valeur === '') {
        throw new ApiException("Le champ « $cle » est requis", 400);
    }
    if (strlen($valeur) < 8) {
        throw new ApiException('Le mot de passe doit faire au moins 8 caractères', 400);
    }
    if (strlen($valeur) > 72) {
        throw new ApiException('Le mot de passe est trop long (72 octets maximum)', 400);
    }
    if (str_contains($valeur, "\0")) {
        throw new ApiException("Le champ « $cle » contient un caractère interdit", 400);
    }
    return $valeur;
}

// URL http(s) ou chemin du site (/images/...) ; refuse javascript: et //hote
function urlOuChemin(array $data, string $cle, bool $requis = false): ?string
{
    $valeur = texte($data, $cle, 2000, $requis);
    if ($valeur !== null && !preg_match('#^(https?://\S+|/(?!/)\S*)$#', $valeur)) {
        throw new ApiException("Le champ « $cle » doit être une URL http(s) ou un chemin commençant par /", 400);
    }
    return $valeur;
}

// ---------------------------------------------------------------------
// BASE DE DONNÉES
// ---------------------------------------------------------------------

// Exécute $fn dans une transaction : tout est annulé si une exception est levée
function transaction(callable $fn): mixed
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $resultat = $fn($pdo);
        $pdo->commit();
        return $resultat;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// Code SQLSTATE d'une erreur PostgreSQL : 23505 = doublon, 23503 = clé étrangère, 23P01 = chevauchement
function codeSql(PDOException $e): string
{
    return (string) ($e->errorInfo[0] ?? $e->getCode());
}

// numeric PostgreSQL (renvoyé en texte par PDO) → float, ou null
function decimal(mixed $valeur): ?float
{
    return $valeur === null ? null : (float) $valeur;
}

// ---------------------------------------------------------------------
// FICHIERS
// ---------------------------------------------------------------------

// Enregistre le fichier envoyé dans le champ multipart « fichier ».
// Renvoie ['nom' => nom d'origine, 'url' => chemin relatif à uploads/, 'taille' => octets, 'mime' => type MIME].
function enregistrerFichier(ServerRequestInterface $request, string $sousDossier, ?array $extensionsAutorisees = null): array
{
    $fichier = $request->getUploadedFiles()['fichier'] ?? null;
    if (!$fichier instanceof UploadedFileInterface || $fichier->getError() === UPLOAD_ERR_NO_FILE) {
        throw new ApiException('Fichier manquant (champ « fichier »)', 400);
    }
    if (in_array($fichier->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
        || $fichier->getSize() > TAILLE_MAX_FICHIER) {
        throw new ApiException('Fichier trop volumineux (10 Mo maximum)', 413);
    }
    if ($fichier->getError() !== UPLOAD_ERR_OK) {
        throw new ApiException("Échec de l'envoi du fichier", 400);
    }

    $autorisees = $extensionsAutorisees ?? EXTENSIONS_AUTORISEES;
    $nom = mb_substr(basename($fichier->getClientFilename() ?? 'fichier'), 0, 255);
    $extension = strtolower(pathinfo($nom, PATHINFO_EXTENSION));
    if (!in_array($extension, $autorisees, true)) {
        throw new ApiException('Type de fichier non autorisé', 400);
    }

    // Nom aléatoire sur le disque : pas de collision ni de nom choisi par l'utilisateur
    $dossier = DOSSIER_FICHIERS . '/' . $sousDossier;
    if (!is_dir($dossier)) {
        mkdir($dossier, 0775, true);
    }
    $url = $sousDossier . '/' . bin2hex(random_bytes(16)) . '.' . $extension;
    $cheminDisque = DOSSIER_FICHIERS . '/' . $url;
    $fichier->moveTo($cheminDisque);

    $mime = detecterMimeFichier($cheminDisque, $extension);
    $mimesInterdits = [
        'text/html',
        'application/xhtml+xml',
        'text/x-php',
        'application/x-php',
        'application/x-httpd-php',
        'image/svg+xml',
    ];
    if (in_array($mime, $mimesInterdits, true)) {
        supprimerFichier($url);
        throw new ApiException('Contenu du fichier non autorisé', 400);
    }
    // Une liste réduite à des extensions d'images (ex. jpg/png/webp pour une photo de profil) exige aussi un contenu d'image
    if ($extensionsAutorisees !== null && array_diff($extensionsAutorisees, EXTENSIONS_IMAGES) === [] && !str_starts_with($mime, 'image/')) {
        supprimerFichier($url);
        throw new ApiException('Le fichier doit être une image valide', 400);
    }

    return ['nom' => $nom, 'url' => $url, 'taille' => $fichier->getSize(), 'mime' => $mime];
}

function detecterMimeFichier(string $chemin, string $extension = ''): string
{
    $mime = '';
    if (class_exists(finfo::class)) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detected = $finfo->file($chemin);
        if (is_string($detected)) {
            $mime = strtolower(trim(explode(';', $detected)[0]));
        }
    } elseif (function_exists('mime_content_type')) {
        $detected = @mime_content_type($chemin);
        if (is_string($detected)) {
            $mime = strtolower(trim(explode(';', $detected)[0]));
        }
    }

    if ($mime !== '' && $mime !== 'application/octet-stream') {
        return $mime;
    }

    return match (strtolower($extension)) {
        'pdf'  => 'application/pdf',
        'txt'  => 'text/plain',
        'csv'  => 'text/csv',
        'zip'  => 'application/zip',
        'doc'  => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'odt'  => 'application/vnd.oasis.opendocument.text',
        'xls'  => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ods'  => 'application/vnd.oasis.opendocument.spreadsheet',
        'ppt'  => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'odp'  => 'application/vnd.oasis.opendocument.presentation',
        'jpg', 'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'gif'  => 'image/gif',
        'webp' => 'image/webp',
        default => 'application/octet-stream',
    };
}

function envoyerFichier(
    ResponseInterface $response,
    string $urlRelative,
    string $nomTelechargement,
    bool $inline = false,
    string $cacheControl = 'private, no-store'
): ResponseInterface {
    if ($urlRelative === '' || str_contains($urlRelative, '..') || str_contains($urlRelative, "\0") || str_starts_with($urlRelative, '/')) {
        throw new ApiException('Fichier introuvable', 404);
    }

    $baseReelle = realpath(DOSSIER_FICHIERS);
    $cheminReel = $baseReelle !== false ? realpath($baseReelle . DIRECTORY_SEPARATOR . $urlRelative) : false;
    if ($baseReelle === false || $cheminReel === false || !is_file($cheminReel)
        || !str_starts_with($cheminReel, $baseReelle . DIRECTORY_SEPARATOR)) {
        throw new ApiException('Fichier introuvable', 404);
    }

    $extension = strtolower(pathinfo($cheminReel, PATHINFO_EXTENSION));
    $mime = detecterMimeFichier($cheminReel, $extension);

    $nomPropre = preg_replace('/[\r\n"\/\\\\]+/', '_', trim($nomTelechargement)) ?? '';
    if ($nomPropre === '') {
        $nomPropre = basename($cheminReel);
    }
    if ($extension !== '' && strtolower(pathinfo($nomPropre, PATHINFO_EXTENSION)) !== $extension) {
        $nomPropre .= '.' . $extension;
    }
    $nomAscii = preg_replace('/[^\x20-\x7E]/', '_', $nomPropre) ?: ('fichier' . ($extension !== '' ? '.' . $extension : ''));

    $disposition = ($inline && (str_starts_with($mime, 'image/') || $mime === 'application/pdf'))
        ? 'inline'
        : 'attachment';

    $stream = fopen($cheminReel, 'rb');
    if ($stream === false) {
        throw new ApiException('Fichier introuvable', 404);
    }

    return $response
        ->withBody(new \Slim\Psr7\Stream($stream))
        ->withHeader('Content-Type', $mime)
        ->withHeader('Content-Length', (string) filesize($cheminReel))
        ->withHeader(
            'Content-Disposition',
            $disposition . '; filename="' . $nomAscii . '"; filename*=UTF-8\'\'' . rawurlencode($nomPropre)
        )
        ->withHeader('X-Content-Type-Options', 'nosniff')
        ->withHeader('Cache-Control', $cacheControl);
}

// Accepte le chemin relatif à uploads/ (colonne `url`) comme l'URL renvoyée par POST /api/uploads
// (colonnes image_url et photo_url : /api/uploads/avatars/<nom>)
function supprimerFichier(?string $url): void
{
    if ($url !== null && str_starts_with($url, '/api/uploads/')) {
        $url = substr($url, strlen('/api/'));
    }
    if ($url === null || $url === '' || str_contains($url, '..') || str_starts_with($url, '/')) {
        return;
    }
    $chemin = DOSSIER_FICHIERS . '/' . $url;
    if (is_file($chemin)) {
        unlink($chemin);
    }
}

// ---------------------------------------------------------------------
// JOURNAL DES CONNEXIONS (RGPD)
// ---------------------------------------------------------------------

// Durée de conservation du journal, en mois : au-delà, les lignes sont purgées
const JOURNAL_CONNEXIONS_MOIS = 12;

// Adresse IP du client, ou null. Derrière le nginx du front, REMOTE_ADDR est celle du proxy :
// on lit alors X-Real-IP, mais seulement si la requête arrive d'une adresse privée ou locale
// (un client venu d'Internet ne peut pas choisir l'IP qui s'inscrit au journal).
function adresseIp(ServerRequestInterface $request): ?string
{
    $ip = $request->getServerParams()['REMOTE_ADDR'] ?? null;
    if (!is_string($ip) || filter_var($ip, FILTER_VALIDATE_IP) === false) {
        return null;
    }
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
        $relais = trim($request->getHeaderLine('X-Real-IP'));
        if (filter_var($relais, FILTER_VALIDATE_IP) !== false) {
            return $relais;
        }
    }
    return $ip;
}

// Texte venu du client (identifiant saisi, User-Agent) : UTF-8 valide, sans caractère de contrôle, tronqué
function texteJournal(string $valeur, int $max): string
{
    $valeur = mb_convert_encoding($valeur, 'UTF-8', 'UTF-8');
    return mb_substr(preg_replace('/[\x00-\x1F\x7F]/', '', $valeur) ?? '', 0, $max);
}

// Enregistre une tentative de connexion. $echec vaut null si elle a réussi, sinon le motif :
// identifiant_inconnu, mot_de_passe_incorrect ou compte_desactive.
// Ne lève jamais d'exception : un journal en panne (ou une base pas encore migrée) ne doit pas empêcher de se connecter.
function journaliserConnexion(ServerRequestInterface $request, string $identifiant, ?string $utilisateurId, ?string $echec): void
{
    try {
        $agent = texteJournal($request->getHeaderLine('User-Agent'), 200);

        $stmt = db()->prepare(
            'INSERT INTO journal_connexion (utilisateur_id, identifiant, reussie, motif, ip, user_agent)
             VALUES (:utilisateur, :identifiant, :reussie, :motif, CAST(:ip AS inet), :agent)'
        );
        $stmt->execute([
            'utilisateur' => $utilisateurId,
            'identifiant' => texteJournal($identifiant, 254),
            'reussie'     => $echec === null ? 'true' : 'false',
            'motif'       => $echec,
            'ip'          => adresseIp($request),
            'agent'       => $agent === '' ? null : $agent,
        ]);

        // Purge « opportuniste » : environ une connexion réussie sur cent nettoie les vieilles lignes,
        // au cas où la tâche planifiée (scripts/purger_journal_connexions.php) ne tournerait pas
        if ($echec === null && random_int(1, 100) === 1) {
            purgerJournalConnexions();
        }
    } catch (Throwable $e) {
        error_log('Journal des connexions : ' . $e->getMessage());
    }
}

// Supprime les lignes de plus de JOURNAL_CONNEXIONS_MOIS mois et renvoie leur nombre.
// Avec $simulation = true, compte sans rien supprimer.
function purgerJournalConnexions(bool $simulation = false): int
{
    $debut = $simulation ? 'SELECT count(*) FROM journal_connexion' : 'DELETE FROM journal_connexion';
    $stmt = db()->prepare($debut . ' WHERE created_at < now() - make_interval(months => CAST(:mois AS int))');
    $stmt->execute(['mois' => JOURNAL_CONNEXIONS_MOIS]);

    return $simulation ? (int) $stmt->fetchColumn() : $stmt->rowCount();
}

// ---------------------------------------------------------------------
// ENVIRONNEMENT (les e-mails sont gérés dans routes/emails.php)
// ---------------------------------------------------------------------

// Vrai seulement si APP_ENV vaut dev, development ou local (faux par défaut, donc sûr en production)
function appEnDev(): bool
{
    return in_array(strtolower((string) getenv('APP_ENV')), ['dev', 'development', 'local'], true);
}
