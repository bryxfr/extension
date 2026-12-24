# Advertisements (bryxfr/advertisements)

Affiche des blocs d’annonces Google AdSense ou des publicités image à des emplacements de l’accueil du forum, des forums et des sujets, avec des options pour les masquer aux membres ou à certains groupes, et un message aux visiteurs qui les bloquent.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur.
- Pour AdSense : un compte Google AdSense, son identifiant d’éditeur et des blocs d’annonces display.

## Installation

1. Copier l’extension dans `ext/bryxfr/advertisements/`.
2. Dans le panneau de contrôle d’administration, Personnalisation › Gérer les extensions : activer **Advertisements**.
3. Extensions › Bryxfr › Publicités. Rien ne s’affiche tant qu’aucun emplacement n’est réglé.

## Emplacements

| Emplacement | Pages |
|---|---|
| Haut de page | accueil du forum, forums, sujets |
| Bas de page | accueil du forum, forums, sujets |
| Après le premier message | sujets, après le premier message de chaque page quand un autre message suit |
| Dans les listes de sujets | forums, tous les N sujets (de 1 à 50, 5 par défaut) |

Chaque emplacement reçoit, au choix :

- **un bloc AdSense** : identifiant du bloc (chiffres seulement), avec l’identifiant d’éditeur `ca-pub-` suivi de 16 chiffres. Le bloc a une taille fixe selon la largeur de l’écran (320 × 100, 468 × 60 ou 728 × 90), réservée dès l’affichage : la page ne bouge pas. Les blocs hors du haut de page ne sont demandés qu’à 300 pixels de l’écran. Un bloc que Google laisse vide reste invisible ;
- **une image** : fichier PNG, JPEG, GIF ou WebP envoyé depuis l’administration (2 Mio et 4000 pixels par côté au maximum), image facultative pour les écrans de 700 pixels de large au maximum, lien facultatif (ouvert dans un nouvel onglet, marqué `sponsored`) et description de l’image, lue par les lecteurs d’écran (« Publicité » si elle est vide et que l’image porte un lien). Sa place, 400 pixels de haut au maximum, est réservée pendant son chargement.

Les publicités ne s’affichent jamais sur les pages de connexion (y compris le mot de passe d’un forum), dans l’administration, dans les réponses AJAX ni dans la version imprimable d’un sujet ; elles sont masquées à l’impression.

## Public

- **Afficher aux membres** : non pour réserver les publicités aux invités.
- **Masquer pour ces groupes** : les membres d’un groupe choisi ne voient jamais de publicité (le groupe Invités masque aussi les publicités aux invités).

## Bloqueurs de publicité

L’onglet **Bloqueurs de publicité** active un bandeau, désactivé par défaut, en haut de chaque page du forum pour les visiteurs dont le navigateur bloque la publicité. Le forum reste entièrement utilisable.

- **Pour qui** : les invités qui voient les publicités, et les membres si l’option est activée. Jamais les robots, les groupes masqués, les pages de connexion, la version imprimable ni un forum sans publicité.
- **Message** : texte simple de 500 caractères au maximum, sinon le message par défaut dans la langue du visiteur. Fermé, il ne revient pas avant 7 jours.
- **Aperçu** : l’accueil du forum avec le message, pour un administrateur seulement (`index.php?bryxfr_support=1`).
- **Politique de confidentialité** : une partie « Publicité » s’ajoute en bas de la page de phpBB, avec seulement ce que le forum fait (AdSense, images, comptage, bloqueurs). Le lien « Pourquoi de la publicité ? » y mène.

Un bloqueur est reconnu à l’un de ces signes :

| Signe | Pages |
|---|---|
| un échantillon qui porte des noms de publicité courants est masqué, alors que le même, avec un nom neutre, ne l’est pas (si le forum utilise AdSense) | toutes |
| le message de consentement ou le script de Google est refusé | celles qui ont un bloc AdSense |
| une image publicitaire est refusée ou masquée | celles qui ont une image |

Un fichier qui ne se charge pas est demandé une seconde fois : une connexion lente ou coupée, une erreur du serveur ou un fichier absent ne comptent pas comme un blocage. Le résultat reste dans le navigateur : rien n’est envoyé au forum, et seule l’heure de fermeture du message est conservée, dans le stockage local du navigateur (`bryxfr_ads_notice`).

