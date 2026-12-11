INSERT OR IGNORE INTO users (nom, email, password, role, email_verified_at)
VALUES ('Admin Gargote', 'admin2@gargote.com',
        '$2y$12$P0b6KHELMXnOcxksa6ZZaexNOj6bAAqUgyjz1fu3wc52xAQ6tLo..',
        'administrateur', CURRENT_TIMESTAMP);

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


INSERT OR IGNORE INTO orders (id, client_id, user_id, statut, total, date_commande) VALUES
(1, 1, 1, 'validee', 6500.00, datetime('now', 'localtime')),
(2, 2, 1, 'livree',  3000.00, datetime('now', '-1 day', 'localtime')),
(3, 3, 1, 'brouillon', 1500.00, datetime('now', 'localtime'));

INSERT OR IGNORE INTO order_lines (order_id, product_id, quantity, prix_unitaire) VALUES
(1, 1, 1, 5000.00),
(1, 3, 1, 1500.00),
(2, 2, 1, 3000.00),
(3, 3, 1, 1500.00);