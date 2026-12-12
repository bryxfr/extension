# Journal des modifications

## 1.0.3

- Restauration : nombres de sujets et de messages des forums recalculés (`sync()` avec `$sync_extra`), l’index et la liste des forums affichent de nouveau les bons totaux.

## 1.0.2

- ACP : page au design des autres extensions bryxfr : légendes avec icône, liste dans le cadre de tableau commun, actions Restaurer et Effacer en icônes (titre et nom accessible), bouton d’envoi avec icône.

## 1.0.1

- Restauration : un échec, validation comprise, affiche une erreur ; rien n’est écrit et l’élément reste dans la corbeille (ni fichiers remis, ni recalcul, ni journal).
- Tables des autres extensions écrites après la validation, au mieux : table ou colonne absente et ligne déjà présente écartées sans annuler la restauration.
- Copie par lots triés sur la clé de chaque table : aucune ligne perdue ni en double.
- Commentaires : écran rangé dans Extensions › Fonctionnalités › Corbeille.

## 1.0.0

- Corbeille : sujets, messages, pièces jointes, messages privés et forums supprimés définitivement sont gardés 30 jours (durée réglable).
- Restauration depuis l’ACP. Les membres supprimés n’y passent jamais.
