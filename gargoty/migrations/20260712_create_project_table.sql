
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL, 
    role VARCHAR(50) NOT NULL DEFAULT 'utilisateur',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);


CREATE TABLE IF NOT EXISTS clients (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE,
    telephone VARCHAR(20) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL
);

CREATE TABLE IF NOT EXISTS products (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom VARCHAR(100) NOT NULL,
    description TEXT,
    prix DECIMAL(10,2) NOT NULL CHECK(prix >= 0), 
    stock INTEGER NOT NULL DEFAULT 0 CHECK(stock >= 0), 
    categorie_id INTEGER NOT NULL,
    deleted_at DATETIME NULL,
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS orders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    client_id INTEGER NOT NULL,
    date_commande DATETIME DEFAULT CURRENT_TIMESTAMP,
    statut VARCHAR(50) NOT NULL DEFAULT 'brouillon'
        CHECK (statut IN ('brouillon', 'validee', 'livree', 'annulee')),
    total DECIMAL(10,2) NOT NULL DEFAULT 0.00 CHECK(total >= 0),
    user_id INTEGER NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS order_lines (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL,
    product_id INTEGER NOT NULL, 
    quantity INTEGER NOT NULL CHECK(quantity > 0),
    prix_unitaire DECIMAL(10,2) NOT NULL CHECK(prix_unitaire >= 0),
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom VARCHAR(50) NOT NULL UNIQUE,
    deleted_at DATETIME NULL
);

INSERT OR IGNORE INTO users (nom, email, password, role) 
VALUES ('Admin Gargote', 'admin2@gargote.com',
        '$2y$12$P0b6KHELMXnOcxksa6ZZaexNOj6bAAqUgyjz1fu3wc52xAQ6tLo..',
        'administrateur');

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