# BBCode Box (bryxfr/bbcodebox)

Ajoute 29 BBCodes à ceux de phpBB, une barre d’outils pour les insérer et un aperçu en direct du message. Aucun attribut libre : les valeurs viennent de listes fixes, de couleurs ou de texte simple, jamais de style, d’adresse ni de script.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur.

## Installation

1. Copier l’extension dans `ext/bryxfr/bbcodebox/`.
2. ACP › Personnaliser › Gestion des extensions : activer **BBCode Box**.
3. ACP › Extensions › Bryxfr › BBCode Box : choisir les BBCodes proposés, les groupes qui y ont droit et l’aperçu en direct.

## BBCodes

| Groupe | BBCodes |
|---|---|
| Texte | `[s]` (ou `[strike]`), `[sub]`, `[sup]`, `[highlight]`, `[bgcolor=couleur]`, `[font=police]` (Arial, Arial Black, Comic Sans MS, Courier New, Georgia, Impact, Tahoma, Times New Roman, Trebuchet MS, Verdana), `[fx=glow\|shadow\|outline\|blur\|fade\|fliph\|flipv]`, `[icode]`, `[kbd]`, `[abbr=sens]` |
| Mise en page | `[h1]`, `[h2]`, `[h3]` (rendus en `h3` à `h5` pour rester sous le titre du sujet), `[align=left\|center\|right\|justify]`, `[float=left\|right]`, `[indent]`, `[dir=ltr\|rtl]`, `[scroll=left\|up]`, `[hr]` (sans balise de fin) |
| Blocs | `[box=info\|success\|warning\|error]`, `[spoiler]` ou `[spoiler=titre]`, `[hidden]`, `[offtopic]`, `[mod]` ou `[mod=nom]`, `[table]` avec `[tr]`, `[th]` et `[td]`, `[noparse]` |

- Une valeur hors liste laisse le BBCode en texte brut.
- `[icode]`, `[kbd]` et `[noparse]` affichent leur contenu tel qu’il est écrit, BBCodes, émoticônes et liens compris.
- `[tr]` n’est reconnu que dans `[table]`, `[th]` et `[td]` que dans `[tr]`.
- `[spoiler]` utilise `<details>` : il s’ouvre sans JavaScript.
- `[fx=fade]` (fondu) et `[scroll]` (texte défilant de droite à gauche ou vers le haut) sont animés en CSS seul, arrêtés au survol et immobiles quand l’appareil demande moins d’animations ; `[fx=fliph]` et `[fx=flipv]` retournent le texte en miroir ou à l’envers.
- `[hidden]` n’est montré qu’aux membres inscrits ; les invités et les robots voient un message à la place. Pour eux, le contenu caché est aussi retiré des textes de citation et de modification, de l’index de recherche natif, et les pièces jointes d’un message dont le contenu caché contient une pièce jointe ne sont pas listées.
- `[mod]` est réservé, à l’installation, aux groupes Administrateurs et Modérateurs globaux.

## Réglages (ACP)

- **Éditeur visuel** : oui (défaut) ou non.
- **Aperçu en direct** : oui ou non.
- Pour chaque BBCode : **Proposé** (un BBCode retiré n’est plus reconnu dans les nouveaux messages mais reste affiché dans les anciens) et **Réservé aux groupes** (aucun groupe : tout le monde).
- Un BBCode personnalisé du forum qui porte le même nom passe avant celui de l’extension ; l’ACP le signale.
- Chaque enregistrement est inscrit dans le journal d’administration. Le module demande la permission `a_bbcode`.

## Éditeur

- **Éditeur visuel** (SCEditor 3.2.3, licence MIT, fourni dans `styles/all/template/sceditor/` et `styles/all/theme/sceditor/`) à la place de la zone de texte, pour les messages et les messages privés. Le message reste du BBCode phpBB ; le bouton `<>` passe au BBCode brut et le navigateur retient ce choix. Sa barre d’outils, aux icônes Font Awesome de prosilver, a un bouton par BBCode : ceux de phpBB, ceux de la box proposés au membre (`[box]`, `[fx]`, `[float]`, `[dir]` et `[scroll]` ouvrent la liste de leurs valeurs, `[bgcolor]` une palette) et les BBCodes personnalisés du forum. Désactivable dans l’ACP ; sans JavaScript, la zone de texte de phpBB reste.
- Sans l’éditeur visuel, trois listes (**Texte**, **Mise en page**, **Blocs**) après les boutons de phpBB insèrent le BBCode autour de la sélection.
- **Aperçu en direct** sous le message : rendu par phpBB, rafraîchi pendant la frappe, membres inscrits seulement, 60 aperçus par minute et 60 000 caractères au plus.

## Apparence

- Les blocs (`[box]`, `[hidden]`, `[offtopic]`, `[mod]`, `[spoiler]`, `[table]`) suivent les styles clairs et sombres : fonds translucides et couleurs d’accent qui changent avec `light-dark()` dès que le style déclare `color-scheme: dark` (Night Mode le fait). Les anciens navigateurs gardent les couleurs claires.
- Icônes Font Awesome 4.7 de prosilver ; un style qui ne charge pas Font Awesome affiche les blocs sans icône.
- Sur petit écran (700 pixels ou moins), `[float]` prend toute la largeur. Les animations sont coupées si l’appareil demande moins de mouvements.

## Noms

- Réglages `bryxfr_bbcodebox_editor`, `bryxfr_bbcodebox_preview` et `bryxfr_bbcodebox_settings` (texte de configuration), route `/bbcodebox/preview`, pages ACP dans la catégorie `ACP_CAT_BRYXFR`, commune aux extensions bryxfr, classes CSS `bbcb-*`.

## Désactivation et suppression des données

- La désactivation retire les BBCodes, la barre d’outils, l’aperçu et le module ACP. Les messages gardent leur texte : les BBCodes y apparaissent en texte brut. La suppression des données retire les réglages.

## Limites

- Une fois l’extension désactivée, le contenu de `[hidden]` est visible par tous dans les messages existants.
- L’index de recherche natif exclut le contenu caché ; les index plein texte MySQL et PostgreSQL l’indexent toujours.
- L’éditeur visuel ne connaît pas les BBCodes personnalisés du forum : ils restent en texte dans l’éditeur et sont rendus normalement dans le message. `[flash]` ne s’écrit qu’en mode BBCode.
- La barre d’outils est placée par l’événement `posting_editor_buttons_custom_tags_before` et l’aperçu par `posting_editor_message_after` (prosilver et styles qui en héritent) ; ils n’apparaissent pas dans la réponse rapide.
