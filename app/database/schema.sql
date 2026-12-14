
PRAGMA foreign_keys = ON;

-- 1. Table des rôles
CREATE TABLE role (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE
);

-- 2. Table des utilisateurs
CREATE TABLE user (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL UNIQUE,
    email TEXT NOT NULL UNIQUE,
    password TEXT NOT NULL,
    nom TEXT NOT NULL,
    prenom TEXT,
    telephone TEXT,
    adresse TEXT,
    role_id INTEGER NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    email_verified_at DATETIME,
    pending_email TEXT,

    FOREIGN KEY (role_id) REFERENCES role(id)
);

CREATE TABLE password_reset_token (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    used_at DATETIME,
    FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE
);
CREATE INDEX password_reset_user_created_idx ON password_reset_token(user_id, created_at);

CREATE TABLE email_verification_token (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    used_at DATETIME,
    FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE
);

CREATE TABLE audit_log (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    actor_user_id INTEGER,
    action TEXT NOT NULL,
    target_type TEXT,
    target_id INTEGER,
    details TEXT,
    ip_address TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (actor_user_id) REFERENCES user(id) ON DELETE SET NULL
);
CREATE INDEX audit_log_created_idx ON audit_log(created_at DESC);
CREATE INDEX audit_log_action_idx ON audit_log(action);

-- Clients non connectés enregistrés au moment de la facturation
CREATE TABLE client_partielle (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- 3. Table des services
CREATE TABLE service (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    description TEXT,
    price NUMERIC NOT NULL,
    is_published INTEGER NOT NULL DEFAULT 1 CHECK (is_published IN (0, 1)),
    image_path TEXT,
    deleted_at DATETIME
);

-- Catégories des produits vendus par la clinique
CREATE TABLE categorie_produit (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE
);

-- Produits vendus par la clinique
CREATE TABLE product (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    description TEXT,
    price NUMERIC NOT NULL CHECK (price >= 0),
    categorie_produit_id INTEGER NOT NULL,
    image_path TEXT,
    is_published INTEGER NOT NULL DEFAULT 1 CHECK (is_published IN (0, 1)),
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
    deleted_at DATETIME,
    FOREIGN KEY (categorie_produit_id) REFERENCES categorie_produit(id)
);
CREATE INDEX product_category_published_idx
    ON product(categorie_produit_id, is_published);

-- 4. Table des animaux
CREATE TABLE animal_client (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    species TEXT NOT NULL,
    age INTEGER,
    owner_id INTEGER,
    sexe TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    photo TEXT,
    poids NUMERIC,

    FOREIGN KEY (owner_id) REFERENCES user(id)
);

-- 5. Table des rendez-vous
CREATE TABLE appointment (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    veterinarian_id INTEGER,
    animal_id INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    appointment_date DATETIME NOT NULL,
    status TEXT NOT NULL DEFAULT 'en_attente',
    motif TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES user(id),
    FOREIGN KEY (veterinarian_id) REFERENCES user(id),
    FOREIGN KEY (animal_id) REFERENCES animal_client(id),
    FOREIGN KEY (service_id) REFERENCES service(id)
);

-- 6. Table des factures
CREATE TABLE invoice (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reference TEXT NOT NULL UNIQUE,
    client_id INTEGER,
    client_partielle_id INTEGER,
    invoice_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    total_amount NUMERIC NOT NULL DEFAULT 0,
    status TEXT NOT NULL DEFAULT 'impayee',

    CHECK (
        (client_id IS NOT NULL AND client_partielle_id IS NULL)
        OR (client_id IS NULL AND client_partielle_id IS NOT NULL)
    ),
    FOREIGN KEY (client_id) REFERENCES user(id),
    FOREIGN KEY (client_partielle_id) REFERENCES client_partielle(id)
);

-- 7. Détails des factures
CREATE TABLE invoice_detail (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    invoice_id INTEGER NOT NULL,
    service_id INTEGER,
    product_id INTEGER,
    appointment_id INTEGER,
    quantity INTEGER NOT NULL DEFAULT 1,
    unit_price NUMERIC NOT NULL,
    subtotal NUMERIC NOT NULL,

    CHECK (
        (service_id IS NOT NULL AND product_id IS NULL)
        OR (service_id IS NULL AND product_id IS NOT NULL)
    ),
    CHECK (appointment_id IS NULL OR service_id IS NOT NULL),
    FOREIGN KEY (invoice_id) REFERENCES invoice(id),
    FOREIGN KEY (service_id) REFERENCES service(id),
    FOREIGN KEY (product_id) REFERENCES product(id),
    FOREIGN KEY (appointment_id) REFERENCES appointment(id)
);

CREATE UNIQUE INDEX invoice_detail_appointment_unique
    ON invoice_detail(appointment_id)
    WHERE appointment_id IS NOT NULL;
CREATE INDEX invoice_detail_product_idx
    ON invoice_detail(product_id)
    WHERE product_id IS NOT NULL;

-- 7. Commandes en ligne et instantanés de prix
CREATE TABLE "Order" (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    client_id INTEGER NOT NULL,
    invoice_id INTEGER UNIQUE,
    status TEXT NOT NULL DEFAULT 'draft'
        CHECK (status IN ('draft', 'validated', 'delivered', 'cancelled')),
    total_amount NUMERIC NOT NULL DEFAULT 0 CHECK (total_amount >= 0),
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES user(id),
    FOREIGN KEY (invoice_id) REFERENCES invoice(id)
);

CREATE TABLE "OrderLine" (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL,
    product_id INTEGER NOT NULL,
    quantity INTEGER NOT NULL CHECK (quantity BETWEEN 1 AND 1000),
    unit_price NUMERIC NOT NULL CHECK (unit_price >= 0),
    subtotal NUMERIC NOT NULL CHECK (subtotal >= 0),
    UNIQUE (order_id, product_id),
    FOREIGN KEY (order_id) REFERENCES "Order"(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES product(id) ON DELETE RESTRICT
);

CREATE UNIQUE INDEX one_draft_order_per_client_idx
    ON "Order"(client_id)
    WHERE status = 'draft';
CREATE INDEX order_status_created_idx
    ON "Order"(status, created_at);
CREATE INDEX order_line_product_idx
    ON "OrderLine"(product_id);

-- Historique des changements de statut des commandes
CREATE TABLE order_status_history (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL,
    old_status TEXT NOT NULL,
    new_status TEXT NOT NULL,
    changed_by INTEGER,
    changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES "Order"(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES user(id)
);
CREATE INDEX order_status_history_order_idx
    ON order_status_history(order_id, changed_at);

-- 8. Paiements
CREATE TABLE payment_mere (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    invoice_id INTEGER NOT NULL,
    amount NUMERIC NOT NULL,
    payment_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    payment_method TEXT,

    FOREIGN KEY (invoice_id) REFERENCES invoice(id)
);

CREATE TABLE user_preference (
    user_id INTEGER PRIMARY KEY,
    language TEXT NOT NULL DEFAULT 'fr' CHECK (language IN ('fr', 'mg')),
    notifications INTEGER NOT NULL DEFAULT 1 CHECK (notifications IN (0, 1)),
    FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE
);
