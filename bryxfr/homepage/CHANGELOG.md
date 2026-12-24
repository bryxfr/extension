# Journal des modifications

## 1.0.19

Suite des corrections (issue #99).

- **Textes d’accueil** : un texte plus court ou plus long que la limite des messages du forum garde sa mise en forme, au lieu d’afficher ses BBCodes. Un texte déjà enregistré ainsi est réparé au prochain enregistrement de la page.
- **Aperçu de l’activité** : une période de plus de 31 jours est refusée, au lieu d’être raccourcie sans le dire. Une période plus longue déjà enregistrée devient un nombre entier d’unités, par exemple 4 semaines au lieu de 5, et son record repart alors de zéro.
- Enregistrer la page avec un texte vide n’affiche plus d’avertissements de PHP.
- Les liens rapides écrits `./page` marchent aussi dans l’aperçu de l’administration.
- L’administration dit quels blocs sont masqués quand ils sont vides.
- Une page ouverte pendant un enregistrement ne peut plus remettre les anciennes valeurs en place.
- **Administration** : un double-clic sur un bouton n’envoie plus deux fois le même formulaire, et un texte collé à la souris ne fait plus perdre le premier clic sur « Envoyer ». Les pages s’affichent bien dans les langues écrites de droite à gauche.
- **Ligne de commande** : l’activation, la désactivation et la suppression des données vident le cache de phpBB, ce que phpBB ne fait pas. Le forum pouvait afficher une erreur jusque-là.
- phpBB 3.3.2 au minimum : avec phpBB 3.3.0 et 3.3.1, l’activation s’arrêtait au milieu sur une erreur.
- `README.md` : descriptions rendues conformes à ce que fait l’extension, et mots du pack français de phpBB.
- Pas de migration. À faire après la mise à jour : vider le cache de phpBB.

## 1.0.18

Corrections (issue #99).

- **Actualités** : « Messages récents » affiche le nombre d’éléments demandé, même quand un seul sujet est très actif, avec une requête plus légère. Un sujet supprimé, masqué ou renommé est retiré ou mis à jour aussitôt, au lieu de cinq minutes au plus.
- **Activité** : les nouveaux messages et les nouveaux sujets restent justes après le déplacement, la copie ou la division d’un ancien sujet. Un membre qui a masqué sa présence n’est plus nommé aux autres à la fin de la période, ni après un allongement de la période.
- **Liens rapides** : une ligne refusée reste dans le formulaire avec le message d’erreur. Un libellé peut contenir ✅ ou une lettre comme « Å ».
- Les titres des blocs et les libellés des liens gardent leurs 100 caractères, même avec des guillemets ou un `&`.
- Le titre du bloc Bienvenue suit la police du thème.
- Avec SEO Suite, les titres des sujets listés ne coûtent plus une requête chacun.
- Pas de migration. À faire après la mise à jour : vider le cache de phpBB.

## 1.0.17

- Quand l’extension AI Assistant (`bryxfr/aiassistant`) est activée, les textes Bienvenue et Présentation du panneau peuvent être retravaillés dans son onglet **Contenus** (issue #90). Sans elle, rien ne change.
- Vider le cache après la mise à jour.

## 1.0.16

- Menu « Bryxfr » de l’administration : Mode nuit (Night Mode) passe avant Publicités (Advertisements), au lieu d’être en dernier (issue #89).
- Migration `v1016_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range tout le menu.

## 1.0.15

- Menu « Bryxfr » de l’administration : Outils des membres (Member Toolkit) passe avant Outils des posts (Post Toolkit), et Whois reste à la fin (issue #88).
- Migration `v1015_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range tout le menu.

## 1.0.14

- Catégorie « Bryxfr » de l’administration rangée dans l’ordre choisi par Bryx, au lieu de l’ordre alphabétique (issue #86) : SEO Suite, Menu du site, Panneau d’accueil, Sondages automatiques, Éditeur de thèmes, Remise à zéro du forum, Post Toolkit, Publicités, Corbeille, puis Member Toolkit et Whois. L’ordre ne dépend ni de la langue, ni de l’ordre d’activation.
- Migration `v1014_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range toute la catégorie.

## 1.0.13

- La bannière de bienvenue prend les couleurs des catégories du forum, au lieu de celles de l’en-tête : son texte est lisible avec prosilver et avec tous les modèles de l’Éditeur de thèmes (issue #85).

## 1.0.12

- Le menu et la page d’administration s’appellent « Panneau d’accueil » en français (issue #81).

## 1.0.11

- Textes français et anglais revus : un seul vocabulaire dans toutes les extensions, celui du pack français de phpBB, et des explications plus claires (issue #81).
- Typographie française : espaces insécables devant les signes doubles et à l’intérieur des guillemets.
- Le texte d’exemple d’une nouvelle installation indique le bon chemin de la page d’administration. Les textes déjà enregistrés ne changent pas.

## 1.0.10

- Fichiers communs des pages d’administration mis à jour avec les autres extensions (issue #79). Cette page n’a pas d’onglets : rien ne change à l’affichage.

## 1.0.9

- Panneau de l’index : couleurs de Theme Editor quand un thème en règle, coins et ombres plus légers, et un bloc seul sur sa ligne prend toute la largeur (issue #78).
- Page de l’ACP à la présentation commune des extensions bryxfr.

## 1.0.8

- Home Panel reprend l’extension Activity Overview 1.0.4 : l’aperçu de l’activité devient un bloc à activer et à ordonner comme les autres, avec un titre facultatif (issue #70).
- Position du bloc au choix : dans le panneau, ou sous les statistiques de l’index comme avant. Après la reprise, il reste sous les statistiques.
- Données conservées : période, permission, visites et records. La période se règle maintenant sur la page Home Panel de l’ACP, et non plus dans les paramètres du forum.
- À faire après la mise à jour : désactiver puis activer Home Panel dans l’ACP. D’ici là, Activity Overview continue de fonctionner.
- Les visites ne sont enregistrées que lorsque le bloc est activé.
- Sur un forum qui n’avait qu’Activity Overview, le panneau est masqué à l’installation de Home Panel.
- Migrations `v108_activity`, `v108_visits` et `v108_merge`.

## 1.0.7

- Les couleurs reprises de Night Mode sont retirées, l’extension étant supprimée du dépôt. L’apparence claire ne change pas (issue #64).

## 1.0.6

- Le journal d’administration inscrit le nom des pages de l’extension à l’activation et à la suppression des données, au lieu de leur clé de langue (`ACP_BRYXFR_…`). Les entrées déjà écrites ne changent pas (issue #62).

## 1.0.5

- Mode nuit : bordures, barre de liens, dates et survol prennent les couleurs de Night Mode (1.0.7 ou supérieur). Les dates étaient presque illisibles (issue #61).

## 1.0.4

- Catégorie « Bryxfr » de l’ACP rangée par ordre alphabétique des noms affichés, dans la langue par défaut du forum (sans tenir compte des majuscules ni des accents). Les pages d’une même extension restent ensemble. Toute la catégorie est triée à chaque installation d’une extension bryxfr : l’ordre ne dépend plus de l’ordre d’installation.
- Migration `v104`.

## 1.0.3

- Page de l’ACP rangée dans la catégorie « Bryxfr » de l’onglet Extensions, commune aux extensions bryxfr : la première extension installée la crée, la dernière désinstallée la retire. Lien du menu « Home Panel ».
- Retour arrière : la catégorie propre à l’extension est rétablie.
- Migration `v103`.

## 1.0.2

- Bloc Bienvenue affiché en bannière pleine largeur et liens rapides en barre de boutons pleine largeur ; les autres blocs sont rangés deux par ligne (issue #41).
- Bloc Actualités (ancien « Derniers sujets ») : choix entre nouveaux sujets, sujets actifs et messages récents, choix des forums, jusqu’à 50 éléments, forum lié, auteur et date ; message quand il n’y a rien à afficher.
- `{SITENAME}` remplacé par le nom du forum dans les titres et les textes.
- Réglages gardés dans le cache de phpBB : l’index n’interroge plus la base pour le panneau.
- Nouvelle feuille de style, compatible avec les couleurs de Night Mode.

## 1.0.1

- La suppression des données vide aussi le cache du forum, où l’extension gardait des données (issue #22).

## 1.0.0

- Panneau d’accueil au-dessus des forums de l’index, avec quatre blocs à activer et ordonner : bienvenue, liens rapides, derniers sujets et présentation.
- Textes avec BBCode, liens contrôlés, titres personnalisables.
- Derniers sujets des forums lisibles par chaque visiteur, avec les exclusions des flux, gardés cinq minutes en cache.
- Mise en page côte à côte ou pleine largeur, aperçu dans l’ACP en largeur mobile et ordinateur.
- Textes d’exemple dans la langue par défaut du forum à l’installation.
