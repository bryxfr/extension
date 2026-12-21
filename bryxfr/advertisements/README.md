# Advertisements (bryxfr/advertisements)

Affiche des blocs d’annonces Google AdSense ou des publicités image à des emplacements de l’index, des forums et des sujets, avec des options pour les masquer aux membres ou à certains groupes.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur.
- Pour AdSense : un compte Google AdSense, son identifiant d’éditeur et des blocs d’annonces display.

## Installation

1. Copier l’extension dans `ext/bryxfr/advertisements/`.
2. ACP › Personnaliser › Gestion des extensions : activer **Advertisements**.
3. ACP › Extensions › Advertisements › Réglages. Rien ne s’affiche tant qu’aucun emplacement n’est réglé.

## Emplacements

| Emplacement | Pages |
|---|---|
| Haut de page | index, forums, sujets |
| Bas de page | index, forums, sujets |
| Après le premier message | sujets, après le premier message de chaque page quand un autre message suit |
| Dans les listes de sujets | forums, tous les N sujets (de 1 à 50, 5 par défaut) |

Chaque emplacement reçoit, au choix :

- **un bloc AdSense** : identifiant du bloc (chiffres seulement), avec l’identifiant d’éditeur `ca-pub-` suivi de 16 chiffres. Le script AdSense n’est chargé qu’une fois, et seulement sur les pages qui ont un bloc AdSense ;
- **une image** : adresse HTTPS (ou du site, commençant par `/`), image facultative pour les écrans de 700 pixels de large au plus, lien facultatif (ouvert dans un nouvel onglet, marqué `sponsored`) et description de l’image.

Les publicités ne s’affichent jamais sur les pages de connexion (y compris le mot de passe d’un forum), dans l’ACP, dans les réponses AJAX ni dans la version imprimable d’un sujet ; elles sont masquées à l’impression.

## Public

- **Afficher aux membres** : non pour réserver les publicités aux invités.
- **Masquer pour ces groupes** : les membres d’un groupe choisi ne voient jamais de publicité (le groupe Invités masque aussi les publicités aux invités).
- **Avis aux bloqueurs de publicité** (non par défaut) : quand le script AdSense est bloqué, un petit avis invite à autoriser la publicité ; fermé, il ne revient pas avant une semaine.

Le consentement des visiteurs (RGPD) se règle dans le compte AdSense, avec son message de consentement.

## Noms

- Réglages `bryxfr_advertisements_enabled`, `bryxfr_advertisements_client`, `bryxfr_advertisements_members`, `bryxfr_advertisements_hide_groups`, `bryxfr_advertisements_list_every` et `bryxfr_advertisements_adblock`, `config_text` `bryxfr_advertisements_slots` (JSON), module ACP `ACP_BRYXFR_ADVERTISEMENTS`.

## Désactivation et suppression des données

- La désactivation retire toutes les publicités et le module ACP. La suppression des données retire les réglages.

## Limites

- Les emplacements sont prévus pour prosilver et les styles qui en héritent.
- Pas de statistiques d’affichage ni de clics : celles d’AdSense restent dans le compte AdSense.
