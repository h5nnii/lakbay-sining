<?php
/**
 * Website Analytics — SAN JUAN Cultural Art Hub
 * Tracks anonymous public visitor behaviour (no PII).
 */

$pageTitle = 'Website Analytics';
require_once 'header.php';

$db = getDB();

/* ── Ensure analytics table exists ── */
try {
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
} catch (Exception $e) {}

/* ── Date range filter ── */
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');          // default: first day of current month
$dateTo   = $_GET['date_to']   ?? date('Y-m-d');           // default: today

$safeFrom = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) ? $dateFrom : date('Y-m-01');
$safeTo   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)   ? $dateTo   : date('Y-m-d');

/* ── Core stats ── */
try {
    $totalVisits   = (int)$db->prepare("SELECT COUNT(*) FROM tbl_visitor_analytics WHERE visit_date BETWEEN ? AND ?")->execute([$safeFrom, $safeTo]) ? $db->prepare("SELECT COUNT(*) FROM tbl_visitor_analytics WHERE visit_date BETWEEN ? AND ?")->execute([$safeFrom, $safeTo]) && 0 : 0;

    $stmt = $db->prepare("SELECT COUNT(*) FROM tbl_visitor_analytics WHERE visit_date BETWEEN ? AND ?");
    $stmt->execute([$safeFrom, $safeTo]);
    $totalVisits = (int)$stmt->fetchColumn();

    $stmt2 = $db->prepare("SELECT COUNT(DISTINCT session_id) FROM tbl_visitor_analytics WHERE visit_date BETWEEN ? AND ?");
    $stmt2->execute([$safeFrom, $safeTo]);
    $uniqueSessions = (int)$stmt2->fetchColumn();

    $stmt3 = $db->prepare("SELECT COUNT(DISTINCT visitor_hash) FROM tbl_visitor_analytics WHERE visit_date BETWEEN ? AND ?");
    $stmt3->execute([$safeFrom, $safeTo]);
    $uniqueVisitors = (int)$stmt3->fetchColumn();

    // Returning visitors: hash appeared in range AND before range start
    $stmt4 = $db->prepare("
        SELECT COUNT(DISTINCT va1.visitor_hash)
        FROM tbl_visitor_analytics va1
        WHERE va1.visit_date BETWEEN ? AND ?
          AND EXISTS (
              SELECT 1 FROM tbl_visitor_analytics va2
              WHERE va2.visitor_hash = va1.visitor_hash
                AND va2.visit_date < ?
          )
    ");
    $stmt4->execute([$safeFrom, $safeTo, $safeFrom]);
    $returningVisitors = (int)$stmt4->fetchColumn();

    // Today's visits
    $visitsToday = (int)$db->query("SELECT COUNT(*) FROM tbl_visitor_analytics WHERE visit_date = CURDATE()")->fetchColumn();

    // Visitor Experience submissions
    $stmtVE = $db->query("SELECT COUNT(*) FROM tbl_visitor_experiences");
    $totalExperiences = (int)$stmtVE->fetchColumn();

    $stmtVEP = $db->query("SELECT COUNT(*) FROM tbl_visitor_experiences WHERE status = 'Pending'");
    $pendingExperiences = (int)$stmtVEP->fetchColumn();

} catch (Exception $e) {
    $totalVisits = $uniqueSessions = $uniqueVisitors = $returningVisitors = $visitsToday = 0;
    $totalExperiences = $pendingExperiences = 0;
}

/* ── QR code scans (exhibit labels → artwork page with ?src=qr) ── */
$qrScans = 0; $qrTop = [];
try {
    $qrStmt = $db->prepare("SELECT COUNT(*) FROM tbl_visitor_analytics WHERE action_type = 'qr_scan' AND visit_date BETWEEN ? AND ?");
    $qrStmt->execute([$safeFrom, $safeTo]);
    $qrScans = (int)$qrStmt->fetchColumn();

    $qrTopStmt = $db->prepare("
        SELECT va.reference_id, COALESCE(a.title, va.page_title) AS title, COUNT(*) AS scans
        FROM tbl_visitor_analytics va
        LEFT JOIN tbl_artworks a ON a.artwork_id = va.reference_id
        WHERE va.action_type = 'qr_scan' AND va.visit_date BETWEEN ? AND ?
        GROUP BY va.reference_id, title
        ORDER BY scans DESC
        LIMIT 5
    ");
    $qrTopStmt->execute([$safeFrom, $safeTo]);
    $qrTop = $qrTopStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

/* ── Munimuni chatbot questions — anonymous log from public/chatbot.php ── */
$cbTotal = $cbAnswered = 0; $cbTopics = []; $cbUnanswered = [];
try {
    $st = $db->prepare("SELECT COUNT(*) AS total, COALESCE(SUM(answered),0) AS answered FROM tbl_chatbot_logs WHERE DATE(created_at) BETWEEN ? AND ?");
    $st->execute([$safeFrom, $safeTo]);
    $r = $st->fetch(PDO::FETCH_ASSOC); $cbTotal = (int)$r['total']; $cbAnswered = (int)$r['answered'];

    $st = $db->prepare("SELECT intent, COUNT(*) AS cnt FROM tbl_chatbot_logs WHERE answered = 1 AND intent IS NOT NULL AND DATE(created_at) BETWEEN ? AND ? GROUP BY intent ORDER BY cnt DESC LIMIT 6");
    $st->execute([$safeFrom, $safeTo]); $cbTopics = $st->fetchAll(PDO::FETCH_ASSOC);

    $st = $db->prepare("SELECT question, MAX(created_at) AS last_at, COUNT(*) AS times FROM tbl_chatbot_logs WHERE answered = 0 AND DATE(created_at) BETWEEN ? AND ? GROUP BY question ORDER BY times DESC, last_at DESC LIMIT 8");
    $st->execute([$safeFrom, $safeTo]); $cbUnanswered = $st->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { /* table is created on the first chat question */ }
$cbTopicNames = [
    'about' => 'About Lakbay Sining', 'free' => 'Is it free?', 'location' => 'Location', 'who_made' => 'Who made it',
    'gallery' => 'Virtual Gallery', 'discover' => 'Finding artworks', 'artists_list' => 'Artists', 'contact_artist' => 'Contact / buy from artist',
    'events' => 'Events', 'join_event' => 'Joining events', 'experience' => 'Sharing experiences', 'news' => 'News',
    'artist_of_month' => 'Artist of the Month', 'featured_artwork' => 'Featured artworks', 'stats' => 'Counts', 'qr' => 'QR codes',
    'coa' => 'Authenticity / COA', 'register_artist' => 'Artist registration', 'requirements' => 'Requirements', 'verification' => 'Verification',
    'login' => 'Login', 'forgot_password' => 'Forgot password', 'upload' => 'Uploading artworks', 'rejected' => 'Rejected artworks',
    'edit_artwork' => 'Editing artworks', 'profile' => 'Artist profile', 'contact_us' => 'Contacting the team', 'accessibility' => 'Text size / language',
    'privacy' => 'Privacy', 'greeting' => 'Greetings', 'thanks' => 'Thank-yous', 'bye' => 'Goodbyes', 'help' => 'What can I ask', 'name_search' => 'Artwork / artist name search',
    'munimuni' => 'Meaning of Munimuni', 'surprise' => 'Surprise me (random artwork)',
];

/* ── Device breakdown ── */
try {
    $devStmt = $db->prepare("
        SELECT device_type, COUNT(*) AS cnt
        FROM tbl_visitor_analytics
        WHERE visit_date BETWEEN ? AND ?
        GROUP BY device_type
        ORDER BY cnt DESC
    ");
    $devStmt->execute([$safeFrom, $safeTo]);
    $deviceStats = $devStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $deviceStats = []; }

/* ── Browser breakdown ── */
try {
    $brStmt = $db->prepare("
        SELECT browser, COUNT(*) AS cnt
        FROM tbl_visitor_analytics
        WHERE visit_date BETWEEN ? AND ?
        GROUP BY browser
        ORDER BY cnt DESC
        LIMIT 8
    ");
    $brStmt->execute([$safeFrom, $safeTo]);
    $browserStats = $brStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $browserStats = []; }

/* ── Top pages ── */
try {
    $pgStmt = $db->prepare("
        SELECT page_title, COUNT(*) AS cnt
        FROM tbl_visitor_analytics
        WHERE visit_date BETWEEN ? AND ?
          AND page_title != ''
        GROUP BY page_title
        ORDER BY cnt DESC
        LIMIT 10
    ");
    $pgStmt->execute([$safeFrom, $safeTo]);
    $topPages = $pgStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $topPages = []; }

/* ── Daily trend (last 30 days) ── */
try {
    $trendStmt = $db->prepare("
        SELECT visit_date, COUNT(*) AS cnt
        FROM tbl_visitor_analytics
        WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
        GROUP BY visit_date
        ORDER BY visit_date ASC
    ");
    $trendStmt->execute();
    $trendRows = $trendStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $trendRows = []; }

/* ── Recent visits ── */
try {
    $recentStmt = $db->prepare("
        SELECT visit_id, session_id, visitor_hash, visit_date, visit_time,
               device_type, browser, page_title, page_url, action_type, created_at
        FROM tbl_visitor_analytics
        WHERE visit_date BETWEEN ? AND ?
        ORDER BY created_at DESC
        LIMIT 50
    ");
    $recentStmt->execute([$safeFrom, $safeTo]);
    $recentVisits = $recentStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $recentVisits = []; }

/* ── Visitor Experience submissions ── */
try {
    $veStmt = $db->query("
        SELECT ve.experience_id, ve.display_name, e.event_name, ve.status,
               ve.submitted_at, ve.caption,
               (SELECT COUNT(*) FROM tbl_visitor_experience_photos p WHERE p.experience_id = ve.experience_id) AS photo_count
        FROM tbl_visitor_experiences ve
        LEFT JOIN tbl_events e ON ve.event_id = e.event_id
        ORDER BY ve.submitted_at DESC
        LIMIT 10
    ");
    $latestExperiences = $veStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $latestExperiences = []; }

/* ── CSV export ── */
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="website_analytics_' . date('Ymd_His') . '.csv"');
    header('Cache-Control: no-store');
    $fp = fopen('php://output', 'w');
    fputs($fp, "\xEF\xBB\xBF");
    fputcsv($fp, ['Visit Date','Visit Time','Session ID','Visitor ID','Device','Browser','Page Title','Page URL','Action Type']);
    foreach ($recentVisits as $v) {
        fputcsv($fp, [
            $v['visit_date'],
            $v['visit_time'],
            substr($v['session_id'], 0, 8) . '…',
            substr($v['visitor_hash'] ?? '', 0, 8) . '…',
            $v['device_type'],
            $v['browser'],
            $v['page_title'],
            $v['page_url'],
            $v['action_type'],
        ]);
    }
    fclose($fp);
    exit;
}

/* ── Build trend chart data ── */
$trendLabels = [];
$trendData   = [];
// Fill with 0 for days with no visits
$period = new DatePeriod(new DateTime('-29 days'), new DateInterval('P1D'), new DateTime('tomorrow'));
$trendMap = [];
foreach ($trendRows as $tr) $trendMap[$tr['visit_date']] = (int)$tr['cnt'];
foreach ($period as $day) {
    $d = $day->format('Y-m-d');
    $trendLabels[] = $day->format('M j');
    $trendData[]   = $trendMap[$d] ?? 0;
}

$deviceColors  = ['Desktop'=>'#5C4033','Mobile'=>'#C8A165','Tablet'=>'#27AE60'];
$browserColors = ['#5C4033','#C8A165','#27AE60','#2980B9','#E67E22','#8E44AD','#C0392B','#16A085'];
$devLabels = array_column($deviceStats,  'device_type');
$devCounts = array_column($deviceStats,  'cnt');
$brLabels  = array_column($browserStats, 'browser');
$brCounts  = array_column($browserStats, 'cnt');
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-chart-line"></i> Website Analytics</h1>
        <p class="page-subtitle">Anonymous engagement data for public visitors — no personal information stored</p>
    </div>
    <div class="page-actions">
        <a href="?date_from=<?php echo $safeFrom; ?>&date_to=<?php echo $safeTo; ?>&export=csv"
           class="btn btn-gold btn-sm"><i class="fas fa-file-csv"></i> Export CSV</a>
        <a href="visitor-experiences.php" class="btn btn-secondary btn-sm">
            <i class="fas fa-images"></i> Visitor Experiences
            <?php if ($pendingExperiences > 0): ?>
                <span class="badge badge-danger" style="font-size:0.62rem;margin-left:0.3rem;"><?php echo $pendingExperiences; ?></span>
            <?php endif; ?>
        </a>
    </div>
</div>

<!-- Date Range Filter -->
<div class="card" style="margin-bottom:1.25rem;">
    <div class="card-body" style="padding:0.85rem 1.25rem;">
        <form method="GET" class="flex flex-wrap gap-2 items-center wa-date-form">
            <span class="wa-date-label" style="font-size:0.8rem;color:var(--wood-medium);font-weight:600;">Date Range:</span>
            <input type="date" name="date_from" class="form-control" style="max-width:160px;"
                   value="<?php echo htmlspecialchars($safeFrom); ?>">
            <span style="font-size:0.82rem;color:var(--wood-medium);">to</span>
            <input type="date" name="date_to" class="form-control" style="max-width:160px;"
                   value="<?php echo htmlspecialchars($safeTo); ?>">
            <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-magnifying-glass"></i> Apply</button>
            <a href="website-analytics.php" class="btn btn-secondary btn-sm"><i class="fas fa-rotate-left"></i> Reset</a>
            <span class="text-sm text-muted wa-date-note" style="margin-left:auto;">
                <i class="fas fa-shield-halved" style="color:var(--gold);margin-right:0.3rem;"></i>
                All visitor data is anonymous — no names, emails, or personal details are collected.
            </span>
        </form>
    </div>
</div>

<!-- Summary Stat Cards -->
<div class="stats-grid" style="grid-template-columns:repeat(auto-fill,minmax(160px,1fr));margin-bottom:1.5rem;">
    <div class="stat-card">
        <div class="stat-card-top gold"></div>
        <div class="stat-icon-wrap"><i class="fas fa-eye"></i></div>
        <div class="stat-label">Page Views</div>
        <div class="stat-value"><?php echo number_format($totalVisits); ?></div>
        <div class="stat-badge gold">Selected Period</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-top brown"></div>
        <div class="stat-icon-wrap" style="background:linear-gradient(135deg,var(--wood-dark),var(--wood-medium));"><i class="fas fa-fingerprint"></i></div>
        <div class="stat-label">Unique Sessions</div>
        <div class="stat-value"><?php echo number_format($uniqueSessions); ?></div>
        <div class="stat-badge gold">Selected Period</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-top green"></div>
        <div class="stat-icon-wrap" style="background:linear-gradient(135deg,#1e8449,var(--success));"><i class="fas fa-user-check"></i></div>
        <div class="stat-label">Unique Visitors</div>
        <div class="stat-value"><?php echo number_format($uniqueVisitors); ?></div>
        <div class="stat-badge" style="background:var(--success-light);color:var(--success);">Anonymised</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-top" style="background:var(--info,#2980b9);"></div>
        <div class="stat-icon-wrap" style="background:linear-gradient(135deg,#1a5276,#2980b9);"><i class="fas fa-rotate"></i></div>
        <div class="stat-label">Returning Visitors</div>
        <div class="stat-value"><?php echo number_format($returningVisitors); ?></div>
        <div class="stat-badge" style="background:#d6eaf8;color:#1a5276;">By Device ID</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-top gold"></div>
        <div class="stat-icon-wrap"><i class="fas fa-calendar-day"></i></div>
        <div class="stat-label">Visits Today</div>
        <div class="stat-value"><?php echo number_format($visitsToday); ?></div>
        <div class="stat-badge gold">Live</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-top" style="background:#8e44ad;"></div>
        <div class="stat-icon-wrap" style="background:linear-gradient(135deg,#6c3483,#8e44ad);"><i class="fas fa-images"></i></div>
        <div class="stat-label">Visitor Experiences</div>
        <div class="stat-value"><?php echo number_format($totalExperiences); ?></div>
        <?php if ($pendingExperiences > 0): ?>
            <div class="stat-badge" style="background:#f8d7ff;color:#6c3483;"><?php echo $pendingExperiences; ?> Pending</div>
        <?php else: ?>
            <div class="stat-badge gold">All Reviewed</div>
        <?php endif; ?>
    </div>
    <div class="stat-card">
        <div class="stat-card-top brown"></div>
        <div class="stat-icon-wrap"><i class="fas fa-qrcode"></i></div>
        <div class="stat-label">QR Code Scans</div>
        <div class="stat-value"><?php echo number_format($qrScans); ?></div>
        <div class="stat-badge gold">From Exhibit Labels</div>
    </div>
</div>

<!-- Chatbot questions -->
<div class="card" style="margin-bottom:1.25rem;">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-comments"></i> Chatbot Questions <span style="font-size:.72rem;font-weight:400;color:var(--wood-medium);">— what visitors ask Munimuni</span></div>
        <span class="badge badge-gold"><?php echo number_format($cbTotal); ?> question<?php echo $cbTotal === 1 ? '' : 's'; ?><?php if ($cbTotal): ?> · <?php echo round($cbAnswered / $cbTotal * 100); ?>% answered<?php endif; ?></span>
    </div>
    <div class="card-body">
        <?php if ($cbTotal === 0): ?>
            <div style="text-align:center;padding:1.5rem 1rem;color:var(--wood-medium);font-style:italic;font-size:0.85rem;">
                No chatbot questions in this period yet. Visitors can ask the assistant using the <strong>Munimuni</strong> chat button on every public page.
            </div>
        <?php else: ?>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem;">
            <div>
                <div style="font-size:.7rem;text-transform:uppercase;letter-spacing:.08em;color:var(--wood-medium);font-weight:700;margin-bottom:.5rem;">Most asked topics</div>
                <?php $cbMax = $cbTopics ? max(array_column($cbTopics, 'cnt')) : 1; foreach ($cbTopics as $t): ?>
                <div style="margin-bottom:.55rem;">
                    <div style="display:flex;justify-content:space-between;font-size:.82rem;"><span style="font-weight:600;color:var(--wood-dark);"><?php echo htmlspecialchars($cbTopicNames[$t['intent']] ?? $t['intent']); ?></span><span style="color:var(--wood-medium);"><?php echo (int)$t['cnt']; ?></span></div>
                    <div style="height:5px;background:rgba(0,0,0,0.07);border-radius:3px;margin-top:.2rem;"><div style="height:5px;width:<?php echo round($t['cnt'] / $cbMax * 100); ?>%;background:var(--gold);border-radius:3px;"></div></div>
                </div>
                <?php endforeach; ?>
            </div>
            <div>
                <div style="font-size:.7rem;text-transform:uppercase;letter-spacing:.08em;color:var(--wood-medium);font-weight:700;margin-bottom:.5rem;">Not answered yet — consider adding these</div>
                <?php if ($cbUnanswered): foreach ($cbUnanswered as $u): ?>
                <div style="font-size:.82rem;padding:.4rem .6rem;background:var(--parchment);border-radius:6px;margin-bottom:.35rem;display:flex;gap:.5rem;justify-content:space-between;">
                    <span style="color:var(--wood-dark);">“<?php echo htmlspecialchars($u['question']); ?>”</span>
                    <span style="color:var(--wood-medium);white-space:nowrap;font-size:.72rem;"><?php echo (int)$u['times'] > 1 ? (int)$u['times'] . '× · ' : ''; ?><?php echo date('M j', strtotime($u['last_at'])); ?></span>
                </div>
                <?php endforeach; else: ?>
                <div style="font-size:.82rem;color:var(--success);"><i class="fas fa-check-circle"></i> Every question in this period was answered.</div>
                <?php endif; ?>
                <div style="font-size:.72rem;color:var(--wood-medium);margin-top:.5rem;">Answers live in <code>includes/chatbot-knowledge.php</code>. Questions are stored anonymously.</div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Most scanned artworks (QR exhibit labels) -->
<div class="card" style="margin-bottom:1.25rem;">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-qrcode"></i> Most Scanned Artworks</div>
        <a href="qr-labels.php?all=1" target="_blank" class="btn btn-sm btn-secondary"><i class="fas fa-print"></i> QR Labels</a>
    </div>
    <div class="card-body" style="padding:0;">
        <?php if (!empty($qrTop)): ?>
            <?php $qrMax = max(array_column($qrTop, 'scans')) ?: 1; foreach ($qrTop as $i => $q): ?>
            <div style="display:flex;align-items:center;gap:0.75rem;padding:0.7rem 1.25rem;border-bottom:1px solid rgba(200,161,101,0.12);">
                <span style="width:22px;height:22px;border-radius:50%;background:rgba(200,161,101,.18);color:var(--gold-dark);font-size:.72rem;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;"><?php echo $i + 1; ?></span>
                <div style="flex:1;min-width:0;">
                    <div style="font-size:0.85rem;font-weight:600;color:var(--wood-dark);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?php echo htmlspecialchars(preg_replace('/^QR Scan: /', '', $q['title'] ?? 'Artwork')); ?></div>
                    <div style="height:5px;background:rgba(0,0,0,0.07);border-radius:3px;margin-top:0.3rem;">
                        <div style="height:5px;width:<?php echo round($q['scans'] / $qrMax * 100); ?>%;background:var(--gold);border-radius:3px;"></div>
                    </div>
                </div>
                <span style="font-weight:700;color:var(--wood-dark);font-size:0.9rem;"><?php echo number_format($q['scans']); ?></span>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="text-align:center;padding:2rem 1rem;color:var(--wood-medium);font-style:italic;font-size:0.85rem;">
                No QR scans in this period yet. Print labels from <strong>Manage Artworks → Print All QR Labels</strong> and place them beside the artworks at your next exhibit.
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- 30-Day Trend + Device Breakdown -->
<div style="display:grid;grid-template-columns:2fr 1fr;gap:1.25rem;margin-bottom:1.25rem;">

    <!-- 30-Day Trend -->
    <div class="card">
        <div class="card-header"><div class="card-title"><i class="fas fa-chart-line"></i> 30-Day Visit Trend</div></div>
        <div class="card-body">
            <?php if (array_sum($trendData) > 0): ?>
                <canvas id="trendChart" style="max-height:220px;"></canvas>
            <?php else: ?>
                <div style="text-align:center;padding:3rem;color:var(--wood-medium);font-style:italic;font-size:0.85rem;">
                    <i class="fas fa-chart-line" style="font-size:2.5rem;opacity:0.2;display:block;margin-bottom:0.5rem;"></i>
                    No visit data yet. Once public pages are visited, the chart will populate here.
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Device Breakdown -->
    <div class="card">
        <div class="card-header"><div class="card-title"><i class="fas fa-mobile-screen"></i> Device Types</div></div>
        <div class="card-body">
            <?php if (!empty($deviceStats)): ?>
                <canvas id="deviceChart" style="max-height:180px;margin-bottom:1rem;"></canvas>
                <div style="display:flex;flex-direction:column;gap:0.5rem;">
                    <?php
                    $devTotal = array_sum(array_column($deviceStats, 'cnt')) ?: 1;
                    foreach ($deviceStats as $dv):
                        $pct = round(($dv['cnt'] / $devTotal) * 100, 1);
                        $clr = $deviceColors[$dv['device_type']] ?? '#888';
                    ?>
                    <div>
                        <div style="display:flex;justify-content:space-between;font-size:0.78rem;margin-bottom:0.2rem;">
                            <span style="font-weight:600;color:var(--wood-dark);"><?php echo htmlspecialchars($dv['device_type']); ?></span>
                            <span style="color:var(--wood-medium);"><?php echo number_format($dv['cnt']); ?> (<?php echo $pct; ?>%)</span>
                        </div>
                        <div style="height:6px;background:rgba(0,0,0,0.08);border-radius:3px;">
                            <div style="height:6px;width:<?php echo $pct; ?>%;background:<?php echo $clr; ?>;border-radius:3px;"></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="text-align:center;padding:2rem;color:var(--wood-medium);font-style:italic;font-size:0.83rem;">
                    No device data yet.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Top Pages + Browser Breakdown -->
<div style="display:grid;grid-template-columns:3fr 2fr;gap:1.25rem;margin-bottom:1.25rem;">

    <!-- Top Pages -->
    <div class="card">
        <div class="card-header"><div class="card-title"><i class="fas fa-ranking-star"></i> Top Pages Visited</div></div>
        <div class="card-body" style="padding:0;">
            <?php if (!empty($topPages)): ?>
                <?php
                $pgTotal = array_sum(array_column($topPages, 'cnt')) ?: 1;
                $rank = 1;
                foreach ($topPages as $pg):
                    $pct = round(($pg['cnt'] / $pgTotal) * 100, 1);
                ?>
                <div style="display:flex;align-items:center;gap:0.75rem;padding:0.6rem 1.25rem;border-bottom:1px solid rgba(200,161,101,0.1);">
                    <span style="font-size:0.72rem;color:var(--gold-dark);font-weight:700;min-width:1.5rem;text-align:right;"><?php echo $rank++; ?></span>
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:0.82rem;font-weight:600;color:var(--wood-dark);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                            <?php echo htmlspecialchars($pg['page_title'] ?: '(Untitled)'); ?>
                        </div>
                        <div style="height:4px;background:rgba(200,161,101,0.15);border-radius:2px;margin-top:0.25rem;">
                            <div style="height:4px;width:<?php echo $pct; ?>%;background:var(--gold);border-radius:2px;"></div>
                        </div>
                    </div>
                    <span style="font-size:0.76rem;color:var(--wood-medium);font-weight:700;min-width:2.5rem;text-align:right;"><?php echo number_format($pg['cnt']); ?></span>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="text-align:center;padding:2.5rem;color:var(--wood-medium);font-style:italic;font-size:0.84rem;">
                    No page data yet.
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Browser Breakdown -->
    <div class="card">
        <div class="card-header"><div class="card-title"><i class="fas fa-globe"></i> Browser Usage</div></div>
        <div class="card-body" style="padding:0;">
            <?php if (!empty($browserStats)): ?>
                <?php
                $brTotal = array_sum(array_column($browserStats, 'cnt')) ?: 1;
                foreach ($browserStats as $i => $br):
                    $pct = round(($br['cnt'] / $brTotal) * 100, 1);
                    $clr = $browserColors[$i % count($browserColors)];
                    $ico = match($br['browser']) {
                        'Chrome'  => 'fab fa-chrome',
                        'Firefox' => 'fab fa-firefox-browser',
                        'Safari'  => 'fab fa-safari',
                        'Edge'    => 'fab fa-edge',
                        'Opera'   => 'fab fa-opera',
                        default   => 'fas fa-globe',
                    };
                ?>
                <div style="display:flex;align-items:center;gap:0.65rem;padding:0.55rem 1.25rem;border-bottom:1px solid rgba(200,161,101,0.1);">
                    <i class="<?php echo $ico; ?>" style="color:<?php echo $clr; ?>;min-width:1rem;font-size:0.9rem;"></i>
                    <div style="flex:1;">
                        <div style="display:flex;justify-content:space-between;font-size:0.78rem;">
                            <span style="font-weight:600;color:var(--wood-dark);"><?php echo htmlspecialchars($br['browser']); ?></span>
                            <span style="color:var(--wood-medium);"><?php echo number_format($br['cnt']); ?></span>
                        </div>
                        <div style="height:4px;background:rgba(0,0,0,0.07);border-radius:2px;margin-top:0.2rem;">
                            <div style="height:4px;width:<?php echo $pct; ?>%;background:<?php echo $clr; ?>;border-radius:2px;"></div>
                        </div>
                    </div>
                    <span style="font-size:0.72rem;color:var(--wood-medium);"><?php echo $pct; ?>%</span>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="text-align:center;padding:2.5rem;color:var(--wood-medium);font-style:italic;font-size:0.84rem;">
                    No browser data yet.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Recent Visits Table -->
<div class="card" style="margin-bottom:1.25rem;">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-clock"></i> Recent Visits</div>
        <span class="badge badge-gold"><?php echo number_format(count($recentVisits)); ?> shown</span>
    </div>
    <div class="card-body" style="padding:0;">
        <?php if (!empty($recentVisits)): ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Visit Date</th>
                        <th>Visit Time</th>
                        <th>Visitor ID</th>
                        <th>Device</th>
                        <th>Browser</th>
                        <th>Page Visited</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentVisits as $v): ?>
                    <tr>
                        <td class="text-sm fw-600"><?php echo date('M j, Y', strtotime($v['visit_date'])); ?></td>
                        <td class="text-xs text-muted"><?php echo date('g:i:s A', strtotime($v['visit_time'])); ?></td>
                        <td class="text-xs text-muted" style="font-family:monospace;">
                            <?php echo substr($v['visitor_hash'] ?? '???', 0, 8); ?>…
                        </td>
                        <td>
                            <?php
                                $dIcon = match($v['device_type']) {
                                    'Mobile' => 'fa-mobile-screen-button',
                                    'Tablet' => 'fa-tablet-screen-button',
                                    default  => 'fa-desktop',
                                };
                            ?>
                            <span class="text-xs" style="display:flex;align-items:center;gap:0.3rem;">
                                <i class="fas <?php echo $dIcon; ?>" style="color:var(--wood-medium);"></i>
                                <?php echo htmlspecialchars($v['device_type']); ?>
                            </span>
                        </td>
                        <td class="text-xs"><?php echo htmlspecialchars($v['browser'] ?? '—'); ?></td>
                        <td class="text-xs" style="max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"
                            title="<?php echo htmlspecialchars($v['page_url']); ?>">
                            <?php echo htmlspecialchars($v['page_title'] ?: basename($v['page_url'] ?? 'Unknown')); ?>
                        </td>
                        <td>
                            <span class="badge badge-gold" style="font-size:0.62rem;">
                                <?php echo htmlspecialchars(str_replace('_', ' ', $v['action_type'])); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div style="text-align:center;padding:3rem;color:var(--wood-medium);">
            <div style="font-size:3rem;opacity:0.2;margin-bottom:0.75rem;"><i class="fas fa-chart-line"></i></div>
            <div style="font-style:italic;font-size:0.88rem;">
                No visit data for this period. The tracker logs visits automatically when public pages are loaded.
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Visitor Experience Submissions (Part IV) -->
<div class="card">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-images"></i> Recent Visitor Experience Submissions</div>
        <a href="visitor-experiences.php" class="btn btn-gold btn-sm">Manage All <i class="fas fa-arrow-right"></i></a>
    </div>
    <div class="card-body" style="padding:0;">
        <?php if (!empty($latestExperiences)): ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Display Name</th>
                        <th>Event Name</th>
                        <th>Submission Date</th>
                        <th>Status</th>
                        <th>Photos</th>
                        <th>Caption Preview</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($latestExperiences as $exp):
                        $stCls = match($exp['status'] ?? 'Pending') {
                            'Approved' => 'badge-success',
                            'Rejected' => 'badge-danger',
                            default    => 'badge-warning',
                        };
                    ?>
                    <tr>
                        <td class="fw-600 text-brown text-sm"><?php echo htmlspecialchars($exp['display_name'] ?? 'Anonymous'); ?></td>
                        <td class="text-sm"><?php echo htmlspecialchars($exp['event_name'] ?? '—'); ?></td>
                        <td class="text-xs text-muted">
                            <?php echo $exp['submitted_at'] ? date('M j, Y', strtotime($exp['submitted_at'])) : '—'; ?>
                        </td>
                        <td>
                            <span class="badge <?php echo $stCls; ?>" style="font-size:0.67rem;">
                                <?php echo htmlspecialchars($exp['status'] ?? 'Pending'); ?>
                            </span>
                        </td>
                        <td class="text-xs text-muted text-center"><?php echo (int)$exp['photo_count']; ?></td>
                        <td class="text-xs text-muted" style="max-width:200px;">
                            <?php echo htmlspecialchars(mb_strimwidth($exp['caption'] ?? '', 0, 80, '…')); ?>
                        </td>
                        <td>
                            <a href="visitor-experiences.php" class="btn btn-sm btn-outline btn-icon" title="Moderate">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div style="text-align:center;padding:2.5rem;color:var(--wood-medium);font-style:italic;font-size:0.85rem;">
            <i class="fas fa-images" style="font-size:2rem;opacity:0.2;display:block;margin-bottom:0.5rem;"></i>
            No visitor experience submissions yet.
        </div>
        <?php endif; ?>
    </div>
</div>

<?php if (array_sum($trendData) > 0 || !empty($deviceStats)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
<?php endif; ?>

<?php if (array_sum($trendData) > 0): ?>
<script>
(function(){
    var ctx = document.getElementById('trendChart');
    if (!ctx) return;
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($trendLabels); ?>,
            datasets: [{
                label: 'Page Views',
                data: <?php echo json_encode($trendData); ?>,
                borderColor: '#C8A165',
                backgroundColor: 'rgba(200,161,101,0.1)',
                borderWidth: 2,
                tension: 0.35,
                fill: true,
                pointRadius: 3,
                pointBackgroundColor: '#C8A165',
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0, font: { size: 11 } }, grid: { color: 'rgba(0,0,0,0.05)' } },
                x: { ticks: { font: { size: 10 }, maxRotation: 45 }, grid: { display: false } }
            }
        }
    });
})();
</script>
<?php endif; ?>

<?php if (!empty($deviceStats)): ?>
<script>
(function(){
    var ctx = document.getElementById('deviceChart');
    if (!ctx) return;
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($devLabels); ?>,
            datasets: [{
                data: <?php echo json_encode($devCounts); ?>,
                backgroundColor: ['#5C4033','#C8A165','#27AE60'],
                borderWidth: 2,
                borderColor: '#fff',
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom', labels: { font: { size: 11 }, padding: 10 } } }
        }
    });
})();
</script>
<?php endif; ?>

<?php require_once 'footer.php'; ?>
