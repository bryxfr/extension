# Journal des modifications

## 1.0.30

Suite des corrections (issue #99).

- Le sondage et ses votes restent quand le message est modifié avec un formulaire ouvert avant que le forum quitte la sélection, ou avant que le sujet quitte le forum.
- Un titre de sujet avec beaucoup d’émojis, des mentions de membres ou un exemple de BBCode est accepté, et la question du sondage le reprend sans le couper au milieu d’un émoji.
- **Page de rédaction** : le triangle qui ouvre le sondage automatique est visible, et un choix avec un mot très long n’élargit plus la page sur un téléphone.
- **Administration** : un double-clic sur un bouton n’envoie plus deux fois le même formulaire, et un texte collé à la souris ne fait plus perdre le premier clic sur « Envoyer ». Les pages s’affichent bien dans les langues écrites de droite à gauche.
- **Ligne de commande** : l’activation, la désactivation et la suppression des données vident le cache de phpBB, ce que phpBB ne fait pas. Le forum pouvait afficher une erreur jusque-là.
- `README.md` : descriptions rendues conformes à ce que fait l’extension, et mots du pack français de phpBB.
- Pas de migration. À faire après la mise à jour : vider le cache de phpBB.

## 1.0.29

Corrections (issue #99).

- Un nouveau sujet envoyé sans titre reçoit le message habituel de phpBB et son aperçu, au lieu de l’annonce d’un sondage refusé.
- Un sujet qui a pour titre « 0 » est accepté avec son sondage.
- Sondage refusé par phpBB : une entrée au plus par forum et par heure dans le journal d’administration.
- Pas de migration. À faire après la mise à jour : vider le cache de phpBB.

## 1.0.28

- Menu « Bryxfr » de l’administration : Mode nuit (Night Mode) passe avant Publicités (Advertisements), au lieu d’être en dernier (issue #89).
- Migration `v1_0_28`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range tout le menu.

## 1.0.27

- Menu « Bryxfr » de l’administration : Outils des membres (Member Toolkit) passe avant Outils des posts (Post Toolkit), et Whois reste à la fin (issue #88).
- Migration `v1_0_27`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range tout le menu.

## 1.0.26

- Catégorie « Bryxfr » de l’administration rangée dans l’ordre choisi par Bryx, au lieu de l’ordre alphabétique (issue #86) : SEO Suite, Menu du site, Panneau d’accueil, Sondages automatiques, Éditeur de thèmes, Remise à zéro du forum, Post Toolkit, Publicités, Corbeille, puis Member Toolkit et Whois. L’ordre ne dépend ni de la langue, ni de l’ordre d’activation.
- Migration `v1_0_26`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range toute la catégorie.

## 1.0.25

- Textes français et anglais revus : un seul vocabulaire dans toutes les extensions, celui du pack français de phpBB, et des explications plus claires (issue #81).
- Typographie française : espaces insécables devant les signes doubles et à l’intérieur des guillemets.
- Les « choix » deviennent des « options », comme dans phpBB : « Options du sondage », « Options par utilisateur ».
- L’enregistrement affiche le même message que les pages de phpBB.

## 1.0.24

- Fichiers communs des pages d’administration mis à jour avec les autres extensions (issue #79). Cette page n’a pas d’onglets : rien ne change à l’affichage.

## 1.0.23

- Page de l’ACP à la présentation commune des extensions bryxfr (issue #78). Les réglages ne changent pas.

## 1.0.22

- Le journal d’administration inscrit le nom des pages de l’extension à l’activation et à la suppression des données, au lieu de leur clé de langue (`ACP_BRYXFR_…`). Les entrées déjà écrites ne changent pas (issue #62).

## 1.0.21

- Catégorie « Bryxfr » de l’ACP rangée par ordre alphabétique des noms affichés, dans la langue par défaut du forum (sans tenir compte des majuscules ni des accents). Les pages d’une même extension restent ensemble. Toute la catégorie est triée à chaque installation d’une extension bryxfr : l’ordre ne dépend plus de l’ordre d’installation.
- Migration `v1_0_21`.

## 1.0.20

- Page de l’ACP rangée dans la catégorie « Bryxfr » de l’onglet Extensions, commune aux extensions bryxfr : la première extension installée la crée, la dernière désinstallée la retire. Lien du menu « Sondages automatiques ».
- Retour arrière : la catégorie propre à l’extension est rétablie.
- Migration `v1_0_20`.

## 1.0.19

- Documentation en français : `README.md` et ce journal (issue #17). Aucun changement du code.

## 1.0.18

- La page de l’ACP ne transmet plus de valeur `icon` à `acp_bryxfr_header.html` : l’en-tête ne l’utilisait jamais. Audit de l’extension sur phpBB 3.3.20 : aucun autre changement nécessaire.

## 1.0.17

- Documentation : `README.md` décrit trois comportements voulus : les invités et les membres sans « Peut créer des sondages » reçoivent quand même le sondage ; personne, modérateurs compris, ne peut modifier ni supprimer un sondage dans un forum choisi, y compris les sondages créés à la main avant que le forum soit choisi ; la question du sondage garde son texte quand le titre du sujet est modifié plus tard.

## 1.0.16

- Version minimale de phpBB abaissée à 3.3.0 (`composer.json` et `depends_on()` de `v100`) : les événements utilisés existent depuis 3.1/3.2. `ext::is_enableable()` refuse les forums plus anciens avec le message de phpBB au lieu d’une erreur de migration.

## 1.0.15

- L’écouteur reçoit les services `language`, `log` et `user` au lieu de `global $language`. Les deux textes de la page de rédaction ont leur propre fichier de langue (`posting.php`) ; le fichier de l’ACP n’y est plus chargé. Commentaires du code en anglais, en-têtes de fichiers de phpBB.

## 1.0.14

- Les migrations utilisent l’outil standard `module.add` de phpBB, que le cœur annule lui-même : le trait `db\modules` et les étapes personnalisées sont retirés, ainsi que `revert_data()` de `v100` (il retirait `hs_feature_autopolls_options_translations`, une clé que l’extension n’a jamais créée).

## 1.0.13

- Correction : un émoji dans « Choix disponibles » finissait en erreur SQL sous MySQL. La liste commune et les listes par forum sont encodées avec `utf8_encode_ucr()`, comme phpBB le fait pour les messages.

## 1.0.12

- Une entrée est écrite dans le journal d’administration (`LOG_BRYXFR_AUTOPOLLS_REFUSED`, forum et motifs de phpBB) quand phpBB refuse le sondage automatique d’un nouveau sujet, par exemple après une baisse du nombre maximal d’options de sondage du forum sous la liste enregistrée.

## 1.0.11

- Correction : la question du sondage est aussi bornée en octets (phpBB refuse un titre compilé de plus de 255 octets) : les titres de sujet de 83 caractères japonais ou 100 caractères thaïs reçoivent désormais leur sondage (82 caractères gardés).

## 1.0.10

- Préfixe du fournisseur sur tous les noms (notes de validation de phpBB.com) : réglages `bryxfr_autopolls_*`, module ACP `ACP_BRYXFR_AUTOPOLLS_*`, clés de langue `BRYXFR_AUTOPOLLS_*`, clé de formulaire, journal d’administration `LOG_BRYXFR_AUTOPOLLS_SAVED`, gabarit ACP `acp_bryxfr_autopolls.html`. La migration `v1_0_10` reprend les valeurs des anciens réglages `hs_*`, les retire et renomme le module ACP. Les réglages ne sont plus partagés avec le module autopolls de la plateforme bryxfr/phpbb.
- Correction : la liste des forums est enregistrée dans `config_text` (`bryxfr_autopolls_forum_ids`) : une valeur de config contient 255 caractères et enregistrer environ 70 forums finissait en erreur SQL.

## 1.0.9

- Documentation : `README.md` (prérequis, installation, fonctionnement, permissions, désactivation et suppression des données, limites). Les aides partagées (trait du module ACP, en-tête ACP) restent copiées dans chaque extension exprès, pour qu’aucune extension bryxfr ne dépende d’une autre.

## 1.0.8

- Migration `v101` : le modèle global (`hs_feature_autopolls_options`) est déclaré par une migration ; il n’était créé que par l’ACP. Un modèle existant est gardé.

## 1.0.7

- Une seule règle de validation pour l’ACP et la rédaction (`listener::parse_poll()`, `parse_poll` de phpBB) : le modèle global et le modèle de chaque forum sont contrôlés avec les limites de phpBB (titre, nombre de choix, votes par membre) et refusés dans l’ACP avec les messages de phpBB.

## 1.0.6

- Politique des permissions précisée (issue #6) : le sondage automatique est un réglage du forum choisi par un administrateur et il est créé pour chaque nouveau sujet de ces forums, quel que soit `f_poll` ; le vote, le changement de vote et la modération restent ceux de phpBB. Modifier le premier message garde le sondage enregistré et ses votes (sondage automatique, ou sondage manuel créé avant l’activation) ; vérifié sur phpBB 3.3.20.
- Les clés de configuration `hs_feature_autopolls_*` sont gardées : elles sont partagées avec le module autopolls de la plateforme bryxfr/phpbb.

## 1.0.5

- Correction : la vérification de version de composer.json qui pointait vers le serveur arrêté www.phpbbhost.com est retirée (pas de vérification à distance tant qu’une adresse bryx.fr n’est pas validée).

## 1.0.4

- Correction : l’ACP refuse un modèle de forum qui propose moins de choix que le nombre de votes permis par membre, comme pour le modèle global.

## 1.0.3

- Correction : un nouveau sujet dont le sondage automatique est refusé par phpBB (trop de choix, titre invalide…) n’est plus publié en silence sans sondage : la publication est bloquée avec un message explicite et les motifs de phpBB (`core.posting_modify_submission_errors`).

## 1.0.2

- Correction : la vérification de version de composer.json pointe désormais vers le fichier de cette extension (bryxfr-autopolls.json sur www.phpbbhost.com), comme les autres extensions bryxfr ; phpBB n’est listé que dans soft-require.

## 1.0.1

- Correction : description et nom de composer.json, et ce journal, traduits en anglais.

## 1.0.0

- Sondage pré-rempli pour les nouveaux sujets des forums choisis.
- Options du sondage par forum et aperçu en lecture seule pendant la rédaction.
