<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Database\Connection;
use PDO;

class StatsRepository
{
    private PDO $db;
    private bool $hasDirectionColumn = true;

    public function __construct()
    {
        $this->db = Connection::getInstance();
        $this->checkDirectionColumn();
    }

    /**
     * direction kolonu var mı kontrol et
     */
    private function checkDirectionColumn(): void
    {
        try {
            $stmt = $this->db->query("SELECT column_name FROM information_schema.columns WHERE table_name = 'message_logs' AND column_name = 'direction' LIMIT 1");
            $this->hasDirectionColumn = $stmt->fetchColumn() !== false;
        } catch (\PDOException $e) {
            $this->hasDirectionColumn = false;
        }
    }

    /**
     * Zaman serisi verileri (günlük mesaj sayıları)
     */
    public function getTimeSeries(string $startDate, string $endDate, string $groupBy = 'day'): array
    {
        $format = match ($groupBy) {
            'hour' => "TO_CHAR(created_at, 'YYYY-MM-DD HH24:00')",
            'week' => "TO_CHAR(DATE_TRUNC('week', created_at), 'YYYY-MM-DD')",
            'month' => "TO_CHAR(DATE_TRUNC('month', created_at), 'YYYY-MM')",
            default => "TO_CHAR(DATE_TRUNC('day', created_at), 'YYYY-MM-DD')",
        };

        if ($this->hasDirectionColumn) {
            $sql = "
                SELECT
                    {$format} as period,
                    COUNT(*) as total,
                    COUNT(*) FILTER (WHERE COALESCE(direction, 'incoming') = 'incoming') as incoming,
                    COUNT(*) FILTER (WHERE direction = 'outgoing') as outgoing
                FROM message_logs
                WHERE created_at >= ? AND created_at <= ?
                GROUP BY {$format}
                ORDER BY period ASC
            ";
        } else {
            $sql = "
                SELECT
                    {$format} as period,
                    COUNT(*) as total,
                    COUNT(*) as incoming,
                    0 as outgoing
                FROM message_logs
                WHERE created_at >= ? AND created_at <= ?
                GROUP BY {$format}
                ORDER BY period ASC
            ";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Departman performans metrikleri
     */
    public function getDepartmentPerformance(string $startDate, string $endDate): array
    {
        if ($this->hasDirectionColumn) {
            $sql = "
                SELECT
                    d.id,
                    d.name,
                    d.slug,
                    COUNT(m.id) as total_messages,
                    COUNT(m.id) FILTER (WHERE COALESCE(m.direction, 'incoming') = 'incoming') as incoming_messages,
                    COUNT(m.id) FILTER (WHERE m.direction = 'outgoing') as outgoing_messages,
                    COUNT(m.id) FILTER (WHERE m.auto_reply_sent = true) as auto_reply_count,
                    COUNT(m.id) FILTER (WHERE m.email_sent = true) as email_sent_count,
                    COUNT(DISTINCT m.phone_number) as unique_users
                FROM departments d
                LEFT JOIN message_logs m ON d.id = m.department_id
                    AND m.created_at >= ? AND m.created_at <= ?
                WHERE d.is_active = true
                GROUP BY d.id, d.name, d.slug
                ORDER BY total_messages DESC
            ";
        } else {
            $sql = "
                SELECT
                    d.id,
                    d.name,
                    d.slug,
                    COUNT(m.id) as total_messages,
                    COUNT(m.id) as incoming_messages,
                    0 as outgoing_messages,
                    COUNT(m.id) FILTER (WHERE m.auto_reply_sent = true) as auto_reply_count,
                    COUNT(m.id) FILTER (WHERE m.email_sent = true) as email_sent_count,
                    COUNT(DISTINCT m.phone_number) as unique_users
                FROM departments d
                LEFT JOIN message_logs m ON d.id = m.department_id
                    AND m.created_at >= ? AND m.created_at <= ?
                WHERE d.is_active = true
                GROUP BY d.id, d.name, d.slug
                ORDER BY total_messages DESC
            ";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Saat bazlı dağılım
     */
    public function getHourlyDistribution(string $startDate, string $endDate): array
    {
        $stmt = $this->db->prepare("
            SELECT
                EXTRACT(HOUR FROM created_at)::INTEGER as hour,
                COUNT(*) as count
            FROM message_logs
            WHERE created_at >= ? AND created_at <= ?
            GROUP BY EXTRACT(HOUR FROM created_at)
            ORDER BY hour ASC
        ");
        $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);

        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 0-23 saat için tam veri seti oluştur
        $hourlyData = array_fill(0, 24, 0);
        foreach ($results as $row) {
            $hourlyData[(int)$row['hour']] = (int)$row['count'];
        }

        return $hourlyData;
    }

    /**
     * Hafta günlerine göre dağılım
     */
    public function getWeekdayDistribution(string $startDate, string $endDate): array
    {
        $stmt = $this->db->prepare("
            SELECT
                EXTRACT(DOW FROM created_at)::INTEGER as day_of_week,
                COUNT(*) as count
            FROM message_logs
            WHERE created_at >= ? AND created_at <= ?
            GROUP BY EXTRACT(DOW FROM created_at)
            ORDER BY day_of_week ASC
        ");
        $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);

        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 0-6 günler için tam veri seti (0=Pazar, 6=Cumartesi)
        $weekdayData = array_fill(0, 7, 0);
        foreach ($results as $row) {
            $weekdayData[(int)$row['day_of_week']] = (int)$row['count'];
        }

        return $weekdayData;
    }

    /**
     * Mesaj tipi dağılımı
     */
    public function getMessageTypeDistribution(string $startDate, string $endDate): array
    {
        $stmt = $this->db->prepare("
            SELECT
                COALESCE(message_type, 'text') as type,
                COUNT(*) as count
            FROM message_logs
            WHERE created_at >= ? AND created_at <= ?
            GROUP BY message_type
            ORDER BY count DESC
        ");
        $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * En çok kullanılan anahtar kelimeler
     */
    public function getTopKeywords(string $startDate, string $endDate, int $limit = 10): array
    {
        $stmt = $this->db->prepare("
            SELECT
                matched_keyword as keyword,
                COUNT(*) as count
            FROM message_logs
            WHERE matched_keyword IS NOT NULL
                AND matched_keyword != ''
                AND created_at >= ? AND created_at <= ?
            GROUP BY matched_keyword
            ORDER BY count DESC
            LIMIT ?
        ");
        $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59', $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Genel istatistik özeti
     */
    public function getSummary(string $startDate, string $endDate): array
    {
        if ($this->hasDirectionColumn) {
            $sql = "
                SELECT
                    COUNT(*) as total_messages,
                    COUNT(*) FILTER (WHERE COALESCE(direction, 'incoming') = 'incoming') as incoming_messages,
                    COUNT(*) FILTER (WHERE direction = 'outgoing') as outgoing_messages,
                    COUNT(DISTINCT phone_number) as unique_users,
                    COUNT(*) FILTER (WHERE auto_reply_sent = true) as auto_reply_count,
                    COUNT(*) FILTER (WHERE email_sent = true) as email_sent_count
                FROM message_logs
                WHERE created_at >= ? AND created_at <= ?
            ";
        } else {
            $sql = "
                SELECT
                    COUNT(*) as total_messages,
                    COUNT(*) as incoming_messages,
                    0 as outgoing_messages,
                    COUNT(DISTINCT phone_number) as unique_users,
                    COUNT(*) FILTER (WHERE auto_reply_sent = true) as auto_reply_count,
                    COUNT(*) FILTER (WHERE email_sent = true) as email_sent_count
                FROM message_logs
                WHERE created_at >= ? AND created_at <= ?
            ";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        // fetch() false döndürebilir
        if (!$result) {
            return [
                'total_messages' => 0,
                'incoming_messages' => 0,
                'outgoing_messages' => 0,
                'unique_users' => 0,
                'auto_reply_count' => 0,
                'email_sent_count' => 0,
            ];
        }

        return $result;
    }

    /**
     * Karşılaştırma verileri (önceki dönem ile)
     */
    public function getComparison(string $currentStart, string $currentEnd, string $previousStart, string $previousEnd): array
    {
        $current = $this->getSummary($currentStart, $currentEnd);
        $previous = $this->getSummary($previousStart, $previousEnd);

        $calculateChange = function ($current, $previous) {
            if ($previous == 0) return $current > 0 ? 100 : 0;
            return round((($current - $previous) / $previous) * 100, 1);
        };

        return [
            'current' => $current,
            'previous' => $previous,
            'changes' => [
                'total_messages' => $calculateChange($current['total_messages'] ?? 0, $previous['total_messages'] ?? 0),
                'unique_users' => $calculateChange($current['unique_users'] ?? 0, $previous['unique_users'] ?? 0),
                'auto_reply_count' => $calculateChange($current['auto_reply_count'] ?? 0, $previous['auto_reply_count'] ?? 0),
                'email_sent_count' => $calculateChange($current['email_sent_count'] ?? 0, $previous['email_sent_count'] ?? 0),
            ],
        ];
    }

    /**
     * En aktif kullanıcılar
     */
    public function getTopUsers(string $startDate, string $endDate, int $limit = 10): array
    {
        $stmt = $this->db->prepare("
            SELECT
                phone_number,
                MAX(sender_name) as sender_name,
                COUNT(*) as message_count,
                MAX(created_at) as last_message_at
            FROM message_logs
            WHERE created_at >= ? AND created_at <= ?
            GROUP BY phone_number
            ORDER BY message_count DESC
            LIMIT ?
        ");
        $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59', $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Yanıt süresi dağılımı (opsiyonel - kolon varsa çalışır)
     */
    public function getResponseTimeDistribution(string $startDate, string $endDate): array
    {
        // Bu özellik 004 migration gerektirir
        // Kolon yoksa boş array döner
        try {
            $stmt = $this->db->prepare("
                SELECT
                    CASE
                        WHEN response_time_seconds < 60 THEN '< 1 dk'
                        WHEN response_time_seconds < 300 THEN '1-5 dk'
                        WHEN response_time_seconds < 900 THEN '5-15 dk'
                        WHEN response_time_seconds < 3600 THEN '15-60 dk'
                        ELSE '> 1 saat'
                    END as range,
                    COUNT(*) as count
                FROM message_logs
                WHERE response_time_seconds IS NOT NULL
                    AND created_at >= ? AND created_at <= ?
                GROUP BY
                    CASE
                        WHEN response_time_seconds < 60 THEN '< 1 dk'
                        WHEN response_time_seconds < 300 THEN '1-5 dk'
                        WHEN response_time_seconds < 900 THEN '5-15 dk'
                        WHEN response_time_seconds < 3600 THEN '15-60 dk'
                        ELSE '> 1 saat'
                    END
                ORDER BY MIN(response_time_seconds) ASC
            ");
            $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            // Kolon henüz yok
            return [];
        }
    }

    /**
     * Günlük istatistik özetini kaydet (cron job için)
     */
    public function saveDailySummary(string $date): void
    {
        try {
            // PostgreSQL fonksiyonlarını çağır
            $this->db->prepare("SELECT calculate_daily_stats(?)")->execute([$date]);
            $this->db->prepare("SELECT calculate_department_daily_stats(?)")->execute([$date]);
            $this->db->prepare("SELECT calculate_hourly_stats(?)")->execute([$date]);
        } catch (\PDOException $e) {
            // Fonksiyonlar henüz oluşturulmamış olabilir
            error_log("Stats calculation failed: " . $e->getMessage());
        }
    }

    /**
     * Önbelleklenmiş günlük istatistikleri getir
     */
    public function getCachedDailyStats(string $startDate, string $endDate): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT *
                FROM daily_stats
                WHERE stat_date >= ? AND stat_date <= ?
                ORDER BY stat_date ASC
            ");
            $stmt->execute([$startDate, $endDate]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            // Tablo henüz yok
            return [];
        }
    }

    /**
     * Dashboard için hızlı özet
     */
    public function getQuickSummary(): array
    {
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $weekAgo = date('Y-m-d', strtotime('-7 days'));
        $monthAgo = date('Y-m-d', strtotime('-30 days'));

        return [
            'today' => $this->getSummary($today, $today),
            'yesterday' => $this->getSummary($yesterday, $yesterday),
            'this_week' => $this->getSummary($weekAgo, $today),
            'this_month' => $this->getSummary($monthAgo, $today),
        ];
    }
}
