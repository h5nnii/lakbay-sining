<?php
/**
 * Visitor Tracker — anonymous analytics for public pages
 * Records page visits to tbl_visitor_analytics (no PII stored).
 * Include via public/header.php; call VisitorTracker::track() once per page.
 */

class VisitorTracker {

    public static function track(string $pageTitle = '', string $actionType = 'page_view', int $referenceId = 0): void {
        try {
            if (!defined('BASE_URL')) return;

            $db = getDB();

            // Ensure table exists
            $db->exec("CREATE TABLE IF NOT EXISTS tbl_visitor_analytics (
                visit_id     BIGINT AUTO_INCREMENT PRIMARY KEY,
                session_id   VARCHAR(64)  NOT NULL,
                visitor_hash VARCHAR(64)  DEFAULT NULL,
                visit_date   DATE         NOT NULL,
                visit_time   TIME         NOT NULL,
                device_type  ENUM('Desktop','Mobile','Tablet') DEFAULT 'Desktop',
                browser      VARCHAR(80)  DEFAULT NULL,
                page_url     VARCHAR(500) DEFAULT NULL,
                page_title   VARCHAR(255) DEFAULT NULL,
                action_type  VARCHAR(60)  DEFAULT 'page_view',
                reference_id INT          DEFAULT NULL,
                created_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_visit_date (visit_date),
                INDEX idx_session_id (session_id),
                INDEX idx_action_type (action_type)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $sessionId = session_id();
            if (!$sessionId) {
                $sessionId = bin2hex(random_bytes(16));
            }

            $ip          = self::getClientIP();
            $ua          = $_SERVER['HTTP_USER_AGENT'] ?? '';
            $visitorHash = hash('sha256', $ip . $ua); // anonymised — cannot be reversed to identify user

            $pageUrl = ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '');

            $db->prepare(
                "INSERT INTO tbl_visitor_analytics
                    (session_id, visitor_hash, visit_date, visit_time, device_type, browser, page_url, page_title, action_type, reference_id)
                 VALUES (?, ?, CURDATE(), CURTIME(), ?, ?, ?, ?, ?, ?)"
            )->execute([
                $sessionId,
                $visitorHash,
                self::detectDevice($ua),
                self::detectBrowser($ua),
                mb_strimwidth($pageUrl,   0, 500),
                mb_strimwidth($pageTitle, 0, 255),
                $actionType,
                $referenceId ?: null,
            ]);

        } catch (Exception $e) {
            // Silently fail — tracking must never break the public page
        }
    }

    private static function getClientIP(): string {
        foreach (['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $k) {
            if (!empty($_SERVER[$k])) {
                return explode(',', $_SERVER[$k])[0];
            }
        }
        return 'unknown';
    }

    private static function detectDevice(string $ua): string {
        if (preg_match('/tablet|ipad|playbook|silk/i', $ua)) return 'Tablet';
        if (preg_match('/mobile|android|ip(hone|od)|blackberry|iemobile|kindle|fennec|opera mini/i', $ua)) return 'Mobile';
        return 'Desktop';
    }

    private static function detectBrowser(string $ua): string {
        if (str_contains($ua, 'Edg/') || str_contains($ua, 'Edge/')) return 'Edge';
        if (str_contains($ua, 'OPR/')  || str_contains($ua, 'Opera'))  return 'Opera';
        if (str_contains($ua, 'Chrome'))  return 'Chrome';
        if (str_contains($ua, 'Firefox')) return 'Firefox';
        if (str_contains($ua, 'Safari'))  return 'Safari';
        if (str_contains($ua, 'MSIE') || str_contains($ua, 'Trident')) return 'IE';
        return 'Other';
    }
}
