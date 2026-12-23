# Reprise du développement — Todo Vikunja

État vérifié le 28 octobre 2026. Ce document ne contient aucun secret.

## Objectif utilisateur

Pouvoir consigner depuis une conversation Codex des tâches dans la todo list personnelle de Cyrille : projet courant, titre, description, priorité et échéance. Exemples : `$todo projet Alexandra : corriger les redirections, urgent` ou `$todo ajoute les actions restantes de ce projet`.

## Infrastructure

- Site : https://todolist.latelier22.fr
- VPS : vps.latelier22.fr (51.75.31.113), accès `ssh debian@vps.latelier22.fr`.
- Déploiement : `/home/debian/vikunja/docker-compose.yml` ; aucun dépôt Git dans ce dossier au moment du contrôle.
- Application : conteneur `vikunja_vikunja_1`, image `vikunja/vikunja:latest`, version réellement observée `v1.0.0-rc2`.
- Base : conteneur `vikunja_db_1`, image `postgres:16`, base `vikunja`, nom réseau `db`.
- Redémarrage automatique des deux conteneurs : `unless-stopped`.
- Réseau Docker : `vikunja_default`, bridge actuellement `br-edbc81f7d596`.
- IP actuelles : application `172.22.0.3`, base `172.22.0.2` ; ces adresses peuvent changer à la recréation.
- Port application publié sur le VPS : `127.0.0.1:3456` vers le port conteneur `3456`.
- PostgreSQL : port 5432 uniquement interne à Docker.
- Volume pièces jointes : `vikunja_files` vers `/app/vikunja/files`.
- Volume base : `vikunja_db_data` vers `/var/lib/postgresql/data`.
- Reverse proxy : `/etc/nginx/sites-available/todolist.latelier22.conf`, activé par lien dans `sites-enabled` ; proxy vers `http://127.0.0.1:3456`.
- HTTPS : certificat Certbot dans `/etc/letsencrypt/live/todolist.latelier22.fr/` ; HTTP redirigé vers HTTPS.
- URL publique et URL frontend configurées sur `https://todolist.latelier22.fr`.

Le dossier contient la configuration d’une application tierce déployée, pas les sources d’une application personnalisée. Pour développer l’intégration Codex, travailler sur le skill et ses scripts. Pour modifier Vikunja lui-même, préparer un dépôt et un environnement de développement séparés.

## Incident résolu

Symptôme : conteneurs démarrés, aucune réponse sur le site ni sur le port local 3456. L’API répondait pourtant depuis l’espace réseau du conteneur.

Cause confirmée : la politique `OUTPUT DROP` du pare-feu hôte bloquait la connexion du proxy local vers l’IP Docker de Vikunja. Les anciennes erreurs DNS Docker dans les logs ne suffisaient pas à expliquer le blocage actuel.

Exception ajoutée :

```sh
sudo iptables -I OUTPUT 1 -o br-edbc81f7d596 -d 172.22.0.3/32 -p tcp --dport 3456 -m comment --comment vikunja-local-proxy -j ACCEPT
```

La règle est aussi enregistrée dans `/etc/iptables/rules.v4`. Le service `netfilter-persistent` est activé. Le fichier a été sauvegardé dans `/etc/iptables/rules.v4.before-vikunja-20261028-051849` et sa syntaxe testée avec `iptables-restore --test`.

Limite : la règle dépend du bridge et de l’IP actuels. Un redémarrage simple doit recharger la règle, mais une recréation de réseau ou une nouvelle IP peut la rendre obsolète. Aucun redémarrage complet du VPS n’a été réalisé pour tester la persistance. Ne pas modifier globalement le pare-feu ni redémarrer Docker pour cette seule application : le VPS héberge d’autres services.

Vérifications effectuées après correction : API locale 200, site public HTTPS 200, API publique `/api/v1/info` 200, route `/api/v1/projects` sans authentification 401. Aucune tâche supprimée.

## Compte et données

- Compte utilisé : `latelier22`, id utilisateur 1. Autres comptes présents : `pNOM`, `pNOM2` ; ne pas les modifier.
- Projets du compte observés : Inbox (1), CARDIOMOVE (2), Alexandra — Site web (5). Favorites (-1) est une vue virtuelle, pas une destination de création.
- 16 tâches préexistantes conservées, puis 10 tâches ajoutées pour Alexandra (ids 17 à 26).
- Projet Alexandra : https://todolist.latelier22.fr/projects/5
- Retrait de la promotion prévu au 16 novembre 2026 ; cette échéance ne retire rien automatiquement du site.

## Intégration Codex installée sur le Mac

