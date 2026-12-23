# Statistiques d’Alexandra Coirier

L’application PHP est indépendante du site Astro. Elle présente un tableau privé par jour et par mois, un détail par page et un export CSV. L’installation seule ne lance aucune mesure.

## Préparer le dossier pour o2switch

Depuis la racine du dépôt sur la branche `refonte`, cette commande crée une archive des fichiers à installer, à partir du dernier commit local.

```sh
git archive --format=zip --output=stats-o2switch.zip HEAD:stats app.php dashboard.html pages.json setup.php public
```

Dans le gestionnaire de fichiers de cPanel, créer ou ouvrir le dossier `stats` au même niveau que `public_html`. Y extraire l’archive. Vérifier que le fichier `setup.php` se trouve directement dans `stats`.

Dans cPanel, régler la racine du sous-domaine sur `stats/public`. Pour le certificat, ouvrir **Sécurité → Let's Encrypt SSL** et vérifier que `stats.alexandracoirier-sophrologue.fr` est couvert. Si nécessaire, suivre le [guide o2switch](https://faq.o2switch.fr/cpanel/securite/lets-encrypt-ssl-gratuit/).

## Installation sur l’hébergement

1. Prévoir PHP 8.2 avec PDO SQLite et les sessions, un stockage local persistant et un certificat HTTPS. Placer le dossier `stats` **hors de la racine publique du site**. Le sous-domaine `stats.alexandracoirier-sophrologue.fr` doit servir uniquement `stats/public`. Les fichiers voisins et le futur répertoire `stats/private` ne doivent être accessibles par aucun domaine. Désactiver tout cache de réponses sur ce sous-domaine.
2. Depuis le répertoire parent, exécuter `php stats/setup.php` avec le compte qui exécute PHP. Conserver le mot de passe affiché dans un gestionnaire. Vérifier la connexion puis la déconnexion. La page indique que la collecte est désactivée. Pour renouveler le mot de passe et invalider les sessions, exécuter `php stats/setup.php --reset`.
3. Préserver `stats/private` à chaque mise à jour. Ce dossier contient la base SQLite, l’empreinte du mot de passe et, après activation, le fichier `enabled`. Ne pas le versionner ni l’inclure dans un paquet de déploiement. Sauvegarder la base via la fonction de sauvegarde SQLite.
4. Avant mise en ligne, valider le périmètre et les textes des préférences. Compléter les champs provisoires de la politique de confidentialité, notamment l’identité et les coordonnées. Examiner aussi la conservation des journaux de l’hébergeur, qui peuvent contenir les adresses IP des requêtes.
5. Pour activer, exécuter `touch stats/private/enabled` sur l’hébergement puis compiler le site avec `PUBLIC_SITE_STATS=true pnpm build` et publier le résultat du site Astro habituel. Conserver les autres variables de compilation, notamment la clé publique Turnstile. Garder la variable des statistiques lors des prochaines compilations. Le site et l’application doivent utiliser le même `stats/pages.json`. Garder les codes des pages existantes.
6. Sur le site publié, contrôler le refus, Calendly seul, les statistiques seules, le retrait du choix et un parcours de test autorisé. Vérifier que les compteurs évoluent dans le tableau. La première mesure nécessite un nouveau choix, même si Calendly avait déjà été accepté.

Pour suspendre immédiatement les écritures, retirer uniquement le fichier `stats/private/enabled`. Pour aussi retirer le suivi du navigateur, recompiler et republier le site avec `PUBLIC_SITE_STATS=false`. L’historique enregistré reste consultable.

## Lecture des chiffres

- Un visiteur correspond à un navigateur qui a donné son accord et permet le stockage local. Il compte une fois sur la période choisie, et une fois par page consultée. Le mois utilise un compteur distinct de celui des jours. Additionner les pages ou les jours compterait certaines personnes plusieurs fois.
- Une nouvelle visite démarre à la consultation d’une page après 30 minutes sans page vue ni clic suivi. Une page rechargée ou réaffichée via le bouton retour ajoute une vue. Les visites par page comptent les visites qui ont inclus cette page.
- Les clics mesurent les actions répertoriées dans `app.php` et les liens vers les autres pages du site. La demande ENVOL et la commande de bon cadeau correspondent aux clics vers le formulaire. Les clics sur le formulaire et sur Calendly ne garantissent pas une transmission réussie ni une réservation.
- Une journée est comparée à la veille. Le mois en cours est comparé aux mêmes dates du mois précédent quand elles existent. Le graphique compare les journées de même numéro. Une date sans données peut aussi correspondre à un suivi inactif. Aucune reprise des visites antérieures.
- La provenance est une catégorie issue du site référent, lorsqu’il est transmis. Les catégories d’écran utilisent la largeur de la fenêtre lors de la première page de la visite. La taille ne permet pas de reconnaître l’appareil avec certitude.
- Un changement d’appareil ou de navigateur, la suppression du stockage local, des onglets ouverts simultanément, les bloqueurs, les robots et les requêtes perdues peuvent modifier les estimations. Les requêtes publiques sont filtrées par origine et par codes autorisés, sans preuve qu’une personne a effectué chaque action.

## Données

Le navigateur garde des listes de codes de pages pour le jour, le mois et la visite, avec l’heure de dernière activité. Elles sont renouvelées lors de la consultation suivante ou retirées en cas de refus. Le serveur reçoit les codes de page et d’action et des indicateurs de première vue, sans identifiant de visiteur, URL complète, contenu saisi ou référent brut. La base additionne les compteurs quotidiens à l’heure de Paris. À chaque écriture, elle purge les mois antérieurs aux douze mois précédant le mois en cours. Les échecs de connexion sont horodatés pour limiter les essais. Les anciens échecs sont purgés lors du prochain essai.

## Vérification locale

- `php stats/tests/demo.php > /tmp/demo-alexandra.html` génère une démo hors ligne avec des chiffres fictifs.
- Pour le test navigateur sous Linux, prévoir PHP, Python 3, Node, Playwright Core accessible par Node et son Chromium installé. Compiler une copie de test avec `PUBLIC_TURNSTILE_SITE_KEY=test-local PUBLIC_SITE_STATS=true pnpm build --outDir dist-stats-test`, puis lancer `bash stats/tests/run.sh dist-stats-test`. Ne pas publier cette compilation. Le test utilise des copies temporaires, les ports locaux 19801 et 19802 et une base jetable. Il couvre la connexion, les choix de consentement, les vues répétées, les visites, les clics, le CSV et la déconnexion.
