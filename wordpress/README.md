# WordPress de test — Alexandra Coirier

## Édition WordPress native — version actuelle sur o2switch

Les 16 pages utilisent désormais les blocs WordPress et la Vue en liste, comme avec un thème Twenty. Elementor est désactivé sur o2switch ; le thème Alexandra conserve la présentation du site.

1. **Pages → Toutes les pages → Modifier**.
2. La **Vue en liste** s’ouvre automatiquement : sections nommées, titres, paragraphes, images, boutons, listes et éléments à déplier.
3. Sélectionner un bloc dans l’arborescence ou directement dans la page. Modifier le texte sur place ; utiliser **Remplacer** pour une image.
4. Enregistrer avec le bouton en haut à droite.
5. Pour une nouvelle section ou une nouvelle page : inserteur **+ → Compositions → Alexandra — modèles du site**. 49 compositions natives sont disponibles : 16 pages complètes et 33 sections.

Les images existantes sont associées à leurs fichiers de la médiathèque. Les décors et le code des animations sont conservés par l’extension et ne remplissent pas l’arborescence de blocs techniques.

L’en-tête et le pied de page se règlent dans **Apparence → Personnaliser**. Le site reste une copie de test : e-mails et formulaire désactivés, non-indexation conservée.

La conversion reprend le rendu et les contenus actuels de WordPress, y compris les modifications déjà enregistrées dans Elementor. Les contenus sont maintenant dans `post_content`, avec des blocs `core/*` standards. `native-blocks.php` conserve les enveloppes de présentation ; les textes, liens et médias sont de vrais blocs éditables. `native-editor.js` ouvre l’arborescence et applique les styles de prévisualisation.

Contrôles : sérialisation puis relecture avec les bibliothèques WordPress installées (aucun bloc invalide) ; comparaison des textes et images des 16 pages côté serveur. Le contrôle complet dans le navigateur a rencontré la limitation de requêtes TigerProtect d’o2switch ; ses protections n’ont pas été désactivées.

Sauvegarde avant conversion : `/home/yljd7979/.local/share/alexandra-editor-before.9JeG9W5J/` (base SQL, thème, extension et export de l’état éditorial). Les anciennes données Elementor sont conservées dans les métadonnées, pour récupération. Le brouillon de contrôle est placé à la corbeille après les vérifications.

Scripts de conversion initiale : `tools/export-editor-state.php`, `tools/convert-native.php`, `tools/validate-native.php`, `tools/import-native.php`. Le dernier refuse d’écraser des modifications intervenues pendant la préparation ou de reconvertir une page déjà migrée. L’import Elementor historique est désormais refusé sur une instance contenant des pages natives.

Les sections plus bas décrivent les étapes historiques de création et de migration. La copie du VPS conserve sa version Elementor ; la version actuelle avec l’éditeur natif est celle d’o2switch.

## Copie o2switch — 23 octobre 2026

Site : https://wordpress.alexandracoirier-sophrologue.fr/

Administration : https://wordpress.alexandracoirier-sophrologue.fr/wp-admin/

- Hôte SSH : `yljd7979@109.234.164.204` ; dossier `/home/yljd7979/wordpress`, conforme au document root cPanel.
- Base dédiée : `yljd7979_alexandra_wp` ; utilisateur `yljd7979_user_bd_alexandra`. Le mot de passe est uniquement dans la configuration privée.
- Migration SQLite vers MariaDB 11.4 : 13 tables et 1 532 lignes importées et comptées avant initialisation de WordPress sur la destination.
- Pages, médias, modèles Elementor, comptes et mots de passe WordPress conservés. Adresses adaptées dans les données sérialisées et le JSON Elementor ; GUID conservés.
- Nouveau `wp-config.php` et nouvelles clés de session. Le drop-in SQLite est désactivé sur la copie o2switch.
- Les consignes de non-indexation et la désactivation des e-mails/formulaires sont conservées pour le site de test.
- Le dossier Astro `/test` et la copie du VPS sont conservés.
- Le certificat initial du sous-domaine était autosigné : générer le certificat dans cPanel → Let's Encrypt SSL. L’API AutoSSL standard n’est pas disponible sur ce compte.

Sauvegarde source privée sur le VPS : `/home/debian/.local/share/alexandra-o2switch.GWgTPgw5/`.

Dossier privé d’import o2switch : `/home/yljd7979/.local/share/alexandra-o2switch.J7oNLqj9/`. Les archives et exports ne sont pas dans le répertoire web.

Scripts de migration : `tools/export-mysql.php`, `tools/import-o2switch.php`, `tools/publish-o2switch.sh`, `tools/o2switch.htaccess`. L’import refuse une base contenant déjà des tables ; la publication refuse un WordPress existant. Ces scripts concernent l’installation initiale, pas les mises à jour de contenu.

