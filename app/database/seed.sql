
-- ============================================
-- SEED.SQL - GESTION CLINIQUE VETERINAIRE
-- Base de données : SQLite
-- Mot de passe commun : password
-- ============================================

-- ============================================
-- 1. ROLES
-- ============================================

INSERT INTO role (id, name) VALUES
(1, 'admin'),
(2, 'veterinaire'),
(3, 'secretaire'),
(4, 'client'),
(5, 'stagiaire');


-- ============================================
-- 2. UTILISATEURS
-- ============================================

INSERT INTO user
(id, username, email, password, nom, prenom, telephone, adresse, role_id)
VALUES
(1, 'admin', 'admin@vetoclinic.mg',
'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
'RAKOTO', 'Jean', '0340000001', 'Antananarivo', 1),

(2, 'veterinaire1', 'vet1@vetoclinic.mg',
'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
'RANDRIANARISOA', 'Marie', '0340000002', 'Antananarivo', 2),

(3, 'secretaire1', 'secretariat@vetoclinic.mg',
'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
'RASOLO', 'Hery', '0340000003', 'Antananarivo', 3),

(4, 'client1', 'client1@gmail.com',
'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
'RAKOTOMALALA', 'Paul', '0341111111', 'Andoharanofotsy', 4),

(5, 'client2', 'client2@gmail.com',
'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
'RANDRIAMAMPIANINA', 'Sarah', '0342222222', 'Ankadimbahoaka', 4),

(6, 'client3', 'client3@gmail.com',
'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
'RAZAFINDRAIBE', 'David', '0343333333', 'Tanjombato', 4),

(7, 'client4', 'client4@gmail.com',
'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
'RABEARISOA', 'Julie', '0344444444', 'Ambohibao', 4),

(8, 'client5', 'client5@gmail.com',
'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
'RAKOTOARISOA', 'Marc', '0345555555', 'Itaosy', 4);

-- Comptes de démonstration considérés comme vérifiés.
UPDATE user SET email_verified_at = CURRENT_TIMESTAMP;


-- ============================================
-- 3. SERVICES
-- Prix en Ariary (Ar)
-- ============================================

INSERT INTO service (id, name, description, price) VALUES
(1, 'Consultation générale', 'Examen général de santé de l animal', 20000),
(2, 'Vaccination', 'Vaccination préventive des animaux', 15000),
(3, 'Toilettage', 'Nettoyage et entretien du pelage', 25000),
(4, 'Chirurgie', 'Intervention chirurgicale vétérinaire', 100000),
(5, 'Analyse médicale', 'Analyses biologiques et examens', 35000),
(6, 'Hospitalisation', 'Prise en charge et surveillance médicale', 50000);

-- ============================================
-- 3. PRODUITS
-- Prix en Ariary (Ar)
-- ============================================

INSERT INTO categorie_produit (id, name) VALUES
(1, 'Alimentation'),
(2, 'Hygiène'),
(3, 'Accessoires'),
(4, 'Santé et bien-être'),
(5, 'Autres');

INSERT INTO product (id, name, description, price, stock, categorie_produit_id, is_published) VALUES
(1, 'Croquettes pour chien — 5 kg', 'Alimentation complète pour chien adulte.', 86000, 3, 1, 1),
(2, 'Croquettes pour chat — 2 kg', 'Alimentation équilibrée pour chat.', 48000, 12, 1, 1),
(3, 'Shampoing doux vétérinaire — 250 ml', 'Shampoing doux adapté aux peaux sensibles.', 22000, 5, 2, 1),
(4, 'Collier ajustable pour chien', 'Collier confortable et réglable pour les promenades.', 18000, 20, 3, 1),
(5, 'Laisse de promenade — 2 m', 'Laisse résistante pour les sorties quotidiennes.', 28000, 2, 3, 1),
(6, 'Complément vitamines chien et chat', 'Complément alimentaire pour soutenir la vitalité.', 35000, 15, 4, 1);


-- ============================================
-- 4. ANIMAUX
-- ============================================

