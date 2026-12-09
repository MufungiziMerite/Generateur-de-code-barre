<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$autoload = __DIR__ . '/vendor/autoload.php';
if (!is_file($autoload)) {
    http_response_code(500);
    exit('Dépendances manquantes. Exécutez « composer install » dans le dossier du projet.');
}
require_once $autoload;

use Picqer\Barcode\BarcodeGenerator;
use Picqer\Barcode\BarcodeGeneratorPNG;
use setasign\Fpdi\Fpdi;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$prefix = strtoupper(trim((string)($_POST['prefix'] ?? '')));
$startRaw = (string)($_POST['start'] ?? '');
$endRaw = (string)($_POST['end'] ?? '');
$paddingRaw = (string)($_POST['padding'] ?? '2');

$errors = [];

if ($prefix === '' || !preg_match('/^[A-Z0-9]{1,20}$/', $prefix)) {
    $errors[] = 'Le préfixe doit contenir uniquement des lettres et des chiffres (20 caractères maximum).';
}
if ($startRaw === '' || !ctype_digit($startRaw) || $endRaw === '' || !ctype_digit($endRaw)) {
    $errors[] = 'Les numéros de début et de fin doivent être des nombres entiers positifs ou nuls.';
}

$start = ctype_digit($startRaw) ? (int)$startRaw : 0;
$end = ctype_digit($endRaw) ? (int)$endRaw : 0;
$padding = ctype_digit($paddingRaw) ? (int)$paddingRaw : 0;

if (!in_array($padding, [2, 3, 4, 5, 6], true)) {
    $errors[] = 'Le format du numéro sélectionné est invalide.';
}
if ($end < $start) {
    $errors[] = 'Le numéro de fin doit être supérieur ou égal au numéro de début.';
}
if (($end - $start + 1) > MAX_CODES_PER_BATCH) {
    $errors[] = 'Une génération ne peut pas dépasser ' . MAX_CODES_PER_BATCH . ' codes.';
}
if ($start > 99999999 || $end > 99999999) {
    $errors[] = 'Les numéros ne peuvent pas dépasser 99 999 999.';
}

if ($errors) {
    renderErrorPage($errors);
    exit;
}

if (!extension_loaded('gd')) {
    renderErrorPage(['L’extension PHP GD est nécessaire pour créer les images PNG. Activez-la dans votre configuration PHP.']);
    exit;
}
if (!class_exists(ZipArchive::class)) {
    renderErrorPage(['L’extension PHP ZipArchive est nécessaire pour créer le fichier ZIP. Activez l’extension ZIP de PHP.']);
    exit;
}

try {
    if (!is_dir(GENERATED_DIR) && !mkdir(GENERATED_DIR, 0775, true) && !is_dir(GENERATED_DIR)) {
        throw new RuntimeException('Impossible de créer le dossier generated.');
    }
    if (!is_writable(GENERATED_DIR)) {
        throw new RuntimeException('Le dossier generated doit être accessible en écriture par PHP.');
    }

    $batchName = createBatchFolderName($prefix);
    $batchPath = GENERATED_DIR . DIRECTORY_SEPARATOR . $batchName;
    $pngPath = $batchPath . DIRECTORY_SEPARATOR . 'png';

    if (!mkdir($pngPath, 0775, true)) {
        throw new RuntimeException('Impossible de créer le dossier de cette génération.');
    }

    $generator = new BarcodeGeneratorPNG();
    $codes = [];

    for ($number = $start; $number <= $end; $number++) {
        $code = $prefix . '-' . str_pad((string)$number, $padding, '0', STR_PAD_LEFT);
        $filename = $code . '.png';
        $fullPath = $pngPath . DIRECTORY_SEPARATOR . $filename;

        $png = $generator->getBarcode(
            $code,
            BarcodeGenerator::TYPE_CODE_128,
            BARCODE_WIDTH_FACTOR,
            BARCODE_HEIGHT,
            [0, 0, 0]
        );

        if (file_put_contents($fullPath, $png) === false) {
            throw new RuntimeException('Impossible d’enregistrer le fichier ' . $filename . '.');
        }

        $codes[] = [
            'value' => $code,
            'filename' => $filename,
            'path' => $fullPath,
            'url' => 'generated/' . rawurlencode($batchName) . '/png/' . rawurlencode($filename),
        ];
    }

    // Création de la planche PDF A4 : 3 colonnes × 8 lignes par page.
    $pdf = new FPDF('P', 'mm', 'A4');
    $pdf->SetAutoPageBreak(false);
    $marginX = 10.0;
    $marginY = 10.0;
    $cellW = 60.0;
    $cellH = 32.0;
    $gapX = 5.0;
    $perPage = 24;

    foreach ($codes as $index => $item) {
        if ($index % $perPage === 0) {
            $pdf->AddPage();
            $pdf->SetTitle('Codes-barres ' . $prefix);
            $pdf->SetFont('Arial', 'B', 12);
            $pdf->SetXY($marginX, 4);
            $pdf->Cell(190, 5, 'CODES-BARRES - ' . $prefix, 0, 0, 'C');
        }

        $position = $index % $perPage;
        $column = $position % 3;
        $row = intdiv($position, 3);

        $x = $marginX + ($column * ($cellW + $gapX));
        $y = $marginY + 5 + ($row * $cellH);

        $pdf->SetDrawColor(220, 220, 220);
        $pdf->Rect($x, $y, $cellW, $cellH);

        // Le PNG est centré dans la cellule et conserve un format adapté à l'impression.
        $imageW = 52.0;
        $imageH = 17.0;
        $imageX = $x + (($cellW - $imageW) / 2);
        $imageY = $y + 2.0;
        $pdf->Image($item['path'], $imageX, $imageY, $imageW, $imageH, 'PNG');

        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetXY($x, $y + 21);
        $pdf->Cell($cellW, 6, $item['value'], 0, 0, 'C');
    }

    $pdfFileName = 'planche-' . $prefix . '.pdf';
    $pdfPath = $batchPath . DIRECTORY_SEPARATOR . $pdfFileName;
    $pdf->Output('F', $pdfPath);

    // Archive ZIP contenant le PDF et les PNG individuels.
    $zipFileName = 'generation-' . $prefix . '.zip';
    $zipPath = $batchPath . DIRECTORY_SEPARATOR . $zipFileName;
    $zip = new ZipArchive();
    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Impossible de créer le fichier ZIP.');
    }

    foreach ($codes as $item) {
        $zip->addFile($item['path'], 'png/' . $item['filename']);
    }
    $zip->addFile($pdfPath, $pdfFileName);
    $zip->close();

    $pdfUrl = 'generated/' . rawurlencode($batchName) . '/' . rawurlencode($pdfFileName);
    $zipUrl = 'generated/' . rawurlencode($batchName) . '/' . rawurlencode($zipFileName);

    renderSuccessPage($prefix, $start, $end, count($codes), $codes, $pdfUrl, $zipUrl, $batchName);
} catch (Throwable $exception) {
    renderErrorPage(['La génération a échoué : ' . $exception->getMessage()]);
}

