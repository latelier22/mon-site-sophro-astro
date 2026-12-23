# Évolutions du site Alexandra Coirier

## État initial

La branche `refonte` contient un site statique Astro/Tailwind, un formulaire PHP, Calendly et un bandeau de consentement pour les services externes. Le dossier WordPress correspond à des copies de test. L’en-tête et le pied de page Astro appelaient chacun un ancien bandeau ENVOL. Accompagnements affichait l’échéance du 15 novembre 2026. La branche contenait des modifications locales, notamment sur le formulaire et le CSS.

## Suivi de la feuille de route

| Demande | Statut | Intervention ou suite |
| --- | --- | --- |
| P1.01 Bandeau | FAIT | Photo limitée à l’accueil. Panneau de consentement opaque et compact, réglages accessibles en pied de page. À 375 × 812 px, le panneau passe de 320 à 155 px de haut. |
| P1.02 Vouvoiement | PARTIEL | Aucun tutoiement éditorial relevé dans les pages Astro. Le message d’accueil externe de Calendly reste à corriger. |
| P1.03 Accueil | FAIT | Titre, sous-titre et quatre paragraphes exacts. Le seul bouton « Comment je vous aide » mène à la page Anxiété du menu « En savoir plus ». |
| P1.04 Mon approche | FAIT | Les trois mini-présentations et les deux liens demandés sont présents. |
| P1.05 Rubriques | FAIT | Parent–Enfant déplacé après Acouphènes. Accès à la rubrique sophrologie conservé. Blocs redondants retirés. |
| P1.06 Identité visuelle | À VALIDER | Aucun logo surgissant observé. Pastille de certification retirée. Confirmer l’effet visuel visé. |
| P2.07 ENVOL | FAIT | Tarif individuel de 300 € au lieu de 360 € jusqu’au 31 janvier 2027 inclus. Duo à 420 €. Bascule à la compilation préparée et désactivée. |
| P2.08 Bon cadeau | PARTIEL | Boutons, validité de six mois après achat et message prérempli modifiable. Confirmer le canal et vérifier la réception réelle. Visuels Canva facultatifs. |
| P2.09 Statistiques | À VALIDER | Proposition ci-dessous. Liens identifiés dans le HTML, sans collecte ni traceur ajouté. |
| P3.10 Avis Google | BLOQUÉ | Attente des textes originaux, des autorisations et des noms publics approuvés. Le lien fourni ouvre une recherche Google. Confirmer l’accès direct aux avis. |
| P4.11 Logo provisoire | BLOQUÉ | Attente du fichier approuvé et de l’identification de la petite image à remplacer. |
| P4.12 Performance | PARTIEL | Navigation contrôlée à 375, 768 et 1 440 px. Images optimisées et contrôlées localement. Vérifier la version publiée sur téléphone réel et revoir la palette de la page Charte graphique. |

## Recette du 23 décembre 2026

Contrôles locaux sur la branche `refonte`, à partir de `30ef32c`. Compilation de 17 pages, préparation de l’aperçu avec `bash deploy-dev-vps.command --check`, 714 liens internes et 66 références locales valides. Les textes de l’accueil et de l’offre ont été comparés à la feuille de route. Aucun déploiement.

