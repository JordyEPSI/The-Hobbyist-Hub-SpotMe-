<?php

// Liste des fichiers JavaScript et CSS chargés par le navigateur (AssetMapper)
// "entrypoint" indique le fichier de départ, chargé sur toutes les pages
// Pour ajouter une bibliothèque : php bin/console importmap:require <nom>
return [
    'app' => ['path' => './assets/app.js', 'entrypoint' => true],
    '@hotwired/stimulus' => ['version' => '3.2.2'],
    '@symfony/stimulus-bundle' => ['path' => './vendor/symfony/stimulus-bundle/assets/dist/loader.js'],
    '@hotwired/turbo' => ['version' => '8.0.23'],
    'chart.js' => ['version' => '4.6.1'],
    '@kurkle/color' => ['version' => '0.3.4'],
];
