# Journal des modifications

## 1.0.1

- La suppression des données vide aussi le cache du forum, où l’extension gardait des données (issue #22).

## 1.0.0

- Page de recherche `/whois` : nom de domaine ou adresse IPv4 / IPv6, interrogation RDAP du registre compétent (fichiers d’amorçage de l’IANA), fiche lisible et résumé à copier.
- Réservée aux administrateurs, aux modérateurs et aux utilisateurs ayant la permission `u_bryxfr_whois`.
- Saisie contrôlée, adresses privées et réservées refusées, HTTPS uniquement, limites par utilisateur et par forum, résultats en cache six heures.
- Liens Whois de « Qui est en ligne » et du détail d’un message dans le MCP dirigés vers la nouvelle page.
