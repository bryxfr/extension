# Post Toolkit (bryxfr/posttoolkit)

Tout ce qui sert à rédiger et à suivre un message, dans une seule extension :

- **BBCodes** : 29 BBCodes de plus que phpBB, un éditeur visuel et un aperçu en direct. Aucun attribut libre : les valeurs viennent de listes fixes, de couleurs ou de texte simple, jamais de style, d’adresse ni de script.
- **Images hébergées** : les membres importent des images depuis l’éditeur, vérifiées, nettoyées de leurs métadonnées et gardées sur le forum.
- **Mentions** : `@nom` propose les membres, fait un lien vers leur profil et leur envoie une notification.
- **Modèles de messages** : des textes prêts à l’emploi, avec variables et champs à remplir.
- **Historique des modifications** : les versions précédentes des messages modifiés, leurs différences et leur restauration par les modérateurs.

Jusqu’à la version 1.1.7, elle s’appelait BBCode Box (`bryxfr/bbcodebox`). L’historique des modifications vient de l’extension Edit History (`bryxfr/edithistory`). Les données de BBCode Box, Image Hosting, Mentions, Post Templates et Edit History ne sont pas reprises, et rien de ce qu’elles ont laissé sur le forum n’est modifié ni supprimé.

## Prérequis

- phpBB 3.3.2 ou supérieur (3.3.x), PHP 7.2 ou supérieur.
- Pour importer des images : l’extension GD de PHP (JPEG, PNG, GIF ; WebP si GD le prend en charge) et le dossier `files/` du forum accessible en écriture. Sans GD, le reste de l’extension fonctionne.

## Installation

1. Copier l’extension dans `ext/bryxfr/posttoolkit/`.
2. Dans le panneau de contrôle d’administration, Personnalisation › Gérer les extensions : activer **Post Toolkit**.
3. Extensions › Bryxfr › **Outils des posts** : une seule page, avec un onglet par fonction. Un onglet dont la fonction est arrêtée porte la mention « Désactivé ».

| Onglet | Contenu | Permission |
|---|---|---|
| BBCodes | éditeur visuel, aperçu en direct, BBCodes proposés et groupes qui y ont droit | `a_bbcode` |
| Images | envoi, limites, espace utilisé, dernières images | `a_board` |
| Mentions | activation, suggestions et limites | `a_board` |
| Modèles | modèles de messages | `a_bryxfr_posttoolkit_models` |
| Historique des modifications | activation, durée et accès des auteurs | `a_board` |

Un administrateur ne voit que les onglets auxquels ses permissions donnent droit.

Le dossier `files/bryxfr_posttoolkit/` et deux modèles d’exemple, dans la langue par défaut du forum, sont créés à l’activation.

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
- `[hidden]` n’est montré qu’aux membres inscrits ; les invités et les robots voient un message à la place. Pour eux, le contenu caché est aussi retiré des textes de citation et de modification, des résultats de la recherche et de l’index de recherche natif. Quand il contient une pièce jointe, les pièces jointes du message ne leur sont ni listées (sujet, revue du sujet sous l’éditeur, flux) ni envoyées, même avec leur adresse.
- Un message dont le `[hidden]` ne s’appliquerait pas est refusé, avec une explication : BBCode désactivé dans le message, balise mal fermée, ou placée là où elle ne peut pas l’être, par exemple entre les lignes d’un tableau. Pour montrer la balise elle-même, la mettre dans `[code]`, `[icode]`, `[kbd]` ou `[noparse]`.
- `[mod]` est réservé, à l’installation, aux groupes Administrateurs et Modérateurs généraux.
- Un message qui contient un BBCode réservé à d’autres, comme la note `[mod]` d’un modérateur, reste modifiable par son auteur : il peut garder, déplacer, recopier ou retirer ce bloc, mais seul un membre qui a droit à ce BBCode peut en changer le texte ou en écrire un nouveau. Dans une citation, le BBCode est retiré et son texte reste, précédé du titre de la note pour `[mod]` ; le contenu d’un `[hidden]` ou d’un `[spoiler]` réservé à d’autres en est retiré avec lui.
- Quand phpBB relit les textes enregistrés (commande `reparser:reparse` ou tâche planifiée), le contenu caché, les BBCodes réservés et les mentions y restent.

