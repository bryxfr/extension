# Assistant IA (bryxfr/aiassistant)

Un compte du forum, présenté ouvertement comme une intelligence artificielle, qui utilise Claude, d’Anthropic. Nom affiché : **AI Assistant** en anglais, **Assistant IA** dans l’administration en français.

1. **Discuter** : dans les forums choisis, l’assistant répond à tous les messages.
2. **Répondre aux questions** : dans tous les forums ou dans certains, il répond quand un membre l’appelle (`@Assistant IA`) ou cite un de ses messages, aux sujets restés sans réponse, aux nouvelles questions ou à tous les nouveaux sujets.
3. **Améliorer les contenus** : il propose une nouvelle version des règles et des descriptions des forums, et des textes du Panneau d’accueil. Un administrateur relit puis applique.
4. **Publier** : il écrit des sujets à intervalles réguliers, avec ou sans relecture.

## Prérequis

- phpBB 3.3.2 ou supérieur (3.3.x), PHP 7.2 ou supérieur, extensions PHP cURL, JSON et OpenSSL.
- Une clé d’API Anthropic. Elle est payante et distincte d’un abonnement Claude : chaque demande est facturée par Anthropic.
- Le serveur doit pouvoir joindre `api.anthropic.com` en HTTPS.

## Installation

1. Copier l’extension dans `ext/bryxfr/aiassistant/`.
2. Dans la console d’Anthropic, créer une clé d’API et fixer une limite de dépenses.
3. *Personnalisation › Gérer les extensions* : activer **AI Assistant**. L’activation crée le compte de l’assistant.
4. *Extensions › Bryxfr › Assistant IA*, onglet **Paramètres** : coller la clé, activer l’assistant et envoyer.
5. Onglet **Utilisation** : tester la connexion. Onglet **Forums** : choisir où et quand l’assistant répond. À l’installation, il ne répond nulle part. Onglet **Profil** : lui donner un nom et un avatar, si besoin.
6. Pour l’ouvrir aux membres, leur donner la permission « Peut discuter avec l’assistant IA » (onglet Divers des permissions des utilisateurs).
7. Indiquer dans la politique de confidentialité du forum que les messages adressés à l’assistant sont envoyés à Anthropic, aux États-Unis.

La clé ne doit jamais être écrite dans un dépôt, ni dans un message.

Elle peut aussi être placée à la fin du fichier `config.php` du forum, pour ne pas être enregistrée en base. Elle est alors utilisée à la place de celle de l’administration :

```php
$bryxfr_aiassistant_key = 'votre-clé';
```

## Mineurs et accord des membres

phpBB ne vérifie pas l’âge des membres, et l’extension non plus. Elle applique donc ces règles :

- L’assistant ne répond qu’aux membres qui ont accepté ses conditions sur la page `/ai-assistant` (`app.php/ai-assistant` sans réécriture des adresses) : ils déclarent avoir 18 ans ou plus et acceptent l’envoi de leurs messages à Anthropic.
- Un membre dont la date de naissance indique moins de 18 ans, ou qui est dans le groupe COPPA, ne peut pas accepter.
- Les messages des autres membres ne sont jamais envoyés, même dans un sujet où l’assistant répond ou quand un autre membre les cite. Le titre du sujet, lui, l’est, comme ceux des sujets proches des forums que les invités peuvent lire et, pour une publication, les 40 derniers titres du forum choisi, même privé, quels que soient leurs auteurs. Un texte recopié à la main, sans citation, fait partie du message de celui qui l’a recopié.
- L’accord se retire à tout moment sur la même page.

Il s’agit d’une déclaration, pas d’une preuve : un mineur peut mentir sur son âge.

## Profil de l’assistant

L’onglet **Profil** règle ce que les membres voient de l’assistant :

- **Nom** : celui de son compte, avec les règles du forum pour les noms d’utilisateur. C’est aussi le nom à écrire après un @ pour l’appeler. Un nouveau nom s’applique à ses anciens messages.
- **Avatar** et **image du rang** : fichiers PNG, JPEG ou GIF de 10 Mio au maximum. Une image trop grande est réduite, aux dimensions maximales des avatars du forum ou à 200 × 100 pixels pour le rang ; un GIF animé réduit ne garde que sa première image. Cela demande l’extension PHP GD ; sans elle, l’image doit déjà avoir la bonne taille.
- **Couleur du nom** et **titre du rang**.
- **Signature** : mêmes règles que celles des membres. Elle apparaît sous les messages écrits à partir de la version 1.0.3.
- **Informations du profil** : les champs de profil actifs du forum, comme la localisation ou le site web.

