# Home Panel (bryxfr/homepage)

Affiche un panneau en haut de l’accueil du forum, au-dessus des forums, avec des blocs que l’administrateur active et ordonne : bannière de bienvenue, barre de liens rapides, actualités du forum, texte de présentation et aperçu de l’activité.

## Prérequis

- phpBB 3.3.2 ou supérieur (3.3.x), PHP 7.2 ou supérieur.

## Installation

1. Copier l’extension dans `ext/bryxfr/homepage/`.
2. Dans le panneau de contrôle d’administration, Personnalisation › Gérer les extensions : activer **Home Panel**.
3. Extensions › Bryxfr › Panneau d’accueil.

À l’installation, les textes d’exemple des blocs Bienvenue et À propos du forum sont écrits dans la langue par défaut du forum (anglais quand l’extension n’a pas cette langue). Le panneau est affiché d’emblée avec les blocs Bienvenue et Actualités.

## Blocs

- **Bienvenue** : bannière pleine largeur avec un titre et un texte facultatif (BBCode, émoticônes et liens).
- **Liens rapides** : barre de boutons pleine largeur, jusqu’à 20 liens, un par ligne sous la forme `libellé | adresse`. L’adresse commence par `https://` ou `http://`, par `/` (adresse du site) ou par `./` (page du forum) ; toute autre forme est refusée.
- **Actualités** : de 1 à 50 éléments, au choix **nouveaux sujets**, **sujets actifs** (réponses les plus récentes, lien vers le dernier message) ou **messages récents** (un par sujet, lien vers le message), avec le forum, l’auteur et la date. On peut limiter le bloc à certains forums. Seuls les forums que le visiteur peut lire sont pris, avec les mêmes exclusions que les flux du forum (forums protégés par un mot de passe et forums exclus des flux). Le choix des sujets est gardé cinq minutes en cache pour chaque ensemble de forums lisibles ; un sujet masqué, déplacé ou renommé entre-temps est retiré ou mis à jour aussitôt.
- **À propos du forum** : second texte avec BBCode, par exemple pour les règles ou les événements.

`{SITENAME}` est remplacé par le nom du forum dans les titres et les textes.

