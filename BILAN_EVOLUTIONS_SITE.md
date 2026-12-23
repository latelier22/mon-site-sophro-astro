# Évolutions du site Alexandra Coirier

## État initial

La branche `refonte` contient un site statique Astro/Tailwind, un formulaire PHP, Calendly et un bandeau de consentement pour les services externes. Le dossier WordPress correspond à des copies de test. L’en-tête et le pied de page Astro appelaient chacun un ancien bandeau ENVOL. Accompagnements affichait l’échéance du 15 novembre 2026. La branche contenait des modifications locales, notamment sur le formulaire et le CSS.

## Suivi de la feuille de route

| Demande | Statut | Intervention ou suite |
| --- | --- | --- |
| P1.01 Bandeau | PARTIEL | Retrait des appels au bandeau ENVOL dans l’en-tête et le pied de page. Le bandeau photo défile avec l’accueil. La barre de navigation compacte reste accessible. Vérifier le rendu mobile. |
| P1.02 Vouvoiement | FAIT | Accueil et charte graphique harmonisés. Recherche des pronoms et possessifs dans les sources Astro. Citations, témoignages et intitulés à la première personne conservés. |
| P1.03 Accueil | FAIT | Titre conservé, sous-titre et quatre paragraphes exacts contrôlés dans le HTML. Un seul bouton Comment je vous aide vers Anxiété, stress et émotions. |
| P1.04 Mon approche | FAIT | Titre, trois mini-présentations et deux liens vérifiés dans le HTML. |
| P1.05 Rubriques | FAIT | Parent–Enfant déplacé après la section finale de la page Acouphènes. Accès à la rubrique sophrologie conservé. Blocs redondants de fin d’accueil retirés. |
| P1.06 Identité visuelle | À VALIDER | Images fixes sur Accueil, Contact, À quoi s’attendre et Acouphènes pour les emplacements du logo. Pastille de certification retirée. Confirmer l’élément signalé et le libellé de certification avant éventuel ajout au pied de page. |
| P2.07 ENVOL | FAIT | Présentation unique sur Accompagnements, bouton d’accueil et tarifs cohérents. Offre individuelle à 300 € au lieu de 360 € jusqu’au 31 janvier 2027 inclus. Duo à 420 €. Décision d’automatisation en attente. |
| P2.08 Bon cadeau | PARTIEL | Accueil et Accompagnements proposent le bouton demandé. Validité de six mois après achat. Le formulaire de contact est la destination proposée. Vérifier la réception et confirmer le canal de commande avec Alexandra. |
| P2.09 Statistiques | À VALIDER | Aucun outil de mesure identifié dans Astro. Vérifier l’hébergeur et le consentement avant de chiffrer ou activer une intégration. |
| P3.10 Avis Google | BLOQUÉ | Attente des textes originaux, des autorisations, des noms publics approuvés et de la vérification du lien. |
| P4.11 Logo provisoire | BLOQUÉ | Attente du fichier approuvé et de l’identification de la petite image à remplacer. |
| P4.12 Performance | À FAIRE | Mesurer le chargement, l’en-tête et Calendly sur mobile et ordinateur, puis vérifier les améliorations. |

Les visuels Canva des bons cadeaux peuvent être intégrés à réception. Une actualisation manuelle au 1er février 2027 doit être organisée si Alexandra ne valide pas l’automatisation. La vérification et le cadrage des statistiques représentent environ 1 à 2 h. La phase 2 est estimée à 5,5 à 11,5 h. L’intégration d’un outil et l’automatisation de l’échéance restent à chiffrer séparément.

## Recette et publication

- Le build produit 17 pages sans avertissement. Les contrôles du HTML couvrent les textes exacts de l’accueil et d’ENVOL, les liens internes et les ancres des pages modifiées, les deux offres et la disparition de l’ancienne échéance. Le contrôle de syntaxe PHP a réussi.
- L’environnement a refusé l’ouverture d’un port local. La recette visuelle à 375, 768 et 1 440 px, le test clavier complet, Calendly et la réception du formulaire restent à effectuer sur une préproduction.
- Fichiers de cette intervention. `src/components/{Header,Footer}.astro`, `src/pages/{index,accompagnement,tarifs,acouphenes-hyperacousie,charte-graphique}.astro` et `src/data/envol.ts`.
- Une archive locale de `src` avant intervention se trouve dans `/tmp/alexandra-refonte.pq70xQ/avant.tar`. Pour revenir en arrière, restaurer seulement les fichiers listés depuis cette archive et retirer le nouveau fichier de données, après vérification des éventuels travaux postérieurs.
- Avant publication, valider le rendu en préproduction, sauvegarder la version en ligne et confirmer la destination de déploiement. Après accord, publier le build Astro et vérifier les liens, le cache et le formulaire sur la destination. L’intervention actuelle est locale.

## Deuxième passe locale

- Navigation compacte et menus défilants avec fermeture au clavier. Lien Parent–Enfant après Acouphènes. Décalage commun pour les ancres et ajustement des marges sur mobile.
- Mise à jour de Header, CalendlyButton, CalendlyScript, CookieBanner, BaseLayout, global.css et des pages Accueil, Accompagnements, Contact, À quoi s’attendre, Acouphènes et Charte graphique. La référence à la planche d’icônes absente a été retirée.
- Calendly se charge à la demande après autorisation. Cinq scénarios simulés ont couvert le refus, la nouvelle autorisation, les deux choix acceptés et le repli en cas d’erreur. Le service réel et le rendu sur téléphone restent à contrôler.
- Le contrôle final a vérifié 714 liens internes et les sources locales des balises image sur 17 pages compilées.

## Harmonisation graphique et mobile

- Styles communs des titres, des boutons, des marges et des textes longs dans `src/styles/global.css`. Le pied de page passe sur une colonne sur petit écran. Ajustements dans `Footer.astro` et `index.astro`.
- Les pages Tarifs et Accompagnements partagent désormais `QuarterlyRates.astro`. Les montants trimestriels et le symbole euro restent groupés.
- Dans `AnimatedFAQ.astro`, les huit réponses se déplient à la demande et restent ouvertes jusqu’à leur fermeture. Dans `ScrollReveal.astro`, seuls les éléments situés sous l’écran sont animés. La liste de fin d’Accompagnements utilise la même animation.
- Compilation réussie. Contrôles sur le HTML des 17 pages, un titre principal par page, 714 liens internes et leurs ancres, présence des images locales, montants et échéance ENVOL. Chrome et Firefox se sont arrêtés avant capture. Le rendu à 375, 768 et 1 440 px et les interactions tactiles restent à valider.
