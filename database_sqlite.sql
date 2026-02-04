-- Tabela de administradores
CREATE TABLE IF NOT EXISTS admins (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT UNIQUE NOT NULL,
    password TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de fontes de notícias (RSS feeds)
CREATE TABLE IF NOT EXISTS sources (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    rss_url TEXT NOT NULL,
    website_url TEXT,
    logo_url TEXT,
    is_active INTEGER DEFAULT 1,
    fetch_interval INTEGER DEFAULT 60, -- minutos
    last_fetch DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de regiões/estados
CREATE TABLE IF NOT EXISTS regions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    state_code TEXT, -- SP, RJ, etc
    country TEXT DEFAULT 'Brasil',
    is_active INTEGER DEFAULT 1
);

-- Tabela de categorias
CREATE TABLE IF NOT EXISTS categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    slug TEXT UNIQUE NOT NULL,
    color TEXT DEFAULT '#3498db', -- hex color
    is_active INTEGER DEFAULT 1
);

-- Tabela de notícias
CREATE TABLE IF NOT EXISTS news (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    source_id INTEGER NOT NULL,
    category_id INTEGER,
    region_id INTEGER,
    title TEXT NOT NULL,
    slug TEXT UNIQUE NOT NULL,
    summary TEXT,
    content TEXT,
    image_url TEXT,
    original_url TEXT NOT NULL,
    author TEXT,
    published_at DATETIME,
    fetched_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    is_published INTEGER DEFAULT 0,
    is_featured INTEGER DEFAULT 0,
    views INTEGER DEFAULT 0,
    FOREIGN KEY (source_id) REFERENCES sources(id),
    FOREIGN KEY (category_id) REFERENCES categories(id),
    FOREIGN KEY (region_id) REFERENCES regions(id)
);

-- Tabela de relacionamento notícias-categorias adicionais (opcional)
CREATE TABLE IF NOT EXISTS news_categories (
    news_id INTEGER,
    category_id INTEGER,
    PRIMARY KEY (news_id, category_id),
    FOREIGN KEY (news_id) REFERENCES news(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

ALTER TABLE sources ADD COLUMN default_category_id INTEGER;
ALTER TABLE sources ADD COLUMN default_region_id INTEGER;

-- Inserir dados padrão
INSERT OR IGNORE INTO admins (username, password) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'); -- senha: password

INSERT OR IGNORE INTO categories (name, slug, color) VALUES
('Política', 'politica', '#e74c3c'),
('Economia', 'economia', '#27ae60'),
('Esportes', 'esportes', '#f39c12'),
('Entretenimento', 'entretenimento', '#9b59b6'),
('Tecnologia', 'tecnologia', '#3498db'),
('Saúde', 'saude', '#1abc9c');

INSERT OR IGNORE INTO regions (name, state_code) VALUES
('São Paulo', 'SP'),
('Rio de Janeiro', 'RJ'),
('Minas Gerais', 'MG'),
('Brasília', 'DF'),
('Nacional', NULL);