## Paramètres des BBCodes

- **Éditeur visuel** : oui (défaut) ou non.
- **Aperçu en direct** : oui ou non.
- Pour chaque BBCode : **Proposé** (un BBCode retiré reste affiché dans les anciens messages, et phpBB refuse un nouveau message qui le contient) et **Réservé à ces groupes** (aucun groupe : tout le monde). Un BBCode réservé à un seul groupe n’est plus proposé quand ce groupe est supprimé.
- Un BBCode personnalisé du forum qui porte le même nom passe avant celui de l’extension ; l’administration le signale.
- Chaque enregistrement est inscrit dans le journal d’administration. L’onglet demande la permission `a_bbcode`.

## Éditeur

- **Éditeur visuel** (SCEditor 3.2.3, licence MIT, fourni dans `styles/all/template/sceditor/` et `styles/all/theme/sceditor/`) à la place de la zone de texte, pour les messages et les messages privés. Le message reste du BBCode phpBB ; le bouton `<>` passe au BBCode brut et le navigateur retient ce choix. Sa barre d’outils, aux icônes Font Awesome de prosilver, a un bouton par BBCode : ceux de phpBB, ceux de la box proposés au membre (`[box]`, `[fx]`, `[float]`, `[dir]` et `[scroll]` ouvrent la liste de leurs valeurs, `[bgcolor]` une palette) et les BBCodes personnalisés du forum. Elle s’utilise aussi au clavier : Tab pour y entrer, flèches, Entrée, et Échap pour fermer la liste ou le formulaire d’un bouton. Désactivable dans l’administration ; la zone de texte de phpBB reste sans JavaScript, et quand le BBCode est désactivé à l’ouverture du formulaire (préférences du membre, ou message enregistré sans BBCode).
- **Outils** dans la même barre : **Modèles de messages**, **Importer une image** et **Mes images** (voir plus bas), dans l’éditeur visuel, en mode visuel comme en BBCode, et dans la barre de phpBB quand l’éditeur visuel est désactivé. Un outil n’a de bouton que si sa fonction est activée et permise au membre. Les modèles et les images s’ouvrent dans un panneau sous leur bouton (Échap pour fermer, flèches pour se déplacer), de la largeur de l’éditeur sur téléphone ; les messages d’importation s’affichent sous la barre.
- Sans l’éditeur visuel, trois listes (**Texte**, **Mise en page**, **Blocs**) après les boutons de phpBB insèrent le BBCode autour de la sélection.
- **Aperçu en direct** sous le message : rendu par phpBB, rafraîchi pendant la frappe. Il suit les cases du message qui désactivent le BBCode, les smileys ou les liens automatiques. Membres inscrits seulement, 60 aperçus par minute et 60 000 caractères au maximum.
- Un texte collé dans l’éditeur visuel garde sa mise en forme, sans le noir, le blanc et les gris de son origine, illisibles dans un style sombre ou clair, ni les polices que `[font]` ne propose pas. Les BBCodes, les liens et les images que le membre n’a pas le droit d’utiliser n’y sont pas repris, sauf dans un `[code]`. Une image collée est hébergée si le membre peut importer des images, sinon elle n’est pas insérée.

## Apparence

- Les blocs (`[box]`, `[hidden]`, `[offtopic]`, `[mod]`, `[spoiler]`, `[table]`) suivent les styles clairs et sombres : fonds translucides et couleurs d’accent qui changent avec `light-dark()` dès que le style déclare `color-scheme: dark`. Les anciens navigateurs gardent les couleurs claires.
- Icônes Font Awesome 4.7 de prosilver ; un style qui ne charge pas Font Awesome affiche les blocs sans icône.
- Sur petit écran (700 pixels ou moins), `[float]` prend toute la largeur. Les animations sont coupées si l’appareil demande moins de mouvements.

## Images hébergées

