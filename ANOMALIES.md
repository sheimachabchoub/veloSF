# Anomalies trouvées et corrigées — Sprint 1 (section 17 du rapport)

Chaque anomalie a été reproduite : on retire le correctif, le test échoue ; on le remet, le test passe.

| ID | Écran / story | Description | Correction |
|----|---------------|-------------|------------|
| A-01 | Mon profil · VS-06 | Après une tentative de changement d'e-mail vers une adresse déjà utilisée, le message d'erreur s'affichait, mais l'utilisateur était **déconnecté à la page suivante**. L'objet utilisateur gardé en session conservait l'e-mail refusé, qui ne correspondait plus à la base. | En cas de saisie invalide, l'utilisateur est rechargé depuis la base (`$em->refresh()`) après l'affichage du formulaire. Test : `ProfilTest::testEmailDejaUtiliseRefuse`. |
| A-02 | Toutes les pages (socle) · VS-05 | La politique de sécurité CSP bloquait un module `data:` généré par l'importmap pour le CSS importé dans `app.js`. **Tout le JavaScript échouait**, et la confirmation avant suppression ne s'affichait plus. Erreur trouvée dans la console du navigateur pendant le test manuel. | Le CSS est chargé par une balise `<link>` dans `base.html.twig` et n'est plus importé en JavaScript. Test : `AuthentificationTest::testImportmapCompatibleAvecLaCsp`. |
| A-03 | Techniciens · VS-04 | Un technicien désactivé par le responsable **restait connecté** tant que sa session était ouverte. Seule la connexion suivante était bloquée. | `Utilisateur` implémente `EquatableInterface` : à chaque requête, un compte devenu inactif ferme la session. Test : `TechnicienTest::testUnCompteDesactivePendantSaSessionEstDeconnecte`. |
| A-04 | Vélos · VS-02 / VS-03 | Supprimer un vélo lié à une acquisition provoquait une **erreur 500** (violation de clé étrangère `acquisition.velo_numero_serie`). | Contrôle dans `VeloService::supprimerVelo()` : suppression refusée avec un message clair. Test : `FournisseurTest::testSuppressionVeloAcquisRefusee`. |
