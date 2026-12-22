# BBCode Box (bryxfr/bbcodebox)

Tout ce qui sert à rédiger un message, dans une seule extension :

- **BBCodes** : 29 BBCodes de plus que phpBB, un éditeur visuel et un aperçu en direct. Aucun attribut libre : les valeurs viennent de listes fixes, de couleurs ou de texte simple, jamais de style, d’adresse ni de script.
- **Images hébergées** : les membres envoient des images depuis l’éditeur, vérifiées, nettoyées de leurs métadonnées et gardées sur le forum.
- **Mentions** : `@pseudo` propose les membres, fait un lien vers leur profil et les avertit.
- **Modèles de messages** : des textes prêts à l’emploi, avec variables et champs à remplir.

Depuis la version 1.1.7, elle remplace les extensions `bryxfr/imagehost`, `bryxfr/mentions` et `bryxfr/postmodels`.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur.
- Pour envoyer des images : l’extension GD de PHP (JPEG, PNG, GIF ; WebP si GD le prend en charge) et le dossier `files/` du forum accessible en écriture. Sans GD, le reste de l’extension fonctionne.

## Installation

1. Copier l’extension dans `ext/bryxfr/bbcodebox/`.
2. ACP › Personnaliser › Gestion des extensions : activer **BBCode Box**.
3. ACP › Extensions › Bryxfr › BBCode Box : choisir les BBCodes proposés, les groupes qui y ont droit et l’aperçu en direct. Les pages **Hébergement d’images** et **Modèles de messages** sont dans le même menu, et les réglages des mentions dans ACP › Général › Messages › Paramètres des messages.

Le dossier `files/bryxfr_imagehost/` et deux modèles d’exemple, dans la langue par défaut du forum, sont créés à l’activation.

## Passage depuis Image Hosting, Mentions et Post Templates

1. Sauvegarder la base de données et le dossier `files/` du forum.
2. Copier la version 1.1.7 ou plus récente, en laissant les trois anciennes extensions en place et activées. **Ne pas supprimer leurs données** : ce sont celles que BBCode Box reprend.
3. ACP › Personnaliser › Gestion des extensions : **désactiver** puis **activer** BBCode Box.
4. Les trois anciennes extensions ne sont alors plus installées et ne peuvent plus être activées ; leurs dossiers peuvent être supprimés.

Images et leurs adresses, modèles, réglages, permissions, notifications et préférences de notification sont conservés. Seules les anciennes extensions installées sont reprises ; pour les autres, la fonction est installée avec ses réglages par défaut. Une ancienne extension désactivée est reprise elle aussi : sa fonction se coupe dans ses réglages. Tant que l’étape 3 n’est pas faite, les anciennes extensions continuent de fonctionner et BBCode Box ne montre pas ses fonctions reprises. Ce passage n’a pas de retour arrière autre que la sauvegarde.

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

## Réglages des BBCodes (ACP)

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

- Les blocs (`[box]`, `[hidden]`, `[offtopic]`, `[mod]`, `[spoiler]`, `[table]`) suivent les styles clairs et sombres : fonds translucides et couleurs d’accent qui changent avec `light-dark()` dès que le style déclare `color-scheme: dark`. Les anciens navigateurs gardent les couleurs claires.
- Icônes Font Awesome 4.7 de prosilver ; un style qui ne charge pas Font Awesome affiche les blocs sans icône.
- Sur petit écran (700 pixels ou moins), `[float]` prend toute la largeur. Les animations sont coupées si l’appareil demande moins de mouvements.

## Images hébergées

- Sous les boutons de l’éditeur des messages et des messages privés : **Envoyer une image** (plusieurs fichiers possibles). Les images peuvent aussi être collées ou glissées dans le message. Le BBCode `[img]…[/img]` de chaque image est inséré à l’endroit du curseur.
- **Mes images**, à côté du bouton d’envoi : un panneau qui montre l’espace utilisé, les envois des dernières 24 heures et les vignettes des images du membre (12 à la fois, bouton « Plus d’images »). Chaque vignette s’insère dans le message en un clic et se supprime en deux clics, sans quitter l’éditeur. Le panneau se met à jour après chaque envoi.
- **Gérer toutes mes images** (`/imagehost/mine`) : les images du membre, avec leur BBCode, leurs dimensions, leur poids et un bouton de suppression (avec confirmation). Une image supprimée disparaît des messages qui l’affichent.
- Les images sont publiques pour toute personne qui connaît leur adresse, comme une image dans un message.

