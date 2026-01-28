-- WhatsApp Email Router - Initial Database Schema
-- PostgreSQL 12+

-- Admin kullanicilari
CREATE TABLE IF NOT EXISTS admin_users (
    id SERIAL PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Departmanlar
CREATE TABLE IF NOT EXISTS departments (
    id SERIAL PRIMARY KEY,
    slug VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,
    auto_reply_enabled BOOLEAN DEFAULT true,
    auto_reply_template TEXT,
    is_default BOOLEAN DEFAULT false,
    is_active BOOLEAN DEFAULT true,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Routing kurallari
CREATE TABLE IF NOT EXISTS routing_rules (
    id SERIAL PRIMARY KEY,
    department_id INTEGER REFERENCES departments(id) ON DELETE CASCADE,
    keyword VARCHAR(100) NOT NULL,
    auto_reply_template TEXT,
    priority INTEGER DEFAULT 0,
    is_active BOOLEAN DEFAULT true,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_routing_keyword ON routing_rules(LOWER(keyword));
CREATE INDEX IF NOT EXISTS idx_routing_priority ON routing_rules(priority DESC);
CREATE INDEX IF NOT EXISTS idx_routing_active ON routing_rules(is_active);

-- Mesaj loglari (partitioned)
CREATE TABLE IF NOT EXISTS message_logs (
    id BIGSERIAL,
    phone_number VARCHAR(20) NOT NULL,
    sender_name VARCHAR(100),
    message_type VARCHAR(20) DEFAULT 'text',
    content TEXT,
    department_id INTEGER,
    matched_keyword VARCHAR(100),
    auto_reply_sent BOOLEAN DEFAULT false,
    email_sent BOOLEAN DEFAULT false,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id, created_at)
) PARTITION BY RANGE (created_at);

CREATE INDEX IF NOT EXISTS idx_logs_phone ON message_logs(phone_number);
CREATE INDEX IF NOT EXISTS idx_logs_created ON message_logs(created_at DESC);
CREATE INDEX IF NOT EXISTS idx_logs_department ON message_logs(department_id);

-- 2026 partitions
CREATE TABLE IF NOT EXISTS message_logs_2026_01 PARTITION OF message_logs
    FOR VALUES FROM ('2026-01-01') TO ('2026-02-01');
CREATE TABLE IF NOT EXISTS message_logs_2026_02 PARTITION OF message_logs
    FOR VALUES FROM ('2026-02-01') TO ('2026-03-01');
CREATE TABLE IF NOT EXISTS message_logs_2026_03 PARTITION OF message_logs
    FOR VALUES FROM ('2026-03-01') TO ('2026-04-01');
CREATE TABLE IF NOT EXISTS message_logs_2026_04 PARTITION OF message_logs
    FOR VALUES FROM ('2026-04-01') TO ('2026-05-01');
CREATE TABLE IF NOT EXISTS message_logs_2026_05 PARTITION OF message_logs
    FOR VALUES FROM ('2026-05-01') TO ('2026-06-01');
CREATE TABLE IF NOT EXISTS message_logs_2026_06 PARTITION OF message_logs
    FOR VALUES FROM ('2026-06-01') TO ('2026-07-01');
CREATE TABLE IF NOT EXISTS message_logs_2026_07 PARTITION OF message_logs
    FOR VALUES FROM ('2026-07-01') TO ('2026-08-01');
CREATE TABLE IF NOT EXISTS message_logs_2026_08 PARTITION OF message_logs
    FOR VALUES FROM ('2026-08-01') TO ('2026-09-01');
CREATE TABLE IF NOT EXISTS message_logs_2026_09 PARTITION OF message_logs
    FOR VALUES FROM ('2026-09-01') TO ('2026-10-01');
CREATE TABLE IF NOT EXISTS message_logs_2026_10 PARTITION OF message_logs
    FOR VALUES FROM ('2026-10-01') TO ('2026-11-01');
CREATE TABLE IF NOT EXISTS message_logs_2026_11 PARTITION OF message_logs
    FOR VALUES FROM ('2026-11-01') TO ('2026-12-01');
CREATE TABLE IF NOT EXISTS message_logs_2026_12 PARTITION OF message_logs
    FOR VALUES FROM ('2026-12-01') TO ('2027-01-01');

-- Ayarlar (key-value)
CREATE TABLE IF NOT EXISTS settings (
    key VARCHAR(50) PRIMARY KEY,
    value TEXT NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Default admin kullanici (password: admin123 - degistir!)
INSERT INTO admin_users (username, password_hash)
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi')
ON CONFLICT (username) DO NOTHING;

-- Default departmanlar
INSERT INTO departments (slug, name, email, is_default) VALUES
    ('sales', 'Satis Birimi', 'satis@example.com', false),
    ('support', 'Destek Birimi', 'destek@example.com', false),
    ('billing', 'Muhasebe Birimi', 'muhasebe@example.com', false),
    ('general', 'Genel', 'info@example.com', true)
ON CONFLICT (slug) DO NOTHING;

-- Default routing kurallari
INSERT INTO routing_rules (department_id, keyword, priority) VALUES
    ((SELECT id FROM departments WHERE slug = 'sales'), 'fiyat', 100),
    ((SELECT id FROM departments WHERE slug = 'sales'), 'satin al', 100),
    ((SELECT id FROM departments WHERE slug = 'sales'), 'price', 100),
    ((SELECT id FROM departments WHERE slug = 'sales'), 'urun', 90),
    ((SELECT id FROM departments WHERE slug = 'sales'), 'kampanya', 90),
    ((SELECT id FROM departments WHERE slug = 'support'), 'sorun', 100),
    ((SELECT id FROM departments WHERE slug = 'support'), 'hata', 100),
    ((SELECT id FROM departments WHERE slug = 'support'), 'problem', 100),
    ((SELECT id FROM departments WHERE slug = 'support'), 'yardim', 90),
    ((SELECT id FROM departments WHERE slug = 'support'), 'calismiyor', 90),
    ((SELECT id FROM departments WHERE slug = 'billing'), 'fatura', 100),
    ((SELECT id FROM departments WHERE slug = 'billing'), 'odeme', 100),
    ((SELECT id FROM departments WHERE slug = 'billing'), 'invoice', 100),
    ((SELECT id FROM departments WHERE slug = 'billing'), 'tahsilat', 90)
ON CONFLICT DO NOTHING;

-- Default ayarlar
INSERT INTO settings (key, value) VALUES
    ('global_auto_reply', 'Merhaba {sender_name},

Mesajiniz *{department_name}* birimine iletilmistir.
En kisa surede size donecegiz.

Tesekkurler.'),
    ('auto_reply_enabled', 'true'),
    ('app_name', 'WhatsApp Router')
ON CONFLICT (key) DO NOTHING;
