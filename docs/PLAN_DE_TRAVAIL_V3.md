# Plan de travail V3 : simplifier le projet

Objectif : un code simple, écrit à la main, facile à expliquer à l'oral.

| # | Tâche | Fichiers | Critère d'acceptation |
|---|-------|----------|-----------------------|
| 1 | Retirer les jetons CSRF | `config/packages/csrf.yaml`, `security.yaml`, 3 contrôleurs, 4 templates | Plus aucun `csrf_token` ni `isCsrfTokenValid` dans le code |
| 2 | Supprimer le trait de filtre | `MeubleFilterTrait.php`, `MeubleController`, `AdminMeubleController` | Le filtre `?q=banc&category=&sort=nom` répond 200 |
| 3 | Supprimer le service d'upload | `ImageUploader.php`, contrôleurs meubles | Upload, remplacement et suppression d'image fonctionnent |
| 4 | Vérifier en local | pages publiques et admin | Accueil, liste, filtre, connexion, ajout, modification, suppression en 200/302 |
| 5 | Mettre à jour les documents | rapport, révision, présentation | Ne plus parler de CSRF, du trait ni du service |

Risque accepté : sans CSRF, un site tiers pourrait faire envoyer un formulaire de suppression à un administrateur connecté. Le cookie de session reste protégé par `SameSite=Lax` (valeur par défaut de Symfony), ce qui limite le risque.
