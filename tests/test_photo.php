<?php
/**
 * @file test_photo.php
 * @brief Teste l'envoi, l'affichage et la suppression des photos, leurs contrôles et leurs droits, via HTTP.
 * Lancer le site (php -d upload_max_filesize=6M -d post_max_size=8M -S localhost:8000), puis :
 * php -d zend.assertions=1 tests/test_photo.php [url]
 * Crée puis supprime un signalement de test et ses photos.
 */
require_once __DIR__ . '/../include.php';
require_once __DIR__ . '/http.php';

$p = "$base?controleur=photo&methode=";
$dir = sys_get_temp_dir();
$png = "$dir/photo_test.png";
imagepng(imagecreatetruecolor(40, 30), $png);
$fauxJpg = "$dir/photo_test.jpg"; // du PHP déguisé en image
file_put_contents($fauxJpg, '<?php echo "pirate"; ?>');
$gif = "$dir/photo_test.gif";
imagegif(imagecreatetruecolor(4, 4), $gif);
$lourd = "$dir/photo_lourde.png";
copy($png, $lourd);
file_put_contents($lourd, str_repeat("\0", Photo::TAILLE_MAX), FILE_APPEND);
$envoi = fn(string $f, string $type = 'image/png') => ['csrf' => jeton(), 'photo' => new CURLFile($f, $type, basename($f))];

// signalement en attente de Léa
$lea = (new UtilisateurDao())->findByEmail('lea.martin@exemple.fr');
$s = new Signalement(titre: 'Test photos', description: 'Signalement de test des photos', latitude: '43.49', longitude: '-1.47',
    categorie: (new CategorieDao())->findById(1), utilisateurId: $lea->getId());
(new SignalementDao())->insert($s);
$sid = $s->getId();
$ajout = "{$p}ajouter&id=$sid";

connecter('lea.martin@exemple.fr');
assert(req($ajout, ['photo' => new CURLFile($png, 'image/png')])[0] === 403); // sans jeton CSRF
assert(req($ajout, $envoi($png))[1] === "index.php?controleur=signalement&methode=afficher&id=$sid");
$photos = (new PhotoDao())->findBySignalement($sid);
assert(count($photos) === 1 && preg_match('/^[0-9a-f]{32}\.png$/', $photos[0]->getChemin()) && is_file($photos[0]->getFichier()));
$pid = $photos[0]->getId();
assert(str_contains(req("$base?controleur=signalement&methode=afficher&id=$sid")[2], "methode=voir&amp;id=$pid"));

// refus : faux JPEG (type annoncé image/jpeg), GIF, fichier trop lourd, aucun fichier
[$code, , $corps] = req($ajout, $envoi($fauxJpg, 'image/jpeg'));
assert($code === 400 && str_contains($corps, 'Type de fichier non accepté'));
assert(str_contains(req($ajout, $envoi($gif, 'image/gif'))[2], 'Type de fichier non accepté'));
assert(preg_match('/Fichier trop lourd|Mo au maximum/', req($ajout, $envoi($lourd))[2]) === 1);
assert(str_contains(req($ajout, ['csrf' => jeton()])[2], 'Ce champ est obligatoire'));
assert(count((new PhotoDao())->findBySignalement($sid)) === 1);

// la photo est servie avec son vrai type et sans interprétation possible
$c = curl_init("{$p}voir&id=$pid");
curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEFILE => $cookies]);
$rep = curl_exec($c);
assert(curl_getinfo($c, CURLINFO_RESPONSE_CODE) === 200 && curl_getinfo($c, CURLINFO_CONTENT_TYPE) === 'image/png');
assert(stripos($rep, 'X-Content-Type-Options: nosniff') !== false && str_ends_with($rep, file_get_contents($png)));

// limite de photos par signalement
for ($i = 1; $i < Photo::MAX_PAR_SIGNALEMENT; $i++) {
    req($ajout, $envoi($png));
}
assert(str_contains(req($ajout, $envoi($png))[2], Photo::MAX_PAR_SIGNALEMENT . ' photos au maximum'));
assert(count((new PhotoDao())->findBySignalement($sid)) === Photo::MAX_PAR_SIGNALEMENT);
deconnecter();

// visiteur et autre citoyen : signalement en attente, donc photo introuvable
assert(req("{$p}voir&id=$pid")[0] === 404);
connecter('hugo.garcia@exemple.fr');
assert(req("{$p}voir&id=$pid")[0] === 404);
assert(req("{$p}supprimer&id=$pid", ['csrf' => jeton()])[0] === 404);
assert(req($ajout, $envoi($png))[0] === 404);
deconnecter();

// agent : voit, mais ne supprime pas
connecter('agent.voirie@urbainpact.fr');
assert(req("{$p}voir&id=$pid")[0] === 200);
assert(req("{$p}supprimer&id=$pid", ['csrf' => jeton()])[0] === 403);
deconnecter();

// l'auteur supprime une photo : ligne et fichier disparaissent
connecter('lea.martin@exemple.fr');
$fichier = (new PhotoDao())->findById($pid)->getFichier();
assert(req("{$p}supprimer&id=$pid")[1] === 'index.php?controleur=signalement&methode=lister'); // GET : rien n'est supprimé
assert(req("{$p}supprimer&id=$pid", ['csrf' => jeton()])[1] === "index.php?controleur=signalement&methode=afficher&id=$sid");
assert((new PhotoDao())->findById($pid) === null && !file_exists($fichier));
deconnecter();

// la direction supprime le signalement : les fichiers restants partent aussi
$fichiers = array_map(fn($x) => $x->getFichier(), (new PhotoDao())->findBySignalement($sid));
connecter('direction@urbainpact.fr');
req("$base?controleur=signalement&methode=supprimer&id=$sid", ['csrf' => jeton()]);
deconnecter();
assert(count($fichiers) === Photo::MAX_PAR_SIGNALEMENT - 1 && !array_filter($fichiers, 'file_exists'));

array_map('unlink', [$png, $fauxJpg, $gif, $lourd]);
echo "OK\n";
