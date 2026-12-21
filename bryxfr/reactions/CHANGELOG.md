# Journal des modifications

## 1.0.0

- Six réactions par émoji sous les messages, une par membre et par message, ajoutées, changées ou retirées sans recharger la page (et sans JavaScript).
- Compteurs avec les noms des derniers membres au survol, liste paginée « Qui a réagi ? » filtrable par réaction.
- Encadré « Messages les plus appréciés » sur la première page des longs sujets, gardé en cache.
- Notification à l’auteur du message, une par message, renouvelée à chaque réaction.
- Règles : membres inscrits avec la permission `u_bryxfr_reactions`, pas sur ses propres messages, messages approuvés, sujets et forums verrouillés réservés aux modérateurs, limite par minute.
- Événement `bryxfr.reactions.reaction_after` pour les autres extensions.
- Effacement des réactions avec les messages, les sujets et les membres supprimés.
