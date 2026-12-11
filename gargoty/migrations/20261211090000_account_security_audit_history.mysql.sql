ALTER TABLE users ADD COLUMN email_verified_at DATETIME NULL;

UPDATE users
SET email_verified_at = CURRENT_TIMESTAMP
WHERE email_verified_at IS NULL;

CREATE TABLE IF NOT EXISTS account_tokens (
    id INTEGER NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INTEGER NOT NULL,
    purpose VARCHAR(40) NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    subject_email VARCHAR(150) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_account_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX idx_account_tokens_lookup
    ON account_tokens (purpose, token_hash, expires_at, used_at);

CREATE TABLE IF NOT EXISTS auth_request_limits (
    id INTEGER NOT NULL AUTO_INCREMENT PRIMARY KEY,
    purpose VARCHAR(40) NOT NULL,
    email_hash CHAR(64) NOT NULL,
    requested_at DATETIME NOT NULL
);

CREATE INDEX idx_auth_request_limits_lookup
    ON auth_request_limits (purpose, email_hash, requested_at);

CREATE TABLE IF NOT EXISTS audit_logs (
    id INTEGER NOT NULL AUTO_INCREMENT PRIMARY KEY,
    actor_user_id INTEGER NULL,
    action VARCHAR(80) NOT NULL,
    entity_type VARCHAR(40) NULL,
    entity_id INTEGER NULL,
    details TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_logs_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE INDEX idx_audit_logs_created_at
    ON audit_logs (created_at, id);

CREATE INDEX idx_audit_logs_action
    ON audit_logs (action, created_at);

CREATE INDEX idx_audit_logs_actor
    ON audit_logs (actor_user_id, created_at);

CREATE TABLE IF NOT EXISTS order_status_history (
    id INTEGER NOT NULL AUTO_INCREMENT PRIMARY KEY,
    order_id INTEGER NOT NULL,
    old_status VARCHAR(50) NOT NULL,
    new_status VARCHAR(50) NOT NULL,
    changed_by_user_id INTEGER NOT NULL,
    changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_order_status_history_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_order_status_history_user FOREIGN KEY (changed_by_user_id) REFERENCES users(id) ON DELETE RESTRICT
);

CREATE INDEX idx_order_status_history_order
    ON order_status_history (order_id, changed_at, id);