Le transfert utilise SSH comme `deploy-test.sh`, mais inclut la base de données et l’adaptation des adresses. **Ne pas utiliser `deploy-test.sh` pour WordPress** : son `rsync --delete` est réservé au site Astro.

Pour vérifier une destination avec un certificat valide : `AC_SITE_URL=https://wordpress.alexandracoirier-sophrologue.fr python3 wordpress/tools/verify-public.py`.

## Copie d’origine sur le VPS

Site : https://alexandracoirier-sophrologue.latelier22.fr/

Administration : https://alexandracoirier-sophrologue.latelier22.fr/wp-admin/

## Utilisation

- Pages → choisir une page → Modifier avec Elementor.
- Cliquer sur une section pour retrouver ses textes, images, descriptions et destinations de liens dans l’onglet Contenu.
- Les blocs regroupent la structure HTML et les classes Astro : les champs de contenu ne nécessitent pas de modifier cette structure.
- Elementor → Modèles enregistrés : 16 modèles de pages et 33 modèles de sections. Les blocs sont aussi disponibles dans la catégorie « Alexandra — modèles du site ».
- Les 96 images sont présentes dans la médiathèque.
- Apparence → Personnaliser → Alexandra — En-tête / Pied de page : identité, textes, images, coordonnées et liens globaux.
- Les réglages et animations internes sont conservés par le thème et l’extension dédiés. Garder les deux actifs.

Cette première version utilise Elementor gratuit. Les réglages avancés d’Elementor restent accessibles à l’administrateur. La restriction stricte du futur compte cliente au contenu reste à configurer et à tester, par exemple avec le gestionnaire de rôles d’Elementor Pro. Aucun compte cliente n’a été créé et aucune licence payante n’a été achetée.

## Hébergement

- VPS : `debian@vps.latelier22.fr`.
- Répertoire : `/var/www/alexandracoirier-sophrologue`.
- PHP-FPM 8.2 et Nginx existants, sans conteneur supplémentaire.
- SQLite via l’extension WordPress.org SQLite Database Integration ; base hors du répertoire web : `/var/lib/alexandra-wordpress/staging.sqlite`. Ce choix concerne l’instance de test ; le choix de base de données de production reste à valider.
- HTTPS Let’s Encrypt et renouvellement configuré par Certbot.
- Accès administrateur : fichier privé du VPS `/home/debian/.config/alexandra-wordpress/access.txt`, copie locale `/private/tmp/alexandra-wordpress-access.txt`. Aucun accès dans Git.
- Consignes `noindex, nofollow`, indexation WordPress désactivée ; cela ne constitue pas un contrôle d’accès privé.
- Envoi des e-mails et du formulaire de contact désactivé sur ce site de test. Les liens de réservation conservent leurs destinations réelles.
- Scripts d’installation sous `/tools/` bloqués par Nginx.

## Sources et maintenance

- `theme/` : thème WordPress, rendu commun et personnalisation de l’en-tête et du pied de page.
- `plugin/` : widgets Elementor et catalogue des modèles.
- `tools/export.php` : transforme le build Astro en catalogue de blocs à champs éditables. Lancer après `npm run build`.
- `tools/import.php` : import des images, pages et modèles via WP-CLI, uniquement sur cette instance dédiée.
- `tools/setup-staging.sh` : installation initiale, à ne pas relancer sur une instance déjà installée.
- `tools/admin-access.php` : génère ou renouvelle le mot de passe sans l’afficher.

**L’import réinitialise le contenu des pages et des modèles importés. Ne pas le relancer après des modifications éditoriales sans sauvegarde et décision explicite.** Le catalogue et les modèles constituent une base de migration ; ce n’est pas une synchronisation bidirectionnelle entre Astro et WordPress.

Avant une évolution, sauvegarder les fichiers WordPress et la base avec une sauvegarde SQLite cohérente (`sqlite3 ... '.backup ...'`), ou les mécanismes de sauvegarde équivalents. Une migration de SQLite vers MariaDB nécessite un export/import adapté.

## Vérifications

- Build Astro réussi.
- Syntaxe PHP vérifiée.
- Comparaison des textes des 16 pages avec le build Astro : `python3 wordpress/tools/verify-public.py`.
- Rendu des 33 widgets et présence des contrôles ; modification de texte et nettoyage HTML testés sans modifier les pages : `wp eval-file tools/verify-elementor.php` sur le VPS.
- Capture de l’accueil sur ordinateur. Le parcours complet d’édition dans le navigateur et la revue des animations sur toutes les pages restent à valider avec l’utilisateur.

Le site Astro et ses modifications locales préexistantes ont été conservés.
