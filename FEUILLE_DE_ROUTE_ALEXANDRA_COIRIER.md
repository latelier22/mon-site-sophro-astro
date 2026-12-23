# Évolutions du site Alexandra Coirier – Feuille de route Codex

**Site :** https://www.alexandracoirier-sophrologue.fr/  
**Cliente :** Alexandra Coirier, sophrologue à Loudéac  
**Source :** feuille de route communiquée par la cliente.  
**Ordre de traitement :** priorités 1 et 2, puis priorités 3 et 4.  
**Échéance de l’offre ENVOL :** 31 janvier 2027 inclus.

## 0. Mission et méthode de travail

Tu es Codex et tu interviens sur le projet existant. Ne présume pas de sa technologie, de ses chemins, de ses extensions ni de son mode de déploiement : identifie-les dans l'environnement auquel tu as accès.

L'objectif est de simplifier l'existant, non de refaire entièrement le site. Préserver son identité graphique, ses contenus utiles, son référencement, ses liens de prise de rendez-vous et ses fonctionnalités existantes.

### 0.1. Audit préalable obligatoire

- Identifier la structure du projet, le CMS éventuel, les thèmes, les composants partagés, les sources de contenu et le mécanisme de publication.
- Identifier les pages Accueil, En savoir plus, Accompagnements, Tarifs, Témoignages, Qui suis-je ?, la rubrique dédiée à la question « Est-ce que la sophrologie est faite pour moi ? » et les liens de rendez-vous.
- Relever les occurrences des textes, boutons, fenêtres surgissantes et blocs mentionnés ci-dessous, y compris les versions mobiles et les composants globaux.
- Identifier le système actuel de statistiques, la gestion du consentement, les éventuelles intégrations Google et le mécanisme de mise en cache.
- Examiner les changements locaux existants ; ne jamais écraser des modifications non liées à cette mission.
- Vérifier la disponibilité des visuels Canva, du logo provisoire et des avis Google autorisés. Ne rien inventer s'ils sont absents.
- Établir un état initial : éléments trouvés, chemins ou identifiants de pages, captures si un navigateur est disponible, risques et dépendances.

### 0.2. Organisation et validation des interventions

Classer chaque demande dans l'une des catégories techniques suivantes : mise à jour éditoriale ; ajustement de présentation ; réorganisation de contenu/navigation ; nouvelle fonctionnalité ; optimisation ou intervention technique particulière.

Présenter une estimation indicative de charge par lot après inspection du code, en précisant les hypothèses et les dépendances. Ne pas décider seul si une prestation est incluse dans le contrat de maintenance : ce point relève du prestataire et de la cliente. Distinguer les travaux susceptibles de nécessiter un devis complémentaire, notamment le suivi statistique et toute intégration nouvelle.

Procéder aux modifications non bloquées des priorités 1 et 2 dans l'environnement de développement ou de test disponible. Si un choix technique engage une dépense, un nouveau service, une collecte de données, une publication publique ou une modification irréversible, demander une validation avant cette action. Ne pas déployer en production sans accord explicite. Les priorités 3 et 4 sont à préparer pour une seconde phase, sauf instruction contraire.

Avant toute modification, prévoir un moyen de retour arrière adapté (Git et/ou sauvegarde ciblée des fichiers et des contenus). Ne pas exposer de secrets ni modifier des services sans rapport avec le site.

---

## PRIORITÉ 1 – Lisibilité, fluidité et cohérence

### P1.01 – Bandeau d'accueil

La cliente signale que le bandeau actuel gêne la lecture.

Deux solutions envisagées par la cliente :
- le conserver avec disparition automatique après quelques secondes ;
- ou le limiter à la page d'accueil, sans l'afficher sur les autres pages.

**Choix proposé, à confirmer après audit :** limiter le bandeau à l'accueil afin de préserver la lecture et d'éviter une animation imposée. Si cette solution ne résout pas la gêne, proposer l'autre variante et préciser son comportement. Ne pas confondre ce bandeau avec le menu de navigation permanent et son lien de rendez-vous, qui doivent être conservés. Si une fermeture automatique est retenue, éviter de masquer une information essentielle ou de perturber le focus clavier.

**Validation :** aucun contenu masqué par le bandeau ; lecture et navigation correctes sur ordinateur et téléphone.

### P1.02 – Harmonisation générale au vouvoiement

