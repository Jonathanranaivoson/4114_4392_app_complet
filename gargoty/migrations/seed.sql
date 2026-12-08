INSERT INTO users (nom, email, password, role) 
VALUES ('Admin Gargote', 'admin2@gargote.com', '$2y$12$P0b6KHELMXnOcxksa6ZZaexNOj6bAAqUgyjz1fu3wc52xAQ6tLo..', 'administrateur')
ON CONFLICT(email) DO NOTHING;


INSERT OR IGNORE INTO clients (nom, email, telephone) VALUES 
('Rakoto Jean', 'rakoto@email.com', '0341122334'),
('Rasoa Marie', 'rasoa@email.com', '0334455667'),
('Randria Paul', 'randria@email.com', '0327788990');

INSERT OR IGNORE INTO plats (nom, description, prix, categorie) VALUES 
('Riz au poulet', 'Poulet grillé avec riz blanc', 5000.00, 'Plat principal'),
('Mine sao', 'Nouilles sautées aux légumes', 3000.00, 'Plat principal'),
('Coca-Cola 50cl', 'Boisson fraîche', 1500.00, 'Boisson');

