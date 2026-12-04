<?php

declare(strict_types=1);

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

// RGPD côté admin : export et suppression des données d'un compte sur demande de la personne.
// Les fonctions (exporterDonnees, effacerDonnees) sont dans routes/rgpd.php.

// Toutes les données personnelles du compte, en JSON (sans mot de passe)
$group->get('/utilisateurs/{id:' . UUID . '}/export', function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
    exigerGestionComptes(); // routes/admin/utilisateurs.php : réservé au rôle dev
    $id = strtolower($args['id']);

    return reponseExport($response, exporterDonnees($id), 'export-' . $id . '.json');
});

// Supprime ou anonymise le compte et ses données (voir la section RGPD de ROUTES.md pour le détail par table).
// Irréversible. Répond 200 avec le nombre de lignes supprimées par table.
$group->delete('/utilisateurs/{id:' . UUID . '}/donnees', function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
    exigerGestionComptes(); // routes/admin/utilisateurs.php : réservé au rôle dev
    // En minuscules : l'uuid de la session l'est, et l'URL peut être écrite en majuscules
    $id = strtolower($args['id']);
    if ($id === strtolower(moi())) {
        throw new ApiException('Vous ne pouvez pas supprimer votre propre compte', 400);
    }
    // SEC-05 : l'effacement anonymise le compte, le désactive et remplace son mot de passe : comme pour le modifier
    // ou le désactiver (admin/utilisateurs.php), seul un compte dev peut le faire sur un compte dev (403 sinon)
    verifierDroitSurCompte($id);

    $bilan = effacerDonnees($id);

    // Trace de l'opération (identifiants seulement, aucune donnée personnelle)
    error_log("RGPD : données du compte $id supprimées par " . moi());

    return json($response, $bilan);
});