Reprendre les textes publics de toutes les pages du site : titres, accroches, paragraphes, boutons et composants partagés. Remplacer le tutoiement par le vouvoiement de façon naturelle (pronoms, possessifs, verbes et impératifs).

Conserver le ton chaleureux, humain et professionnel. Ne pas modifier automatiquement les témoignages originaux, citations, noms propres ou textes dont le tutoiement fait partie d'une citation. Les boutons à la première personne, tels que « Voir si la sophrologie est faite pour moi », ne nécessitent pas de changement.

**Validation :** aucun tutoiement éditorial résiduel non justifié ; établir une liste des pages contrôlées et des exceptions.

### P1.03 – Alléger la page d'accueil

Conserver le titre principal « Apaiser enfin l'anxiété ».

Remplacer le sous-titre par le texte exact suivant :

> Sophrologue à Loudéac – Accompagnement du stress, de l'anxiété et de la surcharge émotionnelle

Ajouter immédiatement en dessous les quatre paragraphes fournis par la cliente :

> Quand le stress devient permanent, que le mental ne s'arrête plus, que le sommeil se fragilise ou que les émotions prennent trop de place, retrouver son équilibre peut devenir difficile.
>
> J'accompagne les adultes qui traversent ces périodes de tension et de débordement émotionnel, à travers des séances individuelles au cabinet, adaptées à leur histoire et à leurs besoins.
>
> Mon approche personnalisée et progressive vous aide à apaiser le stress, retrouver des espaces de calme et mobiliser vos propres ressources.
>
> L'objectif ? Retrouver progressivement plus de sérénité dans votre quotidien, sans pression et à votre rythme.

#### Boutons et accroches

- Supprimer le bouton « Prendre rendez-vous » situé sous cette présentation, sans toucher à celui du menu de navigation.
- Supprimer les occurrences redondantes de « Comprendre l'anxiété » et « À quoi s'attendre ? » lorsqu'elles sont répétées plus bas.
- Harmoniser les trois anciens intitulés « Comprendre l'anxiété », « Comprendre ce que je ressens » et « En savoir plus sur l'anxiété » : les remplacer par une seule occurrence du bouton **Comment je vous aide**.
- Ce bouton doit renvoyer vers la rubrique « En savoir plus » et se trouver idéalement sous le texte présentant l'idée de reprendre les rênes de son quotidien. Adapter cette accroche au vouvoiement si elle est conservée.
- Conserver le bouton **Voir si la sophrologie est faite pour moi** et vérifier sa destination.

**Validation :** textes conformes, paragraphes aérés, une seule occurrence de « Comment je vous aide » sur l'accueil, liens corrects et absence de boutons redondants.

### P1.04 – Bloc Mon approche

| Élément | Action |
| --- | --- |
| Alexandra Coirier, sophrologue – stress, anxiété et émotions | Supprimer ce titre dans ce bloc |
| Mon approche | Conserver |
| Écouter, Apaiser, Ancrer | Conserver les trois mini-présentations |
| Découvrir mon approche | Conserver et vérifier le lien |
| Qui suis-je ? | Conserver et vérifier le lien |
| Voir le détail de mon approche | Supprimer |
| Prendre rendez-vous | Supprimer uniquement dans ce bloc |

**Validation :** le bloc conserve ses trois présentations, son titre et les deux liens souhaités, sans doublons.

### P1.05 – Réorganisation des autres rubriques

- Déplacer le bloc « Parent – Enfant » de l'accueil vers « En savoir plus », idéalement après la partie consacrée aux acouphènes. Préserver son contenu utile et ses liens ; ne pas le dupliquer.
- Supprimer de la fin de l'accueil le bloc « Est-ce que la sophrologie est faite pour moi ? », tout en conservant la rubrique dédiée et le bouton qui y mène.
- Supprimer les tarifs détaillés en bas de l'accueil. Conserver la page Tarifs, ainsi que l'accès commercial au parcours ENVOL demandé en P2.07.
- Conserver « Qui suis-je ? » et « Prendre rendez-vous » dans la navigation.
- Vérifier les ancres et liens existants qui pointaient vers des blocs déplacés ou supprimés ; les adapter si nécessaire, sans créer de liens morts.

### P1.06 – Identité visuelle

- Retirer l'image du logo qui apparaît en pop-up. Si ce pop-up ne contient rien d'autre d'utile, le désactiver proprement. Ne pas supprimer le logo statique du site par erreur.
- Retirer le bouton « Sophrologue certifiée » ou le déplacer en bas de page avec les informations professionnelles.