Dossier personnel : `/Users/Cyrille/.codex/skills/todo/`.

- `SKILL.md` : consignes, déclenchement et interprétation des demandes.
- `scripts/todo.py` : interface Python locale, lance SSH.
- `scripts/vikunja_remote.py` : programme envoyé au VPS via l’entrée standard de SSH.

Commandes depuis le Mac :

```sh
python3 /Users/Cyrille/.codex/skills/todo/scripts/todo.py projects
python3 /Users/Cyrille/.codex/skills/todo/scripts/todo.py add --project 'Alexandra — Site web' --title 'Titre de la tâche' --priority urgent --due 2026-11-16 --description 'Contexte utile'
```

`--create-project` permet explicitement de créer un projet absent. Sans cette option, le script refuse une destination inconnue. La date `--due` correspond à 23 h 59 Europe/Paris. Les priorités sont normal=0, low=1, medium=2, high=3, urgent=4, immediate=5.

Le script compare les titres normalisés des tâches ouvertes du même projet pour éviter les doublons. Après création il relit la tâche via l’API. Il ne sait pas encore modifier, terminer ou supprimer une tâche. La détection des doublons n’est pas atomique : deux créations concurrentes pourraient produire deux tâches identiques.

### Authentification actuelle

L’accès dépend de la clé SSH configurée sur le Mac. Sur le VPS, le script lit en mémoire le secret JWT de l’environnement du conteneur et signe un jeton utilisateur `latelier22` valide 180 secondes. Ce jeton n’est ni écrit sur disque ni affiché. Les tâches sont ensuite créées via l’API normale, sans écriture directe dans la base et sans modification de mot de passe.

C’est une intégration administrative dépendante du conteneur, du secret serveur et du schéma JWT de la version actuelle. Une évolution utile est de remplacer ce mécanisme par un jeton API Vikunja officiel, limité aux permissions nécessaires et conservé dans un emplacement privé hors dépôt.

Les autorisations SSH/réseau restent propres à chaque session Codex. Le skill est disponible sur ce Mac, mais ne transporte pas l’accès SSH sur un autre ordinateur ou dans le cloud.

### API utilisée

- `GET /api/v1/info` : état et capacités publiques.
- `GET /api/v1/projects` : projets du compte ; traiter ce résultat directement, la pagination de cette route ne se comportait pas comme celle des tâches lors des essais.
- `PUT /api/v1/projects` : créer un projet.
- `GET /api/v1/tasks/all?project_id=5` : tâches ; le script refiltre les résultats sur `project_id` et parcourt les pages.
- `PUT /api/v1/projects/{id}/tasks` : créer une tâche.
- `GET /api/v1/tasks/{id}` : vérifier une tâche.
- Schéma API installé disponible à `/api/v1/docs.json` ; copie diagnostique sur le VPS : `/tmp/vikunja-api-schema.json` (temporaire).

Un timeout après une écriture peut survenir alors que la création a réussi : relire avant de réessayer.

## Reprise recommandée

1. Vérifier l’état actuel et les sauvegardes avant toute modification. L’existence d’une sauvegarde automatique de la base et des pièces jointes n’a pas été établie dans cette session.
2. Rendre l’exception réseau robuste aux recréations de conteneurs sans élargir inutilement le pare-feu.
3. Utiliser un jeton API officiel à permissions limitées pour l’intégration Codex ; ne pas exposer le secret JWT serveur.
4. Épingler une version/image testée à la place de `latest`, après sauvegarde et vérification des migrations ; ne pas lancer de mise à jour automatique à l’aveugle.
5. Compléter l’intégration seulement selon les besoins : lister les tâches, modifier une priorité, marquer une tâche terminée, associer un dépôt à son projet. Actuellement seuls la liste des projets et l’ajout sont implémentés.
6. Tester les mutations sur un projet d’essai et vérifier les réponses avant confirmation utilisateur. Le script réutilisable a été testé en lecture et en détection de doublon ; les dix créations initiales ont été faites via un script API ponctuel distinct.

## Commandes de diagnostic sur le VPS

```sh
cd /home/debian/vikunja
docker compose ps
docker logs --tail 50 vikunja_vikunja_1
curl -sS --max-time 10 http://127.0.0.1:3456/api/v1/info
curl -sS --max-time 10 -o /dev/null -w '%{http_code}\n' https://todolist.latelier22.fr/
sudo iptables -nvL OUTPUT --line-numbers
```

Ne pas afficher le fichier compose complet ou l’environnement Docker dans une sortie partagée : ils peuvent contenir des secrets. Inspecter uniquement les champs nécessaires.
