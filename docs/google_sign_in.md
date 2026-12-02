# Configuration de la connexion Google

La connexion Google est une option, en plus de la connexion et de l'inscription par e-mail/mot de passe.

## Firebase Console

1. Dans **Authentication > Sign-in method**, activer **Google** (et conserver Email/Password activé).
2. Dans **Authentication > Settings > Authorized domains**, vérifier que `tailor.arited.org` est présent. Ajouter aussi `localhost` pour le développement local si nécessaire.
3. Vérifier que l'application Web Firebase correspond au projet `tailor-ddff7` et que sa configuration publique correspond à `public/assets/js/google-auth.js`.

La configuration Web Firebase, y compris `apiKey`, est destinée à être publiée dans le navigateur. Elle n'est pas une clé privée. Ne jamais publier `cle-firebase.json`, les mots de passe ni les clés privées.

## Comportement des comptes

- Un compte Google sans fiche `users/{uid}` crée un profil minimal Firestore et une session PHP.
- Dans l'inscription, la case « Je suis un tailleur » choisit le type initial (`tailleur` ou `client`). Elle n'affecte pas les comptes déjà existants.
- Une connexion ultérieure conserve toujours le profil et le rôle déjà enregistrés dans Firestore.
- La connexion classique email/mot de passe reste inchangée et disponible.
- Le navigateur transmet un Firebase ID token ; `public/google_auth.php` le vérifie côté serveur avec Firebase Admin avant de créer la session.

## Déploiement et vérification

Après le pull de la branche `feature/google-sign-in`, vérifier que PHP 8.1+ et Composer sont déjà installés et que les dépendances présentes sont à jour (aucune nouvelle dépendance Composer n'est ajoutée). Puis tester sur `https://tailor.arited.org` :

1. Ouvrir la fenêtre de connexion et vérifier le bouton **Continue with Google**.
2. Tester un compte Google jamais utilisé : l'utilisateur doit être connecté avec un profil minimal.
3. Tester une inscription depuis `register.php` en cochant « Je suis un tailleur » : le profil créé doit avoir `type=tailleur`.
4. Se déconnecter et vérifier que la connexion email/mot de passe existante fonctionne encore.
5. Vérifier qu'un compte déjà présent ne voit pas son rôle remplacé par le rôle envoyé par le navigateur.

Google OAuth nécessite que le domaine soit autorisé dans Firebase. Le flux ne peut pas être validé complètement avec les seuls émulateurs locaux ; effectuer le premier test sur un environnement réel autorisé avant de considérer la fonctionnalité prête pour la production.