**Choix proposé :** conserver l'information de certification en pied de page, sous réserve qu'elle soit déjà justifiée sur le site ; ne pas inventer de certification. Éviter la présentation sous forme de bouton si aucune action n'est attendue.

---

## PRIORITÉ 2 – Actualisation des offres et des boutons commerciaux

### P2.07 – Parcours ENVOL

Prolonger l'offre découverte jusqu'au **31 janvier 2027 inclus**.

#### Texte exact de l'offre individuelle

> 🌿 OFFRE DÉCOUVERTE – PARCOURS ENVOL
>
> Un accompagnement individuel personnalisé de 6 séances de sophrologie réparties sur 8 semaines.
>
> Ce parcours s'adresse aux adultes qui rencontrent des difficultés liées à l'anxiété, au stress chronique, au sommeil ou à une charge mentale et émotionnelle importante.
>
> L'objectif est de les accompagner progressivement, d'un point de départ vers un mieux-être, davantage d'équilibre, de calme et de sécurité intérieure.
>
> 300 € au lieu de 360 €
>
> Offre découverte réservée au parcours individuel, valable jusqu'au 31 janvier 2027.

#### Distinction impérative des tarifs

| Formule | Prix |
| --- | ---: |
| ENVOL individuel – offre découverte | 300 € au lieu de 360 € |
| ENVOL duo parent-enfant | 420 € |

La promotion de 300 € ne concerne que l'accompagnement individuel. Ne jamais l'appliquer à la formule duo. Vérifier la cohérence avec la page Tarifs et les autres occurrences de l'offre ; ne pas modifier d'autres prix.

#### Emplacements

- Accueil : un bouton visible vers la présentation du parcours ENVOL. Ne pas ajouter un encart promotionnel supplémentaire.
- Accompagnements : une seule présentation de l'offre ENVOL ; retirer les encarts promotionnels redondants.
- Maintenir un parcours de prise de contact cohérent avec les liens existants, sans inventer de processus de paiement ou de réservation.

#### Gestion de l'échéance (proposition technique)

Si le système existant le permet sans complexité disproportionnée, centraliser la date et les montants de l'offre pour éviter des incohérences. Proposer un mécanisme d'expiration automatique à partir du 1er février 2027, heure de Paris : retrait de la promotion et retour à une présentation non promotionnelle avec le tarif individuel de référence de 360 €. Faire valider ce comportement avant activation ; il n'a pas été explicitement demandé par la cliente. En l'absence d'automatisation validée, signaler la nécessité d'une actualisation à l'échéance.

**Validation :** 6 séances / 8 semaines ; tarifs et date exacts ; aucune confusion entre individuel et duo ; aucun ancien encart promotionnel en double.

### P2.08 – Bons cadeaux

Créer un accès permanent portant exactement le libellé **OFFRIR UN BON CADEAU**.

Information à présenter : un bon cadeau pour une séance de sophrologie personnalisée, valable 6 mois à compter de son achat.

- Accueil : un bouton simple, sans nouvel encart.
- Accompagnements : une présentation dédiée, accompagnée d'un moyen simple de contacter Alexandra pour passer commande.
- Sur Accompagnements, remplacer le bouton promotionnel ENVOL redondant par le bouton bon cadeau, tout en conservant la présentation unique de l'offre ENVOL prévue en P2.07. Vérifier la structure réelle pour ne pas supprimer un accès indispensable au parcours.
- Réutiliser un canal de contact existant et fonctionnel, en cohérence avec la commande de bons cadeaux. Faire confirmer la destination si plusieurs canaux sont possibles.
- Prévoir l'intégration des visuels Canva lorsque la cliente les transmettra. Ne pas bloquer la création du bouton en leur absence si une présentation simple est possible.
- Ne pas inventer de tarif, de modalités de paiement, de livraison, de code cadeau ou de système de vente en ligne : rien de cela n'est demandé.

**Validation :** boutons accessibles sur les deux pages, validité exacte, contact opérationnel et absence d'encarts superflus.

### P2.09 – Suivi des clics commerciaux

Objectif : mesurer l'intérêt des visiteurs pour les boutons ENVOL et bon cadeau.

1. Vérifier les statistiques et la gestion du consentement déjà présentes avant de choisir une solution.
2. Si une solution compatible et autorisée existe, proposer de la réutiliser ; ne pas créer un compte externe ou ajouter un traceur sans validation.
3. Proposition de noms d'événements stables (à adapter aux conventions du projet) :