- Dans la barre d’outils de l’éditeur des messages et des messages privés : **Importer une image** (plusieurs fichiers possibles). Les images peuvent aussi être collées ou glissées dans le message, dans l’éditeur visuel comme dans la zone de texte. Le BBCode `[img]…[/img]` de chaque image est inséré à l’endroit du curseur, dès que le membre s’arrête un instant d’écrire. Un refus s’affiche sous la barre avec le nom du fichier. Un autre fichier déposé sur le message est ajouté à ses pièces jointes, comme dans phpBB, avec les images déposées en même temps que lui. Pas de bouton là où le BBCode ou la balise `[img]` est interdit.
- **Mes images**, à côté de ce bouton : un panneau qui montre l’espace utilisé, les envois des dernières 24 heures et les vignettes des images du membre (12 à la fois, bouton « Plus d’images »). Chaque vignette s’insère dans le message en un clic et se supprime en deux clics, sans quitter l’éditeur. Le panneau se met à jour après chaque envoi.
- **Gérer toutes mes images** (`/imagehost/mine`) : les images du membre, avec leur BBCode, leurs dimensions, leur poids et un bouton de suppression (avec confirmation). Une image supprimée disparaît des messages qui l’affichent.
- Les images sont publiques pour toute personne qui connaît leur adresse, comme une image dans un message.

### Traitement des images

- Formats acceptés : JPEG, PNG, GIF et WebP, reconnus par leur contenu et non par leur nom. Tout autre fichier est refusé.
- 8000 pixels par côté et 16 mégapixels au maximum à la lecture, pour garder la mémoire utilisée sous contrôle.
- Chaque image fixe est redessinée par GD : les métadonnées (EXIF, lieu, appareil, commentaires) et tout contenu caché du fichier d’origine disparaissent. Les photos sont d’abord remises à l’endroit d’après leur orientation EXIF. La transparence des PNG, WebP et GIF est gardée.
- Le profil de couleurs ICC (RVB, 64 Kio au maximum) des JPEG, PNG et WebP est relu puis remis dans l’image enregistrée, pour que les couleurs ne changent pas.
- Avec le paramètre « Convertir en WebP » (activé par défaut), les images fixes sont enregistrées en WebP (qualité 82), plus léger. Si GD ne sait pas écrire le WebP, les images gardent leur format et l’administration le signale.
- Les images plus grandes que le paramètre « Largeur ou hauteur maximale » (2048 pixels par défaut) sont réduites.
- Les GIF et WebP animés gardent toutes leurs images et leur boucle : ils ne sont ni redessinés ni convertis, seulement nettoyés de leurs commentaires et métadonnées. Ils ne sont pas réduits : au-delà du paramètre « Largeur ou hauteur maximale », ils sont refusés avec un message.

### Limites d’envoi

- 100 images par membre sur 24 heures glissantes par défaut (réglable, 0 pour aucune limite) ; une image supprimée entre-temps ne compte plus.
- 20 essais au maximum en 10 minutes, refusés compris, contre les envois en rafale (fixe).
- Espace par membre et pour le forum, voir les paramètres.

### Stockage et adresses

- Fichiers dans `files/bryxfr_posttoolkit/xx/clé.ext` (clé aléatoire de 32 caractères), fermés à l’accès direct comme le reste de `files/`.
- Adresse publique `…/app.php/imagehost/clé.ext`, servie avec le bon type, `X-Content-Type-Options: nosniff`, une politique de sécurité stricte et un an de conservation par les navigateurs. L’adresse passe toujours par `app.php`, quel que soit le paramètre de réécriture des adresses.

### Paramètres

| Paramètre | Défaut | Limites |
|---|---|---|
| Autoriser l’import d’images | Oui | désactivé, les images déjà importées restent visibles |
| Taille maximale d’un fichier importé | 2 Mio | 1 à 100 Mio, avertissement si PHP accepte moins |
| Espace par membre | 50 Mio | 1 à 100 000 Mio |
| Espace total du forum | 1024 Mio | 1 à 1 000 000 Mio |
| Largeur ou hauteur maximale | 2048 px | 0 (taille gardée) ou 320 à 8000 |
| Convertir en WebP | Oui | images fixes seulement |
| Images par membre en 24 heures | 100 | 0 (sans limite) à 10 000 |

