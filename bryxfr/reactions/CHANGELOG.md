# Journal des modifications

## 1.0.3

- Extension reprise par Badges and Levels 1.0.4, avec ses données et ses réglages : elle ne peut plus être activée une fois la reprise faite. Dernière version avant son retrait du dépôt (issue #71).

## 1.0.2

- Réactions envoyées par des formulaires (POST) au lieu de liens : un robot ou un préchargement de page ne peut plus réagir. L’adresse devient `/reactions/{id}/react` (POST seulement) ; sans JavaScript, le formulaire fonctionne comme une page ordinaire.
- Boutons avec état `aria-pressed`, focus gardé sur le bouton utilisé après le changement, résultat annoncé aux lecteurs d’écran ; si la réponse est illisible, la page est rechargée sans renvoyer la réaction.
- « Qui a réagi ? » s’ouvre en panneau sous le message, chargé à la première ouverture (derniers membres de chaque réaction, puis le nombre des autres), avec un lien vers la liste complète. Un seul panneau ouvert à la fois, fermé par un clic ailleurs ou Échap.
- Double clic ou requêtes simultanées : la réaction n’est changée qu’une fois (requêtes conditionnées par la réaction lue), sans erreur SQL ; ni notification ni événement quand rien ne change.
- Notification de l’auteur : une notification non lue est mise à jour et remonte en tête de liste ; une notification déjà lue n’est remplacée que par une nouvelle réaction ; elle disparaît quand il ne reste aucune réaction.
- Notification aussi possible par courriel (option du panneau de l’utilisateur, désactivée par défaut comme le veut phpBB), dans la langue du destinataire.
- Pas de réaction pendant le test des permissions d’un autre membre.
- Messages les plus appréciés : extrait du message (citations et contenu masqué retirés), au moins deux réactions, encadré non calculé pour les robots.
- Les notifications d’un message supprimé disparaissent avec ses réactions.
- La suppression des données efface aussi les courriels de notification déjà envoyés gardés par phpBB.
- Suivi : issue #56.

## 1.0.1

- La suppression des données efface aussi les préférences de notification des membres pour le type de l’extension (issue #22).
- La suppression des données vide aussi le cache du forum, où l’extension gardait des données (issue #22).

## 1.0.0

- Six réactions par émoji sous les messages, une par membre et par message, ajoutées, changées ou retirées sans recharger la page (et sans JavaScript).
- Compteurs avec les noms des derniers membres au survol, liste paginée « Qui a réagi ? » filtrable par réaction.
- Encadré « Messages les plus appréciés » sur la première page des longs sujets, gardé en cache.
- Notification à l’auteur du message, une par message, renouvelée à chaque réaction.
- Règles : membres inscrits avec la permission `u_bryxfr_reactions`, pas sur ses propres messages, messages approuvés, sujets et forums verrouillés réservés aux modérateurs, limite par minute.
- Événement `bryxfr.reactions.reaction_after` pour les autres extensions.
- Effacement des réactions avec les messages, les sujets et les membres supprimés.