Quel que soit ce profil, ses messages gardent la mention « IA » dans les sujets, comme le demandent les règles d’Anthropic. La version imprimable, les résultats de recherche, l’aperçu du sujet dans l’éditeur et les flux n’affichent que son nom.

## Où et quand l’assistant répond

L’onglet **Forums** propose un choix pour tous les forums, que chaque forum peut remplacer par le sien.

| Choix | L’assistant répond |
|---|---|
| Jamais | à personne, même si on l’appelle |
| Quand on l’appelle | à un message qui contient son nom précédé d’un @, ou qui cite un des siens |
| Aux sujets sans réponse | en plus, aux sujets restés sans réponse après 24 heures (réglable, de 1 à 720) |
| Aux nouveaux sujets qui posent une question | en plus de l’appel, aux nouveaux sujets qui posent une question, s’il peut aider |
| À tous les nouveaux sujets | en plus de l’appel, à chaque nouveau sujet |
| À tous les messages | à chaque message, comme dans une discussion |

- Le choix fait pour tous les forums vaut pour ceux que les invités peuvent lire, y compris les futurs forums. Un forum privé reste sur « Jamais » tant qu’un autre choix n’est pas fait pour lui ; les messages de ses membres qui ont accepté les conditions sont alors envoyés à Anthropic. Un forum qui avait son propre choix le garde s’il devient privé : remettez-le sur « Jamais » si ses messages ne doivent plus être envoyés.
- **Types de sujets** (facultatif) : l’administrateur décrit les sujets à traiter, par exemple « uniquement les questions techniques ». L’assistant se tait dans les autres, sauf si on l’appelle ou s’il répond à tous les messages du forum. C’est le modèle qui juge : il peut se tromper, et la lecture d’un sujet est facturée même s’il se tait.
- Sans appel, les annonces et les sujets épinglés ne reçoivent pas de réponse, sauf dans un forum réglé sur « À tous les messages ».
- L’accord des membres, le nombre de réponses par jour et la dépense maximale s’appliquent à tous les choix.

## Fonctionnement

- Les demandes passent par une file d’attente. Le navigateur du membre qui attend fait le travail en arrière-plan ; sans JavaScript, ou si la page est fermée, la tâche planifiée de phpBB prend le relais.
- Discussion : l’assistant lit le sujet, dans la limite d’une taille maximale.
- Une réponse couvre tous les messages qui appellent l’assistant avant qu’elle ne commence. Ceux écrits pendant qu’il la prépare reçoivent la suivante.
- Questions : il s’appuie sur les règles du forum et sur des sujets proches, pris uniquement dans les forums que les invités peuvent lire. Il se tait s’il n’a rien d’utile à dire.
- Sujets sans réponse : trois sujets au maximum à la fois, dans les trois jours qui suivent le délai choisi. Les sujets plus anciens, par exemple ceux d’avant ce choix, ne reçoivent pas de réponse.
- Contenus : rien ne change sur le forum avant « Appliquer la proposition ». L’ancien texte peut être rétabli pendant 30 jours. Un administrateur ne trouve dans cet onglet que les textes qu’il peut modifier ailleurs : avec `a_forum` pour les règles et les descriptions des forums, avec `a_board` pour les autres.
- Publications : par défaut, chaque sujet attend l’approbation d’un modérateur. La recherche sur le Web est facultative et ses sources sont citées à la fin du sujet.

## Dépenses

