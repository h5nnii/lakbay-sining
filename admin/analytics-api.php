<?php
/**
 * Analytics Data API — admin-only AJAX endpoint for dynamic report filtering.
 * Returns JSON. All queries run against live data.
 */
if (session_status() === PHP_SESSION_NONE) session_start();

if (empty($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';

header('Content-Type: application/json; charset=UTF-8');
$db     = getDB();
$action = $_GET['action'] ?? '';

try {
    switch ($action) {

        /* ── Artwork Type / Category Stats ─────────────────────────────────
         * Filters: date_from, date_to, artist_id, category_id, medium      */
        case 'artwork_type_stats': {
            $params  = [];
            $awJoin  = '';                                      // appended to ON clause — no WHERE keyword
            $vaWhere = "WHERE va.action_type='artwork_view'";

            if (!empty($_GET['date_from'])) {
                $awJoin  .= ' AND DATE(aw.created_at) >= ?';
                $vaWhere .= ' AND va.visit_date >= ?';
                $params[]  = $_GET['date_from'];
            }
            if (!empty($_GET['date_to'])) {
                $awJoin  .= ' AND DATE(aw.created_at) <= ?';
                $vaWhere .= ' AND va.visit_date <= ?';
                $params[]  = $_GET['date_to'];
            }
            if (!empty($_GET['artist_id'])) {
                $awJoin  .= ' AND aw.artist_id = ?';
                $params[]  = (int)$_GET['artist_id'];
            }
            if (!empty($_GET['category_id'])) {
                $awJoin  .= ' AND aw.category_id = ?';
                $params[]  = (int)$_GET['category_id'];
            }
            if (!empty($_GET['medium'])) {
                $awJoin  .= ' AND aw.medium = ?';
                $params[]  = $_GET['medium'];
            }

            /* Sub-query params (date/artist/category/medium mirror for visitor side) */
            $vParams = [];
            if (!empty($_GET['date_from'])) $vParams[] = $_GET['date_from'];
            if (!empty($_GET['date_to']))   $vParams[] = $_GET['date_to'];
            if (!empty($_GET['artist_id'])) {
                $vaWhere .= ' AND aw2.artist_id = ?';
                $vParams[] = (int)$_GET['artist_id'];
            }
            if (!empty($_GET['category_id'])) {
                $vaWhere .= ' AND aw2.category_id = ?';
                $vParams[] = (int)$_GET['category_id'];
            }
            if (!empty($_GET['medium'])) {
                $vaWhere .= ' AND aw2.medium = ?';
                $vParams[] = $_GET['medium'];
            }

            $stmt = $db->prepare("
                SELECT c.category_id, c.category_name,
                    COUNT(DISTINCT aw.artwork_id)                                          AS total,
                    SUM(CASE WHEN aw.status='Approved' THEN 1 ELSE 0 END)                 AS published,
                    SUM(CASE WHEN aw.status='Pending'  THEN 1 ELSE 0 END)                 AS pending,
                    SUM(CASE WHEN aw.status='Rejected' THEN 1 ELSE 0 END)                 AS rejected,
                    COALESCE(vc.views, 0)                                                  AS views,
                    COALESCE(fb.feedback_cnt, 0)                                           AS inquiries,
                    CASE WHEN COUNT(DISTINCT aw.artwork_id) > 0
                         THEN ROUND(COALESCE(vc.views,0) / COUNT(DISTINCT aw.artwork_id), 1)
                         ELSE 0 END                                                        AS avg_views
                FROM tbl_categories c
                LEFT JOIN tbl_artworks aw ON aw.category_id = c.category_id {$awJoin}
                LEFT JOIN (
                    SELECT aw2.category_id, COUNT(*) AS views
                    FROM tbl_visitor_analytics va
                    JOIN tbl_artworks aw2 ON aw2.artwork_id = va.reference_id
                    {$vaWhere}
                    GROUP BY aw2.category_id
                ) vc ON vc.category_id = c.category_id
                LEFT JOIN (
                    SELECT aw3.category_id, COUNT(*) AS feedback_cnt
                    FROM tbl_feedback f
                    JOIN tbl_artworks aw3 ON aw3.artwork_id = f.artwork_id
                    GROUP BY aw3.category_id
                ) fb ON fb.category_id = c.category_id
                WHERE c.category_type = 'Artwork'
                GROUP BY c.category_id
                ORDER BY published DESC, total DESC
            ");
            $stmt->execute(array_merge($params, $vParams));
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $grandTotal = max(array_sum(array_column($rows, 'published')), 1);
            foreach ($rows as &$r) {
                $r['pct'] = round($r['published'] / $grandTotal * 100, 1);
            }
            unset($r);

            echo json_encode(['success' => true, 'data' => $rows]);
            break;
        }

        /* ── Monthly Upload Analytics ───────────────────────────────────────
         * Filters: year, category_id                                         */
        case 'monthly_uploads': {
            $year       = (int)($_GET['year']        ?? date('Y'));
            $categoryId = (int)($_GET['category_id'] ?? 0);

            $params  = [$year];
            $catJoin = '';
            $catWhere= '';
            if ($categoryId) {
                $catWhere = ' AND a.category_id = ?';
                $params[] = $categoryId;
            }

            $stmt = $db->prepare("
                SELECT
                    DATE_FORMAT(a.created_at, '%Y-%m') AS month,
                    DATE_FORMAT(a.created_at, '%b')    AS month_label,
                    COUNT(*)                            AS total,
                    SUM(CASE WHEN a.status='Approved' THEN 1 ELSE 0 END) AS published,
                    SUM(CASE WHEN a.status='Pending'  THEN 1 ELSE 0 END) AS pending,
                    SUM(CASE WHEN a.status='Rejected' THEN 1 ELSE 0 END) AS rejected,
                    COUNT(DISTINCT a.artist_id)         AS active_artists
                FROM tbl_artworks a
                WHERE YEAR(a.created_at) = ?
                  {$catWhere}
                GROUP BY DATE_FORMAT(a.created_at, '%Y-%m')
                ORDER BY month ASC
            ");
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            /* Most uploaded category for the period */
            $catParams = [$year];
            if ($categoryId) $catParams[] = $categoryId;
            $topCatStmt = $db->prepare("
                SELECT c.category_name, COUNT(*) AS cnt
                FROM tbl_artworks a
                JOIN tbl_categories c ON c.category_id = a.category_id
                WHERE YEAR(a.created_at) = ? " . ($categoryId ? ' AND a.category_id = ?' : '') . "
                GROUP BY a.category_id ORDER BY cnt DESC LIMIT 1
            ");
            $topCatStmt->execute($catParams);
            $topCat = $topCatStmt->fetch(PDO::FETCH_ASSOC);

            echo json_encode([
                'success'      => true,
                'data'         => $rows,
                'top_category' => $topCat['category_name'] ?? '—',
            ]);
            break;
        }

        /* ── Visitor Growth ──────────────────────────────────────────────────
         * period: daily (30d), weekly (12w), monthly (12m)                  */
        case 'visitor_growth': {
            $period = $_GET['period'] ?? 'daily';

            if ($period === 'weekly') {
                $stmt = $db->query("
                    SELECT YEARWEEK(visit_date,1) AS wk,
                           MIN(visit_date)          AS week_start,
                           COUNT(*)                  AS visits,
                           COUNT(DISTINCT visitor_hash) AS unique_visitors
                    FROM tbl_visitor_analytics
                    WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 12 WEEK)
                    GROUP BY YEARWEEK(visit_date,1)
                    ORDER BY wk ASC
                ");
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $labels = array_map(fn($r) => date('M j', strtotime($r['week_start'])), $rows);
            } elseif ($period === 'monthly') {
                $stmt = $db->query("
                    SELECT DATE_FORMAT(visit_date,'%Y-%m') AS mo,
                           COUNT(*)                         AS visits,
                           COUNT(DISTINCT visitor_hash)     AS unique_visitors
                    FROM tbl_visitor_analytics
                    WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                    GROUP BY DATE_FORMAT(visit_date,'%Y-%m')
                    ORDER BY mo ASC
                ");
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $labels = array_map(fn($r) => date('M Y', strtotime($r['mo'].'-01')), $rows);
            } else { // daily
                $stmt = $db->query("
                    SELECT visit_date,
                           COUNT(*)                     AS visits,
                           COUNT(DISTINCT visitor_hash) AS unique_visitors
                    FROM tbl_visitor_analytics
                    WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                    GROUP BY visit_date
                    ORDER BY visit_date ASC
                ");
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $labels = array_map(fn($r) => date('M j', strtotime($r['visit_date'])), $rows);
            }

            echo json_encode([
                'success' => true,
                'labels'  => $labels,
                'visits'  => array_map(fn($r) => (int)$r['visits'],          $rows),
                'unique'  => array_map(fn($r) => (int)$r['unique_visitors'], $rows),
            ]);
            break;
        }

        /* ── Peak Analytics ────────────────────────────────────────────────── */
        case 'peak_analytics': {
            $peakDay = $db->query("
                SELECT DAYNAME(visit_date) AS day_name, COUNT(*) AS cnt
                FROM tbl_visitor_analytics
                GROUP BY DAYOFWEEK(visit_date), DAYNAME(visit_date)
                ORDER BY cnt DESC LIMIT 1
            ")->fetch(PDO::FETCH_ASSOC);

            $peakHour = $db->query("
                SELECT HOUR(visit_time) AS hr, COUNT(*) AS cnt
                FROM tbl_visitor_analytics
                GROUP BY HOUR(visit_time)
                ORDER BY cnt DESC LIMIT 1
            ")->fetch(PDO::FETCH_ASSOC);

            $mostVisited = $db->query("
                SELECT page_title, COUNT(*) AS cnt
                FROM tbl_visitor_analytics WHERE action_type='page_view' AND page_title != ''
                GROUP BY page_title ORDER BY cnt DESC LIMIT 1
            ")->fetch(PDO::FETCH_ASSOC);

            $hourlyData = $db->query("
                SELECT HOUR(visit_time) AS hr, COUNT(*) AS cnt
                FROM tbl_visitor_analytics
                GROUP BY HOUR(visit_time) ORDER BY hr ASC
            ")->fetchAll(PDO::FETCH_ASSOC);

            $dayData = $db->query("
                SELECT DAYNAME(visit_date) AS day, DAYOFWEEK(visit_date) AS dow, COUNT(*) AS cnt
                FROM tbl_visitor_analytics
                GROUP BY DAYOFWEEK(visit_date), DAYNAME(visit_date) ORDER BY dow ASC
            ")->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode([
                'success'      => true,
                'peak_day'     => $peakDay,
                'peak_hour'    => $peakHour,
                'most_visited' => $mostVisited,
                'hourly_data'  => $hourlyData,
                'day_data'     => $dayData,
            ]);
            break;
        }

        /* ── Category Performance ───────────────────────────────────────────── */
        case 'category_performance': {
            $rows = $db->query("
                SELECT c.category_name,
                       COUNT(DISTINCT aw.artwork_id)                         AS published,
                       COALESCE(vc.views, 0)                                 AS views,
                       COALESCE(fb.cnt, 0)                                   AS feedback
                FROM tbl_categories c
                LEFT JOIN tbl_artworks aw ON aw.category_id=c.category_id AND aw.status='Approved'
                LEFT JOIN (
                    SELECT aw2.category_id, COUNT(*) AS views
                    FROM tbl_visitor_analytics va JOIN tbl_artworks aw2 ON aw2.artwork_id=va.reference_id
                    WHERE va.action_type='artwork_view' GROUP BY aw2.category_id
                ) vc ON vc.category_id=c.category_id
                LEFT JOIN (
                    SELECT aw3.category_id, COUNT(*) AS cnt
                    FROM tbl_feedback f JOIN tbl_artworks aw3 ON aw3.artwork_id=f.artwork_id
                    WHERE f.artwork_id IS NOT NULL GROUP BY aw3.category_id
                ) fb ON fb.category_id=c.category_id
                WHERE c.category_type='Artwork'
                GROUP BY c.category_id ORDER BY views DESC
            ")->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['success' => true, 'data' => $rows]);
            break;
        }

        default:
            echo json_encode(['error' => 'Unknown action']);
    }
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
