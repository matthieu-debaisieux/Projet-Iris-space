# Tests API — Collection Postman (`QUA-01`)

Collection Postman v2.1 versionnée pour vérifier le contrat d'API décrit dans [`backend/ROUTES.md`](../../ROUTES.md).

## Prérequis

1. Démarrer l'API et PostgreSQL (`docker compose up -d --build` ou `php -S localhost:3000 -t public`).
2. Avoir chargé les données de démo (`SOC-01`, `seed_demo.sql`) : les dossiers utilisent les comptes `admin`, `dev`, `prof` et `eleve`, la classe de l'élève de démo et les matières du prof de démo.
3. Ajuster si besoin `adminLogin` / `adminPassword`, `devLogin` / `devPassword`, `profLogin` / `profPassword`, `eleveLogin` / `elevePassword` dans `iris-space.local.postman_environment.json` (`devLogin` / `devPassword` valent `dev` / `dev12345` par défaut, aussi dans les variables de la collection).

## Utilisation dans Postman

1. Importer `iris-space.postman_collection.json` et `iris-space.local.postman_environment.json`.
2. Sélectionner l'environnement **IRIS-SPACE — Local (Docker / PHP)**.
3. Lancer le **Collection Runner** sur l'ensemble de la collection (les dossiers enchaînent connexion, tests de droits, créations et nettoyage).

## Utilisation en ligne de commande (Newman)

Depuis la racine du dépôt :

```bash
npx newman run backend/tests/postman/iris-space.postman_collection.json \
  -e backend/tests/postman/iris-space.local.postman_environment.json
```

Pour ne lancer qu'un dossier (chacun est autonome) : ajouter `--folder "05 — Actualités (ACT-01, ACT-03)"`.

La collection se relance autant de fois que voulu sur la base de démo (voir « Données de test » pour les rares exceptions).

## Contenu de la collection

| Dossier | Lot | Requêtes | Assertions |
|---|---|---|---|
| 01 — Santé | santé de l'API | 1 | 2 |
| 02 — Authentification & Sécurité | `SOC-02`, `SEC-01` : connexion, cookie, déconnexion | 8 | 15 |
| 03 — Contrôle d'accès par rôle | droits admin, prof, élève (403) | 14 | 18 |
| 04 — Documents & Fichiers | `DOC-01`, `DOC-02`, `DOC-04` : espaces, uploads, téléchargements | 19 | 23 |
| 05 — Actualités | `ACT` : liste publique et connectée, création / modification / suppression par un prof ou l'admin, refus pour l'élève | 37 | 66 |
| 06 — Messagerie | `MSG` : élève → prof (conversation, message, lu, non-lus), refus élève → élève, confidentialité | 33 | 61 |
| 07 — Emploi du temps | `EDT` : emploi du temps élève et prof, cours admin (création, modification, chevauchement 409, suppression) | 35 | 62 |
| 08 — Devoirs | `DEV` : le prof crée, modifie (PUT), suit, supprime ; l'élève le voit, le marque fait, ne le voit plus | 30 | 54 |
| 09 — Notes | `NOT` : évaluation, saisie de la note, notes et moyennes de l'élève, suppression | 33 | 58 |
| 10 — Comptes | `CPT` : le dev crée, lit, modifie, désactive, réactive et supprime un compte ; refus élève, prof et admin | 41 | 74 |
| 11 — Notifications | `NTF` : liste, marquer lue, tout lire, isolation entre comptes | 24 | 42 |
| 12 — Sécurité & validation | `SEC` : 401 sans session, CSRF (403), JSON invalide (400), identifiants mal formés, 404 / 405, export RGPD | 35 | 69 |
| 13 — Vie scolaire | `VSC` : absences et retards (création, validation, suppression) et vue de l'élève | 34 | 60 |
| **Total** | | **344** | **604** |

