USE trace;
INSERT INTO enquetes (auteur_id,titre,description,statut) VALUES
(NULL,'Le colis à la mauvaise porte','Une livraison a été marquée effectuée, mais rien devant votre appartement.','publie'),
(NULL,'La facture étrange','Une facture de café contient un total qui ne correspond pas à la commande.','publie'),
(NULL,'Le rendez-vous manqué','Deux confirmations semblent contradictoires. Que s’est-il passé ?','publie');
INSERT INTO indices (enquete_id,texte) VALUES
(1,'La notification indique : livré à 14 h 32.'),(1,'La photo de livraison montre une porte bleue.'),(1,'Votre porte est blanche.'),(1,'Votre voisin dit avoir reçu un colis qui ne lui appartient pas.'),
(2,'Deux cafés coûtent 4 $ chacun.'),(2,'Un sandwich coûte 7 $.'),(2,'Le total indiqué sur la facture est 19 $.'),(2,'Aucun frais supplémentaire n’est mentionné.'),
(3,'Votre courriel indique jeudi à 15 h.'),(3,'Le calendrier partagé affiche vendredi à 15 h.'),(3,'Le message de modification a été envoyé mercredi.'),(3,'Vous n’avez pas accepté la modification.');
INSERT INTO hypotheses (enquete_id,texte,correcte) VALUES
(1,'Le colis a probablement été livré à la mauvaise porte.',1),(1,'Le colis a nécessairement été volé.',0),(1,'La livraison n’a jamais eu lieu.',0),
(2,'La facture comporte une erreur de total.',1),(2,'Le total est exact.',0),
(3,'Une modification du rendez-vous n’a pas été confirmée par tout le monde.',1),(3,'Le rendez-vous a été annulé.',0);
INSERT INTO preuves(hypothese_id,indice_id) VALUES (1,2),(1,3),(1,4),(4,5),(4,6),(4,7),(6,9),(6,10),(6,12);
