# Journal des modifications

## 1.0.15

Corrections (issue #99).

- **Contenu réservé** : les titres des sujets, les noms des groupes et les images placées dans `[hidden]` ou `[spoiler]` suivent partout les permissions du lecteur. Videz le cache dès la mise à jour.
- **Redirections** : les navigateurs ne les gardent plus, ce qui les faisait tourner en rond ou finir en page introuvable après un changement de titre.
- **Liens vers un message** : ils mènent au message pour tous les lecteurs, même copiés par un membre qui trie autrement ses messages ou par un modérateur, et même après la suppression de messages plus anciens.
- **robots.txt** : « Interdire les pages privées de phpBB » ferme aussi les adresses lisibles de ces pages. Des règles personnelles qui commencent par `User-agent` ne ferment plus tout le forum quand les règles de phpBB sont désactivées. `Clean-param` accepte un chemin, et un émoji ou ✅ dans un commentaire est accepté au lieu d’une erreur SQL.
- **Plan du site** : sans les catégories ni les forums vides, que les moteurs ne doivent pas retenir. Il est renouvelé aussitôt quand un sujet change de titre, quand les adresses lisibles sont activées ou coupées, et quand les règles du fichier `.htaccess` disparaissent.
- **Données structurées et partage** : un message sans texte ne donne plus de commentaire vide, un invité sans nom s’appelle comme sur la page, une page `noindex` n’a plus d’adresse canonique, et `og:locale` est complet (`fr_FR`).
- Le nom des pages de phpBB reste le même avec les adresses lisibles, ce qui rétablit une vérification de phpBB, des styles et d’autres extensions.
- Un message enregistré avant phpBB 3.2 ne finit plus en page d’erreur.
- Moins de requêtes dans les favoris, les abonnements et le panneau d’accueil.
- Pas de migration. À faire après la mise à jour : vider le cache de phpBB. Un navigateur qui a gardé une ancienne redirection la garde jusqu’à ce qu’elle sorte de son cache.

## 1.0.14

- Menu « Bryxfr » de l’administration : Mode nuit (Night Mode) passe avant Publicités (Advertisements), au lieu d’être en dernier (issue #89).
- Migration `v1014_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range tout le menu.

## 1.0.13

- L’explication du favicon cite l’éditeur de thèmes du forum sous son nouveau nom. Rien ne change en anglais (issue #88).
- Menu « Bryxfr » de l’administration : Outils des membres (Member Toolkit) passe avant Outils des posts (Post Toolkit), et Whois reste à la fin (issue #88).
- Migration `v1013_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range tout le menu.

## 1.0.12

- Catégorie « Bryxfr » de l’administration rangée dans l’ordre choisi par Bryx, au lieu de l’ordre alphabétique (issue #86) : SEO Suite, Menu du site, Panneau d’accueil, Sondages automatiques, Éditeur de thèmes, Remise à zéro du forum, Post Toolkit, Publicités, Corbeille, puis Member Toolkit et Whois. L’ordre ne dépend ni de la langue, ni de l’ordre d’activation.
- Migration `v1012_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range toute la catégorie.

## 1.0.11

- L’explication du favicon cite l’éditeur de thèmes sous son nom français (issue #81).

## 1.0.10

- Textes français et anglais revus : un seul vocabulaire dans toutes les extensions, celui du pack français de phpBB, et des explications plus claires (issue #81).
- Typographie française : espaces insécables devant les signes doubles et à l’intérieur des guillemets.
- « Servir robots.txt » devient « Activer le fichier robots.txt », et « Refuser l’accès aux robots refusés » devient « Bloquer les robots refusés ».
- L’enregistrement de l’onglet Robots affiche le même message que les pages de phpBB.

## 1.0.9

- Onglets de la page d’administration redessinés : barre de boutons, onglet ouvert bien visible, survol, contour au clavier et icônes ; sur téléphone, l’icône passe au-dessus du nom et tous les onglets restent visibles (issue #79).

## 1.0.8

- Une seule page pour l’extension : ACP › Extensions › Bryxfr › **SEO Suite**, avec les onglets Balises et images, Adresses lisibles, Plan du site et Robots (issue #78). Elle remplace les deux entrées du menu, et les réglages des balises, des images et du plan du site quittent les Paramètres du forum. Les valeurs et les permissions ne changent pas : chaque onglet garde la sienne.
- L’envoi de l’image de partage et du favicon n’a plus besoin de JavaScript, et le fichier remplacé est effacé aussitôt.
- Migration `v108_page`. À faire après la mise à jour : désactiver puis activer SEO Suite dans l’ACP.

## 1.0.7

- Le plan du site et `robots.txt` ne sont plus proposés aux caches partagés (`Cache-Control: private`) : phpBB peut joindre des cookies de session à la réponse, qu’un cache partagé (CDN, proxy) ne doit pas redonner à d’autres visiteurs (issue #77). Les durées ne changent pas.

## 1.0.6

- Favicon du forum, envoyé par fichier depuis les Paramètres du forum : ICO, PNG, JPEG, GIF, WebP ou SVG, carré, 512 Kio et 1024 pixels par côté au plus, avec aperçu et case de suppression (issue #75).
- Il est déclaré sur les pages du forum, les fenêtres, les pages d’impression et l’ACP, et répond à l’adresse `/favicon.ico`. Un fichier PNG est aussi donné comme icône d’écran d’accueil des appareils Apple.
- phpBB ne contrôle ni l’ICO ni le SVG : l’extension lit leur contenu. Un SVG qui contient autre chose qu’un dessin (script, animation, lien, contenu d’un autre fichier) est refusé, et les images sont servies avec une politique de sécurité qui bloque tout script.
- Un thème de Theme Editor qui a sa propre icône d’onglet la garde : une page n’a jamais deux favicons.
- Image de partage : elle n’est plus gardée que par les navigateurs (`Cache-Control: private`). phpBB peut joindre des cookies de session à la réponse, qu’un cache partagé ne doit pas redonner à d’autres visiteurs.
- Migration `v106_favicon`.

## 1.0.5

- SEO Meta devient SEO Suite (`bryxfr/seosuite`) : dossier, services, routes, réglages, permission, clés de langue et événements prennent le nouveau nom (issue #72). Les fonctions ne changent pas.
- Installation neuve : les réglages de SEO Meta, SEO Urls, Sitemap et Robots ne sont pas repris, et ce qu’elles ont laissé dans la base de données n’est pas touché.
- Les adresses lisibles, `/sitemap.xml` et `/robots.txt` ne changent pas.
- `.htaccess` : marqueurs `bryxfr/seosuite`. Un bloc `bryxfr/seourls` laissé par SEO Urls est reconnu et remplacé, jamais doublé.
- Pages de l’ACP « SEO Suite : adresses » et « SEO Suite : robots ». Événements `bryxfr.seosuite.removed_bbcodes` et `bryxfr.seosuite.sitemap_modify_entries`.
- L’image de partage n’est plus qu’un fichier envoyé : une adresse saisie avant la version 1.0.2 n’est plus acceptée.
- Migrations `v105_settings`, `v105_images` et `v105_pages`, à la place des précédentes.

## 1.0.4

- Fin de la fusion : les dossiers des extensions SEO Urls, Sitemap et Robots sont supprimés du dépôt (issue #65). Le code qui servait seulement pendant le passage est retiré.

## 1.0.3

- SEO Meta reprend les extensions SEO Urls (1.0.8), Sitemap (1.0.2) et Robots (1.0.3) (issue #65). Adresses, redirections, règles du `.htaccess`, plan du site et `robots.txt` ne changent pas.
- Migrations `v103_pages` et `v103_settings` : reprise des réglages, de la permission `a_bryxfr_robots` et des pages de l’ACP, quelle que soit la version des anciennes extensions, puis retrait de celles-ci de la liste des extensions de phpBB. Une fonction n’est active ensuite que si son ancienne extension l’était.
- Passage : désactiver puis réactiver SEO Meta, sans désactiver les trois autres avant. Voir le `README.md`.
- Nouveaux interrupteurs : « Servir le plan du site » (Paramètres du forum), « Activer » et « Désactiver les adresses lisibles » (page SEO Urls). Sur une nouvelle installation, ces fonctions et `robots.txt` sont désactivés au départ.
- L’événement `bryxfr.sitemap.modify_entries` devient `bryxfr.seometa.sitemap_modify_entries`.
- phpBB 3.3.19 ou supérieur, comme SEO Urls.

## 1.0.2

- L’image de partage s’envoie par fichier, au lieu d’une adresse à saisir, avec aperçu et case de suppression (issue #63).
- Contrôle par les classes d’envoi de phpBB : PNG, JPEG, GIF ou WebP, 2 Mio et 4000 pixels par côté au plus, contenu conforme à l’extension, nom aléatoire.
- L’adresse déjà enregistrée reste utilisée jusqu’à son remplacement. Correction : le signe `&` d’une telle adresse était échappé deux fois dans `og:image`.
- Route `/seometa/image/{fichier}`, dossier `files/bryxfr_seometa/`, migration `v102`.

## 1.0.1

- Pages minces (catégorie, lien, forum sans sujet visible) : `noindex, follow` et pas d’adresse canonique.
- Image de partage d’un sujet : première image `[img]` des messages de la page, sinon l’image réglée ; reprise dans les données structurées.
- `DiscussionForumPosting` : `mainEntityOfPage`, nombre de vues (`ViewAction`) en plus des réponses, et réponses de la page en `Comment` (300 caractères) ; l’auteur n’est plus donné que par son nom (sans lien vers son profil).
- Les adresses des images `[img]` ne vont plus dans les descriptions.
- `og:url` et les données structurées ne sont donnés qu’avec une adresse canonique absolue.

## 1.0.0

- Balise `description` sur l’index, les forums et les sujets (extrait du premier message nettoyé, censuré, coupé sur un mot à 160 caractères).
- Aperçus de partage Open Graph et carte Twitter, avec une image de partage facultative.
- Données structurées schema.org : `WebSite` sur l’index, `DiscussionForumPosting` sur la première page d’un sujet.
- Réglages dans ACP › Paramètres du forum ; événement `bryxfr.seometa.removed_bbcodes` ; aucune requête SQL ajoutée.
