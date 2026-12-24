# Board Reset (bryxfr/boardreset)

Remet un forum phpBB dans l’état d’une nouvelle installation, après une sauvegarde vérifiée de ses tables et de ses fichiers.

**Activer l’extension n’efface rien.** La remise à zéro se lance depuis sa page de l’administration, après la sauvegarde et une confirmation.

## Prérequis

- phpBB 3.3.19 ou 3.3.20, et aucune autre version : les données par défaut de phpBB sont livrées avec l’extension (`data/schema_data.txt`), car le dossier `install/` n’existe plus sur un forum installé. À chaque nouvelle version de phpBB, il faut les vérifier puis ajouter la version à `PHPBB_VERSIONS` (`ext.php`).
- MySQL ou MariaDB (pilote `mysqli`), PHP 7.2 ou supérieur.
- Des tables avec un préfixe, et le fichier `store/.htaccess` de phpBB (Apache ou LiteSpeed). Avec un autre serveur web, fermer le dossier `store/` à la main.

## Utilisation

1. Dans le panneau de contrôle d’administration, Personnalisation › Gérer les extensions : activer **Board Reset**.
2. Extensions › Bryxfr › Remise à zéro du forum. La page est réservée aux fondateurs ; elle montre ce qui sera retiré et ce qui restera.
3. « Fermer le forum et créer la sauvegarde ».
4. Choisir de garder ou non les comptes des membres (case cochée au départ), puis taper la phrase demandée et le mot de passe du compte, dans l’heure qui suit. « Annuler et rouvrir le forum » reste possible jusque-là.
5. Garder la page ouverte jusqu’au message de fin, puis se connecter avec le même nom et le même mot de passe.

## Ce que fait la remise à zéro

1. **Sauvegarde des tables**, par l’extracteur de phpBB, celui de Maintenance › Base de données › Sauvegarder. Chaque table est rechargée dans une table provisoire et comparée à l’original (`CHECKSUM TABLE`). La sauvegarde est écrite dans `store/`, là où Maintenance › Restaurer la trouve.
2. **Construction du nouveau forum** dans des tables provisoires, par les tâches de l’installateur de phpBB. L’ancien forum n’est que lu.
3. **Copie des comptes des membres**, si la case est cochée, par étapes de quelques secondes.
4. **Échange des tables** en une seule requête : la base de données la fait en entier ou pas du tout.
5. **Déplacement des fichiers ajoutés** dans `store/boardreset_<date>_<code>/files/`, au même emplacement. Ils ne sont pas effacés : le déplacement ne demande pas de place sur le disque, mais n’en libère pas non plus.
6. **Suppression des anciennes tables.** Les extensions, les styles et les langues restent en place : ils sont à activer ou à installer de nouveau.

La moindre erreur avant l’étape 4 arrête tout et laisse l’ancien forum intact.

| Retiré | Gardé |
|---|---|
| Toutes les tables qui portent le préfixe du forum | Tables sans ce préfixe, et tables d’un autre forum dont le préfixe commence de la même façon (`phpbb_` et `phpbb_test_`) |
| Pièces jointes, avatars, galerie, rangs, émoticônes et icônes ajoutés | Images livrées avec phpBB |
| Données et paramètres des extensions, des styles et des langues | Leurs fichiers (`ext/`, `styles/`, `language/`) |
| Règles des extensions bryxfr dans le `.htaccess` | Les autres lignes du `.htaccess`, `config.php` |
| Cache | Sauvegardes de `store/` |
| Paramètres, permissions, et comptes des membres sans la case | Compte du fondateur (nom, mot de passe, adresse), adresse du forum, cookies, envoi des e-mails |

Le nouveau forum est en anglais, comme phpBB à sa sortie. Le pack français reste dans `language/` : l’installer depuis le panneau de contrôle d’administration, Personnalisation › Langues.

## Comptes des membres

Avec la case « Comptes des membres » :

