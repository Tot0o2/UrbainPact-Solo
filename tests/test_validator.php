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
echo "OK\n";
