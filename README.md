# Générateur de codes-barres

Application PHP qui génère :
- un PNG individuel par identifiant ;
- une planche PDF A4 (3 colonnes × 8 lignes, jusqu'à 24 codes par page) ;
- une archive ZIP contenant les PNG et le PDF.

Les codes sont encodés en **Code 128**. Exemple : `HTMIA-01`.

## Prérequis

- PHP 8.1 ou supérieur ;
- extensions PHP `gd` et `zip` ;
- Composer ;
- serveur Apache ou PHP avec accès en écriture au dossier `generated`.

## Installation

1. Copiez le dossier du projet sur votre serveur ou dans votre environnement local.
2. Ouvrez un terminal dans le dossier `barcode-generator`.
3. Installez les dépendances :

   ```bash
   composer install
   ```

4. Vérifiez que les extensions PHP `gd` et `zip` sont activées.
5. Donnez au serveur PHP le droit d'écriture sur `generated`.
6. Ouvrez `index.php` dans votre navigateur via votre serveur web.

## Exemple

- Préfixe : `HTMIA`
- Début : `1`
- Fin : `20`
- Nombre minimum de chiffres : `2`

Les identifiants générés seront `HTMIA-01` à `HTMIA-20`.

## Organisation des fichiers générés

Chaque génération reçoit un dossier unique dans `generated/` :

```text
generated/
└── HTMIA_20261209_103000_a1b2c3/
    ├── png/
    │   ├── HTMIA-01.png
    │   ├── HTMIA-02.png
    │   └── ...
    ├── planche-HTMIA.pdf
    └── generation-HTMIA.zip
```

Le nom exact du dossier varie à chaque génération afin de ne pas écraser une génération précédente.

## Impression

Dans le lecteur PDF, choisissez le papier **A4**, l'orientation **Portrait** et l'échelle **Taille réelle / 100 %**. Évitez « Ajuster à la page » si vous avez besoin de conserver les dimensions d'impression.

## Remarques

- La limite est de 10 000 codes par génération.
- Le préfixe accepte uniquement les lettres et les chiffres.
- La largeur des numéros est minimale : si le numéro dépasse le nombre de chiffres choisi, il n'est pas tronqué.
- Les codes-barres sont en noir sur fond blanc.