### Traitement des images

- Formats acceptés : JPEG, PNG, GIF et WebP, reconnus par leur contenu et non par leur nom. Tout autre fichier est refusé.
- 8000 pixels par côté et 16 mégapixels au plus à la lecture, pour garder la mémoire utilisée sous contrôle.
- Chaque image fixe est redessinée par GD : les métadonnées (EXIF, lieu, appareil, commentaires) et tout contenu caché du fichier d’origine disparaissent. Les photos sont d’abord remises à l’endroit d’après leur orientation EXIF. La transparence des PNG, WebP et GIF est gardée.
- Le profil de couleurs ICC (RVB, 64 Kio au plus) des JPEG, PNG et WebP est relu puis remis dans l’image enregistrée, pour que les couleurs ne changent pas.
- Avec le réglage « Convertir en WebP » (activé par défaut), les images fixes sont enregistrées en WebP (qualité 82), plus léger. Si GD ne sait pas écrire le WebP, les images gardent leur format et l’ACP le signale.
- Les images plus grandes que le réglage « Plus grand côté conservé » (2048 pixels par défaut) sont réduites.
- Les GIF et WebP animés gardent toutes leurs images et leur boucle : ils ne sont ni redessinés ni convertis, seulement nettoyés de leurs commentaires et métadonnées. Leur taille doit déjà respecter les limites.

### Limites d’envoi

- 100 images par membre sur 24 heures glissantes par défaut (réglable, 0 pour aucune limite).
- 20 essais au plus en 10 minutes, refusés compris, contre les envois en rafale (fixe).
- Espace par membre et pour le forum, voir les réglages.

### Stockage et adresses

- Fichiers dans `files/bryxfr_imagehost/xx/clé.ext` (clé aléatoire de 32 caractères), fermés à l’accès direct comme le reste de `files/`.
- Adresse publique `…/app.php/imagehost/clé.ext`, servie avec le bon type, `X-Content-Type-Options: nosniff`, une politique de sécurité stricte et un cache d’un an. L’adresse passe toujours par `app.php`, quel que soit le réglage de réécriture des adresses.

### Réglages (ACP)

| Réglage | Défaut | Limites |
|---|---|---|
| Autoriser l’envoi d’images | Oui | désactivé, les images déjà envoyées restent visibles |
| Taille maximale d’un fichier envoyé | 2 Mio | 1 à 100 Mio, avertissement si PHP accepte moins |
| Espace par membre | 50 Mio | 1 à 100 000 Mio |
| Espace pour le forum | 1024 Mio | 1 à 1 000 000 Mio |
| Plus grand côté conservé | 2048 px | 0 (taille gardée) ou 320 à 8000 |
| Convertir en WebP | Oui | images fixes seulement |
| Images par membre en 24 heures | 100 | 0 (sans limite) à 10 000 |

Taille par fichier ≤ espace par membre ≤ espace du forum. La même page montre l’espace utilisé et les dernières images, avec leur auteur, pour supprimer celles qui posent problème. La liste peut se limiter aux images d’un membre, et une image peut être supprimée en collant son adresse vue dans un message. Les réglages et les suppressions sont inscrits dans le journal d’administration.

### Membres supprimés

- Suppression avec les messages : les images du membre sont supprimées.
- Suppression en gardant les messages : les images restent, attribuées à l’invité.

## Mentions

- Écrire `@pseudo`, ou `@"pseudo avec espaces"` pour un pseudo qui contient des espaces ou finit par une ponctuation. Dans l’éditeur des messages, des messages privés et de la réponse rapide (et dans le mode BBCode d’un éditeur visuel SCEditor), les membres dont le pseudo commence par le texte tapé sont proposés avec leur avatar et la couleur de leur groupe : flèches, Entrée ou Tab pour choisir, Échap pour fermer.
- À l’envoi, chaque `@pseudo` d’un membre existant (actif ou fondateur, sans tenir compte des majuscules) devient un lien vers son profil. Les guillemets ne s’affichent pas et reviennent à la modification du message.
- À l’affichage, la mention montre le pseudo actuel du membre dans la couleur de son groupe, même s’il a changé de pseudo depuis.
- Jamais de mention dans les citations, le code, les liens, les adresses e-mail ni les images.
- La ponctuation qui suit un pseudo (`@admin,`) n’en fait pas partie.

### Notifications

