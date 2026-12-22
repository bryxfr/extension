# Journal des modifications

## 1.0.4

- Extension reprise par BBCode Box 1.1.7, avec ses données et ses réglages : elle ne peut plus être activée une fois la reprise faite. Dernière version avant son retrait du dépôt.

## 1.0.3

- Correction : la suppression des données retire aussi les e-mails de notification de mention déjà envoyés, que phpBB garde dans sa table `notification_emails`.

## 1.0.2

- Mentions affichées avec le pseudo actuel et la couleur du membre (issue #43).
- Membre qui a l’auteur en ennemi jamais averti.
- Notification marquée lue avec le sujet, le forum ou tout le forum.
- Suggestions avec l’avatar des membres ; suggestions aussi dans le mode BBCode de l’éditeur visuel SCEditor.

## 1.0.1

- La suppression des données vide aussi le cache du forum, où l’extension gardait des données (issue #22).

## 1.0.0

- `@pseudo` et `@"pseudo avec espaces"` deviennent des liens vers les profils des membres existants, hors citations, code, liens et images.
- Suggestions de membres pendant la frappe dans l’éditeur, les messages privés et la réponse rapide, au clavier ou à la souris.
- Notification « Mentionné par … » sur le forum et par e-mail, avec mise à jour à la modification, à l’approbation et à la suppression des messages.
- Limites de membres mentionnés par message et de membres avertis par heure, nombre de caractères avant les suggestions et nombre de suggestions réglables dans l’ACP.
- Permission `u_bryxfr_mentions`.