Taille par fichier ≤ espace par membre ≤ espace du forum. La même page montre l’espace utilisé et les dernières images, avec leur auteur, pour supprimer celles qui posent problème. La liste peut se limiter aux images d’un membre, et une image peut être supprimée en collant son adresse vue dans un message. Les paramètres et les suppressions sont inscrits dans le journal d’administration.

### Membres supprimés

- Suppression avec les messages : les images du membre sont supprimées.
- Suppression en gardant les messages : les images restent, attribuées à l’invité.

## Mentions

- Écrire `@nom`, ou `@"nom avec espaces"` pour un nom qui contient des espaces ou finit par une ponctuation. Dans l’éditeur des messages, des messages privés et de la réponse rapide (et dans le mode BBCode d’un éditeur visuel SCEditor), les membres dont le pseudo commence par le texte tapé sont proposés avec leur avatar et la couleur de leur groupe : flèches, Entrée ou Tab pour choisir, Échap pour fermer. Il faut pour cela avoir le droit de voir la liste des membres (`u_viewprofile`) ; sans lui, un `@nom` écrit en entier reste une mention. En mode visuel, les noms ne sont pas proposés.
- À l’envoi, chaque `@nom` d’un membre existant (actif ou fondateur, sans tenir compte des majuscules) devient un lien vers son profil. Les guillemets ne s’affichent pas et reviennent à la modification du message.
- À l’affichage, la mention montre le pseudo actuel du membre dans la couleur de son groupe, même s’il a changé de pseudo depuis ; c’est aussi ce pseudo qui revient à la modification du message ou dans une citation.
- Jamais de mention dans les citations, le code (`[code]`, `[icode]`, `[kbd]` et `[noparse]`), les liens, les adresses e-mail, les images ni le nom des pièces jointes.
- Un BBCode personnalisé du forum nommé `[mention]` garde son propre affichage.
- La ponctuation qui suit un pseudo (`@admin,`) n’en fait pas partie.

### Notifications

- Le membre mentionné reçoit la notification « Mentionné par … » (sur le forum, et par e-mail s’il le choisit dans ses préférences), s’il peut lire le forum. L’auteur ne se notifie jamais lui-même ; un membre qui a l’auteur dans ses ennemis n’est jamais averti ; un membre mentionné plusieurs fois dans un message n’est averti qu’une fois.
- La notification passe en lue quand le membre lit le sujet, ou marque le forum ou tout le forum comme lu.
- Message modifié : seuls les membres nouvellement mentionnés sont avertis, et ceux qui l’ont déjà été ne le sont pas de nouveau, même après avoir lu le sujet ; la notification de ceux qui ne sont plus mentionnés est retirée.
- Message en attente de validation : les membres sont avertis quand un modérateur l’approuve. Un message déjà publié qui repasse par la validation n’avertit de nouveau que les membres dont la notification a expiré (30 jours dans phpBB).
- Message supprimé définitivement : ses notifications sont retirées. Après une suppression réversible, elles restent, comme celles de phpBB.
- Les mentions des messages privés font des liens mais n’envoient pas de notification (le destinataire reçoit déjà le message).

### Paramètres

| Paramètre | Défaut | Limites |
|---|---|---|
| Activer les mentions | Oui | désactivées, plus de nouveaux liens ni de notifications ; les liens existants restent |
| Caractères à saisir avant les suggestions | 2 | 1 à 10 |
| Nombre de suggestions | 8 | 1 à 50 |
| Membres mentionnés par message | 10 | 1 à 50 ; au-delà, les `@nom` suivants restent du texte |
| Membres notifiés par heure | 50 | 1 à 1000, par auteur ; au-delà, les mentions restent des liens sans notification |

La recherche de membres est limitée à 60 requêtes par minute et par membre.

## Modèles de messages

