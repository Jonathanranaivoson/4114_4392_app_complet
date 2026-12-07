
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL, 
    role VARCHAR(50) NOT NULL DEFAULT 'utilisateur',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);


INSERT INTO users (nom, email, password, role) 
VALUES ('Admin Gargote', 'admin@gargote.com', '$2y$10$e.wI5wUvL.S5zQZ2xY3x.O9.8y4M3Y6z7w8v9u0i1o2p3a4s5d6f', 'administrateur');