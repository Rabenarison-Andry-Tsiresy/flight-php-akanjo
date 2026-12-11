PRAGMA foreign_keys = ON;

CREATE TABLE users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    name          TEXT NOT NULL,
    email         TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role          TEXT NOT NULL DEFAULT 'utilisateur'
                  CHECK (role IN ('utilisateur', 'vendeur', 'administrateur')),
    created_at    TEXT NOT NULL DEFAULT (datetime('now')),
    deleted_at    TEXT,
    email_verified_at TEXT,
    pending_email TEXT
);

CREATE TABLE password_reset_tokens (
    user_id    INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at INTEGER NOT NULL,
    created_at INTEGER NOT NULL
);

CREATE TABLE email_verification_tokens (
    user_id     INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
    target_email TEXT NOT NULL,
    token_hash  TEXT NOT NULL UNIQUE,
    expires_at  INTEGER NOT NULL,
    created_at  INTEGER NOT NULL
);

CREATE TABLE user_preferences (
    user_id              INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
    language             TEXT NOT NULL DEFAULT 'fr' CHECK (language IN ('fr', 'en')),
    notifications_enabled INTEGER NOT NULL DEFAULT 1 CHECK (notifications_enabled IN (0, 1)),
    updated_at           TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE auth_rate_limits (
    action            TEXT NOT NULL,
    subject_hash      TEXT NOT NULL,
    window_started_at INTEGER NOT NULL,
    attempts          INTEGER NOT NULL,
    PRIMARY KEY (action, subject_hash)
);

CREATE TABLE customers (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER REFERENCES users(id) ON DELETE SET NULL,
    name       TEXT NOT NULL,
    phone      TEXT,
    email      TEXT UNIQUE,
    address    TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    deleted_at TEXT                                   -- suppression logique
);

CREATE TABLE categories (
    id   INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE
);

CREATE TABLE products (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
    name        TEXT NOT NULL,
    description TEXT,
    size        TEXT,                                 -- S, M, L, XL, 8A...
    color       TEXT,
    price       INTEGER NOT NULL CHECK (price >= 0),  -- en Ariary (entier)
    stock       INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
    created_at  TEXT NOT NULL DEFAULT (datetime('now')),
    deleted_at  TEXT,
    image_path  TEXT
);

CREATE TABLE orders (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    customer_id INTEGER NOT NULL REFERENCES customers(id) ON DELETE RESTRICT,
    user_id     INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    status      TEXT NOT NULL DEFAULT 'en_attente'
                CHECK (status IN ('en_attente', 'payee', 'livree', 'annulee')),
    delivery_phone   TEXT,
    delivery_address TEXT,
    payment_method   TEXT NOT NULL DEFAULT 'a_la_livraison'
                     CHECK (payment_method = 'a_la_livraison'),
    total       INTEGER NOT NULL DEFAULT 0 CHECK (total >= 0),
    created_at  TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE order_lines (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id   INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE RESTRICT,
    quantity   INTEGER NOT NULL CHECK (quantity > 0),
    unit_price INTEGER NOT NULL CHECK (unit_price >= 0)  -- prix figé au moment de la vente
);

CREATE TABLE order_status_history (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id          INTEGER NOT NULL REFERENCES orders(id) ON DELETE RESTRICT,
    old_status        TEXT CHECK (old_status IS NULL OR old_status IN (
                          'en_attente', 'payee', 'livree', 'annulee'
                      )),
    new_status        TEXT NOT NULL CHECK (new_status IN (
                          'en_attente', 'payee', 'livree', 'annulee'
                      )),
    changed_by_user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    changed_at        TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE audit_logs (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    actor_id    INTEGER REFERENCES users(id) ON DELETE SET NULL,
    action      TEXT NOT NULL CHECK (action IN (
                  'login_failed',
                  'product_deleted',
                  'user_deleted',
                  'user_role_changed',
                  'category_deleted',
                  'entity_restored',
                  'entity_permanently_deleted'
                )),
    entity_type TEXT NOT NULL CHECK (entity_type IN ('user', 'product', 'customer', 'category')),
    entity_id   INTEGER,
    details     TEXT NOT NULL DEFAULT '{}',
    created_at  TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX idx_products_category ON products(category_id);
CREATE INDEX idx_orders_customer   ON orders(customer_id);
CREATE INDEX idx_lines_order       ON order_lines(order_id);
CREATE INDEX idx_order_status_history_order ON order_status_history(order_id, id);
CREATE INDEX idx_order_status_history_actor ON order_status_history(changed_by_user_id);
CREATE INDEX idx_audit_logs_created_at ON audit_logs(created_at DESC);
CREATE INDEX idx_audit_logs_action ON audit_logs(action);
CREATE INDEX idx_audit_logs_entity ON audit_logs(entity_type, entity_id);
CREATE UNIQUE INDEX idx_customers_user_id_active
    ON customers(user_id) WHERE user_id IS NOT NULL AND deleted_at IS NULL;
