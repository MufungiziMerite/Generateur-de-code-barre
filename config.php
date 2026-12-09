<?php
declare(strict_types=1);

define('APP_NAME', 'Générateur de codes-barres');
define('GENERATED_DIR', __DIR__ . DIRECTORY_SEPARATOR . 'generated');
define('MAX_CODES_PER_BATCH', 10000);
define('BARCODE_WIDTH_FACTOR', 2);
define('BARCODE_HEIGHT', 60);

/**
 * Échappe une valeur avant son affichage dans une page HTML.
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Produit un nom de dossier sûr pour une génération.
 */
function createBatchFolderName(string $prefix): string
{
    return $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3));
}
