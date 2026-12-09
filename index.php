<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

$defaultPrefix = 'HTMIA';
$defaultStart = '1';
$defaultEnd = '20';
$defaultPadding = '2';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="container">
    <header class="hero">
        <div class="brand-mark">▥</div>
        <div>
            <p class="eyebrow">OUTIL DE PRODUCTION</p>
            <h1>Générateur de codes-barres</h1>
            <p class="subtitle">Créez vos codes de cartes en PNG et préparez leur impression sur papier A4.</p>
        </div>
    </header>

    <section class="panel">
        <form action="generate.php" method="post">
            <div class="field">
                <label for="prefix">Préfixe</label>
                <input id="prefix" name="prefix" type="text" value="<?= e($defaultPrefix) ?>"
                       maxlength="20" pattern="[A-Za-z0-9]+" required
                       title="Utilisez uniquement des lettres et des chiffres.">
                <small>Exemple : HTMIA</small>
            </div>

            <div class="field-grid">
                <div class="field">
                    <label for="start">Numéro de début</label>
                    <input id="start" name="start" type="number" min="0" max="99999999"
                           value="<?= e($defaultStart) ?>" required>
                </div>
                <div class="field">
                    <label for="end">Numéro de fin</label>
                    <input id="end" name="end" type="number" min="0" max="99999999"
                           value="<?= e($defaultEnd) ?>" required>
                </div>
            </div>

            <div class="field">
                <label for="padding">Nombre minimum de chiffres</label>
                <select id="padding" name="padding">
                    <option value="2" selected>2 chiffres — 01, 02, 03</option>
                    <option value="3">3 chiffres — 001, 002, 003</option>
                    <option value="4">4 chiffres — 0001, 0002, 0003</option>
                    <option value="5">5 chiffres — 00001, 00002, 00003</option>
                    <option value="6">6 chiffres — 000001, 000002, 000003</option>
                </select>
            </div>

            <div class="preview" aria-live="polite">
                <div>
                    <span class="preview-label">APERÇU</span>
                    <strong id="preview-first">HTMIA-01</strong>
                </div>
                <span class="preview-arrow">→</span>
                <strong id="preview-last">HTMIA-20</strong>
            </div>

            <div class="notice">
                <strong>Résultat de la génération</strong>
                <ul>
                    <li>Une image PNG pour chaque code-barres.</li>
                    <li>Une planche PDF au format A4, prête à imprimer.</li>
                    <li>Un fichier ZIP contenant tous les fichiers.</li>
                </ul>
            </div>

            <button class="submit-button" type="submit">Générer les codes-barres</button>
        </form>
    </section>
    <footer>Code 128 · Images PNG · Impression A4 · Export ZIP</footer>
</main>

<script>
const prefixInput = document.getElementById('prefix');
const startInput = document.getElementById('start');
const endInput = document.getElementById('end');
const paddingInput = document.getElementById('padding');

function updatePreview() {
    const prefix = (prefixInput.value.trim().toUpperCase() || 'PREFIXE');
    const padding = Number(paddingInput.value);
    const start = Math.max(0, Number(startInput.value || 0));
    const end = Math.max(0, Number(endInput.value || 0));
    document.getElementById('preview-first').textContent =
        `${prefix}-${String(start).padStart(padding, '0')}`;
    document.getElementById('preview-last').textContent =
        `${prefix}-${String(end).padStart(padding, '0')}`;
}
[prefixInput, startInput, endInput, paddingInput].forEach(el => {
    el.addEventListener('input', updatePreview);
    el.addEventListener('change', updatePreview);
});
updatePreview();
</script>
</body>
</html>