- **Consentement et navigation** — `CookieBanner.astro`, `CalendlyScript.astro`, `BaseLayout.astro`, `Footer.astro`, `politique-cookies.astro` et `global.css`. Tests Chromium aux trois largeurs, contrôle supplémentaire du bandeau à 320 px. Choix au clavier, refus, autorisation, modification depuis le pied de page et fermeture par Échap. Les menus, la FAQ et les ancres ont été contrôlés.
- **Calendly** — Le module réel s’est ouvert sur mobile après modification et autorisation. Les transitions de consentement ont aussi été testées avec un module simulé. Dans le compte d’Alexandra, remplacer le message par « Bienvenue sur mon agenda en ligne. Ravie de vous accueillir ici ! Choisissez votre séance, puis le créneau qui vous convient. » Renommer la séance adulte « Séance adulte au cabinet » et confirmer les dates de fermeture estivale avant modification. Aucun réglage du compte modifié.
- **Commande** — `accompagnement.astro`, `contact.astro`, `ConfirmScript.astro` et `public/contact.php`. Test du parcours Accueil → Bon cadeau → Contact, du formulaire ordinaire vide, des deux retours PHP et de la solution de contact si la clé publique manque. Syntaxe PHP valide. Le test a simulé Turnstile et capturé le courriel localement. Pour vérifier la livraison, utiliser une préproduction PHP avec la clé publique `PUBLIC_TURNSTILE_SITE_KEY` à la compilation, le secret `TURNSTILE_SECRET_KEY` dans le fichier `.env` parent du dossier public et une boîte de test autorisée. L’aperçu privé conserve l’envoi désactivé.
- **ENVOL** — `src/data/envol.ts`, `accompagnement.astro`, `tarifs.astro` et l’ancien composant non affiché `EnvolOfferBanner.astro`. Test de compilations simulées le 31 janvier 2027 à 23 h 59 min 59 s et le 1er février à 0 h, heure de Paris. Avec l’option active, le tarif individuel repasse à 360 €, le duo reste à 420 € et la mention promotionnelle disparaît aussi de la description. Sans option, l’offre persiste après l’échéance. Après accord, définir `PUBLIC_ENVOL_AUTO_EXPIRY=true` dans l’environnement de compilation et conserver cette valeur lors des compilations suivantes. Il faut recompiler et republier le site statique à l’échéance. Aucune tâche programmée. Sans validation de cette option, prévoir une actualisation manuelle.
- **Retour arrière** — Les changements locaux sont consultables avec `git diff 30ef32c`. Avant restauration, sauvegarder les travaux en cours et sélectionner uniquement les modifications de cette intervention. Après publication, revenir si besoin à la précédente version de l’hébergement.

## Proposition pour le suivi des clics

Les deux liens de l’accueil (`index.astro`) et les deux liens vers le formulaire (`accompagnement.astro`) portent des attributs HTML `data-offer`. Ils ne déclenchent aucune mesure.

| Valeur | Événement proposé | Emplacements à distinguer |
| --- | --- | --- |
| `envol` | `click_parcours_envol` | Découverte depuis l’accueil et contact depuis Accompagnements |
| `bon-cadeau` | `click_bon_cadeau` | Découverte depuis l’accueil et commande depuis Accompagnements |

1. Vérifier les statistiques disponibles chez l’hébergeur, les accès et le mode de consentement. Prévoir 1 à 2 h de cadrage.
2. Si un outil compatible est déjà autorisé, prévoir 2 à 4 h supplémentaires pour l’intégration des deux événements, les tests et la fiche de lecture. Estimation indicative de 3 à 6 h au total sous cette hypothèse. Nouveau service, hébergement, licence et devis éventuel à valider séparément.
3. Avant activation, faire approuver le périmètre et adapter les préférences. Ne pas traiter les anciens choix Calendly comme un accord de mesure d’audience. Ne transmettre ni URL complète, ni paramètres de requête, ni données du formulaire. Vérifier une seule émission par activation autorisée au clavier et au pointeur, aucune après refus.
4. Livrer un rapport par événement et emplacement avec l’accès exact dans l’outil retenu. Les clics de découverte et de contact représentent des étapes différentes. Aucun ne confirme une réservation ni une vente.

La phase 2 avait été estimée à 5,5 à 11,5 h. Réévaluer cette fourchette après réception des éléments et prise en compte des tests effectués.

## Images adaptées aux écrans · 23 décembre 2026

Astro et Sharp génèrent les variantes WebP pendant la compilation. Les originaux de `public/images` restent disponibles aux mêmes adresses. Publier le dossier `dist` complet, y compris les nouvelles variantes dans `_astro`. Prévoir environ 11 Mo supplémentaires sur l’hébergement pour ces fichiers. Aucun traitement d’image côté serveur à la consultation.