Les assertions comptent les `pm.test` exécutés par Newman (statut HTTP, forme du JSON, valeurs clés, format d'erreur `{ "error" }`).

## Conventions

- **Session :** connexion par cookie. Newman n'a qu'un seul pot de cookies : un seul compte est connecté à la fois, chaque dossier se connecte et se déconnecte lui-même (`Login …` / `Logout …`) et se termine déconnecté.
- **Écritures :** les requêtes `POST`, `PUT`, `PATCH` et `DELETE` des dossiers 05 à 13 envoient `Sec-Fetch-Site: same-origin` et `Origin: http://localhost:8080`, comme le front. Le dossier 12 envoie volontairement `cross-site` / `same-site` pour vérifier le refus CSRF (403).
- **Variables :** les identifiants créés par un dossier sont rangés dans des variables de collection préfixées par le lot (`act_…`, `msg_…`, `nw_ts` pour le suffixe horodaté propre à chaque exécution), sans toucher à l'environnement.
- **Données de test :** tout ce qu'une exécution crée porte le préfixe `NEWMAN` et est supprimé en fin de dossier ; chaque dossier vérifie, par une lecture, que sa donnée a disparu (sauf le 06, voir plus bas). Les lots qui ont besoin d'un élève (`NOT`, `NTF`, `VSC`) créent un compte élève temporaire `newman_…` avec le compte dev et le suppriment à la fin : ses notifications partent avec lui.
- **Dates :** les cours de `EDT` sont posés le 03/03/2020 (passé, donc sans notification) ; les absences de `NTF` et `VSC` sont datées de la veille.

## Données de test qui restent après une exécution

L'API n'a aucune route pour supprimer un message, une conversation ou une notification, donc deux dossiers laissent des traces dans la base de démo (toutes identifiables, sans effet sur les tests suivants) :

- **06 — Messagerie :** 2 messages `NEWMAN …` (le message de l'élève et la réponse du prof) et les 2 notifications « Nouveau message de … » correspondantes, dans une seule conversation élève ↔ prof de démo, réutilisée à chaque exécution. Les non-lus sont remis à zéro en fin de dossier.
- **08 — Devoirs :** la création d'un devoir notifie chaque élève de la classe (« Nouveau devoir en … : NEWMAN devoir … ») : 3 notifications par exécution avec les données de démo.

Le dossier 05 crée ses articles en brouillon et ne les publie jamais : une publication enverrait une notification à tous les comptes. Ménage éventuel (SQL, hors API, à lancer à la main) :

```sql
-- notifications « Nouveau message de … » créées par les tests (même instant que les messages NEWMAN)
DELETE FROM notification n
 WHERE n.type = 'message'
   AND EXISTS (SELECT 1 FROM message m WHERE m.contenu LIKE 'NEWMAN%'
               AND n.created_at BETWEEN m.envoye_at - interval '1 second' AND m.envoye_at + interval '2 seconds');
-- notifications de devoirs
DELETE FROM notification WHERE titre ILIKE '%NEWMAN%';
-- conversation de test (ses messages partent avec elle), seulement si elle ne contient que des messages NEWMAN
DELETE FROM conversation c
 WHERE EXISTS (SELECT 1 FROM message m WHERE m.conversation_id = c.id AND m.contenu LIKE 'NEWMAN%')
   AND NOT EXISTS (SELECT 1 FROM message m WHERE m.conversation_id = c.id AND m.contenu NOT LIKE 'NEWMAN%');
```

Autre trace, sur le disque et non en base : le dossier 04 (antérieur) envoie un fichier `sample.txt` à `POST /api/uploads`, qui n'a pas de route de suppression ; il reste un fichier dans `backend/uploads/general/` par exécution.

## Ajouter les lots suivants

Chaque nouveau lot fonctionnel ajoute un dossier numéroté (14, 15…) dans cette collection avec ses assertions de statut HTTP, de contrôle de rôle (401/403) et de format JSON, selon les conventions ci-dessus : dossier autonome, données préfixées `NEWMAN`, nettoyage en fin de dossier, déconnexion finale. Si le lot crée des données qu'aucune route ne peut supprimer, le dire dans la description du dossier et dans la section précédente.
