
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
    deleted_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (role_id) REFERENCES role(id)
);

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
    deleted_at DATETIME,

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
    service_id INTEGER NOT NULL,
    appointment_id INTEGER,
    quantity INTEGER NOT NULL DEFAULT 1,
    unit_price NUMERIC NOT NULL,
    subtotal NUMERIC NOT NULL,

    FOREIGN KEY (invoice_id) REFERENCES invoice(id),
    FOREIGN KEY (service_id) REFERENCES service(id),
    FOREIGN KEY (appointment_id) REFERENCES appointment(id)
);

CREATE UNIQUE INDEX invoice_detail_appointment_unique
    ON invoice_detail(appointment_id)
    WHERE appointment_id IS NOT NULL;

-- 8. Paiements
CREATE TABLE payment_mere (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    invoice_id INTEGER NOT NULL,
    amount NUMERIC NOT NULL,
    payment_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    payment_method TEXT,

    FOREIGN KEY (invoice_id) REFERENCES invoice(id)
);
