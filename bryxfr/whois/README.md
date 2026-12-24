# Whois (bryxfr/whois)

Recherche Whois moderne (RDAP) d’un nom de domaine ou d’une adresse IP, pour les administrateurs et les modérateurs.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur, extensions PHP cURL et JSON (intl conseillée pour les noms de domaine accentués).
- Le serveur doit pouvoir joindre en HTTPS `data.iana.org` et les serveurs RDAP des registres.

## Installation

1. Copier l’extension dans `ext/bryxfr/whois/`.
2. Dans le panneau de contrôle d’administration, Personnalisation › Gérer les extensions : activer **Whois**.
3. Extensions › Bryxfr › **Whois** : limites par heure (permission `a_server`).

## Fonctionnement

- Page `/whois` (`app.php/whois` sans réécriture des adresses) : saisir un nom de domaine (`exemple.fr`, `www.exemple.fr`, une adresse web complète avec ou sans port, un nom accentué) ou une adresse IPv4 / IPv6.
- Le serveur RDAP du registre est trouvé dans les fichiers d’amorçage de l’IANA (gardés en cache un jour). Pour un nom d’hôte que le registre ne connaît pas ou n’accepte pas (`www.exemple.fr`), les deux domaines parents sont essayés.
- Domaine : identifiant, état, DNSSEC, dates d’enregistrement, d’expiration et de modification, serveurs de noms, contacts publiés (bureau d’enregistrement, signalement d’abus…).
- Adresse IP : nom et identifiant du réseau, plage, réseaux CIDR, type, pays, réseau parent, dates, contacts (propriétaire, signalement d’abus…).
- Un résumé en texte brut, prêt à copier et dans la langue de l’utilisateur, accompagne chaque fiche, avec l’adresse RDAP d’origine.
- Lien **Whois** dans les liens rapides de la barre de navigation, pour les utilisateurs qui ont accès à la page.
- Les liens Whois de phpBB ouvrent cette page au lieu de la recherche Whois d’origine (port 43, souvent fermé chez les hébergeurs) : « Qui est en ligne », détail d’un message du panneau de contrôle de modération (adresse du message et autres adresses de l’auteur), fiche d’un membre dans l’administration.
- Dans les journaux de l’administration et de la modération, l’adresse IP de chaque entrée devient un lien vers cette page.
- Un bouton **Copier** copie le résumé en texte brut (navigateurs qui permettent l’accès au presse-papiers).

## Sécurité

- Seul HTTPS est utilisé, y compris pour les redirections (trois au maximum) ; délai de dix secondes ; réponse limitée à 1 Mio.
- Les adresses privées, locales et réservées (partagées par les opérateurs, d’exemple, de test, multicast) ne sont jamais envoyées aux registres, même écrites comme une adresse IPv6 (`::ffff:192.168.1.1`).
- La recherche ne part que d’une page ouverte depuis le forum ou en tapant son adresse. Un lien posé sur un autre site ne fait que remplir le formulaire, et une image dans un message ne fait rien : ils ne peuvent pas épuiser les recherches d’un modérateur.
- Les textes reçus des registres sont nettoyés et échappés avant affichage.
- Limites par heure : 30 recherches par utilisateur et 300 pour tout le forum par défaut. Les résultats déjà en cache (six heures) ne sont pas comptés.

## Permissions

- Administrateurs (toute permission `a_`) et modérateurs (toute permission `m_`, globale ou locale) : accès toujours permis.
- `u_bryxfr_whois` (onglet Divers des permissions utilisateur) : à accorder pour ouvrir la page à d’autres utilisateurs. Elle n’est accordée à personne à l’installation.

## Noms

- Route `bryxfr_whois_lookup`, script `styles/all/template/whois.js`, paramètres `bryxfr_whois_user_limit` et `bryxfr_whois_board_limit`, permission `u_bryxfr_whois`, entrées de cache `_bryxfr_whois_*`.

## Désactivation et suppression des données

- La désactivation retire la page et rend aux liens Whois leur comportement d’origine. La suppression des données retire les paramètres et la permission, et vide le cache du forum, où l’extension gardait ses résultats et ses compteurs.

## Limites

- Les registres masquent souvent les coordonnées des particuliers (RGPD) : seules les données publiées apparaissent.
- Quelques extensions de domaine n’ont pas encore de serveur RDAP : la page l’indique.
- Les liens Whois de la fiche d’un membre dans l’administration et des autres adresses d’un auteur dans le panneau de contrôle de modération sont réécrits par un petit script, faute d’événement de phpBB : sans JavaScript, ils gardent leur comportement d’origine.