| Événement | Déclencheur |
| --- | --- |
| `click_parcours_envol` | Activation d'un bouton identifié ENVOL |
| `click_bon_cadeau` | Activation d'un bouton identifié bon cadeau |

4. Si utile, joindre des paramètres non personnels tels que `page_path` (chemin sans données personnelles ni paramètres sensibles) et `button_location` (emplacement). Ne transmettre ni nom, ni adresse électronique, ni numéro de téléphone, ni information de santé.
5. Respecter les réglages de consentement applicables à la solution utilisée ; ne pas contourner le refus. Si la conformité ou l'exemption éventuelle n'est pas établie, signaler le point et demander validation avant mise en production.
6. Éviter les doubles comptages ; préserver l'action normale du lien et l'accessibilité au clavier. Vérifier dans l'outil de diagnostic des statistiques ou par un test local adapté que l'événement est émis une seule fois par activation autorisée.
7. Documenter pour la cliente où consulter le nombre de clics pour chaque bouton. Préciser qu'un clic n'est pas nécessairement une réservation ou une vente.

**Point de validation préalable :** si aucun outil compatible n'existe, remettre une proposition technique chiffrée avant toute nouvelle intégration. Ne pas prétendre avoir testé des statistiques auxquelles tu n'as pas accès.

---

## PRIORITÉ 3 – Renforcer la confiance et actualiser les témoignages (phase 2)

### P3.10 – Avis Google

Sur l'accueil, utiliser les cartouches beiges existants pour afficher les témoignages tels qu'ils apparaissent sur Google : texte original, nom ou prénom public de l'auteur, sous réserve des autorisations nécessaires.

- Aucun résumé, aucune reformulation, aucun avis fictif, aucune modification du tutoiement dans une citation.
- Ne pas importer automatiquement des avis par extraction non autorisée. Identifier une méthode compatible avec les autorisations, les conditions d'utilisation du service et les obligations d'attribution applicables.
- Tenir compte de la nature potentiellement sensible des témoignages liés à la sophrologie ; ne pas republier de données personnelles ou de santé sans validation appropriée.
- Si les textes ou autorisations manquent, conserver les blocs existants sans prétendre avoir actualisé les avis et demander les éléments nécessaires.
- Conserver le graphisme beige, l'aération et la lisibilité sur mobile.
- Dans un second temps, revoir la page Témoignages selon le même principe, éventuellement avec un lien direct vers les avis Google. Lien transmis par la cliente : https://g.co/kgs/kPcjvX (à vérifier avant intégration).

---

## PRIORITÉ 4 – Améliorations complémentaires (phase 2)

### P4.11 – Logo provisoire

Remplacer la petite photo actuellement peu visible par le logo provisoire transmis par la cliente. Cette intervention n'est pas urgente.

- Identifier précisément l'image à remplacer ; ne pas confondre avec le pop-up de P1.06.
- Préserver les proportions, optimiser le poids, choisir une taille discrète mais lisible sur ordinateur et téléphone, et renseigner un texte alternatif pertinent si nécessaire.
- Si le fichier est absent, indiquer son absence. Ne pas fabriquer un autre logo et ne pas utiliser une image de remplacement arbitraire.

### P4.12 – Cohérence générale et performance

Objectif : site plus aéré, moins chargé en boutons et encarts, plus facile à parcourir, plus clair dans la présentation des accompagnements et guidant naturellement vers la prise de contact.

Contrôler :
- cohérence des intitulés, typographies, espacements et styles de boutons ;
- hiérarchie des titres et lisibilité des blocs ;
- navigation mobile, absence de débordements horizontaux, lisibilité des boutons et menus ;
- fonctionnement des menus, boutons, liens internes, ancres et liens de rendez-vous ;
- temps de chargement des pages et poids des images.

Lorsque les outils sont disponibles, relever les mesures avant/après dans des conditions comparables (par exemple poids transféré, LCP, CLS et données INP si disponibles). Distinguer les mesures de laboratoire des données de terrain ; ne pas inventer de résultats. Optimiser les images réellement trop lourdes avec une compression et des dimensions adaptées, sans dégrader inutilement les visuels. Préserver le chargement prioritaire du contenu essentiel et ne pas appliquer aveuglément le chargement différé à l'image principale.

Éviter une refonte graphique complète, un changement de technologie ou une extension supplémentaire sans justification.