Le bouton **Modèles de messages** est dans la barre d’outils de l’éditeur complet et des messages privés, et au-dessus de la réponse rapide (ou du message, là où le BBCode est interdit). Il ouvre la liste des modèles proposés à ce membre dans ce forum (ou dans les messages privés). Choisir un modèle charge son texte et l’ajoute à l’endroit du curseur. Quand le modèle a des champs à remplir, un petit formulaire les demande d’abord. Le membre peut ensuite modifier le message avant de l’envoyer.

Le texte d’un modèle n’est envoyé qu’à l’insertion, après une nouvelle vérification des droits : la page ne contient que les titres. Il est ensuite gardé pour le reste de la page.

### Rédiger un modèle

- Texte libre avec BBCodes et émoticônes, comme dans l’éditeur.
- **Variables**, remplacées à l’insertion ou laissées vides quand elles ne s’appliquent pas ou que le membre ne peut pas les lire, par exemple tant qu’il n’a pas donné le mot de passe du forum. Un titre ou un pseudo y est inséré comme du texte : ses BBCodes ne s’appliquent pas.

| Variable | Valeur |
|---|---|
| `{RECIPIENT_USERNAME}` | membre à qui l’on répond : auteur du message cité, du dernier message du sujet (réponse et réponse rapide) ou destinataire du message privé (choisi, ou auteur du message privé auquel on répond) |
| `{POSTER_USERNAME}` ou `{USERNAME}` | membre qui rédige |
| `{BOARD_NAME}` ou `{SITE_NAME}`, `{BOARD_URL}` | nom et adresse du forum |
| `{FORUM_NAME}`, `{TOPIC_TITLE}` | forum et sujet |
| `{FORUM_URL}`, `{TOPIC_URL}`, `{POST_URL}` | adresses du forum, du sujet et du message auquel on répond (réécrites par les extensions d’adresses lisibles) |
| `{FORUM_LINK}`, `{TOPIC_LINK}`, `{POST_LINK}` | les mêmes en liens BBCode `[url=…]…[/url]` |
| `{CURRENT_DATE}` ou `{DATE}`, `{CURRENT_TIME}` ou `{TIME}` | date et heure selon le fuseau du membre |

- **Champs à remplir** : `{{Nom}}`. Jusqu’à 20 noms de 60 caractères au maximum ; un nom répété reçoit la même valeur. Les valeurs saisies sont insérées comme du texte : elles ne peuvent ni ouvrir ni fermer un BBCode. Dans un attribut, comme `[url={{Adresse}}]{{Titre}}[/url]`, la valeur est mise entre guillemets si besoin et ne peut pas sortir de l’attribut.
- **Réservé aux** : membres, modérateurs (dans les forums qu’ils modèrent), administrateurs ou fondateurs. Seul un fondateur peut créer, modifier ou supprimer un modèle réservé aux fondateurs.
- **Forums** : chaque modèle est proposé dans tous les forums où le membre a la permission `f_bryxfr_posttoolkit_models`.
- **Messages privés** : oui ou non.

La liste se range avec les flèches ; c’est l’ordre de la liste dans l’éditeur. **Aperçu** montre le texte comme dans un message, avec des valeurs d’exemple pour les variables et les champs. **Dupliquer** ouvre un nouveau modèle prérempli, intitulé « Copie de … ». Les ajouts, modifications, suppressions et paramètres sont inscrits dans le journal d’administration.

## Historique des modifications

