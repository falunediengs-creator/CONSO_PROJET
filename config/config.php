<?php
/**
 * Configuration générale de la plateforme de consolidation
 */

define('APP_NAME', 'ConsoGroupe - Plateforme de Consolidation SYSCOHADA');
define('BASE_URL', 'http://localhost/project');
define('APP_URL', BASE_URL . '/public');
define('ASSETS_URL', BASE_URL . '/assets');
define('SESSION_LIFETIME', 20 * 60); // 20 minutes d'inactivité
define('PAGINATION_LIMIT', 20);

// Répertoires d'export
define('EXPORT_PDF_DIR', dirname(__DIR__) . '/exports/pdf/');
define('EXPORT_EXCEL_DIR', dirname(__DIR__) . '/exports/excel/');

// Configuration SMTP (à renseigner par l'utilisateur - PHPMailer)
// Ne jamais committer de vrais identifiants SMTP en production.
define('SMTP_HOST', 'smtp.example.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'votre_email@example.com');
define('SMTP_PASS', 'votre_mot_de_passe_application');
define('SMTP_FROM', 'no-reply@groupe-cca.sn');
define('SMTP_FROM_NAME', 'Plateforme de Consolidation');
define('SMTP_SECURE', 'tls');

// Adresse(s) recevant les notifications d'alertes de consolidation
define('ADMIN_NOTIFICATION_EMAIL', 'admin@groupe-cca.sn');

date_default_timezone_set('Africa/Dakar');

error_reporting(E_ALL);
ini_set('display_errors', '0'); // Mettre à '1' uniquement en développement
ini_set('log_errors', '1');

// Démarrage de session sécurisé (voir includes/auth.php pour les règles d'expiration)
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/permissions.php';
