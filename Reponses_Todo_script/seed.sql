INSERT INTO users (nom, email, password, role) 
VALUES ('Admin Gargote', 'admin@gargote.com', '$2y$10$e.wI5wUvL.S5zQZ2xY3x.O9.8y4M3Y6z7w8v9u0i1o2p3a4s5d6f', 'administrateur');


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

