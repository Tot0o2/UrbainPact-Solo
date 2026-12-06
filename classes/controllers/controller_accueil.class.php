<?php
/**
 * @file controller_accueil.class.php
 * @brief Page d'accueil du site.
 */
/** Page d'accueil du site. */
class ControllerAccueil extends Controller
{
    /** Affiche la page d'accueil, avec les chiffres des signalements publics. */
    public function afficher(): void
    {
        echo $this->twig->render('accueil.html.twig', ['chiffres' => (new SignalementDao())->compterParStatut()]);
    }
}