Comparaison locale avec le commit `3d2f51e` dans Chromium, en chargeant toutes les images de chaque page, y compris le pied de page. À 375 px de largeur et densité 2, l’accueil passe de 1 447 à 567 ko, Accompagnements de 1 250 à 509 ko et Contact de 908 à 314 ko. À 1 440 px et densité 1, l’accueil passe de 1 447 à 440 ko. Les mesures portent sur les fichiers image, sans les autres ressources de la page.

Les 17 pages ont été contrôlées à 375 px (densités 1 et 2), 768 px (densité 2) et 1 440 px (densité 1). Les 66 emplacements conservent leurs textes alternatifs et leur disposition. Les variantes référencées sont disponibles. La vérification sur téléphone réel reste à effectuer après publication.

## Historique des passes antérieures

### Recette et publication initiales

- Le build produit 17 pages sans avertissement. Les contrôles du HTML couvrent les textes exacts de l’accueil et d’ENVOL, les liens internes et les ancres des pages modifiées, les deux offres et la disparition de l’ancienne échéance. Le contrôle de syntaxe PHP a réussi.
- L’environnement a refusé l’ouverture d’un port local. La recette visuelle à 375, 768 et 1 440 px, le test clavier complet, Calendly et la réception du formulaire restent à effectuer sur une préproduction.
- Fichiers de cette intervention. `src/components/{Header,Footer}.astro`, `src/pages/{index,accompagnement,tarifs,acouphenes-hyperacousie,charte-graphique}.astro` et `src/data/envol.ts`.
- Une archive locale de `src` avant intervention se trouve dans `/tmp/alexandra-refonte.pq70xQ/avant.tar`. Pour revenir en arrière, restaurer seulement les fichiers listés depuis cette archive et retirer le nouveau fichier de données, après vérification des éventuels travaux postérieurs.
- Avant publication, valider le rendu en préproduction, sauvegarder la version en ligne et confirmer la destination de déploiement. Après accord, publier le build Astro et vérifier les liens, le cache et le formulaire sur la destination. L’intervention actuelle est locale.

### Deuxième passe locale

- Navigation compacte et menus défilants avec fermeture au clavier. Lien Parent–Enfant après Acouphènes. Décalage commun pour les ancres et ajustement des marges sur mobile.
- Mise à jour de Header, CalendlyButton, CalendlyScript, CookieBanner, BaseLayout, global.css et des pages Accueil, Accompagnements, Contact, À quoi s’attendre, Acouphènes et Charte graphique. La référence à la planche d’icônes absente a été retirée.
- Calendly se charge à la demande après autorisation. Cinq scénarios simulés ont couvert le refus, la nouvelle autorisation, les deux choix acceptés et le repli en cas d’erreur. Le service réel et le rendu sur téléphone restent à contrôler.
- Le contrôle final a vérifié 714 liens internes et les sources locales des balises image sur 17 pages compilées.

### Harmonisation graphique et mobile

- Styles communs des titres, des boutons, des marges et des textes longs dans `src/styles/global.css`. Le pied de page passe sur une colonne sur petit écran. Ajustements dans `Footer.astro` et `index.astro`.
- Les pages Tarifs et Accompagnements partagent désormais `QuarterlyRates.astro`. Les montants trimestriels et le symbole euro restent groupés.
- Dans `AnimatedFAQ.astro`, les huit réponses se déplient à la demande et restent ouvertes jusqu’à leur fermeture. Dans `ScrollReveal.astro`, seuls les éléments situés sous l’écran sont animés. La liste de fin d’Accompagnements utilise la même animation.
- Compilation réussie. Contrôles sur le HTML des 17 pages, un titre principal par page, 714 liens internes et leurs ancres, présence des images locales, montants et échéance ENVOL. Chrome et Firefox se sont arrêtés avant capture. Le rendu à 375, 768 et 1 440 px et les interactions tactiles restent à valider.