- **Aperçu de l’activité** : utilisateurs passés au cours des dernières 24 heures (ou de la période choisie), nouveaux membres, messages et sujets, record et liste des utilisateurs. Voir [Activité](#activité).

Chaque bloc a une case « Afficher », un ordre et un titre facultatif (titre par défaut sinon). Les liens rapides et le texte À propos du forum sans contenu ne sont pas affichés ; un bloc d’actualités vide l’indique.

Si l’extension AI Assistant (`bryxfr/aiassistant`) est activée, les textes **Bienvenue** et **À propos du forum** peuvent être retravaillés dans son onglet Contenus.

## Activité

Ce bloc reprend l’extension Activity Overview (`bryxfr/activity24hours`). Il est masqué sur une nouvelle installation.

- **Position** : dans le panneau, à son ordre, ou sous les statistiques, en bas de l’accueil du forum. Sous les statistiques, il s’affiche même quand le panneau est masqué et ne figure pas dans l’aperçu.
- **Période** : 24 heures par défaut, réglable en heures, jours ou semaines, 31 jours au maximum.
- **Permission** : seuls les utilisateurs qui **peuvent voir l’aperçu de l’activité** (`u_bryxfr_activity24hours_view`, onglet Divers) voient le bloc. Elle est accordée à l’installation aux rôles « Fonctionnalités standards » et « Toutes les fonctionnalités » et aux utilisateurs inscrits, pas aux invités.
- **Membres et robots** : leur dernière visite, une visite enregistrée ou une session encore ouverte tombe dans la période. Au-delà de 200 noms, les suivants sont comptés (« et N autres »).
- **Membres invisibles** : comptés pour tous ; leur nom, en italique, n’est affiché qu’à ceux qui peuvent voir les utilisateurs invisibles (`u_viewonline`) et à eux-mêmes. Quand rien n’indique si un membre était invisible, parce que sa visite est antérieure à l’activation du bloc ou à l’allongement de la période, il est compté parmi les inscrits, mais son nom n’est affiché qu’à ces mêmes personnes.
- **Invités** : connus par une clé anonyme de 8 caractères tirée de leur adresse et de leur navigateur avec un sel changé chaque jour. Ni l’adresse ni le navigateur ne sont enregistrés. Un invité revenu un autre jour, ou qui change d’adresse ou de navigateur, compte une fois de plus.
- **Visites** : une ligne par visiteur, réécrite au maximum toutes les 15 minutes, seulement quand le bloc est activé. Celles qui sont plus anciennes que la période sont retirées une fois par jour.
- **Record** : plus grand total des six dernières semaines, propre à chaque durée de période.

Les chiffres sont recalculés par la tâche planifiée `bryxfr.homepage.cron.task.activity`, toutes les 5 minutes pour un jour et au maximum toutes les heures pour une longue période. L’index ne les calcule que s’ils manquent. Les messages et les sujets sont comptés d’après leur date : copier, déplacer ou diviser un ancien sujet ne change pas les chiffres.

### Reprise d’Activity Overview

1. Sauvegarder la base de données.
2. Dans le panneau de contrôle d’administration, Personnalisation › Gérer les extensions : désactiver puis activer **Home Panel**, sans toucher à Activity Overview. Si Home Panel n’est pas installée, il suffit de l’activer.
3. Ne supprimer les données d’aucune des deux extensions.

Les paramètres, la permission, les visites et les records sont conservés. Si Activity Overview était activée, son bloc reste sous les statistiques et, quand Home Panel n’était pas encore installée, le panneau est masqué au départ, pour ne pas changer l’accueil du forum. Si Activity Overview était désactivée, ses données sont reprises et son bloc reste masqué ; à une première installation, le panneau s’affiche alors comme sur tout autre forum. Activity Overview ne peut plus être activée ensuite.

## Mise en page

- La bannière de bienvenue et la barre de liens occupent toujours toute la largeur.
- **Blocs côte à côte** : les autres blocs sont rangés deux par ligne et passent l’un sous l’autre sur les petits écrans.
- **Pleine largeur** : un bloc sous l’autre.
- Couleurs de prosilver, ou celles de l’Éditeur de thèmes du forum. La bannière a la couleur des catégories du forum.

## Performances

Les paramètres des blocs sont gardés dans le cache de phpBB et renouvelés à l’enregistrement : l’accueil du forum n’interroge pas la base pour les lire. Le bloc Actualités fait une requête à chaque affichage de l’accueil du forum. Quand l’aperçu de l’activité est activé, chaque page du forum en fait une pour la visite.

## Aperçu

Le bas de la page de paramètres montre le panneau enregistré en largeur mobile et en largeur ordinateur. L’aperçu reste disponible quand le panneau est masqué sur l’accueil du forum. Il est réservé aux administrateurs qui peuvent modifier les paramètres du forum (`a_board`), à l’adresse `/homepage/preview`.

## Noms

- Paramètre `bryxfr_homepage_enabled`, `config_text` `bryxfr_homepage_settings` (JSON), route `bryxfr_homepage_preview`, pages d’administration dans la catégorie `ACP_CAT_BRYXFR`, commune aux extensions bryxfr, entrées de cache `_bryxfr_homepage_settings_v108`, `_bryxfr_homepage_news_*` et `_bryxfr_homepage_activity`.
- Activité : paramètre `bryxfr_homepage_activity` (reprise faite) et, avec les noms d’Activity Overview, paramètres `bryxfr_activity24hours_*`, tables `bryxfr_a24h_visits` et `bryxfr_a24h_history`, permission `u_bryxfr_activity24hours_view`, index `bryxfr_a24h_lastvisit` sur la table des utilisateurs.

## Désactivation et suppression des données

- La désactivation retire le panneau et le module d’administration. La suppression des données retire les paramètres, les textes, et les visites, les records, la permission et l’index de l’activité.
