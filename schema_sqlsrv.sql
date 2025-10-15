-- Schema del Database per Microsoft SQL Server

-- Creazione Tabella Admin
CREATE TABLE admin (
    id INT PRIMARY KEY IDENTITY(1,1),
    nome NVARCHAR(255) NOT NULL,
    username NVARCHAR(100) UNIQUE NOT NULL,
    password NVARCHAR(255) NOT NULL,
    email NVARCHAR(255) UNIQUE,
    data_creazione DATETIME2 DEFAULT GETDATE()
);

-- Creazione Tabella Terzisti (Fornitori)
CREATE TABLE fornitori (
    id INT PRIMARY KEY IDENTITY(1,1),
    nome NVARCHAR(255) NOT NULL,
    username NVARCHAR(100) UNIQUE NOT NULL,
    password NVARCHAR(255) NOT NULL,
    indirizzo NVARCHAR(255),
    citta NVARCHAR(100),
    cap NVARCHAR(10),
    provincia NVARCHAR(50),
    nazione NVARCHAR(100),
    telefono NVARCHAR(30),
    email NVARCHAR(255) UNIQUE,
    data_registrazione DATETIME2 DEFAULT GETDATE(),
    giro NVARCHAR(10)
);

-- Creazione Tabella Scarichi (Destinazioni)
CREATE TABLE scarichi (
    id INT PRIMARY KEY IDENTITY(1,1),
    nome_scarico NVARCHAR(255) UNIQUE NOT NULL,
    giro NVARCHAR(10),
    indirizzo NVARCHAR(255),
    citta NVARCHAR(100),
    cap NVARCHAR(10),
    provincia NVARCHAR(50),
    nazione NVARCHAR(100),
    lat DECIMAL(10, 8),
    lng DECIMAL(11, 8)
);

-- Creazione Tabella di Associazione Terzisti-Scarichi
CREATE TABLE fornitori_scarichi (
    id_fornitore INT NOT NULL FOREIGN KEY REFERENCES fornitori(id) ON DELETE CASCADE,
    id_scarico INT NOT NULL FOREIGN KEY REFERENCES scarichi(id) ON DELETE CASCADE,
    predefinito BIT NOT NULL DEFAULT 0,
    PRIMARY KEY (id_fornitore, id_scarico)
);

-- Creazione Tabella Distinte
CREATE TABLE distinte (
    id INT PRIMARY KEY IDENTITY(1,1),
    id_fornitore INT NOT NULL FOREIGN KEY REFERENCES fornitori(id),
    id_scarico INT NOT NULL FOREIGN KEY REFERENCES scarichi(id),
    riferimenti NVARCHAR(255) NOT NULL,
    data_riferimento DATE,
    data_carico DATE NOT NULL,
    peso DECIMAL(10, 2) NOT NULL,
    volume DECIMAL(10, 2),
    pallet INT DEFAULT 0,
    cartoni INT DEFAULT 0,
    buste INT DEFAULT 0,
    carrelli INT DEFAULT 0,
    rotoli INT DEFAULT 0,
    targa NVARCHAR(50),
    data_invio DATETIME2 DEFAULT GETDATE(),
    note NVARCHAR(MAX)
);

-- Creazione Tabella Colli (per i barcode)
CREATE TABLE colli (
    id INT PRIMARY KEY IDENTITY(1,1),
    id_distinta INT NOT NULL FOREIGN KEY REFERENCES distinte(id) ON DELETE CASCADE,
    id_fornitore INT NOT NULL FOREIGN KEY REFERENCES fornitori(id),
    id_scarico INT NOT NULL FOREIGN KEY REFERENCES scarichi(id),
    barcode NVARCHAR(20) UNIQUE NOT NULL,
    tipo NVARCHAR(10) NOT NULL,
    data_creazione DATETIME2 DEFAULT GETDATE()
);

-- Creazione Tabella Ospiti
CREATE TABLE ospiti (
    id INT PRIMARY KEY IDENTITY(1,1),
    nome NVARCHAR(255) NOT NULL,
    username NVARCHAR(100) UNIQUE NOT NULL,
    password NVARCHAR(255) NOT NULL,
    data_creazione DATETIME2 DEFAULT GETDATE()
);

-- Creazione Tabella Impostazioni di Sistema
CREATE TABLE impostazioni_sistema (
    id INT PRIMARY KEY IDENTITY(1,1),
    chiave NVARCHAR(100) UNIQUE NOT NULL,
    valore NVARCHAR(MAX)
);

-- Creazione Tabella per Email di Notifica
CREATE TABLE email_notifiche (
    id INT PRIMARY KEY IDENTITY(1,1),
    email NVARCHAR(255) UNIQUE NOT NULL
);

-- Creazione Tabella per il Log delle Attività
CREATE TABLE log_attivita (
    id INT PRIMARY KEY IDENTITY(1,1),
    timestamp DATETIME2 DEFAULT GETDATE(),
    attore NVARCHAR(255) NOT NULL,
    azione NVARCHAR(255) NOT NULL,
    dettagli NVARCHAR(MAX)
);

-- Inserimento Dati Iniziali
INSERT INTO impostazioni_sistema (chiave, valore) VALUES ('email_notifiche_attive', '0');