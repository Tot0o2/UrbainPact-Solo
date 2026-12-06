<?php
/**
 * @file test_validator.php
 * @brief Vérifie la classe Validator : php -d zend.assertions=1 tests/test_validator.php
 */
require_once __DIR__ . '/../vendor/autoload.php';

$v = new Validator([
    'nom' => ['obligatoire' => true, 'longueur_min' => 2, 'longueur_max' => 5, 'format' => '/^[a-zé]+$/u'],
    'email' => ['format' => FILTER_VALIDATE_EMAIL],
]);
assert($v->valider(['nom' => 'émé', 'email' => '']) && $v->getMessagesErreurs() === []);
assert(!$v->valider([]) && $v->getMessagesErreurs() === ['nom' => 'Ce champ est obligatoire.']);
assert(!$v->valider(['nom' => 'a']) && $v->getMessagesErreurs()['nom'] === 'Au moins 2 caractères.');
assert(!$v->valider(['nom' => 'éééééé']) && $v->getMessagesErreurs()['nom'] === '5 caractères au maximum.');
assert(!$v->valider(['nom' => 'ab1', 'email' => 'x@']) && count($v->getMessagesErreurs()) === 2);
$n = new Validator(['lat' => ['format' => '/^-?\d+(\.\d+)?$/', 'valeur_min' => -90, 'valeur_max' => 90]]);
assert($n->valider(['lat' => '-90']) && $n->valider(['lat' => '43.49']));
assert(!$n->valider(['lat' => '90.5']) && $n->getMessagesErreurs()['lat'] === '90 au maximum.');
assert(!$n->valider(['lat' => '-91']) && $n->getMessagesErreurs()['lat'] === 'Au moins -90.');
assert(!$n->valider(['lat' => '1e3']) && $n->getMessagesErreurs()['lat'] === 'Format invalide.');

// fichiers : type lu dans le contenu, taille, erreurs d'envoi
$f = new Validator(['photo' => ['obligatoire' => true, 'taille_max' => 1048576, 'types_mime' => ['image/png']]]);
$png = tempnam(sys_get_temp_dir(), 'v');
imagepng(imagecreatetruecolor(2, 2), $png);
$php = tempnam(sys_get_temp_dir(), 'v');
file_put_contents($php, '<?php echo 1;');
$fichier = fn($chemin, $erreur = UPLOAD_ERR_OK) => ['photo' => ['name' => 'x.png', 'tmp_name' => $chemin, 'size' => filesize($chemin), 'error' => $erreur]];
assert($f->valider($fichier($png)));
assert(!$f->valider($fichier($php)) && $f->getMessagesErreurs()['photo'] === 'Type de fichier non accepté.');
assert(!$f->valider($fichier($png, UPLOAD_ERR_NO_FILE)) && $f->getMessagesErreurs()['photo'] === 'Choisissez un fichier.');
assert(!$f->valider($fichier($png, UPLOAD_ERR_INI_SIZE)) && $f->getMessagesErreurs()['photo'] === 'Fichier trop lourd.');
assert(!$f->valider($fichier($png, UPLOAD_ERR_PARTIAL)) && str_contains($f->getMessagesErreurs()['photo'], 'échoué'));
file_put_contents($png, str_repeat('x', 1048576), FILE_APPEND);
clearstatcache();
assert(!$f->valider($fichier($png)) && $f->getMessagesErreurs()['photo'] === '1 Mo au maximum.');
unlink($png);
unlink($php);
echo "OK\n";