INSERT INTO animal_client
(id, name, species, age, owner_id, sexe, poids, photo)
VALUES
(1, 'Milo', 'Chien', 3, 4, 'M', 12.50, 'milo.jpg'),
(2, 'Luna', 'Chat', 2, 4, 'F', 4.20, 'luna.jpg'),
(3, 'Rocky', 'Chien', 5, 5, 'M', 20.00, 'rocky.jpg'),
(4, 'Minou', 'Chat', 1, 5, 'F', 3.10, 'minou.jpg'),
(5, 'Max', 'Chien', 4, 6, 'M', 15.80, 'max.jpg'),
(6, 'Bella', 'Chat', 3, 7, 'F', 4.50, 'bella.jpg'),
(7, 'Toby', 'Chien', 2, 8, 'M', 8.00, 'toby.jpg'),
(8, 'Nala', 'Lapin', 1, 8, 'F', 2.00, 'nala.jpg');


-- ============================================
-- 5. RENDEZ-VOUS
-- ============================================

INSERT INTO appointment
(id, user_id, animal_id, service_id, appointment_date, status, motif)
VALUES
(1, 4, 1, 1, '2026-12-05 09:00:00', 'termine',
'Consultation de routine'),

(2, 4, 2, 2, '2026-12-05 10:00:00', 'termine',
'Vaccination annuelle'),

(3, 5, 3, 1, '2026-12-08 09:30:00', 'confirme',
'Perte d appetit'),

(4, 5, 4, 3, '2026-12-09 14:00:00', 'en_attente',
'Entretien du pelage'),

(5, 6, 5, 5, '2026-12-10 11:00:00', 'confirme',
'Analyse médicale'),

(6, 7, 6, 1, '2026-12-11 08:30:00', 'en_attente',
'Contrôle de santé'),

(7, 8, 7, 2, '2026-12-12 10:00:00', 'annule',
'Vaccination reportée'),

(8, 8, 8, 1, '2026-12-13 15:00:00', 'en_attente',
'Contrôle général');


-- ============================================
-- 6. FACTURES
-- ============================================

INSERT INTO invoice
(id, reference, client_id, invoice_date, total_amount, status)
VALUES
(1, 'FAC-2026-001', 4, '2026-12-05 10:30:00', 45000, 'partielle'),
(2, 'FAC-2026-002', 5, '2026-12-05 11:00:00', 35000, 'payee'),
(3, 'FAC-2026-003', 6, '2026-12-06 09:00:00', 20000, 'impayee'),
(4, 'FAC-2026-004', 7, '2026-12-06 14:00:00', 60000, 'payee'),
(5, 'FAC-2026-005', 8, '2026-12-07 10:00:00', 25000, 'partielle');


-- ============================================
-- 7. DETAILS DES FACTURES
-- ============================================

INSERT INTO invoice_detail
(id, invoice_id, service_id, quantity, unit_price, subtotal)
VALUES
(1, 1, 1, 1, 20000, 20000),
(2, 1, 2, 1, 15000, 15000),
(3, 1, 3, 1, 10000, 10000),

(4, 2, 1, 1, 20000, 20000),
(5, 2, 2, 1, 15000, 15000),

(6, 3, 1, 1, 20000, 20000),

(7, 4, 5, 1, 35000, 35000),
(8, 4, 3, 1, 25000, 25000),

(9, 5, 3, 1, 25000, 25000);


-- ============================================
-- 8. PAIEMENTS
-- ============================================

INSERT INTO payment_mere
(id, invoice_id, amount, payment_date, payment_method)
VALUES
(1, 1, 20000, '2026-12-05 11:00:00', 'especes'),
(2, 1, 10000, '2026-12-06 09:00:00', 'mobile_money'),

(3, 2, 35000, '2026-12-05 11:30:00', 'especes'),

(4, 4, 60000, '2026-12-06 15:00:00', 'mobile_money'),

(5, 5, 10000, '2026-12-07 11:00:00', 'especes');

-- ============================================
-- FIN DU SEED
-- ============================================
