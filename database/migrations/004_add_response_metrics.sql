-- Migration: 004_add_response_metrics.sql
-- Raporlama sistemi için yanıt süresi ve performans metrikleri

-- Mevcut message_logs tablosuna yeni kolonlar ekle
ALTER TABLE message_logs ADD COLUMN IF NOT EXISTS response_time_seconds INTEGER;
ALTER TABLE message_logs ADD COLUMN IF NOT EXISTS is_resolved BOOLEAN DEFAULT false;
ALTER TABLE message_logs ADD COLUMN IF NOT EXISTS resolved_at TIMESTAMP;
ALTER TABLE message_logs ADD COLUMN IF NOT EXISTS resolved_by VARCHAR(100);

-- Günlük istatistik özet tablosu (performans optimizasyonu için)
CREATE TABLE IF NOT EXISTS daily_stats (
    id SERIAL PRIMARY KEY,
    stat_date DATE NOT NULL UNIQUE,
    total_messages INTEGER DEFAULT 0,
    incoming_messages INTEGER DEFAULT 0,
    outgoing_messages INTEGER DEFAULT 0,
    unique_users INTEGER DEFAULT 0,
    avg_response_time_seconds INTEGER,
    auto_reply_count INTEGER DEFAULT 0,
    email_sent_count INTEGER DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Departman bazlı günlük istatistikler
CREATE TABLE IF NOT EXISTS department_daily_stats (
    id SERIAL PRIMARY KEY,
    stat_date DATE NOT NULL,
    department_id INTEGER REFERENCES departments(id) ON DELETE CASCADE,
    total_messages INTEGER DEFAULT 0,
    avg_response_time_seconds INTEGER,
    resolved_count INTEGER DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(stat_date, department_id)
);

-- Saatlik dağılım tablosu
CREATE TABLE IF NOT EXISTS hourly_stats (
    id SERIAL PRIMARY KEY,
    stat_date DATE NOT NULL,
    hour_of_day INTEGER NOT NULL CHECK (hour_of_day >= 0 AND hour_of_day <= 23),
    message_count INTEGER DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(stat_date, hour_of_day)
);

-- İndeksler
CREATE INDEX IF NOT EXISTS idx_daily_stats_date ON daily_stats(stat_date DESC);
CREATE INDEX IF NOT EXISTS idx_dept_daily_stats_date ON department_daily_stats(stat_date DESC);
CREATE INDEX IF NOT EXISTS idx_dept_daily_stats_dept ON department_daily_stats(department_id);
CREATE INDEX IF NOT EXISTS idx_hourly_stats_date ON hourly_stats(stat_date DESC);
CREATE INDEX IF NOT EXISTS idx_message_logs_response_time ON message_logs(response_time_seconds) WHERE response_time_seconds IS NOT NULL;
CREATE INDEX IF NOT EXISTS idx_message_logs_resolved ON message_logs(is_resolved) WHERE is_resolved = true;

-- Günlük istatistik hesaplama fonksiyonu
CREATE OR REPLACE FUNCTION calculate_daily_stats(target_date DATE)
RETURNS void AS $$
BEGIN
    INSERT INTO daily_stats (
        stat_date,
        total_messages,
        incoming_messages,
        outgoing_messages,
        unique_users,
        avg_response_time_seconds,
        auto_reply_count,
        email_sent_count
    )
    SELECT
        target_date,
        COUNT(*),
        COUNT(*) FILTER (WHERE direction = 'incoming'),
        COUNT(*) FILTER (WHERE direction = 'outgoing'),
        COUNT(DISTINCT phone_number),
        AVG(response_time_seconds)::INTEGER,
        COUNT(*) FILTER (WHERE auto_reply_sent = true),
        COUNT(*) FILTER (WHERE email_sent = true)
    FROM message_logs
    WHERE DATE(created_at) = target_date
    ON CONFLICT (stat_date) DO UPDATE SET
        total_messages = EXCLUDED.total_messages,
        incoming_messages = EXCLUDED.incoming_messages,
        outgoing_messages = EXCLUDED.outgoing_messages,
        unique_users = EXCLUDED.unique_users,
        avg_response_time_seconds = EXCLUDED.avg_response_time_seconds,
        auto_reply_count = EXCLUDED.auto_reply_count,
        email_sent_count = EXCLUDED.email_sent_count,
        updated_at = CURRENT_TIMESTAMP;
END;
$$ LANGUAGE plpgsql;

-- Departman günlük istatistik hesaplama fonksiyonu
CREATE OR REPLACE FUNCTION calculate_department_daily_stats(target_date DATE)
RETURNS void AS $$
BEGIN
    INSERT INTO department_daily_stats (
        stat_date,
        department_id,
        total_messages,
        avg_response_time_seconds,
        resolved_count
    )
    SELECT
        target_date,
        department_id,
        COUNT(*),
        AVG(response_time_seconds)::INTEGER,
        COUNT(*) FILTER (WHERE is_resolved = true)
    FROM message_logs
    WHERE DATE(created_at) = target_date AND department_id IS NOT NULL
    GROUP BY department_id
    ON CONFLICT (stat_date, department_id) DO UPDATE SET
        total_messages = EXCLUDED.total_messages,
        avg_response_time_seconds = EXCLUDED.avg_response_time_seconds,
        resolved_count = EXCLUDED.resolved_count;
END;
$$ LANGUAGE plpgsql;

-- Saatlik istatistik hesaplama fonksiyonu
CREATE OR REPLACE FUNCTION calculate_hourly_stats(target_date DATE)
RETURNS void AS $$
BEGIN
    INSERT INTO hourly_stats (stat_date, hour_of_day, message_count)
    SELECT
        target_date,
        EXTRACT(HOUR FROM created_at)::INTEGER,
        COUNT(*)
    FROM message_logs
    WHERE DATE(created_at) = target_date
    GROUP BY EXTRACT(HOUR FROM created_at)
    ON CONFLICT (stat_date, hour_of_day) DO UPDATE SET
        message_count = EXCLUDED.message_count;
END;
$$ LANGUAGE plpgsql;
