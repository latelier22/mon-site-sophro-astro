# Analyse SEO — Alexandra Coirier — 28 octobre 2026

Audit public du domaine https://alexandracoirier-sophrologue.fr/, complété par la lecture du projet Astro. Pas d’accès à Search Console, Google Business Profile ou aux statistiques ; aucun classement Google ni score de performance mesuré.

## Constats vérifiés

- Accueil HTTPS : HTTP 200, certificat accepté par curl sans contournement.
- Accueil HTTP et accueil HTTPS avec www : HTTP 200 sans redirection lors du contrôle. Choisir un hôte préféré et rediriger les variantes en 301. Vérifier les chemins et paramètres lors de cette configuration.
- Sept pages publiques contrôlées : accueil, accompagnement, tarifs, contact, qui-suis-je, sophrologue-loudeac, anxiete-stress-emotions. Toutes accessibles, chacune avec titre, description et un H1. Aucune balise canonique, Open Graph ou donnée structurée JSON-LD repérée sur cet échantillon. Aucun noindex repéré dans leur HTML ; les en-têtes de toutes les pages n’ont pas été audités individuellement.
- /robots.txt, /sitemap.xml et /sitemap-index.xml : HTTP 404. Cela ne bloque pas en soi l’indexation. Créer un sitemap des pages utiles et le déclarer dans robots.txt puis Search Console.
- Le texte « Offre découverte » est présent dans le HTML des sept pages en ligne contrôlées. Il ne dépend pas de l’exécution du JavaScript pour exister.
- /charte-graphique/ accessible en HTTP 200 sans noindex dans le HTML. Page interne à exclure de l’indexation ou à retirer du site public.
- Un résultat public pour l’accueil avec www est retrouvé par le moteur de recherche consulté. Ce résultat ne permet pas de connaître le nombre de pages indexées par Google ni leurs positions.

## Points solides

Pages thématiques sur l’anxiété, les accompagnements et la localisation ; titres et descriptions spécifiques ; textes lisibles dans le HTML statique ; liens internes et coordonnées du cabinet visibles. L’accueil contient déjà « Sophrologue à Loudéac » dans le titre. Le H1 « Apaiser enfin l’anxiété » peut être précisé avec l’activité et le lieu sans répétition excessive.

## Priorités

1. Unifier HTTP/HTTPS et www/sans www, puis ajouter des canoniques cohérentes et un sitemap. Ne pas attribuer de pénalité automatique aux doublons : ces réglages clarifient les URL préférées.
2. Publier la description de la page Accompagnements intégrant le Parcours Envol, 6 séances sur 2 mois, 300 € au lieu de 360 €, jusqu’au 15 novembre 2026. Conserver l’encart permanent près du tarif ; le bandeau animé sert de relais.
3. Dans Search Console : inspecter l’URL canonique d’Accompagnements et demander une indexation après publication. Une demande ne garantit ni délai ni affichage du prix dans les résultats.
4. Dans la fiche Google Business Profile existante, publier une offre avec prix, dates exactes et lien vers /accompagnement/#offre-decouverte-envol. Vérifier la cohérence du nom, de l’adresse et du téléphone avec le site. Cette action nécessite l’accès à la fiche et n’a pas été exécutée.
5. Préparer les métadonnées Open Graph pour le partage social et des données structurées LocalBusiness fondées sur les coordonnées vérifiées. Ne pas promettre de résultat enrichi promotionnel pour cette prestation ; un simple balisage Offer ne garantit rien.
6. Vérifier les performances mobiles avec PageSpeed Insights et Search Console. Le script Calendly tiers est chargé globalement ; mesurer son impact avant de modifier son chargement. Aucun score n’a été inventé.
7. À l’expiration du 15 novembre : retirer ou actualiser l’offre, ses bandeaux et sa description SEO. Prévoir cette intervention : l’affichage actuel n’expire pas automatiquement.

## Modifications locales réalisées

Suppression du grand encart fixe ajouté en haut d’Accompagnements. Conservation des bandeaux animés globaux et de l’encart détaillé près du tarif. Mise à jour de la meta description d’Accompagnements. Aucun déploiement effectué dans cette tâche.

## Références

- https://developers.google.com/search/docs/crawling-indexing/ask-google-to-recrawl
- https://developers.google.com/search/docs/appearance/snippet
- https://developers.google.com/search/docs/appearance/structured-data/local-business
