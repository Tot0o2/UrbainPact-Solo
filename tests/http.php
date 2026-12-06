<?php
/**
 * @file http.php
 * @brief Outils des tests HTTP : requêtes avec cookies de session et lecture du jeton CSRF.
 * URL du site en premier argument du test, par défaut http://localhost:8000.
 */
$base = ($argv[1] ?? 'http://localhost:8000') . '/index.php';
$cookies = tempnam(sys_get_temp_dir(), 'up');

/**
 * Envoie une requête en gardant les cookies ; renvoie [code HTTP, en-tête Location, corps].
 * Un $post contenant un CURLFile part en multipart (envoi de fichier).
 */
function req(string $url, ?array $post = null): array
{
    global $cookies;
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true,
        CURLOPT_COOKIEJAR => $cookies, CURLOPT_COOKIEFILE => $cookies]);
    if ($post !== null) {
        $fichiers = array_filter($post, fn($v) => $v instanceof CURLFile);
        curl_setopt($c, CURLOPT_POSTFIELDS, $fichiers ? $post : http_build_query($post));
    }
    $rep = curl_exec($c);
    $taille = curl_getinfo($c, CURLINFO_HEADER_SIZE);
    preg_match('/^Location: (.*)$/mi', substr($rep, 0, $taille), $m);
    return [curl_getinfo($c, CURLINFO_RESPONSE_CODE), trim($m[1] ?? ''), substr($rep, $taille)];
}

/** @return string le jeton CSRF lu dans le formulaire de connexion */
function jeton(): string
{
    global $base;
    preg_match('/name="csrf" value="([0-9a-f]+)"/', req("$base?controleur=utilisateur&methode=connexion")[2], $m);
    return $m[1];
}

/** Connecte le compte de test $email (mot de passe « motdepasse »). */
function connecter(string $email): void
{
    global $base;
    req("$base?controleur=utilisateur&methode=connexion", ['csrf' => jeton(), 'email' => $email, 'mot_de_passe' => 'motdepasse']);
}

/** Ferme la session en cours. */
function deconnecter(): void
{
    global $base;
    req("$base?controleur=utilisateur&methode=deconnexion", ['csrf' => jeton()]);
}
