# Journal des modifications

## 1.0.30

Suite des corrections (issue #99).

- **Périodes** : le thème d’une période sans fin s’affiche dès sa date, dans tous les cas.
- **Publication** : les pages ouvertes juste avant gardent leur feuille de style, conservée une heure.
- **Aperçu de l’atelier** : « Tout marquer comme lu », la modération rapide, les amis, les abonnements et « Supprimer les cookies » n’y sont plus exécutés. L’aperçu montre le code publié après l’abandon d’un brouillon.
- **Atelier** : quand le forum ne répond pas, abandonner un brouillon ne fait plus perdre le code et n’annonce plus un enregistrement qui n’a pas eu lieu.
- **Confirmations de l’atelier** : un double-clic, ou la touche Entrée gardée enfoncée, ne valide plus une question avant qu’elle puisse être lue.
- **Atelier au clavier et sur téléphone** : la place du curseur est gardée après une réponse du forum ou une publication, les boutons du volet replié ne sont plus atteints, et l’état du brouillon s’affiche en entier.
- **Atelier sur un réseau lent** : un fichier, une image ou une liste de versions qui arrive tard ne remplace plus ce qui a été choisi entre-temps.
- **Templates** : un bloc PHP vide est refusé avec un message, au lieu de fermer l’atelier de ce thème. De même pour un `extends`, un `import`, un `from` ou un `use` d’un template introuvable, qui arrêtait les pages une fois publié. Un `embed` est accepté.
- Quand le forum répond par une page d’erreur, l’atelier le dit et enregistre plus tard. Quand le pare-feu du serveur refuse un code, il donne le numéro de l’erreur. Dans les deux cas, il annonçait la fin de la session.
- Les fichiers du thème sont trouvés même quand le « Chemin du script » de phpBB n’est pas le bon.
- Le nom d’un thème est compté comme le fait phpBB, et le message de la limite le dit.
- **Contrastes élevés de Windows** : les états qui n’étaient montrés que par une couleur de fond restent visibles.
- **Administration** : un double-clic sur un bouton n’envoie plus deux fois le même formulaire, et un texte collé à la souris ne fait plus perdre le premier clic sur « Envoyer ». Les pages s’affichent bien dans les langues écrites de droite à gauche.
- phpBB 3.3.2 au minimum : avec phpBB 3.3.0 et 3.3.1, l’activation s’arrêtait au milieu sur une erreur.
- **Ligne de commande** : l’activation, la désactivation et la suppression des données vident le cache de phpBB, ce que phpBB ne fait pas. Le forum pouvait afficher une erreur jusque-là.
- `README.md` : mots du pack français de phpBB.
- Pas de migration. À faire après la mise à jour : vider le cache de phpBB.

## 1.0.29

Corrections (issue #99).

- **Avec les adresses lisibles de SEO Suite** : les feuilles de style et les scripts réservés aux forums ou aux sujets s’y chargent de nouveau, l’atelier reconnaît la page affichée, et le lien de déconnexion de l’aperçu ne déconnecte plus l’administrateur.
- **Atelier** : un administrateur seul n’est plus averti qu’un autre a modifié le thème, ce qui arrêtait l’enregistrement. Un fichier dont les options sont refusées est nommé et ne bloque plus les autres. Après une coupure, les modifications en attente partent dès le retour de la connexion, et le code tapé à la fin d’une session n’est plus perdu.
- **Annuler** rend aussi les images du brouillon, après « Tout abandonner », un retour à une version ou l’annulation d’une publication programmée.
- **Couleurs** : « Texte des en-têtes de catégorie » s’applique aussi au nom des catégories, qui restait blanc.
- **Publication programmée** : annulée quand le thème est remplacé par une importation, et reprise une minute plus tard quand elle tombe pendant un enregistrement.
- **Aperçu** : « Dernier sujet » et « Premier forum » ne mènent plus à une page d’erreur ni à un mot de passe, et le retour à l’éditeur fonctionne avec un dossier d’administration renommé. Les fichiers des anciens aperçus sont effacés.
- **Importation** : un thème qui contient un script au nom non valide est refusé, car personne n’aurait pu ouvrir ni supprimer ce script.
- L’adresse d’une image sans `/` au début donne le même résultat sur le forum que dans l’aperçu.
- L’assistant ne propose à chacun que ce qu’il peut faire, même s’il n’est pas fondateur ou pendant une période. Renommer un thème sans changer son nom n’écrit plus d’entrée dans le journal.
- Pas de migration. À faire après la mise à jour : vider le cache de phpBB.

## 1.0.28

Cinquième et dernière étape de la nouvelle interface (issue #97) : l’assistant.

- **Quatre questions pour donner un style à un thème** : l’ambiance, les formes, l’espace entre les lignes et la taille du texte. Chaque réponse se voit aussitôt sur le forum affiché à côté, sur la page qui la montre le mieux.
- **Créer un thème** propose maintenant l’assistant en premier dans « Partir de ». Le thème est créé, puis l’atelier s’ouvre sur la première question. Partir de prosilver ou d’un autre thème reste possible et ne change pas.
- L’assistant est aussi la première rubrique de l’atelier : il sert à changer le style d’un thème existant, et signale les réponses qui lui correspondent déjà.
- Une réponse est une modification comme une autre : enregistrée dans le brouillon, annulée par « Annuler », et publiée avec le reste. Choisir une ambiance remplace les couleurs choisies à la main, comme un modèle de couleurs.
- Corrigé : en passant très vite d’une rubrique à l’autre, l’aperçu pouvait rester sur la page de la précédente.
- Les thèmes, leurs brouillons, leurs versions, leurs périodes et les fichiers exportés ne changent pas. Pas de migration.
- À faire après la mise à jour : vider le cache de phpBB. D’ici là, l’assistant n’apparaît pas ; le reste de l’atelier et le forum ne sont pas touchés.

## 1.0.27

Quatrième étape de la nouvelle interface (issue #97) : le CSS, le JavaScript et les templates dans l’atelier.

- **Le code à côté du forum** : trois nouvelles rubriques de l’atelier, CSS, JavaScript et Templates. Le code s’enregistre tout seul dans le brouillon, part avec le même bouton « Publier », et suit la publication à une date et les versions. Le CSS se voit à chaque touche.
- **Un template s’essaie avant sa publication** : l’aperçu l’utilise dès qu’il est enregistré, sans que les visiteurs voient quoi que ce soit. Une erreur, ou l’inclusion d’un template absent, est signalée avec sa ligne ; si la page s’arrête, l’aperçu dit pourquoi et l’atelier le rappelle avant la publication.
- **Trouver le bon template** : la liste montre d’abord ceux de la page affichée dans l’aperçu, et une recherche porte sur les noms et les descriptions.
- **Supprimer sans surprise** : un fichier supprimé, ou un template rendu à prosilver, reste en place pour les visiteurs jusqu’à la prochaine publication.
- Deux administrateurs peuvent travailler en même temps sur deux fichiers. Sur le même fichier, rien n’est écrasé.
- Si un script bloque la page, l’aperçu attend à l’ouverture suivante de l’atelier, pour que le script puisse être corrigé.
- Au clavier, la touche Tab passe par les paramètres avant l’aperçu. La liste des modifications ne signale plus les textes peu lisibles quand aucun paramètre n’a changé.
- Retirés : les onglets « CSS », « JavaScript » et « Templates », que l’atelier remplace. Leurs anciennes adresses ouvrent la bonne rubrique. Le bouton « Dépublier » d’un fichier est remplacé par l’option « Désactivé ».
- Les thèmes, leurs brouillons, leurs versions, leurs périodes et les fichiers exportés ne changent pas. Pas de migration.
- À faire après la mise à jour : vider le cache de phpBB. D’ici là, le code des thèmes ne peut pas être modifié et l’atelier affiche les noms de deux textes manquants ; le forum n’est pas touché.

## 1.0.26

Fin de la troisième étape de la nouvelle interface (issue #97) : la page « Mes thèmes ».

- **Une carte par thème**, avec une vignette de ce qu’il a de publié : couleurs, formes, police, logo et image de fond. La carte dit si le thème est actif, si des brouillons attendent, jusqu’à quand ou à partir de quand il est programmé, et la date de sa prochaine publication programmée.
- « Modifier » et « Activer » sont sur la carte. Le bouton « … » donne les autres actions : versions publiées, exporter, programmer, dupliquer, supprimer et renommer. Chaque thème se renomme maintenant à part.
- **Calendrier** : sous les thèmes, une ligne montre ceux qui s’afficheront pendant les 12 prochains mois, puis viennent les périodes et les publications programmées, dans l’ordre des dates. Il remplace l’onglet « Programmation », dont l’ancienne adresse ouvre cette page.
- « Versions publiées » et une publication programmée du calendrier ouvrent directement la bonne partie de l’atelier.
- Après une erreur, le formulaire concerné reste ouvert avec ce qui a été écrit.
- Corrigé : la page d’une feuille de style, d’un script ou d’un template affichait le nom d’un texte manquant au lieu d’indiquer si elle montre le brouillon ou la version publiée (depuis la version 1.0.23).
- Les thèmes, leurs brouillons, leurs versions et leurs périodes ne changent pas. Pas de migration.
- À faire après la mise à jour : vider le cache de phpBB. D’ici là, la liste des thèmes garde son ancienne présentation, sans accès aux périodes ; le forum et les périodes elles-mêmes ne sont pas touchés.

## 1.0.25

Troisième étape de la nouvelle interface (issue #97), première partie : revenir en arrière, et publier à une date.

- **Versions publiées** : le nouveau bouton « Versions » de l’atelier donne les 20 dernières versions du thème, avec leur date, la personne, leurs couleurs et ce qui a changé. En choisir une la montre dans l’aperçu ; « Revenir à cette version » la publie, après une confirmation. Ce retour s’annule de la même façon, et le brouillon garde ses modifications.
- **Publier à une date** : la liste des modifications propose « Publier maintenant » ou « Choisir une date… ». Les modifications retenues sont celles de ce moment ; on peut continuer à travailler ensuite. L’atelier indique la publication programmée et permet de l’annuler.
- Remplacer un thème par une importation garde aussi son ancienne version.
- Le code reste réservé aux fondateurs : les autres administrateurs reviennent aux couleurs, formes et images d’une version, et ne peuvent pas changer une publication programmée qui contient du code.
- Le message affiché quand un thème a changé entre-temps parle aussi des publications programmées.
- Deux nouvelles tables, créées par la migration `v1025`. Ce que chaque thème montre aujourd’hui devient sa première version. Les thèmes, leurs brouillons et leurs périodes ne changent pas.
- À faire après la mise à jour : vider le cache de phpBB, puis désactiver et réactiver l’extension, ce qui ne perd rien. Avant de vider le cache, l’atelier ne fonctionne pas ; avant de réactiver l’extension, il fonctionne sans ces deux nouveautés. Le forum n’est touché à aucun moment, sauf qu’il s’affiche sans thème entre la désactivation et l’activation.

## 1.0.24

Deuxième étape de la nouvelle interface (issue #97) : les paramètres s’ouvrent d’un clic sur le forum, et les images ont leur place dans l’atelier.

- **Cliquer sur le forum pour le modifier** : dans l’aperçu, un clic sur le logo, un titre, une ligne, une icône, un message ou un bouton ouvre ses paramètres. La partie sous le curseur est entourée et porte son nom ; « Au même endroit » propose celles qui l’entourent.
- **« Modifier » ou « Parcourir »** : deux boutons au-dessus de l’aperçu, pour choisir entre modifier et suivre les liens. Les formulaires qui écrivent sur le forum ne partent plus depuis l’aperçu.
- **Le logo et les icônes sont dans l’atelier**, chacun dans sa rubrique, avec les mêmes possibilités qu’avant : importer, retoucher, recolorer toutes les icônes d’un groupe, revenir à l’original. Chaque image se voit aussitôt sur le forum, s’enregistre toute seule dans le brouillon, et suit « Annuler », « Rétablir » et la liste des modifications.
- Une image trop lourde ou trop grande est réduite toute seule, et un fichier SVG est accepté : le navigateur le convertit en PNG.
- L’éditeur d’image garde l’image visible pendant les retouches ; il s’utilise aussi au téléphone.
- Une image qui n’est plus utilisée reste un jour sur le serveur, pour que « Annuler » puisse la rendre, puis elle est supprimée.
- Retiré : l’onglet « Images », que l’atelier remplace. Son ancienne adresse ouvre l’atelier. Les images des thèmes existants, brouillons compris, ne changent pas.
- À faire après la mise à jour : vider le cache de phpBB. D’ici là, l’onglet « Atelier » ne fonctionne pas ; le reste fonctionne. Il n’est pas nécessaire de publier de nouveau les thèmes.

## 1.0.23

Première étape de la nouvelle interface, choisie par Bryx (issue #97) : l’**atelier** prend la place de l’onglet « Couleurs ».

- **Le forum à côté de ses paramètres**, en pleine fenêtre : chaque changement se voit aussitôt, en largeur d’ordinateur, de tablette ou de téléphone, et l’on navigue dans l’aperçu comme sur le forum.
- **Un seul brouillon, enregistré tout seul** : plus de bouton « Enregistrer ». Annuler et rétablir, au clavier aussi.
- **Un seul bouton « Publier »**, avec la liste des modifications en attente, images et code compris ; chacune peut être annulée. Une erreur dans un template bloque toute la publication.
- **Deux couleurs suffisent** : toutes les autres suivent la couleur principale et la couleur d’accent, sauf celles choisies à la main, qui peuvent redevenir automatiques.
- **Nouveaux paramètres** : largeur du forum, coins arrondis des blocs, des boutons et des avatars, espace du titre, espace entre les lignes des listes.
- Les thèmes existants, leurs brouillons et les fichiers exportés gardent exactement leurs couleurs.
- Deux administrateurs ne peuvent pas écraser le travail l’un de l’autre. Après une coupure de la connexion ou la fin de la session, les changements en cours sont repris.
- Retiré : l’onglet « Couleurs » et sa palette rapide, que l’atelier remplace. Les onglets Images, CSS, JavaScript et Templates ne changent pas.
- Pour les développeurs : l’événement `bryxfr.theme.settings_css` reçoit toutes les couleurs du thème, y compris celles qui sont calculées.
- À faire après la mise à jour : vider le cache de phpBB. D’ici là, l’onglet « Atelier » affiche une erreur ; le reste fonctionne. Il n’est pas nécessaire de publier de nouveau les thèmes.

## 1.0.22

- **Le thème s’applique à toutes les pages** du forum (issue #98) :
  - fenêtres simples, où il manquait : tous les smileys, « Trouver un membre », whois d’un visiteur ;
  - pages affichées quand phpBB refuse un visiteur : forum désactivé ou surchargé, bannissement, mot de passe à changer. Les fichiers d’un thème sont maintenant envoyés avant l’ouverture de la session ;
  - éléments qui gardaient les couleurs de prosilver : panneaux de l’utilisateur et de modération, messages privés, tableaux, formulaires et boutons, pagination, menus déroulants, sondages, pièces jointes, fenêtres d’alerte ;
  - la police choisie s’applique aussi aux titres des forums et des sujets, aux listes, aux boutons et à la FAQ.
- L’aperçu de l’onglet « Couleurs » montre les mêmes règles que le forum, police comprise.
- Les pages « Imprimer » gardent leur feuille de style, faite pour le papier.
- À faire après la mise à jour : vider le cache de phpBB. Il n’est pas nécessaire de publier de nouveau le thème.

## 1.0.21

- **Activation et désactivation automatiques** : nouvel onglet « Programmation », où un fondateur choisit un thème, une date et une heure de début et de fin, et une répétition chaque année si besoin. Le thème habituel revient ensuite tout seul (issue #93).
- Une période sans fin change le thème habituel à la date de début ; une période sans début commence tout de suite. Quand deux périodes se croisent, celle qui a commencé en dernier passe avant.
- La liste des thèmes indique le thème programmé, le thème habituel et la prochaine date de chaque thème. Le thème habituel ne peut plus être supprimé pendant qu’un autre prend sa place.
- Migration `v1021` : entrée `bryxfr_theme_schedule`, retirée avec les données de l’extension. À faire après la mise à jour : vider le cache de phpBB, puis désactiver et activer l’extension une fois. L’onglet apparaît dès que le cache est vidé.

## 1.0.20

- **Exporter un thème** : un bouton sur chaque ligne de la liste enregistre tout le thème dans un seul fichier `.json` : couleurs, police, tailles, images (fond de la page et icône de l’onglet compris), feuilles de style, scripts et leurs options, templates, versions publiées et brouillons (issue #92).
- **Importer un thème**, pour les fondateurs : dans un nouveau thème, ou à la place du contenu d’un thème existant, qui garde son nom. Le remplacement demande une confirmation, qui prévient quand le thème est actif.
- Le fichier est entièrement vérifié avant toute écriture, avec les limites de l’éditeur. Un contenu incorrect fait refuser le fichier en nommant l’élément ; ce que le forum n’a pas est laissé de côté et signalé.
- Corrigé : un nom de thème avec un emoji provoquait une erreur générale.
- Sur un écran étroit, les boutons de la liste des thèmes passent à la ligne au lieu d’être coupés.
- À faire après la mise à jour : vider le cache de phpBB. D’ici là, l’export et l’import n’apparaissent pas ; le reste fonctionne.

## 1.0.19

- Menu « Bryxfr » de l’administration : Mode nuit (Night Mode) passe avant Publicités (Advertisements), au lieu d’être en dernier (issue #89).
- Migration `v1019_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range tout le menu.

## 1.0.18

- Les couleurs d’un thème suivent Night Mode (1.0.9 ou plus récent) : les règles du thème lisent ses propriétés CSS `--bryxfr-theme-*`, et Night Mode leur donne une valeur de nuit. En mode jour, rien ne change (issue #87).
- Nouvel événement PHP `bryxfr.theme.settings_css`, pour ajouter des règles aux couleurs d’un thème avant l’écriture de sa feuille de style.

## 1.0.17

- Le menu, la page d’administration et la permission s’appellent « Éditeur de thèmes du forum » en français, au lieu de « Éditeur de thèmes ». Rien ne change en anglais (issue #88).
- Menu « Bryxfr » de l’administration : Outils des membres (Member Toolkit) passe avant Outils des posts (Post Toolkit), et Whois reste à la fin (issue #88).
- Migration `v1017_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range tout le menu.

## 1.0.16

- Catégorie « Bryxfr » de l’administration rangée dans l’ordre choisi par Bryx, au lieu de l’ordre alphabétique (issue #86) : SEO Suite, Menu du site, Panneau d’accueil, Sondages automatiques, Éditeur de thèmes, Remise à zéro du forum, Post Toolkit, Publicités, Corbeille, puis Member Toolkit et Whois. L’ordre ne dépend ni de la langue, ni de l’ordre d’activation.
- Migration `v1016_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range toute la catégorie.

## 1.0.15

- Le texte de l’en-tête est lisible avec les 24 modèles et avec la palette rapide : le fond de l’en-tête est légèrement assombri quand ni le blanc ni le gris foncé n’y sont lisibles (Lagon, Turquoise, Mandarine, Corail et Lavande). Un thème déjà enregistré ne change pas : cliquez de nouveau sur son modèle pour l’appliquer (issue #85).
- Les titres de section, les liens des messages, le texte et les lignes des listes, les onglets et le menu du panneau de l’utilisateur suivent les couleurs du thème. Ils restaient bleus.
- La couleur « Liens » s’appelle « Liens et titres de section ».

## 1.0.14

- La couleur « texte des champs » s’applique aussi au texte du message en cours de rédaction, qui restait gris foncé, illisible sur un thème sombre (issue #82).

## 1.0.13

- Le menu, la page d’administration et la permission s’appellent « Éditeur de thèmes » en français (issue #81).

## 1.0.12

- Textes français et anglais revus : un seul vocabulaire dans toutes les extensions, celui du pack français de phpBB, et des explications plus claires (issue #81).
- Typographie française : espaces insécables devant les signes doubles et à l’intérieur des guillemets.
- Un thème « en service » devient « actif », comme un style de phpBB, et « Modèles de design » devient « Modèles de couleurs ».
- Le panneau de recherche de l’éditeur de code, qui restait en anglais, suit la langue de l’administrateur.

## 1.0.11

- La barre d’onglets est sur toutes les pages de Theme Editor, dès la liste des thèmes, qui devient l’onglet « Thèmes ». Depuis la liste, les autres onglets ouvrent le thème en service ; « Modifier » ouvre celui de sa ligne. Le lien « Retour » des pages d’un thème, qui menait à la liste, est retiré (issue #80).
- Pages CSS, JavaScript et Templates : les filtres de la liste sont des boutons, avec le filtre choisi bien visible (issue #80).

## 1.0.10

- Onglets de la page d’administration redessinés : barre de boutons, onglet ouvert bien visible, survol, contour au clavier et icônes ; sur téléphone, l’icône passe au-dessus du nom et tous les onglets restent visibles (issue #79).

## 1.0.9

- Pages de l’ACP à la présentation commune des extensions bryxfr : mêmes onglets, cartes et boutons (issue #78). Les thèmes et leurs brouillons ne changent pas.
- Page des templates : l’explication sur les événements de template montre de nouveau leur écriture (`<!-- EVENT … -->`), que le navigateur masquait.
- Correction : la touche Entrée dans un nom de thème enregistre ce nom ou crée le thème, au lieu de mettre un autre thème en service ou de dupliquer le premier.

## 1.0.8

- Les feuilles de style, les scripts et les images des thèmes ne sont plus gardés que par les navigateurs (`Cache-Control: private`) : phpBB peut joindre des cookies de session à la réponse, qu’un cache partagé (CDN, proxy) ne doit pas redonner à d’autres visiteurs (issue #77). Les durées ne changent pas.

## 1.0.7

- Mentions de Night Mode retirées, l’extension étant supprimée du dépôt. Aucun changement de fonctionnement (issue #64).

## 1.0.6

- Onglet Images : le champ « Ou adresse » est retiré, une image se remplace par l’envoi d’un fichier ou avec l’éditeur d’image. Les images déjà réglées par leur adresse `https` restent affichées jusqu’à leur remplacement (issue #63).

## 1.0.5

- Mode nuit : les couleurs du thème sont chargées avant la feuille de Night Mode, qui choisit donc les couleurs de l’apparence sombre. Une couleur de lien foncée rendait les liens illisibles la nuit. Les images remplacées gardent la priorité, et l’aperçu en direct suit le même ordre (issue #62).
- Le journal d’administration inscrit le nom des pages de l’extension à l’activation et à la suppression des données, au lieu de leur clé de langue (`ACP_BRYXFR_…`). Les entrées déjà écrites ne changent pas (issue #62).

## 1.0.4

- Catégorie « Bryxfr » de l’ACP rangée par ordre alphabétique des noms affichés, dans la langue par défaut du forum (sans tenir compte des majuscules ni des accents). Les pages d’une même extension restent ensemble. Toute la catégorie est triée à chaque installation d’une extension bryxfr : l’ordre ne dépend plus de l’ordre d’installation.
- Migration `v104`.

## 1.0.3

- Pages de l’ACP rangées dans la catégorie « Bryxfr » de l’onglet Extensions, commune aux extensions bryxfr : la première extension installée la crée, la dernière désinstallée la retire. Lien du menu « Theme Editor ».
- Retour arrière : la catégorie propre à l’extension est rétablie.
- Migration `v103`.

## 1.0.2

- Nouvel éditeur par ressources (issue #39) : les couleurs, les images, chaque feuille de style, chaque script et chaque template ont leur propre brouillon, publié, abandonné ou ramené à l’original séparément ; un enregistrement concurrent est refusé au lieu d’écraser le travail d’un autre administrateur.
- Onglets Couleurs, Images, CSS, JavaScript et Templates pour chaque thème, aperçu en direct de vraies pages du forum sous chaque formulaire.
- 24 modèles de design (Océan à Chocolat) en plus de prosilver ; 25 couleurs ; tailles du texte des listes, des messages et du titre.
- Remplacement de toutes les images de prosilver utilisées par ses feuilles de style et ses templates, par fichier, adresse https ou éditeur d’image dans le navigateur ; recoloration d’un groupe d’icônes.
- Feuilles de style et scripts : éditeur CodeMirror 6 intégré, options par fichier (titre, rôles, pages, désactivé), filtres, téléchargement, retrait de la publication.
- Templates rangés par groupe avec description, analyse avant publication et signalement des événements de template manquants.
- Migrations `v102` (table `phpbb_bryxfr_theme_data`, conversion des données de la 1.0.1, nouveaux modules ACP) et `v102_columns` (retrait des anciennes colonnes et réglages). La taille du texte des pages de la 1.0.1 n’est pas reprise.
- La suppression des données retire aussi l’entrée de cache de l’extension.

## 1.0.1

- Nouvelle page **Templates, CSS et JavaScript** par thème, réservée aux fondateurs (issue #32).
- Templates : remplacement des templates de prosilver (copie de l’original au départ), compilation avant enregistrement avec la ligne de l’erreur, dossier de templates nommé selon le contenu et placé en tête du chemin des templates pour prosilver et ses styles enfants.
- Feuilles de style et scripts : plusieurs fichiers nommés par thème, chargés dans l’ordre alphabétique et compilés dans la feuille de style et le script du thème.
- Chaque fichier peut être modifié, activé, désactivé et supprimé ; 50 fichiers de chaque sorte au plus par thème.
- Brouillon, aperçu, publication et abandon depuis la nouvelle page ; code commun avec l’éditeur.
- Le CSS et le JavaScript supplémentaires de la 1.0.0 deviennent `custom.css` et `custom.js`.
- Migration `v101` : réglage `bryxfr_theme_templates`, suppression des dossiers de templates avec les données.

## 1.0.0

- Plusieurs thèmes, un en service, un thème principal non supprimable ; création depuis prosilver ou par copie, renommage, duplication, mise en service et suppression réservés aux fondateurs.
- Ambiances, palette calculée à partir d’une couleur principale et d’une couleur d’accent, 24 couleurs modifiables avec contrôle du contraste WCAG.
- Police, tailles du texte, logo, fond de page et icône du site (PNG, JPEG, GIF, WebP).
- CSS et JavaScript supplémentaires réservés aux fondateurs.
- Brouillons, aperçu sur le forum visible seulement par l’administrateur qui le demande, publication et abandon.
- Feuille de style et script compilés dans `files/bryxfr_theme/` avec empreinte de contenu, servis par la route `/theme/file/{name}`, ajoutés seulement à prosilver et à ses styles enfants.
- Permission `a_bryxfr_theme`, journal d’administration.
