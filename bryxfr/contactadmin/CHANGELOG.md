# Journal des modifications

## 1.0.0

- Page de contact `/contactadmin` pour les invités et les membres, qui remplace le formulaire de contact de phpBB (lien « Nous contacter » et `memberlist.php?mode=contactadmin`).
- Formulaire : nom et adresse e-mail (invités), motif choisi dans une liste réglable, sujet, message, case de consentement liée à la politique de confidentialité, confirmation visuelle de phpBB pour personne, les invités ou tout le monde.
- Contrôles : jeton de formulaire, adresse e-mail vérifiée par phpBB (bannissements compris), longueurs, limite de messages par heure et par adresse IP ou par membre.
- Envoi par e-mail (administrateurs, adresse de contact du forum ou fondateurs, avec « Répondre à » vers l’expéditeur), par message privé ou en sujet dans un forum choisi, au nom d’un compte choisi ; repli sur l’e-mail et alerte dans le journal des erreurs, au plus une fois par heure, si l’envoi choisi est impossible.
- Journal des demandes dans l’ACP (Extensions › Contact Admin › Demandes), suppression des demandes cochées, purge quotidienne après la durée de conservation.
