# Journal des modifications

## 1.1.20

Corrections (issue #99).

- **Contenu masqué** : la protection de `[hidden]` et de ses pièces jointes est renforcée. Videz le cache dès la mise à jour.
- **Textes relus par phpBB** (`reparser:reparse` ou tâche planifiée) : le contenu masqué, les BBCodes réservés et les mentions y restent. Ne lancez pas cette commande avec une version précédente.
- **BBCodes réservés** : l’auteur d’un message annoté avec `[mod]` peut de nouveau le modifier, et les autres membres le citer. Un BBCode réservé au seul groupe qui vient d’être supprimé n’est plus proposé à personne, au lieu d’être refusé à tous sans que l’administration le montre.
- **Historique** : restaurer une version garde le sondage du sujet, et ne finit plus en erreur SQL sur une annonce ou un post-it qui a une durée. L’historique dit qui a écrit chaque version, et quand. Les versions d’un forum supprimé sont effacées avec lui.
- **Éditeur visuel, saisie** : ce qui est tapé après une pièce jointe insérée ou une citation ne va plus à l’intérieur. Un texte collé perd la couleur noire de son origine et les polices que le forum ne propose pas, et n’est plus tout en gras depuis Google Docs. Une image collée avec ses données est hébergée au lieu d’écrire des milliers de caractères. Les fichiers déposés sur le message sont de nouveau joints. Ctrl+Entrée envoie le message.
- **Éditeur visuel, BBCodes** : le code garde des espaces ordinaires, les listes à puces leur style, les tableaux leurs lignes sans espace ajouté, les liens `steam://` leur adresse. Le bouton Abréviation et la taille d’une image donnent un BBCode reconnu. Les fenêtres tiennent dans l’écran d’un téléphone.
- **Aperçu en direct** : il suit les cases qui désactivent le BBCode, les smileys ou les liens, et n’est plus proposé aux invités.
- **Mentions** : un membre déjà averti ne l’est pas une seconde fois après une correction du message. Une mention suit le membre qui change de nom. Plus de mention dans `[icode]`, `[kbd]` et `[noparse]`. Un BBCode du forum nommé `[mention]` garde son affichage. Les noms proposés demandent le droit de voir la liste des membres.
- **Modèles** : les émojis sont acceptés au lieu d’une erreur SQL. Les variables ne donnent que ce que le membre peut lire, insérées comme du texte, et `{RECIPIENT_USERNAME}` est remplie quand le destinataire est ajouté avec le formulaire.
- **Images** : la couleur transparente d’un PNG est gardée. Une image animée plus grande que la limite est refusée avec un message. Les boutons n’apparaissent plus dans un message privé sans BBCode. La deuxième page des images d’un membre s’ouvre, même si son nom contient un `&`.
- Les limites par heure (images, aperçus, mentions) tiennent aussi quand plusieurs demandes arrivent au même moment.
- Un message restauré n’entre plus dans l’index de recherche d’un forum qui en est exclu, et un message avec un très long contenu masqué y entre de nouveau.
- Une page de sujet demande une requête de moins par message qui mentionne un membre.
- Pas de migration. À faire après la mise à jour : vider le cache de phpBB. Un sondage déjà effacé par une restauration et un BBCode réservé à un groupe déjà supprimé ne reviennent pas seuls : créez de nouveau le sondage, et enregistrez de nouveau le BBCode dans l’administration.

## 1.1.19

- Menu « Bryxfr » de l’administration : Mode nuit (Night Mode) passe avant Publicités (Advertisements), au lieu d’être en dernier (issue #89).
- Migration `v1119_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range tout le menu.

## 1.1.18

- L’éditeur de messages prend les couleurs de la page quand elles changent pendant la rédaction, par exemple avec le bouton de Night Mode (issue #87).
- Correction : le texte de `[fx=outline]` était invisible, son contour étant transparent comme lui.

## 1.1.17

- Le menu et la page d’administration s’appellent « Outils des posts » en français, au lieu de « Post Toolkit », comme dans le journal d’administration. Rien ne change en anglais (issue #88).
- Menu « Bryxfr » de l’administration : Outils des membres (Member Toolkit) passe avant Outils des posts (Post Toolkit), et Whois reste à la fin (issue #88).
- Migration `v1117_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range tout le menu.

## 1.1.16

- Catégorie « Bryxfr » de l’administration rangée dans l’ordre choisi par Bryx, au lieu de l’ordre alphabétique (issue #86) : SEO Suite, Menu du site, Panneau d’accueil, Sondages automatiques, Éditeur de thèmes, Remise à zéro du forum, Post Toolkit, Publicités, Corbeille, puis Member Toolkit et Whois. L’ordre ne dépend ni de la langue, ni de l’ordre d’activation.
- Migration `v1116_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range toute la catégorie.

## 1.1.15

- Couleurs plus lisibles dans les messages (issue #85) : les liens des blocs (encadrés, masqué, hors sujet, modération) prennent la couleur des liens du forum, les titres « Hors sujet » et « Contenu masqué » sont plus foncés, et le bloc hors sujet n’est plus atténué.
- L’aide du panneau « Mes images » n’est plus atténuée.

## 1.1.14

- **Modèles de messages**, **Importer une image** et **Mes images** sont des boutons de la barre d’outils de l’éditeur, avec le même aspect que les autres (issue #82) : dans l’éditeur visuel, en mode visuel comme en BBCode, et dans la barre de phpBB quand l’éditeur visuel est désactivé. Les lignes de boutons et d’explications au-dessus de l’éditeur disparaissent.
- Les modèles et les images s’ouvrent dans un panneau sous leur bouton, qui se ferme après l’insertion. Sur téléphone, il prend la largeur de l’éditeur. Au clavier : Échap pour fermer, flèches pour se déplacer.
- Réponse rapide : un bouton « Modèles de messages » ouvre le même panneau, à la place de la liste.
- Une image collée ou glissée dans l’éditeur visuel est importée. Avant, elle était collée dans le message sous une forme que phpBB refuse, ou ignorée.
- Un refus s’affiche sous la barre d’outils avec le nom du fichier et reste jusqu’à sa fermeture. Quand plusieurs images sont importées, le message de l’une n’efface plus celui d’une autre. Un fichier qui n’est pas une image est signalé au lieu d’être ignoré.
- La barre d’outils de l’éditeur visuel s’utilise au clavier : Tab, flèches, Entrée.
- Les boutons d’image ne sont pas proposés là où la balise `[img]` est interdite, ni affichés sans JavaScript.
- Après la mise à jour : vider le cache de phpBB. D’ici là, l’ancienne présentation reste affichée et fonctionne ; `images.js`, `models.js` et `models.css` ne sont gardés que pour elle.

## 1.1.13

- Textes français et anglais revus : un seul vocabulaire dans toutes les extensions, celui du pack français de phpBB, et des explications plus claires (issue #81).
- Typographie française : espaces insécables devant les signes doubles et à l’intérieur des guillemets.
- Les images sont « importées », comme les avatars de phpBB, et non plus « envoyées ». Un membre mentionné reçoit une « notification » : un « avertissement » est une sanction dans phpBB.
- Les modèles déjà enregistrés ne changent pas.

## 1.1.12

- Onglets de la page d’administration redessinés : barre de boutons, onglet ouvert bien visible, survol, contour au clavier et icônes ; sur téléphone, l’icône passe au-dessus du nom et tous les onglets restent visibles (issue #79).

## 1.1.11

- Une seule page pour l’extension : ACP › Extensions › Bryxfr › **Post Toolkit**, avec les onglets BBCodes, Images, Mentions, Modèles et Historique des modifications (issue #78). Elle remplace les trois entrées du menu, et les réglages des mentions et de l’historique quittent les Paramètres des messages. Les valeurs et les permissions ne changent pas : chaque onglet garde la sienne.
- Pages « Mes images » et « Historique des modifications » : cartes et boutons du style, version actuelle mise en évidence. Les couleurs suivent le style du forum et Theme Editor.
- Migration `v1111_page`. À faire après la mise à jour : désactiver puis activer Post Toolkit dans l’ACP.

## 1.1.10

- Les images hébergées ne sont plus gardées que par les navigateurs (`Cache-Control: private`) : phpBB peut joindre des cookies de session à la réponse, qu’un cache partagé (CDN, proxy) ne doit pas redonner à d’autres visiteurs (issue #77). La durée ne change pas.

## 1.1.9

- Post Toolkit reprend l’extension Edit History 1.0.1 : versions précédentes des messages modifiés, différences mot à mot, restauration par les modérateurs (issue #74).
- Nouveau réglage **Garder l’historique des modifications** (oui par défaut), avec les réglages d’Edit History, dans les paramètres des messages.
- La page de l’historique passe à `/posttoolkit/history/{post_id}`. Elle demande le mot de passe d’un forum protégé au lieu de refuser l’accès, et n’est plus lisible par l’auteur quand le sujet du message lui est caché.
- Les versions d’un message supprimé sont effacées même quand l’historique est désactivé.
- Installation neuve de l’historique : les données d’Edit History ne sont pas reprises, et ce qu’elle a laissé sur le forum n’est pas touché.
- Code commun regroupé : reconnaissance des membres (ni invités, ni robots) et ajout de réglages aux paramètres des messages.
- Après une mise à jour depuis la 1.1.8 : désactiver puis activer Post Toolkit dans l’ACP. D’ici là, l’historique reste coupé et le reste fonctionne.
- Migration `v119_history`.

## 1.1.8

- BBCode Box devient Post Toolkit (`bryxfr/posttoolkit`) : dossier, services, routes, tables, réglages, permissions, clés de langue, classes CSS et type de notification prennent le nouveau nom (issue #72). Les fonctions ne changent pas.
- Installation neuve : les données de BBCode Box, Image Hosting, Mentions et Post Templates ne sont pas reprises, et ce qu’elles ont laissé sur le forum n’est pas touché.
- Les adresses des images hébergées (`/imagehost/…`) ne changent pas. Leur dossier devient `files/bryxfr_posttoolkit/`.
- Migrations `v118_settings`, `v118_images`, `v118_models`, `v118_mentions` et `v118_pages`, à la place des précédentes.

## 1.1.7

- BBCode Box reprend les extensions Image Hosting 1.0.6 (images hébergées), Mentions 1.0.4 et Post Templates 1.0.7 (modèles de messages), avec toutes leurs fonctions (issue #68).
- Données conservées : images et leurs adresses, modèles, réglages, permissions, notifications et préférences des membres. Les anciennes extensions sont retirées de la liste des extensions installées et ne peuvent plus être activées.
- À faire après la mise à jour : désactiver puis activer BBCode Box dans l’ACP. D’ici là, les anciennes extensions continuent de fonctionner.
- Pages « Hébergement d’images » et « Modèles de messages » sous « BBCode Box » dans l’ACP.
- Sans l’extension GD de PHP, l’envoi d’images est coupé et l’ACP le signale ; le reste fonctionne.
- Code commun aux contrôleurs regroupé : réponses d’erreur et limite de demandes rapprochées.
- Suppression des données étendue aux données reprises, images comprises.
- Migrations `v117_images`, `v117_models`, `v117_models_forums`, `v117_mentions` et `v117_merge`.

## 1.1.6

- Le journal d’administration inscrit le nom des pages de l’extension à l’activation et à la suppression des données, au lieu de leur clé de langue (`ACP_BRYXFR_…`). Les entrées déjà écrites ne changent pas (issue #62).

## 1.1.5

- Catégorie « Bryxfr » de l’ACP rangée par ordre alphabétique des noms affichés, dans la langue par défaut du forum (sans tenir compte des majuscules ni des accents). Les pages d’une même extension restent ensemble. Toute la catégorie est triée à chaque installation d’une extension bryxfr : l’ordre ne dépend plus de l’ordre d’installation.
- Migration `v115`.

## 1.1.4

- Page de l’ACP rangée dans la catégorie « Bryxfr » de l’onglet Extensions, commune aux extensions bryxfr : la première extension installée la crée, la dernière désinstallée la retire. Lien du menu « BBCode Box ».
- Retour arrière : la catégorie propre à l’extension est rétablie.
- Migration `v114`.

## 1.1.3

- Nouveaux effets `[fx=fade]` (fondu), `[fx=fliph]` (miroir) et `[fx=flipv]` (à l’envers) ; nouveau BBCode `[scroll=left|up]` (texte défilant), arrêtés au survol et immobiles quand l’appareil demande moins d’animations (issue #42).
- `[strike]` reconnu comme `[s]`, avec les mêmes réglages.
- Polices Arial Black, Comic Sans MS et Impact ajoutées à `[font]` et à l’éditeur visuel.

## 1.1.2

- Éditeur visuel : chaque BBCode a son propre bouton dans la barre d’outils, à la place des listes **Texte**, **Mise en page** et **Blocs** :
  - un bouton à icône par BBCode de la box proposé au membre (titres `H1`, `H2`, `H3` en texte) ;
  - `[box]`, `[fx]`, `[float]` et `[dir]` ouvrent la liste de leurs valeurs, `[bgcolor]` la palette de couleurs ;
  - les BBCodes personnalisés du forum ont aussi leur bouton (icône d’étiquette et nom), et les boutons de phpBB au-dessus de l’éditeur sont masqués.

## 1.1.1

- Éditeur visuel : icônes Font Awesome de prosilver sur tous les boutons de la barre d’outils, comme les boutons de phpBB, et sur chaque BBCode des listes **Texte**, **Mise en page** et **Blocs**. Les icônes SVG de SCEditor (`monocons`) sont retirées.

## 1.1.0

- Éditeur visuel (WYSIWYG) SCEditor 3.2.3 à la place de la zone de texte de phpBB, sur la rédaction des messages et des messages privés (issue #35) :
  - les messages restent du BBCode phpBB ; bouton pour passer au BBCode brut, choix gardé par le navigateur ;
  - barre d’outils selon les droits du membre (images, liens, citations, BBCodes de la box proposés ou réservés), listes **Texte**, **Mise en page** et **Blocs** de la box ;
  - BBCodes de phpBB (`[quote]` avec ses attributs, `[code=…]`, `[list]`, `[size]` en pourcentage, `[attachment]`…) et de la box affichés mis en forme ;
  - émoticônes, pièces jointes (insertion et renumérotation), citations de la revue du sujet, aperçu de phpBB et aperçu en direct branchés sur l’éditeur ; les boutons des BBCodes personnalisés du forum restent ;
  - couleurs de la zone de texte du style, en clair comme en sombre (Night Mode).
- ACP : réglage **Éditeur visuel** (oui par défaut). Sans JavaScript, la zone de texte de phpBB reste.
- Migration `v110` : réglage `bryxfr_bbcodebox_editor`.

## 1.0.2

- Revue du design (issue #31) :
  - Couleurs des blocs adaptées aux styles clairs et sombres (Night Mode compris) avec `light-dark()`, et repli clair pour les anciens navigateurs.
  - Icônes Font Awesome de prosilver pour `[box]`, `[hidden]`, `[offtopic]` et `[mod]`, titres colorés.
  - `[spoiler]` avec chevron ouvert / fermé, survol et focus clavier visibles.
  - `[h1]`, `[h2]` et `[h3]` ne flottent plus et ne gardent plus la marge droite du titre de prosilver dans les messages.
  - `[table]` à lignes alternées, `[float]` et `[indent]` adaptés aux petits écrans, animations coupées si l’appareil le demande, impression sans fonds.
  - Éditeur : listes alignées sur les boutons de phpBB, bouton d’aperçu avec icône et indicateur de chargement, aperçu à la taille des messages et limité en hauteur.
  - ACP : BBCodes rangés par groupe, colonnes à largeur fixe, case « Proposé » liée à son BBCode.

## 1.0.1

- La suppression des données vide aussi le cache du forum, où l’extension gardait des données (issue #22).

## 1.0.0

- 28 BBCodes en trois groupes (texte, mise en page, blocs), aux attributs limités à des listes fixes, des couleurs ou du texte simple.
- `[hidden]` réservé aux membres inscrits : retiré pour les invités et les robots de l’affichage, des citations et textes à modifier, de l’index de recherche natif et des pièces jointes concernées.
- `[mod]` réservé aux administrateurs et modérateurs globaux à l’installation.
- Barre d’outils de trois listes dans l’éditeur et aperçu en direct rendu par phpBB (jeton, 60 aperçus par minute).
- ACP : BBCodes proposés, groupes autorisés par BBCode, aperçu en direct, journal d’administration ; un BBCode du forum du même nom passe avant.