- Le membre mentionné reçoit la notification « Mentionné par … » (sur le forum, et par e-mail s’il le choisit dans ses préférences), s’il peut lire le forum. L’auteur ne se notifie jamais lui-même ; un membre qui a l’auteur dans ses ennemis n’est jamais averti ; un membre mentionné plusieurs fois dans un message n’est averti qu’une fois.
- La notification passe en lue quand le membre lit le sujet, ou marque le forum ou tout le forum comme lu.
- Message modifié : seuls les membres nouvellement mentionnés sont avertis ; la notification de ceux qui ne sont plus mentionnés est retirée.
- Message en attente de validation : les membres sont avertis quand un modérateur l’approuve.
- Message supprimé : ses notifications sont retirées.
- Les mentions des messages privés font des liens mais n’envoient pas de notification (le destinataire reçoit déjà le message).

### Réglages (ACP)

| Réglage | Défaut | Limites |
|---|---|---|
| Activer les mentions | Oui | désactivées, plus de nouveaux liens ni de notifications ; les liens existants restent |
| Caractères avant les suggestions | 2 | 1 à 10 |
| Suggestions affichées | 8 | 1 à 50 |
| Membres mentionnés par message | 10 | 1 à 50 ; au-delà, les `@pseudo` suivants restent du texte |
| Membres avertis par heure | 50 | 1 à 1000, par auteur ; au-delà, les mentions restent des liens sans notification |

La recherche de membres est limitée à 60 requêtes par minute et par membre.

## Modèles de messages

Au-dessus du message, dans l’éditeur complet, la réponse rapide et les messages privés, la liste **Modèles de messages** donne les modèles proposés à ce membre dans ce forum (ou dans les messages privés). **Insérer** charge le texte du modèle et l’ajoute à l’endroit du curseur. Quand le modèle a des champs à remplir, un petit formulaire les demande d’abord. Le membre peut ensuite modifier le message avant de l’envoyer.

Le texte d’un modèle n’est envoyé qu’à l’insertion, après une nouvelle vérification des droits : la page ne contient que les titres. Il est demandé dès que le modèle est choisi dans la liste, puis gardé pour le reste de la page.

### Rédiger un modèle

- Texte libre avec BBCodes et émoticônes, comme dans l’éditeur.
- **Variables**, remplacées à l’insertion ou laissées vides quand elles ne s’appliquent pas ou que le membre ne peut pas les lire :

| Variable | Valeur |
|---|---|
| `{RECIPIENT_USERNAME}` | membre à qui l’on répond : auteur du message cité, du dernier message du sujet (réponse et réponse rapide) ou destinataire du message privé (choisi, ou auteur du message privé auquel on répond) |
| `{POSTER_USERNAME}` ou `{USERNAME}` | membre qui rédige |
| `{BOARD_NAME}` ou `{SITE_NAME}`, `{BOARD_URL}` | nom et adresse du forum |
| `{FORUM_NAME}`, `{TOPIC_TITLE}` | forum et sujet |
| `{FORUM_URL}`, `{TOPIC_URL}`, `{POST_URL}` | adresses du forum, du sujet et du message auquel on répond (réécrites par les extensions d’adresses lisibles) |
| `{FORUM_LINK}`, `{TOPIC_LINK}`, `{POST_LINK}` | les mêmes en liens BBCode `[url=…]…[/url]` |
| `{CURRENT_DATE}` ou `{DATE}`, `{CURRENT_TIME}` ou `{TIME}` | date et heure selon le fuseau du membre |

- **Champs à remplir** : `{{Nom}}`. Jusqu’à 20 noms de 60 caractères au plus ; un nom répété reçoit la même valeur. Les valeurs saisies sont insérées comme du texte : elles ne peuvent ni ouvrir ni fermer un BBCode. Dans un attribut, comme `[url={{Adresse}}]{{Titre}}[/url]`, la valeur est mise entre guillemets si besoin et ne peut pas sortir de l’attribut.
- **Réservé aux** : membres, modérateurs (dans les forums qu’ils modèrent), administrateurs ou fondateurs. Seul un fondateur peut créer, modifier ou supprimer un modèle réservé aux fondateurs.
- **Forums** : chaque modèle est proposé dans tous les forums où le membre a la permission `f_bryxfr_postmodels`.
- **Messages privés** : oui ou non.