- À chaque modification qui change le texte, le titre ou les options de mise en forme d’un message (BBCode, smileys, liens automatiques), la version remplacée est enregistrée avec sa date, son auteur, la date du remplacement et la personne qui l’a remplacée. Une modification qui ne change que d’autres options (signature, notification…) n’est pas enregistrée.
- phpBB n’indique pas sur le message les modifications du dernier message d’un sujet, ni celles d’un modérateur qui ne donne pas de raison : l’historique, lui, dit qui les a faites et quand.
- Sur un message qui a des versions précédentes, un bouton **Historique des modifications** apparaît avec le nombre de versions, pour les membres qui peuvent les lire.
- La page de l’historique montre la version actuelle puis les précédentes, de la plus récente à la plus ancienne. Pour chacune, le volet « Changements apportés par la version suivante » montre les différences mot à mot (texte retiré barré sur fond rouge, texte ajouté sur fond vert).
- **Restaurer cette version** remplace le texte et le titre du message par ceux de la version choisie, comme une modification ordinaire : la version actuelle reste dans l’historique, la raison « Version du … restaurée » est affichée, les pièces jointes, le sondage et la visibilité du message ne changent pas. Un membre de nouveau mentionné par la version restaurée est averti, comme pour toute modification.
- Si le message a été modifié pendant la lecture de l’historique, la restauration est refusée et la page doit être relue. Restaurer une version identique à la version actuelle ne crée pas de nouvelle modification.
- Quand le modérateur n’est pas l’auteur du message, phpBB ajoute la restauration au journal de modération, comme toute modification.

### Qui peut lire et restaurer

| Personne | Lire | Restaurer |
|---|---|---|
| Modérateur ayant `m_edit` dans le forum du message | oui | oui, avec `m_lock` en plus si la modification du message est verrouillée |
| Auteur du message | seulement si le paramètre le permet (non par défaut) | non |
| Autre membre, invité, robot | jamais | non |

- Il faut aussi voir le message dans son sujet : permission `f_read`, mot de passe du forum, message et sujet visibles pour ce membre selon les règles de phpBB (approbation, suppression réversible).
- Le contenu `[hidden]` d’une ancienne version n’est donc jamais montré aux invités ni aux robots.
- Pas de restauration pendant le test des permissions d’un autre membre.
- La page n’est ni indexée par les moteurs de recherche, ni gardée dans un cache partagé.

### Paramètres

| Paramètre | Défaut | Limites |
|---|---|---|
| Conserver l’historique des modifications | Oui | désactivé, plus rien n’est enregistré et personne ne peut lire l’historique ; les versions déjà gardées restent en base |
| Permettre aux auteurs de lire l’historique de leurs messages | Non | lecture seule |
| Versions conservées par message | 25 | 1 à 100 ; les plus anciennes sont supprimées au-delà |
| Durée de conservation | 0 | en jours, de 0 (sans limite) à 3650 ; une tâche planifiée supprime une fois par jour les versions remplacées depuis plus longtemps |

### Messages supprimés

- Les versions d’un message ou d’un sujet supprimé définitivement sont effacées avec lui, même quand l’historique est désactivé. Un message supprimé de façon réversible garde son historique. L’extension Recycle Bin garde les versions avec le message et les remet avec lui.
- Les versions des messages d’un forum supprimé dans l’administration sont effacées avec lui.
- La tâche planifiée efface aussi les versions des messages supprimés sans passer par les fonctions de phpBB (500 messages par jour).

## Permissions

| Permission | Type | Attribuée à l’installation |
|---|---|---|
| `u_bryxfr_posttoolkit_images` : peut importer des images depuis l’éditeur | utilisateur (Messages) | groupe Utilisateurs inscrits, rôles Fonctionnalités standard et Toutes les fonctionnalités |
| `u_bryxfr_posttoolkit_mentions` : peut mentionner des membres avec @nom | utilisateur (Divers) | groupe Utilisateurs inscrits, rôles Fonctionnalités standard et Toutes les fonctionnalités |
| `f_bryxfr_posttoolkit_models` : peut insérer des modèles de messages | forum (Messages) | rôles Accès standard, Accès standard + sondages, Accès complet |
| `u_bryxfr_posttoolkit_models_pm` : peut insérer des modèles de messages dans les messages privés | utilisateur (Messages privés) | groupe Utilisateurs inscrits, rôles Fonctionnalités standard et Toutes les fonctionnalités |
| `a_bryxfr_posttoolkit_models` : peut gérer les modèles de messages | administrateur (Messages) | rôles Administrateur standard et complet |

Un membre peut toujours voir et supprimer ses propres images. L’historique des modifications n’ajoute aucune permission : il suit celles des modérateurs.

## Noms

