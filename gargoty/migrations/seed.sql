INSERT INTO users (nom, email, password, role) 
VALUES ('Admin Gargote', 'admin2@gargote.com', '$2y$12$P0b6KHELMXnOcxksa6ZZaexNOj6bAAqUgyjz1fu3wc52xAQ6tLo..', 'administrateur');

INSERT INTO users (nom, email, password, role) 
VALUES ('Admin Gargote', 'admin@gargote.com', '$2y$10$e.wI5wUvL.S5zQZ2xY3x.O9.8y4M3Y6z7w8v9u0i1o2p3a4s5d6f', 'administrateur');


INSERT OR IGNORE INTO clients (nom, email, telephone) VALUES 
('Rakoto Jean', 'rakoto@email.com', '0341122334'),
('Rasoa Marie', 'rasoa@email.com', '0334455667'),
('Randria Paul', 'randria@email.com', '0327788990');

INSERT OR IGNORE INTO plats (nom, description, prix, categorie) VALUES 
('Riz au poulet', 'Poulet grillé avec riz blanc', 5000.00, 'Plat principal'),
('Mine sao', 'Nouilles sautées aux légumes', 3000.00, 'Plat principal'),
('Coca-Cola 50cl', 'Boisson fraîche', 1500.00, 'Boisson');

