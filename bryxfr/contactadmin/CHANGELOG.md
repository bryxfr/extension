# Journal des modifications

## 1.0.4

- Le journal d’administration inscrit le nom des pages de l’extension à l’activation et à la suppression des données, au lieu de leur clé de langue (`ACP_BRYXFR_…`). Les entrées déjà écrites ne changent pas (issue #62).

## 1.0.3

- Catégorie « Bryxfr » de l’ACP rangée par ordre alphabétique des noms affichés, dans la langue par défaut du forum (sans tenir compte des majuscules ni des accents). Les pages d’une même extension restent ensemble. Toute la catégorie est triée à chaque installation d’une extension bryxfr : l’ordre ne dépend plus de l’ordre d’installation.
- Migration `v103`.

## 1.0.2

- Pages de l’ACP rangées dans la catégorie « Bryxfr » de l’onglet Extensions, commune aux extensions bryxfr : la première extension installée la crée, la dernière désinstallée la retire. Liens du menu « Contact Admin » et « Demandes de contact ».
- Retour arrière : la catégorie propre à l’extension est rétablie.
- Migration `v102`.

## 1.0.1

- Suivi des demandes dans l’ACP : état (ouverte, répondue, close), note de l’équipe (3 000 caractères au plus), lien vers la réponse (adresse http(s) ou chemin du forum), date du suivi ; filtres par état avec leur nombre, page de suivi d’une demande, suppression d’une demande ; lien vers le sujet créé pour la demande. Suivis et suppressions inscrits au journal d’administration.
- Invités : adresse e-mail saisie deux fois ; réglages pour vérifier le nom (règles des noms d’utilisateur, nom non pris par un membre) et l’adresse (ni prise par un membre, ni bannie).
- Confirmation visuelle : nombre d’essais réglable (0 pour aucune limite), avec son propre type de confirmation.
- Envoi par e-mail : un membre peut demander une copie de son message.
- Fichier joint (réglage « Permettre un fichier », non par défaut) : un fichier avec une demande envoyée par message privé ou en sujet, pour les utilisateurs qui peuvent y joindre des fichiers ; le fichier appartient au compte d’envoi.
- Événement `bryxfr.contactadmin.submit_before` pour que d’autres extensions vérifient le formulaire.

## 1.0.0

- Page de contact `/contactadmin` pour les invités et les membres, qui remplace le formulaire de contact de phpBB (lien « Nous contacter » et `memberlist.php?mode=contactadmin`).
- Formulaire : nom et adresse e-mail (invités), motif choisi dans une liste réglable, sujet, message, case de consentement liée à la politique de confidentialité, confirmation visuelle de phpBB pour personne, les invités ou tout le monde.
- Contrôles : jeton de formulaire, adresse e-mail vérifiée par phpBB (bannissements compris), longueurs, limite de messages par heure et par adresse IP ou par membre.
- Envoi par e-mail (administrateurs, adresse de contact du forum ou fondateurs, avec « Répondre à » vers l’expéditeur), par message privé ou en sujet dans un forum choisi, au nom d’un compte choisi ; repli sur l’e-mail et alerte dans le journal des erreurs, au plus une fois par heure, si l’envoi choisi est impossible.
- Journal des demandes dans l’ACP (Extensions › Contact Admin › Demandes), suppression des demandes cochées, purge quotidienne après la durée de conservation.