La liste se range avec les flèches ; c’est l’ordre de la liste dans l’éditeur. **Aperçu** montre le texte comme dans un message, avec des valeurs d’exemple pour les variables et les champs. **Dupliquer** ouvre un nouveau modèle prérempli, intitulé « Copie de … ». Les ajouts, modifications, suppressions et réglages sont inscrits dans le journal d’administration.

## Permissions

| Permission | Type | Attribuée à l’installation |
|---|---|---|
| `u_bryxfr_imagehost` : peut envoyer des images depuis l’éditeur | utilisateur (Messages) | groupe Utilisateurs inscrits, rôles Fonctionnalités standards et Toutes les fonctionnalités |
| `u_bryxfr_mentions` : peut mentionner des membres | utilisateur (Divers) | groupe Utilisateurs inscrits, rôles Fonctionnalités standards et Toutes les fonctionnalités |
| `f_bryxfr_postmodels` : peut insérer des modèles de messages | forum (Messages) | rôles Accès standard, Accès standard + sondages, Accès complet |
| `u_bryxfr_postmodels_pm` : peut insérer des modèles dans les messages privés | utilisateur (Messages privés) | groupe Utilisateurs inscrits, rôles Fonctionnalités standards et Toutes les fonctionnalités |
| `a_bryxfr_postmodels` : peut gérer les modèles de messages | administrateur (Messages) | rôles Administrateur standard et complet |

Un membre peut toujours voir et supprimer ses propres images.

## Noms

Les noms venus des anciennes extensions sont gardés, pour ne rien perdre des données ni des adresses.

- BBCodes : réglages `bryxfr_bbcodebox_editor`, `bryxfr_bbcodebox_preview` et `bryxfr_bbcodebox_settings` (texte de configuration), route `/bbcodebox/preview`, classes CSS `bbcb-*`.
- Images : table `phpbb_bryxfr_imagehost`, dossier `files/bryxfr_imagehost/`, réglages `bryxfr_imagehost_*`, routes `/imagehost/upload`, `/imagehost/mine`, `/imagehost/panel`, `/imagehost/delete/{id}` et `/imagehost/{clé}.{ext}`.
- Mentions : réglages `bryxfr_mentions_*`, type de notification `bryxfr.bbcodebox.notification.type.mention`, route `/mentions/search`, balise `MENTION` du formateur de texte (jamais saisie comme BBCode).
- Modèles : table `phpbb_bryxfr_postmodels`, réglage `bryxfr_postmodels_enabled`, cache `_bryxfr_postmodels_catalog`, route `/postmodels/{model_id}`.
- `bryxfr_bbcodebox_merged` : les fonctions reprises sont actives.
- Pages ACP dans la catégorie `ACP_CAT_BRYXFR`, commune aux extensions bryxfr.

## Désactivation et suppression des données

- La désactivation retire les BBCodes, la barre d’outils, l’aperçu, l’envoi d’images, les mentions, les modèles et les pages de l’ACP. Les messages gardent leur texte : les BBCodes y apparaissent en texte brut et les mentions en simple `@pseudo`. **Les images hébergées ne s’affichent plus dans les messages**, mais restent sur le disque.
- La suppression des données retire les réglages, les permissions, les modèles, les notifications de mention et les préférences des membres, et **toutes les images** du dossier `files/bryxfr_imagehost/`.

## Limites

- Une fois l’extension désactivée, le contenu de `[hidden]` est visible par tous dans les messages existants.
- L’index de recherche natif exclut le contenu caché ; les index plein texte MySQL et PostgreSQL l’indexent toujours.
- L’éditeur visuel ne connaît pas les BBCodes personnalisés du forum : ils restent en texte dans l’éditeur et sont rendus normalement dans le message. `[flash]` ne s’écrit qu’en mode BBCode.
- La barre d’outils est placée par l’événement `posting_editor_buttons_custom_tags_before` et l’aperçu par `posting_editor_message_after` (prosilver et styles qui en héritent) ; ils n’apparaissent pas dans la réponse rapide.
- La liste des suggestions s’ouvre sous la zone de texte, pas à côté du curseur.
- La liste des modèles est placée par les événements `posting_editor_message_before` et `quickreply_editor_message_before` (prosilver et styles qui en héritent).
- Avec un éditeur visuel (WYSIWYG), c’est lui qui relit le texte inséré : le BBCode tapé dans un champ peut alors redevenir actif, comme s’il avait été tapé dans l’éditeur.
- L’insertion d’un modèle utilise l’éditeur de phpBB et JavaScript.
