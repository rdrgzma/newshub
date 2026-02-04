CREATE DATABASE IF NOT EXISTS newshub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE newshub;

-- Tabela de administradores
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de fontes de notícias (RSS feeds)
CREATE TABLE sources (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    rss_url VARCHAR(500) NOT NULL,
    website_url VARCHAR(500),
    logo_url VARCHAR(500),
    is_active BOOLEAN DEFAULT TRUE,
    fetch_interval INT DEFAULT 60, -- minutos
    last_fetch TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de regiões/estados
CREATE TABLE regions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    state_code VARCHAR(2), -- SP, RJ, etc
    country VARCHAR(50) DEFAULT 'Brasil',
    is_active BOOLEAN DEFAULT TRUE
);

-- Tabela de categorias
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    slug VARCHAR(50) UNIQUE NOT NULL,
    color VARCHAR(7) DEFAULT '#3498db', -- hex color
    is_active BOOLEAN DEFAULT TRUE
);

-- Tabela de notícias
CREATE TABLE news (
    id INT AUTO_INCREMENT PRIMARY KEY,
    source_id INT NOT NULL,
    category_id INT,
    region_id INT,
    title VARCHAR(300) NOT NULL,
    slug VARCHAR(300) UNIQUE NOT NULL,
    summary TEXT,
    content TEXT,
    image_url VARCHAR(500),
    original_url VARCHAR(500) NOT NULL,
    author VARCHAR(100),
    published_at TIMESTAMP,
    fetched_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_published BOOLEAN DEFAULT FALSE,
    is_featured BOOLEAN DEFAULT FALSE,
    views INT DEFAULT 0,
    FOREIGN KEY (source_id) REFERENCES sources(id),
    FOREIGN KEY (category_id) REFERENCES categories(id),
    FOREIGN KEY (region_id) REFERENCES regions(id)
);

-- Tabela de relacionamento notícias-categorias adicionais (opcional)
CREATE TABLE news_categories (
    news_id INT,
    category_id INT,
    PRIMARY KEY (news_id, category_id),
    FOREIGN KEY (news_id) REFERENCES news(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

-- Inserir dados padrão
INSERT INTO admins (username, password) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'); -- senha: password

INSERT INTO categories (name, slug, color) VALUES
('Política', 'politica', '#e74c3c'),
('Economia', 'economia', '#27ae60'),
('Esportes', 'esportes', '#f39c12'),
('Entretenimento', 'entretenimento', '#9b59b6'),
('Tecnologia', 'tecnologia', '#3498db'),
('Saúde', 'saude', '#1abc9c');

INSERT INTO regions (name, state_code) VALUES
('São Paulo', 'SP'),
('Rio de Janeiro', 'RJ'),
('Minas Gerais', 'MG'),
('Brasília', 'DF'),
('Nacional', NULL);