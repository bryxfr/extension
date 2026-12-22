# Advertisements (bryxfr/advertisements)

Affiche des blocs d’annonces Google AdSense ou des publicités image à des emplacements de l’index, des forums et des sujets, avec des options pour les masquer aux membres ou à certains groupes.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur.
- Pour AdSense : un compte Google AdSense, son identifiant d’éditeur et des blocs d’annonces display.

## Installation

1. Copier l’extension dans `ext/bryxfr/advertisements/`.
2. ACP › Personnalisation › Gérer les extensions : activer **Advertisements**.
3. ACP › Extensions › Bryxfr › Advertisements. Rien ne s’affiche tant qu’aucun emplacement n’est réglé.

## Emplacements

| Emplacement | Pages |
|---|---|
| Haut de page | index, forums, sujets |
| Bas de page | index, forums, sujets |
| Après le premier message | sujets, après le premier message de chaque page quand un autre message suit |
| Dans les listes de sujets | forums, tous les N sujets (de 1 à 50, 5 par défaut) |

Chaque emplacement reçoit, au choix :

- **un bloc AdSense** : identifiant du bloc (chiffres seulement), avec l’identifiant d’éditeur `ca-pub-` suivi de 16 chiffres. Le bloc a une taille fixe selon la largeur de l’écran (320 × 100, 468 × 60 ou 728 × 90), réservée dès l’affichage : la page ne bouge pas. Les blocs hors du haut de page ne sont demandés qu’à 300 pixels de l’écran. Un bloc que Google laisse vide reste invisible ;
- **une image** : fichier PNG, JPEG, GIF ou WebP envoyé depuis l’ACP (2 Mio et 4000 pixels par côté au plus), image facultative pour les écrans de 700 pixels de large au plus, lien facultatif (ouvert dans un nouvel onglet, marqué `sponsored`) et description de l’image.

Les publicités ne s’affichent jamais sur les pages de connexion (y compris le mot de passe d’un forum), dans l’ACP, dans les réponses AJAX ni dans la version imprimable d’un sujet ; elles sont masquées à l’impression.

## Public

- **Afficher aux membres** : non pour réserver les publicités aux invités.
- **Masquer pour ces groupes** : les membres d’un groupe choisi ne voient jamais de publicité (le groupe Invités masque aussi les publicités aux invités).
- **Message aux visiteurs qui bloquent la publicité** (non par défaut) : quand le script AdSense est bloqué, un petit message invite à autoriser la publicité ; fermé, il ne revient pas avant une semaine.

## Consentement (RGPD)

Avant tout accord, seul le message de consentement de Google (gestionnaire TCF de « Confidentialité et messages », réglé dans le compte AdSense) est chargé. Le script AdSense n’est chargé qu’après l’accord du visiteur au stockage sur l’appareil (finalité 1) pour Google (fournisseur 755), ou quand le RGPD ne s’applique pas au visiteur. Si l’accord est retiré, aucune nouvelle annonce n’est demandée et les blocs redeviennent invisibles. Si une autre extension charge déjà AdSense sur la page, elle garde la main.

## Statistiques des images

Avec **Compter les affichages et les clics des images** (non par défaut), chaque publicité image compte :

- un affichage quand la moitié de l’image a été à l’écran (envoi sans cookie) ;
- un clic quand son lien est suivi : le lien passe par le forum (`/advertisements/click/{emplacement}`), qui renvoie vers l’adresse réglée.

Seul un nombre par emplacement augmente : rien n’est gardé sur le visiteur, et les robots ne sont pas comptés. Le tableau de l’ACP donne affichages, clics et taux de clics, avec un bouton pour remettre les compteurs à zéro.

## Fichiers envoyés

- Les images sont vérifiées par les classes d’envoi de phpBB, puis enregistrées sous un nom aléatoire dans `files/bryxfr_advertisements/`, hors du dossier de l’extension : une mise à jour de l’extension n’y touche pas. Un fichier remplacé ou supprimé est effacé.
- Le dossier `files/` reste fermé : les images sont servies par la route `/bryxfr/visual/{fichier}`, et gardées un an par les navigateurs.
- Une adresse d’image réglée avant la version 1.0.5 reste affichée jusqu’à son remplacement.

## Noms

- Réglages `bryxfr_advertisements_enabled`, `bryxfr_advertisements_client`, `bryxfr_advertisements_members`, `bryxfr_advertisements_hide_groups`, `bryxfr_advertisements_list_every` `bryxfr_advertisements_adblock` et `bryxfr_advertisements_stats`, compteurs `bryxfr_advertisements_views_{emplacement}` et `bryxfr_advertisements_clicks_{emplacement}` (réglages dynamiques), routes `/advertisements/view/{emplacement}` et `/advertisements/click/{emplacement}`, `config_text` `bryxfr_advertisements_slots` (JSON), pages ACP dans la catégorie `ACP_CAT_BRYXFR`, commune aux extensions bryxfr.

## Désactivation et suppression des données

- La désactivation retire toutes les publicités et le module ACP. La suppression des données retire les réglages, les compteurs, les emplacements et les images envoyées.

## Limites

- Les emplacements sont prévus pour prosilver et les styles qui en héritent.
- Les statistiques des blocs AdSense restent dans le compte AdSense.