function renderErrorPage(array $errors): void
{
    http_response_code(400);
    ?>
    <!DOCTYPE html>
    <html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Erreur de génération</title><link rel="stylesheet" href="assets/style.css"></head>
    <body><main class="container"><section class="panel">
    <div class="status-icon error">!</div><h1>Génération impossible</h1>
    <ul class="error-list"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
    <a class="button-link secondary" href="index.php">Retour au générateur</a>
    </section></main></body></html>
    <?php
}

function renderSuccessPage(
    string $prefix,
    int $start,
    int $end,
    int $count,
    array $codes,
    string $pdfUrl,
    string $zipUrl,
    string $batchName
): void {
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Génération terminée</title>
        <link rel="stylesheet" href="assets/style.css">
    </head>
    <body>
    <main class="container wide">
        <section class="panel result-panel">
            <div class="status-icon success">✓</div>
            <p class="eyebrow">GÉNÉRATION TERMINÉE</p>
            <h1><?= e($prefix) ?> : <?= $count ?> codes créés</h1>
            <p class="subtitle">Numéros <?= $start ?> à <?= $end ?>. Les fichiers ont été enregistrés dans le dossier de cette génération.</p>

            <div class="download-grid">
                <a class="download-card" href="<?= e($zipUrl) ?>" download>
                    <span class="file-icon">ZIP</span>
                    <strong>Télécharger tout</strong>
                    <small>PNG individuels + PDF A4</small>
                </a>
                <a class="download-card" href="<?= e($pdfUrl) ?>" target="_blank" rel="noopener">
                    <span class="file-icon pdf">PDF</span>
                    <strong>Ouvrir la planche A4</strong>
                    <small><?= (int)ceil($count / 24) ?> page(s) · 24 codes maximum par page</small>
                </a>
            </div>

            <div class="section-heading">
                <div><h2>Images individuelles</h2><p><?= $count ?> fichier(s) PNG</p></div>
            </div>
            <div class="barcode-grid">
                <?php foreach ($codes as $item): ?>
                    <article class="barcode-card">
                        <img src="<?= e($item['url']) ?>" alt="Code-barres <?= e($item['value']) ?>">
                        <strong><?= e($item['value']) ?></strong>
                        <a href="<?= e($item['url']) ?>" download>Télécharger PNG</a>
                    </article>
                <?php endforeach; ?>
            </div>

            <p class="folder-note">Dossier : <code>generated/<?= e($batchName) ?>/</code></p>
            <a class="button-link secondary" href="index.php">Créer une nouvelle génération</a>
        </section>
    </main>
    </body>
    </html>
    <?php
}
