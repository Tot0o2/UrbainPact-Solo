<?php
/**
 * @file test_fichiers_proteges.php
 * @brief Vérifie que le .htaccess bloque les fichiers sensibles. Ne marche qu'avec Apache (XAMPP, Lakartxela),
 * pas avec php -S qui ignore les .htaccess : php -d zend.assertions=1 tests/test_fichiers_proteges.php http://localhost/UrbainPact-Solo
 */
$base = $argv[1] ?? 'http://localhost/UrbainPact-Solo';

/** @return int le code HTTP de $base/$chemin */
function code(string $chemin): int
{
    global $base;
    $c = curl_init("$base/$chemin");
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_NOBODY => true]);
    curl_exec($c);
    return curl_getinfo($c, CURLINFO_RESPONSE_CODE);
}

foreach (['index.php', 'css/style.css', 'js/carte.js'] as $chemin) {
    assert(code($chemin) === 200, "$chemin devrait être accessible");
}
foreach (['.git/HEAD', 'sql/schema.sql', 'sql/donnees_test.sql', 'tests/test_dao.php', 'vendor/autoload.php',
    'templates/base_template.html.twig', 'composer.json', 'README.md', 'config/config.json', 'uploads/.htaccess'] as $chemin) {
    assert(code($chemin) === 403, "$chemin ne devrait pas être accessible");
}
echo "OK\n";