---

## 5. Parcours cible – Synthèse fonctionnelle

Ce tableau résume les emplacements souhaités. Il ne prescrit pas un nouveau menu ni un ordre complet de tous les blocs : respecter la structure existante et les choix explicites de la cliente.

| Page / zone | Résultat attendu |
| --- | --- |
| Navigation | Liens Qui suis-je ? et Prendre rendez-vous conservés |
| Accueil – présentation | Titre conservé, nouveau sous-titre et quatre paragraphes exacts |
| Accueil – découverte | Une seule occurrence de Comment je vous aide ; accès à la rubrique dédiée à la sophrologie |
| Accueil – Mon approche | Écouter, Apaiser, Ancrer ; Découvrir mon approche ; Qui suis-je ? |
| Accueil – offres | Bouton ENVOL et bouton OFFRIR UN BON CADEAU, sans encarts superflus |
| Accueil – autres blocs | Parent-Enfant déplacé ; bloc redondant sur la sophrologie et tarifs détaillés retirés |
| En savoir plus | Bloc Parent-Enfant, idéalement après les acouphènes |
| Accompagnements | Une présentation ENVOL, distinction des deux formules, bon cadeau et moyen de contact |
| Tarifs | Informations cohérentes avec ENVOL individuel et duo ; autres tarifs inchangés |
| Témoignages | Avis originaux et autorisés, lors de la phase 2 |
| Pied de page | Informations professionnelles, certification si déplacement retenu |

## 6. Recette et livrables attendus

Tester les pages modifiées sur ordinateur et téléphone (par exemple 375 px, 768 px et 1440 px si un navigateur de test est disponible). Vérifier l'accessibilité élémentaire : navigation clavier, focus visible, contrastes et libellés des liens. Préserver le référencement existant (URL, métadonnées et structure des titres utiles) et ne pas supprimer des pages entières sans demande explicite.

### Checklist de recette

- [ ] P1.01 : bandeau non gênant et navigation de rendez-vous préservée.
- [ ] P1.02 : vouvoiement vérifié sur l'ensemble des pages publiques.
- [ ] P1.03 : nouveaux textes exacts et boutons d'accueil dédupliqués.
- [ ] P1.04 : bloc Mon approche conforme.
- [ ] P1.05 : bloc Parent-Enfant déplacé et doublons supprimés sans lien cassé.
- [ ] P1.06 : pop-up logo retiré et certification traitée.
- [ ] P2.07 : ENVOL 300 €/360 €, duo 420 €, échéance du 31/01/2027.
- [ ] P2.08 : bon cadeau disponible sur les deux pages, valable 6 mois.
- [ ] P2.09 : suivi des clics testé si autorisé, ou proposition technique remise.
- [ ] P3.10 : avis originaux et autorisations vérifiés lors de la phase 2.
- [ ] P4.11 : logo provisoire disponible et intégré lors de la phase 2.
- [ ] P4.12 : cohérence, performance et navigation mobile contrôlées.
- [ ] Aucun autre contenu, prix, lien ou service modifié involontairement.
- [ ] Retour arrière documenté et validation avant production.

### Rapport de fin d'intervention

Créer un fichier `BILAN_EVOLUTIONS_SITE.md` dans le projet (ou fournir son contenu si le dépôt n'est pas accessible) comprenant :

1. Architecture constatée et état initial.
2. Tableau des 12 demandes, avec priorité, statut (`FAIT`, `PARTIEL`, `À VALIDER`, `BLOQUÉ`, `À FAIRE`), pages/fichiers concernés, changements et tests réalisés.
3. Charge estimée/restante par lot et interventions susceptibles de nécessiter un devis, sans trancher les conditions contractuelles.
4. Éléments à obtenir auprès de la cliente : visuels Canva, logo provisoire, avis et autorisations, éventuelle destination de commande des bons cadeaux.
5. Décisions prises, options proposées et points nécessitant validation, dont le comportement du bandeau, la certification et l'expiration de l'offre.
6. Résultats réels des tests, captures disponibles et éventuelles limites de vérification.
7. Liste des fichiers modifiés, procédure de retour arrière et procédure de mise en production proposée.

**Commence par l'audit, puis traite les priorités 1 et 2 dans la mesure où elles sont réalisables sans décision bloquante. Ne te limite pas à reformuler cette feuille de route : utilise le projet existant, réalise les modifications autorisées et produis le bilan.**