- **Gardé** : nom, mot de passe, adresse e-mail, date d’inscription, choix de confidentialité (e-mails de masse, messages privés, adresse et présence visibles), date de création du forum et date d’inscription du fondateur.
- **Remis à neuf** : messages à zéro, avatar, signature, profil, groupes, langue, style et fuseau horaire. Les connexions par un service externe (OAuth) sont à refaire.
- **Droits** : tous redeviennent de simples membres, anciens administrateurs, modérateurs et autres fondateurs compris. Seul le fondateur qui lance la remise à zéro reste administrateur.
- **Accès retirés** : un compte inactif le reste, les bannissements en cours (compte, adresse e-mail, adresse IP) sont maintenus. Les nouveaux inscrits et les comptes COPPA gardent leur groupe.
- **Numéros** : chaque membre change de numéro, pour ne pas prendre celui d’un robot du nouveau phpBB. Les liens d’activation déjà envoyés ne marchent plus, une nouvelle demande suffit.
- Les robots et l’invité ne sont pas copiés : ce sont ceux du nouveau phpBB. Le compte de l’Assistant IA ne l’est pas non plus : son extension le crée de nouveau quand elle est activée.

Sans la case, le forum repart avec le seul compte du fondateur, à la date de la remise à zéro.

## Restaurer l’ancien forum

Le fichier `README.txt` du dossier `store/boardreset_…/` reprend ces étapes avec les noms exacts.

1. Fichiers : remettre le contenu de `store/boardreset_…/files/` à la racine du forum, en FTP ou avec le gestionnaire de fichiers de l’hébergeur, fichiers cachés compris.
2. Tables : dans le panneau de contrôle d’administration, Maintenance › Base de données › Restaurer, choisir la sauvegarde.
3. Se reconnecter avec les anciens comptes, puis vider le cache.

Le dossier et la sauvegarde contiennent des données personnelles : les effacer en FTP quand ils ne servent plus.

## En cas d’interruption

- Pendant la sauvegarde ou la construction : l’ancien forum est intact mais fermé. Revenir sur la page d’administration pour continuer ou annuler.
- Après l’échange : le nouveau forum fonctionne déjà. Recharger la page de la remise à zéro la termine (pendant 24 heures). Si cette page est perdue, activer de nouveau l’extension et recommencer : les anciennes tables et les fichiers restants sont repris.
- Désactiver l’extension annule une remise à zéro préparée et rouvre le forum.
- L’annulation attend la fin de l’étape en cours. Si cette étape vient de mettre le nouveau forum en place, il est trop tard : la remise à zéro se poursuit dans sa propre page et la sauvegarde reste dans `store/`.

## Sécurité

- Fondateurs seulement, avec `a_board` et `a_backup`, jeton de formulaire, phrase et mot de passe.
- La remise à zéro est faite par `run.php`, hors de phpBB, puisqu’elle en remplace les tables. Cette page n’obéit qu’à une clé aléatoire donnée par l’administration, valable 10 minutes pour commencer et pour ce seul dossier.
- Le dossier de la remise à zéro a un nom imprévisible et refuse tout accès HTTP. Il ne contient aucun mot de passe ; la sauvegarde des tables contient, comme toute sauvegarde de phpBB, les mots de passe chiffrés.
- Les liens symboliques ne sont jamais suivis. Si l’un des dossiers à nettoyer (`files/`, `images/…`, `store/`) est lui-même un lien vers un dossier hors du forum, la page le cite et la remise à zéro n’est pas proposée. Ce qui se trouve sur un autre disque reste en place et est signalé.

## Limites

- Les fichiers inconnus à la racine du forum, les dossiers d’envoi personnalisés et les fichiers de phpBB modifiés à la main ne sont pas touchés. La page d’administration cite les premiers.
- Une table est sauvegardée en une fois, comme le fait phpBB : une très grosse table peut atteindre la limite de temps de l’hébergeur. Rien n’est alors effacé.
- La restauration de phpBB se fait en une seule requête, avec la même limite.

## Suppression des données

Retire le paramètre `bryxfr_boardreset_job` et la page d’administration. Les sauvegardes de `store/` ne sont jamais effacées.