- BBCodes : paramètres `bryxfr_posttoolkit_editor`, `bryxfr_posttoolkit_preview` et `bryxfr_posttoolkit_settings` (texte de configuration), route `/posttoolkit/preview`, classes CSS `ptk-*`.
- Images : table `phpbb_bryxfr_posttoolkit_images`, dossier `files/bryxfr_posttoolkit/`, paramètres `bryxfr_posttoolkit_images_*`, routes `/imagehost/upload`, `/imagehost/mine`, `/imagehost/panel`, `/imagehost/delete/{id}` et `/imagehost/{clé}.{ext}`.
- Mentions : paramètres `bryxfr_posttoolkit_mentions_*`, type de notification `bryxfr.posttoolkit.notification.type.mention`, route `/posttoolkit/mentions`, balise `MENTION` du formateur de texte (jamais saisie comme BBCode).
- Modèles : table `phpbb_bryxfr_posttoolkit_models`, paramètre `bryxfr_posttoolkit_models_enabled`, cache `_bryxfr_posttoolkit_models_catalog`, route `/posttoolkit/models/{model_id}`.
- Historique : table `phpbb_bryxfr_posttoolkit_history`, paramètres `bryxfr_posttoolkit_history_*`, routes `/posttoolkit/history/{post_id}` et `/posttoolkit/history/{post_id}/restore`, tâche planifiée `bryxfr.posttoolkit.cron.history_purge`.
- Pages d’administration dans la catégorie `ACP_CAT_BRYXFR`, commune aux extensions bryxfr.

## Désactivation et suppression des données

- La désactivation retire les BBCodes, la barre d’outils, l’aperçu, l’import d’images, les mentions, les modèles, l’historique et les pages d’administration. Les messages gardent leur texte : dans les messages existants, seul le contenu des BBCodes reste affiché, sans balises ni mise en forme (le titre d’un `[spoiler]`, le nom d’un `[mod]` et le sens d’un `[abbr]` ne s’affichent plus, un `[hr]` apparaît en texte), et les mentions deviennent un simple `@nom`. Un message écrit ou modifié pendant la désactivation montre ses balises en texte brut, même après la réactivation, jusqu’à ce qu’il soit modifié de nouveau. **Les images hébergées ne s’affichent plus dans les messages**, mais restent sur le disque. Les versions gardées restent en base ; les modifications faites entre-temps ne sont pas enregistrées.
- La suppression des données retire les paramètres, les permissions, les modèles, l’historique des modifications, les notifications de mention et les préférences des membres, et **toutes les images** du dossier `files/bryxfr_posttoolkit/`.

## Limites

- Une fois l’extension désactivée, le contenu de `[hidden]` est visible par tous dans les messages existants.
- L’index de recherche natif exclut le contenu caché ; les index plein texte MySQL et PostgreSQL l’indexent toujours.
- L’éditeur visuel ne connaît pas les BBCodes personnalisés du forum : ils restent en texte dans l’éditeur et sont rendus normalement dans le message. `[flash]` ne s’écrit qu’en mode BBCode.
- La barre d’outils est placée par l’événement `posting_editor_buttons_custom_tags_before` et l’aperçu par `posting_editor_message_after` (prosilver et styles qui en héritent) ; ils n’apparaissent pas dans la réponse rapide.
- La liste des suggestions s’ouvre sous la zone de texte, pas à côté du curseur.
- Les boutons des modèles et des images sont placés par les événements `posting_editor_buttons_custom_tags_before` et `posting_editor_buttons_after`, ou `posting_editor_message_before` sans BBCode, et `quickreply_editor_message_before` (prosilver et styles qui en héritent).
- Après une mise à jour, l’ancienne présentation reste affichée jusqu’à ce que le cache de phpBB soit vidé.
- L’insertion d’un modèle utilise l’éditeur de phpBB et JavaScript.
- Historique des modifications : seules les modifications faites après l’installation sont enregistrées. Les pièces jointes et les sondages ne sont pas versionnés. Pour un très long texte, la comparaison se fait ligne par ligne, ou en bloc au-delà d’une certaine taille, afin de garder la page rapide.
