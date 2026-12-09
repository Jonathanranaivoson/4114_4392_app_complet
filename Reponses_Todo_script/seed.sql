INSERT INTO users (nom, email, password, role) 
VALUES ('Admin Gargote', 'admin2@gargote.com', '$2y$12$P0b6KHELMXnOcxksa6ZZaexNOj6bAAqUgyjz1fu3wc52xAQ6tLo..', 'administrateur');



INSERT OR IGNORE INTO clients (nom, email, telephone) VALUES 
('Rakoto Jean', 'rakoto@email.com', '0341122334'),
('Rasoa Marie', 'rasoa@email.com', '0334455667'),
('Randria Paul', 'randria@email.com', '0327788990');

INSERT OR IGNORE INTO categories (id, nom) VALUES 
(1, 'Plat principal'),
(2, 'Boisson'),
(3, 'Dessert');

INSERT OR IGNORE INTO products (nom, description, prix, stock, categorie_id) VALUES 
('Riz au poulet', 'Poulet grillé avec riz blanc', 5000.00, 20, 1),
('Mine sao', 'Nouilles sautées aux légumes', 3000.00, 15, 1),
('Coca-Cola 50cl', 'Boisson fraîche', 1500.00, 50, 2);