- Dépense maximale par mois : 10 $ à l’installation. Le coût le plus élevé possible est réservé avant chaque demande : une fois le montant atteint, plus rien n’est envoyé jusqu’au mois suivant.
- 20 réponses par membre et par jour à l’installation, réponses aux sujets restés sans réponse comprises.
- Modèle à l’installation : Claude Sonnet 5.6. Haiku 5.5, Opus 5.6 ou un autre modèle, Claude 4.6 ou plus récent, peuvent être choisis dans l’onglet Paramètres. « Tester la connexion », dans l’onglet Utilisation, vérifie la clé et le modèle.
- Après trois échecs de suite, ou dès que la clé ou le modèle est refusé ou que le crédit est épuisé, l’assistant se met en pause. L’onglet Utilisation donne la raison.
- Les montants sont calculés à partir des prix publiés par Anthropic. Seule sa facture fait foi.

## Sécurité et vie privée

- La clé saisie dans l’administration est chiffrée (AES-256-GCM) avant d’être enregistrée, avec le mot de passe de la base de données, qui n’est que dans `config.php` : une sauvegarde de la base seule ne permet pas de la lire. Si ce mot de passe change, il faut la saisir à nouveau. Elle n’est ni affichée, ni écrite dans un journal.
- Ne sont jamais envoyés : adresses e-mail, contenus cachés et notes `[mod]` des modérateurs (retirés des messages, remplacés par un repère dans les textes de l’onglet Contenus puis remis à leur place), adresses IP, messages privés, pièces jointes. Les noms d’utilisateur ne sont pas envoyés non plus, sauf si un membre en écrit un lui-même dans son message.
- Ce que l’administrateur écrit pour l’assistant est envoyé tel quel : « Consignes générales », « Types de sujets », thèmes et consignes des publications. Le nom et la description du forum accompagnent aussi chaque demande. N’y mettez rien de confidentiel.
- Les messages des membres sont transmis comme des données et non comme des consignes. L’assistant ne peut rien faire d’autre qu’écrire un message : il n’a accès ni à l’administration, ni à la modération.
- Ses messages passent par le BBCode de phpBB, sans HTML. Ses liens ne sont cliquables que s’ils mènent au forum ou, dans une publication, aux sources trouvées.
- Le compte de l’assistant n’a ni mot de passe ni adresse e-mail : personne ne peut s’y connecter. Dans les sujets, ses messages portent la mention « IA ».
- Le suivi des demandes est conservé 90 jours, sans le texte des messages.

## Permissions

- `u_bryxfr_aiassistant` : discuter avec l’assistant. À l’installation, elle est accordée aux administrateurs et aux modérateurs généraux. Quand ces groupes utilisent un rôle, comme sur un forum neuf (« Toutes les fonctionnalités »), c’est ce rôle qui la reçoit : les autres groupes qui l’utilisent l’ont donc aussi.
- `a_bryxfr_aiassistant` : gérer l’assistant. À l’installation, elle est accordée au rôle « Administrateur aux pleins pouvoirs ». Les fondateurs l’ont toujours.

## Pour les autres extensions

Deux événements permettent à une extension de proposer ses propres textes dans l’onglet Contenus, comme le fait `bryxfr/homepage` :

- `bryxfr.aiassistant.board_texts` (`texts`) : ajouter une entrée `clé => array('group', 'label', 'text', 'limit', 'auth')`, avec le texte et son BBCode, et la permission qu’il faut pour le modifier (`a_board` si elle n’est pas donnée) ;
- `bryxfr.aiassistant.save_board_text` (`key`, `text`, `saved`) : enregistrer le texte accepté et mettre `saved` à `true`.

## Désactivation et suppression des données

- La désactivation arrête l’assistant et retire la page et les mentions. Ses messages restent.
- La suppression des données retire les paramètres, les accords des membres, le suivi, les permissions, le compte, son avatar et son rang. Les messages de l’assistant restent, sous son nom, et les textes appliqués aussi. La clé enregistrée part avec les paramètres. Celle de `config.php` est à retirer à la main.

## Limites

- Un modèle peut se tromper : une relecture reste utile, surtout pour les publications immédiates.
- Un appel ajouté en modifiant un message n’est pas pris en compte : il faut écrire un nouveau message.
- Les titres des sujets sont envoyés même s’ils contiennent un nom : seules les adresses e-mail en sont retirées.
- L’assistant lit le premier message et les 20 derniers d’un sujet : dans un sujet très actif, un appel plus ancien reste sans réponse.
- Avec un modèle ajouté à la main, les prix indiqués servent au calcul des dépenses : s’ils sont faux, la dépense maximale l’est aussi.
