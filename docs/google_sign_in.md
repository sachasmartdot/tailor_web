# Connexion Google et profil tailleur

Sur `register.php`, deux choix Google explicites sont proposés : « Continuer comme client » ou « Continuer comme tailleur ». Un choix tailleur explicite peut convertir un profil client existant en profil tailleur ; une connexion Google standard ne modifie jamais le rôle existant.

Après connexion/inscription comme tailleur, le profil est créé ou marqué comme incomplet et l'utilisateur arrive sur `tailor_onboarding.php`. Il peut enregistrer son nom affiché, téléphone camerounais, localisation et description, ou choisir de continuer à naviguer et compléter plus tard. Le lien de profil reste disponible dans le menu du compte.

Les pages protégées qui appellent `requireRole('tailleur')` renvoient un profil incomplet au formulaire avec un retour vers la page demandée. Les autres pages du site restent accessibles. Les profils tailleurs historiques sans indicateur `profile_complete` ne sont pas bloqués.

À tester : Google nouveau client, Google nouveau tailleur, compte client Google existant explicitement converti depuis `register.php`, conservation du rôle lors d'une connexion ordinaire, complétion différée, refus d'accès aux outils tailleur avant complétion, accès après complétion et connexion e-mail/mot de passe.