Les noms de l’échantillon (`support.js`) viennent des listes EasyList et AdGuard. S’ils en disparaissent un jour, les choisir à nouveau dans ces listes.

## Consentement (RGPD)

Avant tout accord, seul le message de consentement de Google (gestionnaire TCF de « Confidentialité et messages », réglé dans le compte AdSense) est chargé. Le script AdSense n’est chargé qu’après l’accord du visiteur au stockage sur l’appareil (finalité 1) pour Google (fournisseur 755), ou quand le RGPD ne s’applique pas au visiteur. Si l’accord est retiré, aucune nouvelle annonce n’est demandée et les blocs redeviennent invisibles. Si une autre extension charge déjà AdSense sur la page, elle garde la main.

## Statistiques des images

Avec **Compter les affichages et les clics des images** (non par défaut), chaque publicité image compte :

- un affichage quand l’image est chargée et que la moitié en a été à l’écran (envoi sans cookie, qui n’ajoute pas d’invité à « Qui est en ligne ») ;
- un clic quand son lien est suivi : le lien passe par le forum (`/advertisements/click/{emplacement}`), qui renvoie vers l’adresse réglée. Une page qui chargerait cette adresse sans l’ouvrir, comme l’image d’un message, ne compte pas de clic.

Seul un nombre par emplacement augmente : rien n’est gardé sur le visiteur, et les robots ne sont pas comptés. Le tableau de l’administration donne affichages, clics et taux de clics, avec un bouton pour remettre les compteurs à zéro.

## Fichiers envoyés

- Les images sont vérifiées par les classes d’envoi de phpBB, puis enregistrées sous un nom aléatoire dans `files/bryxfr_advertisements/`, hors du dossier de l’extension : une mise à jour de l’extension n’y touche pas. Un fichier remplacé ou supprimé est effacé.
- Le dossier `files/` reste fermé : les images sont servies par la route `/bryxfr/visual/{fichier}`, et gardées un an par les navigateurs.
- Une adresse d’image réglée avant la version 1.0.5 reste affichée jusqu’à son remplacement.

## Noms

- Paramètres `bryxfr_advertisements_enabled`, `bryxfr_advertisements_client`, `bryxfr_advertisements_members`, `bryxfr_advertisements_hide_groups`, `bryxfr_advertisements_list_every`, `bryxfr_advertisements_adblock`, `bryxfr_advertisements_adblock_members`, `bryxfr_advertisements_privacy` et `bryxfr_advertisements_stats`, compteurs `bryxfr_advertisements_views_{emplacement}` et `bryxfr_advertisements_clicks_{emplacement}` (paramètres dynamiques), routes `/advertisements/view/{emplacement}` et `/advertisements/click/{emplacement}`, `config_text` `bryxfr_advertisements_slots` (JSON) et `bryxfr_advertisements_message`, cache `_bryxfr_advertisements`, pages d’administration dans la catégorie `ACP_CAT_BRYXFR`, commune aux extensions bryxfr.

## Désactivation et suppression des données

- La désactivation retire toutes les publicités et le module d’administration. La suppression des données retire les paramètres, les compteurs, les emplacements et les images envoyées.

## Limites

- Les emplacements sont prévus pour prosilver et les styles qui en héritent.
- Les statistiques des blocs AdSense restent dans le compte AdSense.
- Un bloc AdSense s’affiche dans tous les forums, y compris ceux qui sont réservés à certains groupes ou protégés par un mot de passe. Comme sur tout site, le script de Google peut lire la page qui le porte : adresse, titres, messages affichés, notifications. Pour l’éviter, masquer la publicité à ces groupes (option « Masquer pour ces groupes »), ou utiliser une image à la place du bloc AdSense.
- Un bloqueur qui refuse les adresses sans masquer d’éléments (paramètre par défaut d’uBlock Origin Lite, blocage par le réseau) n’est reconnu que sur les pages qui ont un bloc AdSense.
- Les images hébergées par le forum ne sont presque jamais bloquées : sur un forum sans AdSense, le message est donc rare.
