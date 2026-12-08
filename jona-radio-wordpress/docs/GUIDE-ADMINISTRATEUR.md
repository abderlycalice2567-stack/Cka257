# Guide de l’équipe — gérer le site Jona Radio sans code

Connexion : `https://(votre-domaine)/wp-admin`. Tout se trouve dans le menu
**Jona Radio**, et dans les menus **Enseignements** et **Événements**.

## 1. Le direct

**Jona Radio › Réglages de la station › Radio en direct**

- **URL du flux** : l’adresse HTTPS fournie par l’hébergeur du flux. Tant qu’elle est
  vide, le lecteur affiche « Direct bientôt disponible ».
- **Métadonnées** : facultatif. Elles servent à afficher le titre en cours. Sans elles,
  le site affiche le programme prévu, avec la mention « Programmé ».
- La **Vue d’ensemble** indique l’état du flux et le programme prévu maintenant.

**Le lecteur ne démarre pas ?** Vérifiez l’URL (elle doit commencer par `https://`),
ouvrez-la dans un navigateur, puis contactez l’hébergeur du flux. Le site n’affiche
jamais « En direct » si le son ne joue pas réellement.

## 2. La grille des programmes

1. **Présentateurs** : créez d’abord les profils (nom, rôle, biographie, photo).
   Cochez « Afficher dans l’équipe » pour qu’un profil apparaisse sur la page À propos.
2. **Programmes** : nom, description, catégorie, image, présentateurs.
3. **Grille (créneaux)** › Ajouter :
   - *Hebdomadaire* : jour, heure de début, heure de fin. Une fin plus tôt que le début
     signifie une émission de nuit qui se termine le lendemain.
   - *En vigueur à partir du / jusqu’au* : pour une nouvelle saison ou une émission qui
     s’arrête.
   - *Exception* : pour une date précise (spécial, émission déplacée, annulation).
     L’exception remplace les émissions habituelles sur cette plage. Laissez le
     programme vide pour « pas d’émission ».
4. Si deux créneaux se chevauchent, le site refuse la publication, remet le créneau en
   brouillon et indique avec quel créneau il entre en conflit.

Les heures sont celles d’Haïti (America/Port-au-Prince). Les changements d’heure
sont gérés automatiquement.

## 3. Enseignements

**Enseignements › Ajouter** : titre, texte, catégorie, image mise en avant. Facultatif :
intervenant, audio (URL HTTPS d’un fichier MP3), vidéo (lien YouTube ou Vimeo).

- *Brouillon* → *Relecture* → *Publier*. On peut aussi **planifier** une publication
  avec la date de publication.
- Les contributeurs peuvent rédiger, mais seul un éditeur ou la direction publie.
- Pour archiver un enseignement, passez-le en brouillon ou en privé.

## 4. Événements

**Événements › Ajouter** : début, fin (facultative), lieu, organisateur, lien
d’inscription, affiche (image mise en avant), galerie.

- **Statut** : Prévu, Reporté ou Annulé. « Terminé » s’applique tout seul après la date
  de fin.
- Les événements passés vont automatiquement dans **/evenements/archives**.

## 5. Messages reçus (formulaire de contact)

**Jona Radio › Messages reçus** : accessible seulement à la direction et aux
administrateurs.

- Les **demandes de prière** sont confidentielles. Par défaut, l’email de notification
  ne contient pas leur texte : il faut se connecter pour le lire.
- Les messages sont supprimés automatiquement après la durée réglée (180 jours par
  défaut).
- Si quelqu’un demande la suppression de ses données : **Outils › Effacer les données
  personnelles**, puis saisissez son adresse email.

## 6. Pages

**Pages** : À propos, Contact, Politique de confidentialité, Mentions légales.
À propos et les pages légales sont créées en **brouillon** : publiez-les après
approbation. Elles apparaissent alors dans le menu et le pied de page.

## 7. Avant le lancement

La **Vue d’ensemble** de Jona Radio liste ce qui manque : logo haute résolution, flux,
grille réelle, profils, téléphone, réseaux sociaux, pages légales… Le lancement reste
soumis à l’approbation d’Allan Altero, Directeur des opérations.

## Qui peut faire quoi

| Rôle | Peut |
|---|---|
| Direction de la station | Tout le contenu, les réglages de la station, les messages |
| Éditeur de contenu | Enseignements et articles |
| Responsable de la programmation | Programmes, présentateurs, grille, rediffusions |
| Responsable des événements | Événements |
| Contributeur | Rédiger des enseignements et événements, sans publier |
| Administrateur | Comptes utilisateurs, extensions, sécurité |
