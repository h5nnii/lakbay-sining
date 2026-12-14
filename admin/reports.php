<?php
/**
 * Reports & Analytics — Lakbay Sining Cultural Art Hub
 * Comprehensive platform analytics with real-time data.
 */
$pageTitle = 'Reports';
require_once 'header.php';
require_once __DIR__ . '/../models/Dashboard.php';

$dashboard = new Dashboard();
$db        = getDB();

/* ══ CULTURAL ENGAGEMENT METRICS ═══════════════════════════════════════════ */
$publishedCount = (int)$db->query("SELECT COUNT(*) FROM tbl_artworks WHERE status='Approved'")->fetchColumn();
$pendingCount   = (int)$db->query("SELECT COUNT(*) FROM tbl_artworks WHERE status='Pending'")->fetchColumn();
$totalArtists   = (int)$db->query("SELECT COUNT(*) FROM tbl_artists ar JOIN tbl_users u ON u.user_id=ar.user_id WHERE ar.verification_status='Verified' AND u.status='Active'")->fetchColumn();
$totalUsers     = (int)$db->query("SELECT COUNT(*) FROM tbl_users")->fetchColumn();
$totalEvents    = (int)$db->query("SELECT COUNT(*) FROM tbl_events")->fetchColumn();

try { $feedbackTotal    = (int)$db->query("SELECT COUNT(*) FROM tbl_feedback")->fetchColumn(); } catch(Exception $e){$feedbackTotal=0;}
try { $veTotal          = (int)$db->query("SELECT COUNT(*) FROM tbl_visitor_experiences")->fetchColumn(); } catch(Exception $e){$veTotal=0;}
try { $veApproved       = (int)$db->query("SELECT COUNT(*) FROM tbl_visitor_experiences WHERE status='Approved'")->fetchColumn(); } catch(Exception $e){$veApproved=0;}
try { $vePending        = (int)$db->query("SELECT COUNT(*) FROM tbl_visitor_experiences WHERE status='Pending'")->fetchColumn(); } catch(Exception $e){$vePending=0;}
try { $vePhotos         = (int)$db->query("SELECT COUNT(*) FROM tbl_visitor_experience_photos")->fetchColumn(); } catch(Exception $e){$vePhotos=0;}

try {
    $totalVisits        = (int)$db->query("SELECT COUNT(*) FROM tbl_visitor_analytics")->fetchColumn();
    $uniqueVisitors     = (int)$db->query("SELECT COUNT(DISTINCT visitor_hash) FROM tbl_visitor_analytics")->fetchColumn();
    $artworkViews       = (int)$db->query("SELECT COUNT(*) FROM tbl_visitor_analytics WHERE action_type='artwork_view'")->fetchColumn();
    $artistViews        = (int)$db->query("SELECT COUNT(*) FROM tbl_visitor_analytics WHERE action_type='artist_view'")->fetchColumn();
    $qrScans = 0;
    try { $qrScans = (int)$db->query("SELECT COUNT(*) FROM tbl_visitor_analytics WHERE action_type='qr_scan'")->fetchColumn(); } catch(Exception $e) {}
    $eventViews         = (int)$db->query("SELECT COUNT(*) FROM tbl_visitor_analytics WHERE action_type='event_view'")->fetchColumn();
    $contactClicks      = (int)$db->query("SELECT COUNT(*) FROM tbl_visitor_analytics WHERE action_type='contact_click'")->fetchColumn();
    $searchUses         = (int)$db->query("SELECT COUNT(*) FROM tbl_visitor_analytics WHERE action_type='search_used'")->fetchColumn();
    $todayVisits        = (int)$db->query("SELECT COUNT(*) FROM tbl_visitor_analytics WHERE visit_date=CURDATE()")->fetchColumn();
    $todayUnique        = (int)$db->query("SELECT COUNT(DISTINCT visitor_hash) FROM tbl_visitor_analytics WHERE visit_date=CURDATE()")->fetchColumn();
    $returningVisitors  = (int)$db->query("SELECT COUNT(DISTINCT visitor_hash) FROM tbl_visitor_analytics WHERE visitor_hash IN (SELECT visitor_hash FROM tbl_visitor_analytics GROUP BY visitor_hash HAVING COUNT(DISTINCT visit_date)>1)")->fetchColumn();
} catch(Exception $e) {
    $totalVisits=$uniqueVisitors=$artworkViews=$artistViews=$eventViews=$contactClicks=$searchUses=$todayVisits=$todayUnique=$returningVisitors=0;
}

/* ══ TOP VIEWED ════════════════════════════════════════════════════════════ */
try {
    $topViewedArtworks = $db->query("
        SELECT va.reference_id AS artwork_id, aw.title, aw.image_url, aw.medium,
               u.full_name AS artist_name, c.category_name, COUNT(*) AS view_count
        FROM tbl_visitor_analytics va
        JOIN tbl_artworks aw ON aw.artwork_id=va.reference_id
        LEFT JOIN tbl_artists ar ON ar.artist_id=aw.artist_id
        LEFT JOIN tbl_users u ON u.user_id=ar.user_id
        LEFT JOIN tbl_categories c ON c.category_id=aw.category_id
        WHERE va.action_type='artwork_view'
        GROUP BY va.reference_id ORDER BY view_count DESC LIMIT 10
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch(Exception $e) { $topViewedArtworks=[]; }

try {
    $topViewedArtists = $db->query("
        SELECT va.reference_id AS artist_id, u.full_name, ar.profile_image, COUNT(*) AS profile_views,
               (SELECT COUNT(*) FROM tbl_artworks aw WHERE aw.artist_id=va.reference_id AND aw.status='Approved') AS artwork_count
        FROM tbl_visitor_analytics va
        JOIN tbl_artists ar ON ar.artist_id=va.reference_id
        JOIN tbl_users u ON u.user_id=ar.user_id
        WHERE va.action_type='artist_view'
        GROUP BY va.reference_id ORDER BY profile_views DESC LIMIT 10
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch(Exception $e) { $topViewedArtists=[]; }

/* ══ ARTWORK TYPE STATS (initial full load — no filter) ════════════════════ */
try {
    $artworkTypeStats = $db->query("
        SELECT c.category_id, c.category_name,
               COUNT(DISTINCT aw.artwork_id)                                       AS total,
               SUM(CASE WHEN aw.status='Approved' THEN 1 ELSE 0 END)              AS published,
               SUM(CASE WHEN aw.status='Pending'  THEN 1 ELSE 0 END)              AS pending,
               SUM(CASE WHEN aw.status='Rejected' THEN 1 ELSE 0 END)              AS rejected,
               COALESCE(vc.views,0)                                                AS views,
               COALESCE(fb.cnt,0)                                                  AS inquiries,
               CASE WHEN COUNT(DISTINCT aw.artwork_id)>0
                    THEN ROUND(COALESCE(vc.views,0)/COUNT(DISTINCT aw.artwork_id),1)
                    ELSE 0 END                                                     AS avg_views
        FROM tbl_categories c
        LEFT JOIN tbl_artworks aw ON aw.category_id=c.category_id
        LEFT JOIN (SELECT aw2.category_id,COUNT(*) AS views FROM tbl_visitor_analytics va JOIN tbl_artworks aw2 ON aw2.artwork_id=va.reference_id WHERE va.action_type='artwork_view' GROUP BY aw2.category_id) vc ON vc.category_id=c.category_id
        LEFT JOIN (SELECT aw3.category_id,COUNT(*) AS cnt FROM tbl_feedback f JOIN tbl_artworks aw3 ON aw3.artwork_id=f.artwork_id WHERE f.artwork_id IS NOT NULL GROUP BY aw3.category_id) fb ON fb.category_id=c.category_id
        WHERE c.category_type='Artwork'
        GROUP BY c.category_id ORDER BY published DESC, total DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
    $grandPublished = max(array_sum(array_column($artworkTypeStats,'published')),1);
    foreach ($artworkTypeStats as &$r) $r['pct'] = round($r['published']/$grandPublished*100,1);
    unset($r);
} catch(Exception $e) { $artworkTypeStats=[]; }

/* ══ VISITOR GROWTH (30-day daily — for initial chart) ═════════════════════ */
try {
    $visitorGrowth = $db->query("
        SELECT visit_date, COUNT(*) AS visits, COUNT(DISTINCT visitor_hash) AS unique_visitors
        FROM tbl_visitor_analytics
        WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY visit_date ORDER BY visit_date ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch(Exception $e) { $visitorGrowth=[]; }

$vgLabels  = array_map(fn($r) => date('M j', strtotime($r['visit_date'])), $visitorGrowth);
$vgVisits  = array_map(fn($r) => (int)$r['visits'],          $visitorGrowth);
$vgUnique  = array_map(fn($r) => (int)$r['unique_visitors'], $visitorGrowth);

/* ══ DEVICE & BROWSER BREAKDOWN ════════════════════════════════════════════ */
try {
    $deviceStats  = $db->query("SELECT device_type, COUNT(*) AS cnt FROM tbl_visitor_analytics GROUP BY device_type ORDER BY cnt DESC")->fetchAll(PDO::FETCH_ASSOC);
    $browserStats = $db->query("SELECT browser, COUNT(*) AS cnt FROM tbl_visitor_analytics GROUP BY browser ORDER BY cnt DESC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);
    $actionStats  = $db->query("SELECT action_type, COUNT(*) AS cnt FROM tbl_visitor_analytics GROUP BY action_type ORDER BY cnt DESC")->fetchAll(PDO::FETCH_ASSOC);
} catch(Exception $e) { $deviceStats=$browserStats=$actionStats=[]; }

/* ══ MONTHLY UPLOAD TRENDS (initial — current year, all categories) ════════ */
try {
    $currentYear   = date('Y');
    $monthlyByYear = $db->query("
        SELECT DATE_FORMAT(created_at,'%Y-%m') AS month, DATE_FORMAT(created_at,'%b') AS month_label,
               COUNT(*) AS total,
               SUM(CASE WHEN status='Approved' THEN 1 ELSE 0 END) AS published,
               SUM(CASE WHEN status='Pending'  THEN 1 ELSE 0 END) AS pending,
               COUNT(DISTINCT artist_id) AS active_artists
        FROM tbl_artworks WHERE YEAR(created_at)=YEAR(CURDATE())
        GROUP BY DATE_FORMAT(created_at,'%Y-%m') ORDER BY month ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
    $yearsAvailable = $db->query("SELECT DISTINCT YEAR(created_at) AS yr FROM tbl_artworks ORDER BY yr DESC")->fetchAll(PDO::FETCH_COLUMN);
} catch(Exception $e) { $monthlyByYear=[]; $yearsAvailable=[date('Y')]; }

/* ══ ARTIST ANALYTICS ═══════════════════════════════════════════════════════ */
$topArtists    = $dashboard->getMostActiveArtists(10);
$categoryStats = $dashboard->getArtworkCategoriesStats();
$newArtistsThisMonth = (int)$db->query("SELECT COUNT(*) FROM tbl_artists WHERE MONTH(registration_date)=MONTH(CURDATE()) AND YEAR(registration_date)=YEAR(CURDATE())")->fetchColumn();

/* ══ EVENT ANALYTICS ════════════════════════════════════════════════════════ */
try {
    /* Status derived from dates — the DB stores 'Published' for all active events */
    $evUpcoming   = (int)$db->query("SELECT COUNT(*) FROM tbl_events WHERE event_date > NOW() AND status!='Cancelled'")->fetchColumn();
    $evOngoing    = (int)$db->query("SELECT COUNT(*) FROM tbl_events WHERE event_date <= NOW() AND (event_end_date IS NULL OR event_end_date >= NOW()) AND status!='Cancelled'")->fetchColumn();
    $evCompleted  = (int)$db->query("SELECT COUNT(*) FROM tbl_events WHERE (event_end_date < NOW() OR (event_end_date IS NULL AND event_date < NOW())) AND status!='Cancelled'")->fetchColumn();
    $evCancelled  = (int)$db->query("SELECT COUNT(*) FROM tbl_events WHERE status='Cancelled'")->fetchColumn();
    $upcomingEvents = $evUpcoming;
    $recentEvents = $db->query("SELECT event_name AS title, event_date, venue AS location, status FROM tbl_events ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    $topEventByExp = $db->query("
        SELECT e.event_name AS title, COUNT(*) AS exp_count FROM tbl_visitor_experiences ve
        JOIN tbl_events e ON e.event_id=ve.event_id
        GROUP BY ve.event_id ORDER BY exp_count DESC LIMIT 1
    ")->fetch(PDO::FETCH_ASSOC);
} catch(Exception $e) { $evUpcoming=$evOngoing=$evCompleted=$evCancelled=$upcomingEvents=0; $recentEvents=[]; $topEventByExp=null; }

/* ══ FEEDBACK / INQUIRIES ════════════════════════════════════════════════════ */
try {
    $feedbackMonthly = (int)$db->query("SELECT COUNT(*) FROM tbl_feedback WHERE MONTH(date_submitted)=MONTH(CURDATE()) AND YEAR(date_submitted)=YEAR(CURDATE())")->fetchColumn();
    $feedbackByArtwork = $db->query("
        SELECT aw.title, u.full_name AS artist_name, COUNT(f.feedback_id) AS cnt
        FROM tbl_feedback f JOIN tbl_artworks aw ON aw.artwork_id=f.artwork_id
        LEFT JOIN tbl_artists ar ON ar.artist_id=aw.artist_id LEFT JOIN tbl_users u ON u.user_id=ar.user_id
        WHERE f.artwork_id IS NOT NULL GROUP BY f.artwork_id ORDER BY cnt DESC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch(Exception $e) { $feedbackMonthly=0; $feedbackByArtwork=[]; }

/* ══ MOST CONTACTED ARTWORK (via contact_click tracker) ════════════════════ */
try {
    $mostContactedArtwork = $db->query("
        SELECT aw.title, u.full_name AS artist_name, COUNT(*) AS clicks
        FROM tbl_visitor_analytics va
        JOIN tbl_artworks aw ON aw.artwork_id=va.reference_id
        LEFT JOIN tbl_artists ar ON ar.artist_id=aw.artist_id
        LEFT JOIN tbl_users u ON u.user_id=ar.user_id
        WHERE va.action_type='contact_click'
        GROUP BY va.reference_id ORDER BY clicks DESC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch(Exception $e) { $mostContactedArtwork=[]; }

/* ══ CULTURAL IMPACT strings ════════════════════════════════════════════════ */
$topArtworkName  = !empty($topViewedArtworks) ? ($topViewedArtworks[0]['title'] ?? '—') : '—';
$topArtistName   = !empty($topViewedArtists)  ? ($topViewedArtists[0]['full_name'] ?? '—') : '—';

try {
    $topCatRow = $db->query("
        SELECT c.category_name, COUNT(*) AS v FROM tbl_visitor_analytics va
        JOIN tbl_artworks aw ON aw.artwork_id=va.reference_id
        JOIN tbl_categories c ON c.category_id=aw.category_id
        WHERE va.action_type='artwork_view' GROUP BY aw.category_id ORDER BY v DESC LIMIT 1
    ")->fetch();
    $topCatName = $topCatRow['category_name'] ?? ($categoryStats[0]['category_name'] ?? '—');
} catch(Exception $e) { $topCatName='—'; }

/* ══ FILTER DROPDOWNS ═══════════════════════════════════════════════════════ */
$artistsDropdown    = $db->query("SELECT ar.artist_id, u.full_name FROM tbl_artists ar JOIN tbl_users u ON u.user_id=ar.user_id WHERE ar.verification_status='Verified' ORDER BY u.full_name ASC")->fetchAll(PDO::FETCH_ASSOC);
$categoriesDropdown = $db->query("SELECT category_id, category_name FROM tbl_categories WHERE category_type='Artwork' ORDER BY category_name ASC")->fetchAll(PDO::FETCH_ASSOC);
try { $mediumsDropdown = $db->query("SELECT DISTINCT medium FROM tbl_artworks WHERE medium IS NOT NULL AND medium!='' ORDER BY medium ASC")->fetchAll(PDO::FETCH_COLUMN); } catch(Exception $e){$mediumsDropdown=[];}

/* ══ CHART DATA ══════════════════════════════════════════════════════════════ */
$catColors = ['#5C4033','#C8A165','#27AE60','#2980B9','#E67E22','#8E44AD','#C0392B','#16A085','#D35400','#7F8C8D'];
$catLabels = array_column($categoryStats,'category_name');
$catData   = array_map('intval', array_column($categoryStats,'count'));

$monthlyLabels    = array_map(fn($r) => $r['month_label'], $monthlyByYear);
$monthlyPublished = array_map(fn($r) => (int)$r['published'], $monthlyByYear);
$monthlyPending   = array_map(fn($r) => (int)$r['pending'],   $monthlyByYear);
$monthlyTotal     = array_map(fn($r) => (int)$r['total'],     $monthlyByYear);

/* ══ DETAIL MODALS DATA ══════════════════════════════════════════════════════ */
try {
    $detailedArtists = $db->query("
        SELECT ar.artist_id, ar.profile_image, ar.registration_date, ar.verification_status,
               u.full_name AS name, u.email, u.status AS account_status, u.created_at,
               COUNT(DISTINCT aw.artwork_id) AS published_artworks,
               COALESCE(pv.profile_views,0)  AS profile_views,
               COALESCE(avs.artwork_views,0) AS artwork_views
        FROM tbl_artists ar JOIN tbl_users u ON u.user_id=ar.user_id
        LEFT JOIN tbl_artworks aw ON aw.artist_id=ar.artist_id AND aw.status='Approved'
        LEFT JOIN (SELECT reference_id, COUNT(*) AS profile_views FROM tbl_visitor_analytics WHERE action_type='artist_view' GROUP BY reference_id) pv ON pv.reference_id=ar.artist_id
        LEFT JOIN (SELECT aw2.artist_id,COUNT(*) AS artwork_views FROM tbl_visitor_analytics va2 JOIN tbl_artworks aw2 ON aw2.artwork_id=va2.reference_id WHERE va2.action_type='artwork_view' GROUP BY aw2.artist_id) avs ON avs.artist_id=ar.artist_id
        WHERE ar.verification_status='Verified' AND u.status='Active'
        GROUP BY ar.artist_id ORDER BY published_artworks DESC LIMIT 60
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch(Exception $e) { $detailedArtists=[]; }

try {
    $detailedArtworks = $db->query("
        SELECT aw.artwork_id, aw.title, aw.medium, aw.image_url, aw.created_at,
               u.full_name AS artist_name, c.category_name, COALESCE(vc.view_count,0) AS view_count
        FROM tbl_artworks aw
        LEFT JOIN tbl_artists ar ON ar.artist_id=aw.artist_id
        LEFT JOIN tbl_users u ON u.user_id=ar.user_id
        LEFT JOIN tbl_categories c ON c.category_id=aw.category_id
        LEFT JOIN (SELECT reference_id, COUNT(*) AS view_count FROM tbl_visitor_analytics WHERE action_type='artwork_view' GROUP BY reference_id) vc ON vc.reference_id=aw.artwork_id
        WHERE aw.status='Approved'
        ORDER BY view_count DESC, aw.created_at DESC LIMIT 60
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch(Exception $e) { $detailedArtworks=[]; }

try {
    $detailedMembers = $db->query("
        SELECT u.user_id, u.full_name, u.email, u.role, u.status, u.last_login, u.created_at, ar.verification_status
        FROM tbl_users u LEFT JOIN tbl_artists ar ON ar.user_id=u.user_id
        ORDER BY u.created_at DESC LIMIT 60
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch(Exception $e) { $detailedMembers=[]; }
?>
<!-- ══ STYLES ════════════════════════════════════════════════════════════ -->
<style>
/* ── Tab Navigation ── */
.rpt-tab-nav {
    display:flex; gap:0; margin-bottom:1.5rem;
    border-bottom:2px solid rgba(200,161,101,0.3);
    flex-wrap:wrap;
}
.rpt-tab-btn {
    padding:.6rem 1.1rem; border:none; background:transparent;
    font-size:.78rem; font-weight:600; letter-spacing:.04em;
    color:var(--wood-medium); cursor:pointer; border-bottom:3px solid transparent;
    margin-bottom:-2px; transition:color .18s, border-color .18s;
    text-transform:uppercase; white-space:nowrap;
}
.rpt-tab-btn:hover { color:var(--wood-dark); border-bottom-color:rgba(200,161,101,.4); }
.rpt-tab-btn.active { color:var(--gold-dark); border-bottom-color:var(--gold); }
.rpt-tab-panel { display:none; }
.rpt-tab-panel.active { display:block; }

/* ── Cultural Engagement Cards ── */
.engage-grid {
    display:grid;
    grid-template-columns:repeat(auto-fill,minmax(165px,1fr));
    gap:.7rem; margin-bottom:1.25rem;
}
.engage-card {
    background:var(--parchment); border:1px solid rgba(200,161,101,.22);
    border-radius:var(--radius-md); padding:.75rem .9rem;
    border-left:4px solid var(--gold);
    transition:box-shadow .18s, transform .18s;
    cursor:pointer; position:relative;
}
.engage-card:hover { box-shadow:0 4px 16px rgba(200,161,101,.2); transform:translateY(-2px); }
.engage-card:active { transform:translateY(0); box-shadow:none; }
.engage-card .ec-arrow { position:absolute; top:.55rem; right:.6rem; font-size:.6rem; color:var(--gold); opacity:.6; }
.engage-card:hover .ec-arrow { opacity:1; }
.engage-card .ec-icon { font-size:1rem; color:var(--gold-dark); margin-bottom:.3rem; }
.engage-card .ec-label { font-size:.66rem; text-transform:uppercase; letter-spacing:.06em; color:var(--wood-medium); }
.engage-card .ec-value { font-size:1.4rem; font-weight:900; color:var(--wood-dark); line-height:1.1; }
.engage-card .ec-sub   { font-size:.68rem; color:var(--gold-dark); font-weight:600; margin-top:.1rem; }

/* ── Filter row ── */
.filter-bar { display:flex; gap:.6rem; flex-wrap:wrap; align-items:flex-end; margin-bottom:1rem; padding:.9rem 1rem; background:var(--parchment); border:1px solid rgba(200,161,101,.2); border-radius:var(--radius-md); }
.filter-bar .form-group { margin:0; }
.filter-bar label { font-size:.72rem; font-weight:700; display:block; margin-bottom:.25rem; color:var(--wood-medium); }
.filter-bar select, .filter-bar input[type=date] { padding:.38rem .6rem; border:1px solid rgba(200,161,101,.3); border-radius:.35rem; font-size:.78rem; background:#fff; color:var(--wood-dark); }

/* ── Artwork Type table ── */
#artworkTypeBody tr td:first-child { font-weight:700; color:var(--wood-dark); }
.pct-bar-wrap { display:flex; align-items:center; gap:6px; }
.pct-bar { flex:1; height:7px; background:rgba(200,161,101,.15); border-radius:4px; overflow:hidden; }
.pct-bar-fill { height:100%; background:var(--gold); border-radius:4px; transition:width .5s; }

/* ── Stat mini cards ── */
.mini-stat-row { display:grid; grid-template-columns:repeat(4,1fr); gap:.65rem; margin-bottom:1.25rem; }
.mini-stat { background:var(--parchment); border:1px solid rgba(200,161,101,.18); border-radius:var(--radius-md); padding:.6rem .8rem; text-align:center; }
.mini-stat .ms-val { font-size:1.3rem; font-weight:900; color:var(--wood-dark); }
.mini-stat .ms-lbl { font-size:.66rem; text-transform:uppercase; letter-spacing:.05em; color:var(--wood-medium); margin-top:.1rem; }

/* ── Rank badge ── */
.rank-badge { display:inline-flex; align-items:center; justify-content:center; width:22px; height:22px; border-radius:50%; font-size:.7rem; font-weight:700; background:rgba(200,161,101,.15); color:var(--gold-dark); flex-shrink:0; }
.rank-badge.r1 { background:#FFD700; color:#5C4033; }
.rank-badge.r2 { background:#C0C0C0; color:#333; }
.rank-badge.r3 { background:#CD7F32; color:#fff; }

/* ── Clickable stat card ── */
.stat-card.clickable { cursor:pointer; transition:transform .18s, box-shadow .18s; }
.stat-card.clickable:hover { transform:translateY(-3px); box-shadow:0 6px 24px rgba(200,161,101,.25); }

/* ── Modal wide ── */
.modal-wide { max-width:940px; width:95vw; }
.modal-search { padding:.55rem .85rem; border:1px solid rgba(200,161,101,.3); border-radius:.4rem; font-size:.82rem; width:220px; }

/* ── Section checkbox grid ── */
.section-checkbox-grid { display:grid; grid-template-columns:1fr 1fr; gap:.5rem; margin:.75rem 0; }
.section-checkbox-row  { display:flex; align-items:center; gap:.5rem; padding:.45rem .7rem; background:var(--parchment); border-radius:.35rem; border:1px solid rgba(200,161,101,.18); font-size:.83rem; cursor:pointer; }
.section-checkbox-row input { accent-color:var(--gold-dark); width:15px; height:15px; }

/* ── Chart canvas ── */
.chart-canvas-wrap { position:relative; height:220px; }
.chart-canvas-wrap.tall { height:260px; }

/* ── Period toggle ── */
.period-toggle { display:flex; gap:.3rem; }
.period-btn { padding:.3rem .75rem; border:1px solid rgba(200,161,101,.3); border-radius:.35rem; font-size:.74rem; font-weight:600; background:transparent; color:var(--wood-medium); cursor:pointer; transition:all .15s; }
.period-btn.active { background:var(--gold); color:#fff; border-color:var(--gold); }

/* ── Event status pills ── */
.ev-pills { display:flex; gap:.5rem; flex-wrap:wrap; }
.ev-pill { padding:.3rem .9rem; border-radius:1rem; font-size:.74rem; font-weight:700; }

/* ── Action type label ── */
.at-label { font-size:.72rem; padding:.2rem .5rem; border-radius:.25rem; background:rgba(200,161,101,.12); color:var(--wood-medium); font-weight:600; }
</style>

<!-- ══ PAGE HEADER ══════════════════════════════════════════════════════════ -->
<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-chart-bar"></i> Reports &amp; Analytics</h1>
        <p class="page-subtitle">Real-time platform analytics — artworks, visitors, artists, events, community</p>
    </div>
    <div class="page-actions">
        <button class="btn btn-gold btn-sm" onclick="openModal('reportGenModal')"><i class="fas fa-print"></i> Print Report</button>
        <button class="btn btn-secondary btn-sm" onclick="exportMainCSV()"><i class="fas fa-file-csv"></i> Export CSV</button>
    </div>
</div>

<!-- ══ STAT CARDS (clickable) ════════════════════════════════════════════ -->
<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:1.25rem;">
    <div class="stat-card clickable" onclick="openModal('artworksModal')" title="View published artworks">
        <div class="stat-card-top brown"></div>
        <div class="stat-icon-wrap"><i class="fas fa-image"></i></div>
        <div class="stat-label">Total Artworks</div>
        <div class="stat-value"><?php echo number_format($publishedCount); ?></div>
        <div class="stat-badge gold">Published <i class="fas fa-arrow-up-right-from-square" style="font-size:.6rem;margin-left:.3rem;"></i></div>
    </div>
    <div class="stat-card clickable" onclick="openModal('artistsModal')" title="View registered artists">
        <div class="stat-card-top gold"></div>
        <div class="stat-icon-wrap" style="background:linear-gradient(135deg,var(--gold-dark),var(--gold));"><i class="fas fa-palette"></i></div>
        <div class="stat-label">Total Artists</div>
        <div class="stat-value"><?php echo number_format($totalArtists); ?></div>
        <div class="stat-badge gold">Registered Artists <i class="fas fa-arrow-up-right-from-square" style="font-size:.6rem;margin-left:.3rem;"></i></div>
    </div>
    <div class="stat-card clickable" onclick="openModal('membersModal')" title="View all members">
        <div class="stat-card-top blue"></div>
        <div class="stat-icon-wrap" style="background:linear-gradient(135deg,#1a5276,var(--info,#2980b9));"><i class="fas fa-users"></i></div>
        <div class="stat-label">Registered Members</div>
        <div class="stat-value"><?php echo number_format($totalUsers); ?></div>
        <div class="stat-badge" style="background:var(--info-light,#d6eaf8);color:var(--info,#2980b9);">Platform Members <i class="fas fa-arrow-up-right-from-square" style="font-size:.6rem;margin-left:.3rem;"></i></div>
    </div>
</div>

<!-- ══ TAB NAVIGATION ════════════════════════════════════════════════════ -->
<div class="rpt-tab-nav">
    <button class="rpt-tab-btn active" data-tab="engagement"><i class="fas fa-landmark"></i> Cultural Engagement</button>
    <button class="rpt-tab-btn" data-tab="artwork"><i class="fas fa-image"></i> Artwork Analytics</button>
    <button class="rpt-tab-btn" data-tab="visitor"><i class="fas fa-globe"></i> Visitor Analytics</button>
    <button class="rpt-tab-btn" data-tab="artist"><i class="fas fa-palette"></i> Artist Analytics</button>
    <button class="rpt-tab-btn" data-tab="community"><i class="fas fa-calendar-days"></i> Events &amp; Community</button>
</div>

<!-- ══════════════════════════════════════════════════════════════════════
     TAB 1 — CULTURAL ENGAGEMENT DASHBOARD
     ═══════════════════════════════════════════════════════════════════ -->
<div class="rpt-tab-panel active" id="tab-engagement">

    <!-- 10 Engagement Cards -->
    <div class="engage-grid">
        <div class="engage-card" onclick="openModal('artistsModal')" title="View all registered artists">
            <i class="fas fa-arrow-up-right-from-square ec-arrow"></i>
            <div class="ec-icon"><i class="fas fa-palette"></i></div>
            <div class="ec-label">Registered Artists</div>
            <div class="ec-value"><?php echo number_format($totalArtists); ?></div>
            <div class="ec-sub">Verified &amp; Active</div>
        </div>
        <div class="engage-card" onclick="openModal('artworksModal')" title="View all published artworks">
            <i class="fas fa-arrow-up-right-from-square ec-arrow"></i>
            <div class="ec-icon"><i class="fas fa-image"></i></div>
            <div class="ec-label">Published Artworks</div>
            <div class="ec-value"><?php echo number_format($publishedCount); ?></div>
            <div class="ec-sub"><?php echo number_format($pendingCount); ?> Pending</div>
        </div>
        <div class="engage-card" style="border-left-color:#2980b9;" onclick="rptSwitchTab('artwork')" title="Go to Artwork Analytics">
            <i class="fas fa-arrow-up-right-from-square ec-arrow"></i>
            <div class="ec-icon" style="color:#2980b9;"><i class="fas fa-eye"></i></div>
            <div class="ec-label">Total Artwork Views</div>
            <div class="ec-value"><?php echo number_format($artworkViews); ?></div>
            <div class="ec-sub">By Public Visitors</div>
        </div>
        <div class="engage-card" style="border-left-color:#27ae60;" onclick="rptSwitchTab('artist')" title="Go to Artist Analytics">
            <i class="fas fa-arrow-up-right-from-square ec-arrow"></i>
            <div class="ec-icon" style="color:#27ae60;"><i class="fas fa-user-check"></i></div>
            <div class="ec-label">Artist Profile Views</div>
            <div class="ec-value"><?php echo number_format($artistViews); ?></div>
            <div class="ec-sub">By Public Visitors</div>
        </div>
        <div class="engage-card" style="border-left-color:#5C4033;" onclick="window.location='website-analytics.php'" title="Go to Website Analytics">
            <i class="fas fa-arrow-up-right-from-square ec-arrow"></i>
            <div class="ec-icon" style="color:#5C4033;"><i class="fas fa-qrcode"></i></div>
            <div class="ec-label">QR Code Scans</div>
            <div class="ec-value"><?php echo number_format($qrScans); ?></div>
            <div class="ec-sub">From Exhibit Labels</div>
        </div>
        <div class="engage-card" style="border-left-color:#e67e22;" onclick="rptSwitchTab('community')" title="Go to Events &amp; Community">
            <i class="fas fa-arrow-up-right-from-square ec-arrow"></i>
            <div class="ec-icon" style="color:#e67e22;"><i class="fas fa-calendar-days"></i></div>
            <div class="ec-label">Events Conducted</div>
            <div class="ec-value"><?php echo number_format($totalEvents); ?></div>
            <div class="ec-sub"><?php echo number_format($upcomingEvents); ?> Upcoming</div>
        </div>
        <div class="engage-card" style="border-left-color:#8e44ad;" onclick="rptSwitchTab('visitor')" title="Go to Visitor Analytics">
            <i class="fas fa-arrow-up-right-from-square ec-arrow"></i>
            <div class="ec-icon" style="color:#8e44ad;"><i class="fas fa-globe"></i></div>
            <div class="ec-label">Website Visits</div>
            <div class="ec-value"><?php echo number_format($totalVisits); ?></div>
            <div class="ec-sub"><?php echo number_format($uniqueVisitors); ?> Unique</div>
        </div>
        <div class="engage-card" style="border-left-color:#16a085;" onclick="rptSwitchTab('community')" title="Go to Feedback &amp; Inquiry Analytics">
            <i class="fas fa-arrow-up-right-from-square ec-arrow"></i>
            <div class="ec-icon" style="color:#16a085;"><i class="fas fa-comments"></i></div>
            <div class="ec-label">Artwork Inquiries</div>
            <div class="ec-value"><?php echo number_format($contactClicks); ?></div>
            <div class="ec-sub"><?php echo number_format($feedbackTotal); ?> Platform Feedback</div>
        </div>
        <div class="engage-card" style="border-left-color:#c0392b;" onclick="rptSwitchTab('community')" title="Go to Visitor Experience Posts">
            <i class="fas fa-arrow-up-right-from-square ec-arrow"></i>
            <div class="ec-icon" style="color:#c0392b;"><i class="fas fa-camera"></i></div>
            <div class="ec-label">Visitor Experience Posts</div>
            <div class="ec-value"><?php echo number_format($veTotal); ?></div>
            <div class="ec-sub"><?php echo number_format($veApproved); ?> Approved · <?php echo number_format($vePending); ?> Pending</div>
        </div>
        <div class="engage-card" onclick="rptSwitchTab('visitor')" title="Go to Visitor Analytics — Search Data">
            <i class="fas fa-arrow-up-right-from-square ec-arrow"></i>
            <div class="ec-icon"><i class="fas fa-search"></i></div>
            <div class="ec-label">Search Usage</div>
            <div class="ec-value"><?php echo number_format($searchUses); ?></div>
            <div class="ec-sub">Visitor Searches</div>
        </div>
        <div class="engage-card" onclick="rptSwitchTab('visitor')" title="Go to Visitor Analytics — Today">
            <i class="fas fa-arrow-up-right-from-square ec-arrow"></i>
            <div class="ec-icon"><i class="fas fa-calendar-check"></i></div>
            <div class="ec-label">Today's Visits</div>
            <div class="ec-value"><?php echo number_format($todayVisits); ?></div>
            <div class="ec-sub"><?php echo number_format($todayUnique); ?> Unique Today</div>
        </div>
    </div>

    <!-- Top 5 Artworks + Top 5 Artists -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem;margin-bottom:1.25rem;">
        <div class="card">
            <div class="card-header"><div class="card-title"><i class="fas fa-trophy"></i> Top 5 Most Viewed Artworks</div></div>
            <div class="card-body" style="padding:0;">
                <?php if(!empty($topViewedArtworks)): ?>
                <table class="table">
                    <thead><tr><th>#</th><th>Artwork</th><th>Artist</th><th>Views</th></tr></thead>
                    <tbody>
                    <?php foreach(array_slice($topViewedArtworks,0,5) as $i=>$aw): ?>
                    <tr>
                        <td><span class="rank-badge r<?php echo $i+1;?>"><?php echo $i+1;?></span></td>
                        <td class="fw-600 text-brown text-sm"><?php echo htmlspecialchars(mb_strimwidth($aw['title'],0,28,'…')); ?></td>
                        <td class="text-xs text-muted"><?php echo htmlspecialchars(mb_strimwidth($aw['artist_name']??'—',0,18,'…')); ?></td>
                        <td><strong style="color:var(--gold-dark);"><?php echo number_format($aw['view_count']); ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="text-center" style="padding:2rem;color:var(--wood-medium);font-style:italic;font-size:.82rem;">No artwork views tracked yet.</div>
                <?php endif; ?>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><div class="card-title"><i class="fas fa-star"></i> Top 5 Most Viewed Artists</div></div>
            <div class="card-body" style="padding:0;">
                <?php if(!empty($topViewedArtists)): ?>
                <table class="table">
                    <thead><tr><th>#</th><th>Artist</th><th>Works</th><th>Views</th></tr></thead>
                    <tbody>
                    <?php foreach(array_slice($topViewedArtists,0,5) as $i=>$ar): ?>
                    <tr>
                        <td><span class="rank-badge r<?php echo $i+1;?>"><?php echo $i+1;?></span></td>
                        <td class="fw-600 text-brown text-sm"><?php echo htmlspecialchars($ar['full_name']); ?></td>
                        <td class="text-xs text-muted"><?php echo number_format($ar['artwork_count']); ?></td>
                        <td><strong style="color:var(--gold-dark);"><?php echo number_format($ar['profile_views']); ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="text-center" style="padding:2rem;color:var(--wood-medium);font-style:italic;font-size:.82rem;">No artist profile views tracked yet.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Category Chart -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-chart-pie"></i> Artwork Type Distribution</div>
            <div class="flex gap-1">
                <button class="btn btn-sm btn-secondary" onclick="setCatChartType('bar')">Bar</button>
                <button class="btn btn-sm btn-outline"   onclick="setCatChartType('doughnut')">Pie</button>
            </div>
        </div>
        <div class="card-body"><div class="chart-canvas-wrap"><canvas id="engCatChart"></canvas></div></div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════════════
     TAB 2 — ARTWORK ANALYTICS
     ═══════════════════════════════════════════════════════════════════ -->
<div class="rpt-tab-panel" id="tab-artwork">

    <!-- Filter Bar -->
    <div class="filter-bar">
        <div class="form-group">
            <label>Date From</label>
            <input type="date" id="awFrom" style="max-width:145px;">
        </div>
        <div class="form-group">
            <label>Date To</label>
            <input type="date" id="awTo" value="<?php echo date('Y-m-d'); ?>" style="max-width:145px;">
        </div>
        <div class="form-group">
            <label>Artist</label>
            <select id="awArtist" style="max-width:200px;">
                <option value="">All Artists</option>
                <?php foreach($artistsDropdown as $a): ?>
                <option value="<?php echo $a['artist_id']; ?>"><?php echo htmlspecialchars($a['full_name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Category</label>
            <select id="awCategory">
                <option value="">All Categories</option>
                <?php foreach($categoriesDropdown as $c): ?>
                <option value="<?php echo $c['category_id']; ?>"><?php echo htmlspecialchars($c['category_name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Medium</label>
            <select id="awMedium">
                <option value="">All Mediums</option>
                <?php foreach($mediumsDropdown as $m): ?>
                <option value="<?php echo htmlspecialchars($m); ?>"><?php echo htmlspecialchars($m); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn btn-gold btn-sm" onclick="applyArtworkFilter()" style="align-self:flex-end;">
            <i class="fas fa-filter"></i> Apply Filter
        </button>
        <button class="btn btn-secondary btn-sm" onclick="clearArtworkFilter()" style="align-self:flex-end;">
            <i class="fas fa-times"></i> Clear
        </button>
    </div>

    <!-- Artwork Type Stats Table -->
    <div class="card" style="margin-bottom:1.25rem;">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-table"></i> Artwork Type Analytics</div>
            <div id="awTypeLoading" style="display:none;font-size:.78rem;color:var(--wood-medium);"><i class="fas fa-spinner fa-spin"></i> Loading…</div>
        </div>
        <div class="card-body" style="padding:0;overflow-x:auto;">
            <table class="table" id="artworkTypeTable">
                <thead>
                    <tr>
                        <th>Category / Type</th>
                        <th>Total</th>
                        <th>Published</th>
                        <th>Pending</th>
                        <th>Total Views</th>
                        <th>Avg Views/Artwork</th>
                        <th>Feedback</th>
                        <th>% Share</th>
                    </tr>
                </thead>
                <tbody id="artworkTypeBody">
                    <?php if(!empty($artworkTypeStats)): ?>
                    <?php foreach($artworkTypeStats as $row): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($row['category_name']); ?></strong></td>
                        <td><?php echo number_format($row['total']); ?></td>
                        <td><strong style="color:var(--gold-dark);"><?php echo number_format($row['published']); ?></strong></td>
                        <td><?php echo number_format($row['pending']); ?></td>
                        <td><?php echo number_format($row['views']); ?></td>
                        <td><?php echo $row['avg_views']; ?></td>
                        <td><?php echo number_format($row['inquiries']); ?></td>
                        <td>
                            <div class="pct-bar-wrap">
                                <div class="pct-bar"><div class="pct-bar-fill" style="width:<?php echo $row['pct']; ?>%"></div></div>
                                <span style="font-size:.72rem;font-weight:700;color:var(--gold-dark);min-width:32px;"><?php echo $row['pct']; ?>%</span>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <tr><td colspan="8" class="text-center" style="padding:2rem;font-style:italic;color:var(--wood-medium);">No artwork data found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Monthly Upload Analytics -->
    <div class="card" style="margin-bottom:1.25rem;">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-calendar-days"></i> Monthly Artwork Uploads</div>
            <div style="display:flex;align-items:center;gap:.5rem;">
                <select id="uploadYear" style="padding:.3rem .6rem;border:1px solid rgba(200,161,101,.3);border-radius:.35rem;font-size:.78rem;">
                    <?php foreach($yearsAvailable as $yr): ?>
                    <option value="<?php echo $yr; ?>" <?php echo $yr==date('Y')?'selected':''; ?>><?php echo $yr; ?></option>
                    <?php endforeach; ?>
                    <?php if(empty($yearsAvailable)): ?><option value="<?php echo date('Y'); ?>"><?php echo date('Y'); ?></option><?php endif; ?>
                </select>
                <select id="uploadCategory" style="padding:.3rem .6rem;border:1px solid rgba(200,161,101,.3);border-radius:.35rem;font-size:.78rem;">
                    <option value="">All Categories</option>
                    <?php foreach($categoriesDropdown as $c): ?>
                    <option value="<?php echo $c['category_id']; ?>"><?php echo htmlspecialchars($c['category_name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-sm btn-secondary" onclick="applyUploadFilter()"><i class="fas fa-filter"></i></button>
            </div>
        </div>
        <div class="card-body">
            <div class="chart-canvas-wrap tall"><canvas id="monthlyUploadChart"></canvas></div>
            <div id="uploadTopCat" style="margin-top:.75rem;font-size:.78rem;color:var(--wood-medium);text-align:center;"></div>
        </div>
    </div>

    <!-- Category Performance + Top 10 Artworks side by side -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem;">
        <div class="card">
            <div class="card-header"><div class="card-title"><i class="fas fa-fire"></i> Top 10 Most Viewed Artworks</div></div>
            <div class="card-body" style="padding:0;">
                <?php if(!empty($topViewedArtworks)): ?>
                <table class="table">
                    <thead><tr><th>#</th><th>Title</th><th>Artist</th><th>Views</th></tr></thead>
                    <tbody>
                    <?php foreach($topViewedArtworks as $i=>$aw): ?>
                    <tr>
                        <td><span class="rank-badge r<?php echo $i+1;?>"><?php echo $i+1;?></span></td>
                        <td class="fw-600 text-brown text-sm"><?php echo htmlspecialchars(mb_strimwidth($aw['title'],0,30,'…')); ?></td>
                        <td class="text-xs text-muted"><?php echo htmlspecialchars(mb_strimwidth($aw['artist_name']??'—',0,20,'…')); ?></td>
                        <td><strong style="color:var(--gold-dark);"><?php echo number_format($aw['view_count']); ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="text-center" style="padding:2rem;color:var(--wood-medium);font-style:italic;font-size:.82rem;">No views tracked yet.</div>
                <?php endif; ?>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><div class="card-title"><i class="fas fa-layer-group"></i> Category Breakdown</div></div>
            <div class="card-body" style="padding:0;">
                <?php if(!empty($categoryStats)):
                    $catGrand = max(array_sum(array_column($categoryStats,'count')),1);
                ?>
                <table class="table">
                    <thead><tr><th>Category</th><th>Artworks</th><th>Share</th></tr></thead>
                    <tbody>
                    <?php foreach($categoryStats as $cat):
                        $pct = round(($cat['count']/$catGrand)*100,1);
                    ?>
                    <tr>
                        <td class="fw-600 text-brown"><?php echo htmlspecialchars($cat['category_name']); ?></td>
                        <td><strong style="color:var(--success);"><?php echo number_format($cat['count']); ?></strong></td>
                        <td>
                            <div class="pct-bar-wrap" style="max-width:130px;">
                                <div class="pct-bar"><div class="pct-bar-fill" style="width:<?php echo $pct; ?>%;background:var(--gold-dark);"></div></div>
                                <span style="font-size:.72rem;color:var(--wood-medium);"><?php echo $pct; ?>%</span>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="text-center" style="padding:2rem;color:var(--wood-medium);font-style:italic;font-size:.82rem;">No category data yet.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════════════
     TAB 3 — VISITOR ANALYTICS
     ═══════════════════════════════════════════════════════════════════ -->
<div class="rpt-tab-panel" id="tab-visitor">

    <!-- Visitor stat mini-cards -->
    <div class="mini-stat-row">
        <div class="mini-stat">
            <div class="ms-val"><?php echo number_format($totalVisits); ?></div>
            <div class="ms-lbl">Total Visits</div>
        </div>
        <div class="mini-stat">
            <div class="ms-val"><?php echo number_format($uniqueVisitors); ?></div>
            <div class="ms-lbl">Unique Visitors</div>
        </div>
        <div class="mini-stat">
            <div class="ms-val"><?php echo number_format($returningVisitors); ?></div>
            <div class="ms-lbl">Returning Visitors</div>
        </div>
        <div class="mini-stat">
            <div class="ms-val"><?php echo number_format($todayVisits); ?></div>
            <div class="ms-lbl">Today's Visits</div>
        </div>
    </div>

    <!-- Visitor Growth Chart -->
    <div class="card" style="margin-bottom:1.25rem;">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-chart-line"></i> Visitor Growth</div>
            <div class="period-toggle">
                <button class="period-btn active" data-period="daily" onclick="setVisitorPeriod(this)">Daily (30d)</button>
                <button class="period-btn" data-period="weekly" onclick="setVisitorPeriod(this)">Weekly (12w)</button>
                <button class="period-btn" data-period="monthly" onclick="setVisitorPeriod(this)">Monthly (12m)</button>
            </div>
        </div>
        <div class="card-body"><div class="chart-canvas-wrap tall" id="visitorGrowthWrap"><canvas id="visitorGrowthChart"></canvas></div></div>
    </div>

    <!-- Device + Browser + Action Types -->
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1.25rem;margin-bottom:1.25rem;">

        <div class="card">
            <div class="card-header"><div class="card-title"><i class="fas fa-mobile-alt"></i> Device Breakdown</div></div>
            <div class="card-body">
                <div class="chart-canvas-wrap" style="height:170px;"><canvas id="deviceChart"></canvas></div>
                <table class="table" style="margin-top:.5rem;">
                    <tbody>
                    <?php
                    $dvTotal = max(array_sum(array_column($deviceStats,'cnt')),1);
                    foreach($deviceStats as $dv):
                        $pct = round($dv['cnt']/$dvTotal*100,1);
                    ?>
                    <tr><td class="text-sm"><?php echo htmlspecialchars($dv['device_type']); ?></td>
                        <td class="fw-600 text-gold"><?php echo number_format($dv['cnt']); ?></td>
                        <td class="text-xs text-muted"><?php echo $pct; ?>%</td></tr>
                    <?php endforeach; ?>
                    <?php if(empty($deviceStats)): ?><tr><td colspan="3" class="text-center text-muted" style="font-style:italic;">No data</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><div class="card-title"><i class="fas fa-globe"></i> Browser Usage</div></div>
            <div class="card-body">
                <div class="chart-canvas-wrap" style="height:170px;"><canvas id="browserChart"></canvas></div>
                <table class="table" style="margin-top:.5rem;">
                    <tbody>
                    <?php
                    $brTotal = max(array_sum(array_column($browserStats,'cnt')),1);
                    foreach($browserStats as $br):
                        $pct = round($br['cnt']/$brTotal*100,1);
                    ?>
                    <tr><td class="text-sm"><?php echo htmlspecialchars($br['browser']); ?></td>
                        <td class="fw-600 text-gold"><?php echo number_format($br['cnt']); ?></td>
                        <td class="text-xs text-muted"><?php echo $pct; ?>%</td></tr>
                    <?php endforeach; ?>
                    <?php if(empty($browserStats)): ?><tr><td colspan="3" class="text-center text-muted" style="font-style:italic;">No data</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><div class="card-title"><i class="fas fa-mouse-pointer"></i> Visitor Actions</div></div>
            <div class="card-body" style="padding:0;">
                <?php
                $actionLabels = [
                    'page_view'          => 'Page Views',
                    'artwork_view'       => 'Artwork Views',
                    'artist_view'        => 'Artist Profile Views',
                    'qr_scan'            => 'QR Code Scans',
                    'event_view'         => 'Event Page Views',
                    'search_used'        => 'Search Usage',
                    'contact_click'      => 'Contact Clicks',
                    'experience_submit'  => 'Experience Submissions',
                ];
                $atTotal = max(array_sum(array_column($actionStats,'cnt')),1);
                ?>
                <table class="table">
                    <tbody>
                    <?php foreach($actionStats as $at):
                        $label = $actionLabels[$at['action_type']] ?? ucwords(str_replace('_',' ',$at['action_type']));
                        $pct   = round($at['cnt']/$atTotal*100,1);
                    ?>
                    <tr>
                        <td class="text-sm"><?php echo htmlspecialchars($label); ?></td>
                        <td class="fw-600 text-gold"><?php echo number_format($at['cnt']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($actionStats)): ?><tr><td colspan="2" class="text-center text-muted" style="font-style:italic;">No data</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Peak Analytics -->
    <div class="card" style="margin-bottom:1.25rem;">
        <div class="card-header"><div class="card-title"><i class="fas fa-clock"></i> Peak Activity Analytics</div></div>
        <div class="card-body">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem;">
                <div>
                    <div style="font-size:.78rem;font-weight:700;color:var(--wood-medium);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.5rem;">Visits by Hour of Day</div>
                    <div class="chart-canvas-wrap" style="height:160px;"><canvas id="hourlyChart"></canvas></div>
                </div>
                <div>
                    <div style="font-size:.78rem;font-weight:700;color:var(--wood-medium);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.5rem;">Visits by Day of Week</div>
                    <div class="chart-canvas-wrap" style="height:160px;"><canvas id="dayChart"></canvas></div>
                </div>
            </div>
            <div id="peakSummary" style="margin-top:.75rem;display:flex;gap:1rem;flex-wrap:wrap;"></div>
        </div>
    </div>

    <!-- Most Visited Pages -->
    <div class="card">
        <div class="card-header"><div class="card-title"><i class="fas fa-list-ol"></i> Most Visited Pages</div></div>
        <div class="card-body" style="padding:0;">
            <?php
            try {
                $topPages = $db->query("
                    SELECT page_title, COUNT(*) AS cnt FROM tbl_visitor_analytics
                    WHERE action_type='page_view' AND page_title != ''
                    GROUP BY page_title ORDER BY cnt DESC LIMIT 10
                ")->fetchAll(PDO::FETCH_ASSOC);
                $pageTotal = max(array_sum(array_column($topPages,'cnt')),1);
            } catch(Exception $e) { $topPages=[]; $pageTotal=1; }
            ?>
            <?php if(!empty($topPages)): ?>
            <table class="table">
                <thead><tr><th>#</th><th>Page</th><th>Visits</th><th>Share</th></tr></thead>
                <tbody>
                <?php foreach($topPages as $i=>$p):
                    $pct = round($p['cnt']/$pageTotal*100,1);
                ?>
                <tr>
                    <td class="text-xs text-muted"><?php echo $i+1; ?></td>
                    <td class="fw-600 text-brown"><?php echo htmlspecialchars($p['page_title']); ?></td>
                    <td><?php echo number_format($p['cnt']); ?></td>
                    <td>
                        <div class="pct-bar-wrap" style="max-width:120px;">
                            <div class="pct-bar"><div class="pct-bar-fill" style="width:<?php echo $pct; ?>%;"></div></div>
                            <span style="font-size:.7rem;color:var(--wood-medium);"><?php echo $pct; ?>%</span>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="text-center" style="padding:2rem;color:var(--wood-medium);font-style:italic;font-size:.82rem;">No page view data yet.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════════════
     TAB 4 — ARTIST ANALYTICS
     ═══════════════════════════════════════════════════════════════════ -->
<div class="rpt-tab-panel" id="tab-artist">

    <div class="mini-stat-row" style="grid-template-columns:repeat(4,1fr);">
        <div class="mini-stat">
            <div class="ms-val"><?php echo number_format($totalArtists); ?></div>
            <div class="ms-lbl">Verified Artists</div>
        </div>
        <div class="mini-stat">
            <div class="ms-val"><?php echo number_format($newArtistsThisMonth); ?></div>
            <div class="ms-lbl">New This Month</div>
        </div>
        <div class="mini-stat">
            <div class="ms-val"><?php echo number_format($artistViews); ?></div>
            <div class="ms-lbl">Total Profile Views</div>
        </div>
        <div class="mini-stat">
            <div class="ms-val"><?php echo number_format($artworkViews); ?></div>
            <div class="ms-lbl">Total Artwork Views</div>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem;margin-bottom:1.25rem;">
        <div class="card">
            <div class="card-header"><div class="card-title"><i class="fas fa-fire"></i> Most Active Artists (by Uploads)</div></div>
            <div class="card-body" style="padding:0;">
                <?php if(!empty($topArtists)):
                    $maxWorks = max(array_column($topArtists,'artwork_count')?:[1]);
                ?>
                <table class="table">
                    <thead><tr><th>#</th><th>Artist</th><th>Artworks</th><th>Contribution</th></tr></thead>
                    <tbody>
                    <?php foreach($topArtists as $i=>$art):
                        $pct = $maxWorks>0 ? round($art['artwork_count']/$maxWorks*100) : 0;
                    ?>
                    <tr>
                        <td><span class="rank-badge r<?php echo $i+1;?>"><?php echo $i+1;?></span></td>
                        <td class="fw-600 text-brown"><?php echo htmlspecialchars($art['full_name']??'N/A'); ?></td>
                        <td><strong style="color:var(--gold-dark);"><?php echo $art['artwork_count']; ?></strong></td>
                        <td><div class="pct-bar" style="width:90px;"><div class="pct-bar-fill" style="width:<?php echo $pct; ?>%;"></div></div></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="text-center" style="padding:2rem;color:var(--wood-medium);font-style:italic;font-size:.82rem;">No artist data yet.</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><div class="card-title"><i class="fas fa-star"></i> Top 10 Most Viewed Artists</div></div>
            <div class="card-body" style="padding:0;">
                <?php if(!empty($topViewedArtists)): ?>
                <table class="table">
                    <thead><tr><th>#</th><th>Artist</th><th>Works</th><th>Profile Views</th></tr></thead>
                    <tbody>
                    <?php foreach($topViewedArtists as $i=>$ar): ?>
                    <tr>
                        <td><span class="rank-badge r<?php echo $i+1;?>"><?php echo $i+1;?></span></td>
                        <td class="fw-600 text-brown"><?php echo htmlspecialchars($ar['full_name']); ?></td>
                        <td class="text-xs text-muted"><?php echo number_format($ar['artwork_count']); ?></td>
                        <td><strong style="color:var(--gold-dark);"><?php echo number_format($ar['profile_views']); ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="text-center" style="padding:2rem;color:var(--wood-medium);font-style:italic;font-size:.82rem;">No artist views yet.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Artist Engagement Chart -->
    <div class="card">
        <div class="card-header"><div class="card-title"><i class="fas fa-chart-bar"></i> Artist Engagement (Profile Views vs Artwork Views)</div></div>
        <div class="card-body"><div class="chart-canvas-wrap tall"><canvas id="artistEngagementChart"></canvas></div></div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════════════
     TAB 5 — EVENTS & COMMUNITY
     ═══════════════════════════════════════════════════════════════════ -->
<div class="rpt-tab-panel" id="tab-community">

    <!-- Event Stats -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem;margin-bottom:1.25rem;">
        <div class="card">
            <div class="card-header"><div class="card-title"><i class="fas fa-calendar-days"></i> Event Statistics</div></div>
            <div class="card-body">
                <div class="ev-pills" style="margin-bottom:.9rem;">
                    <span class="ev-pill" style="background:#d4edda;color:#155724;">
                        <?php echo number_format($evUpcoming); ?> Upcoming
                    </span>
                    <span class="ev-pill" style="background:#fff3cd;color:#856404;">
                        <?php echo number_format($evOngoing); ?> Ongoing
                    </span>
                    <span class="ev-pill" style="background:#e8f4f8;color:#1a5276;">
                        <?php echo number_format($evCompleted); ?> Completed
                    </span>
                    <span class="ev-pill" style="background:#f8d7da;color:#721c24;">
                        <?php echo number_format($evCancelled); ?> Cancelled
                    </span>
                </div>
                <div style="font-size:.8rem;color:var(--wood-medium);margin-bottom:.5rem;">Total Events: <strong style="color:var(--wood-dark);"><?php echo number_format($totalEvents); ?></strong></div>
                <?php if($topEventByExp): ?>
                <div style="font-size:.8rem;color:var(--wood-medium);">Most Experience Submissions: <strong style="color:var(--gold-dark);"><?php echo htmlspecialchars(mb_strimwidth($topEventByExp['title'],0,40,'…')); ?></strong> (<?php echo number_format($topEventByExp['exp_count']); ?>)</div>
                <?php endif; ?>
                <?php if(!empty($recentEvents)): ?>
                <div style="margin-top:.9rem;font-size:.78rem;font-weight:700;color:var(--wood-medium);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.4rem;">Recent Events</div>
                <?php foreach($recentEvents as $ev): ?>
                <div style="display:flex;align-items:center;gap:.6rem;padding:.4rem 0;border-bottom:1px solid rgba(200,161,101,.1);">
                    <span style="font-size:.78rem;font-weight:600;color:var(--wood-dark);flex:1;"><?php echo htmlspecialchars(mb_strimwidth($ev['title'],0,35,'…')); ?></span>
                    <span class="badge <?php echo $ev['status']==='Upcoming'?'badge-success':($ev['status']==='Completed'?'badge-secondary':'badge-warning'); ?>" style="font-size:.6rem;"><?php echo htmlspecialchars($ev['status']); ?></span>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><div class="card-title"><i class="fas fa-camera"></i> Visitor Experience Posts</div></div>
            <div class="card-body">
                <div class="mini-stat-row" style="grid-template-columns:repeat(2,1fr);margin-bottom:.75rem;">
                    <div class="mini-stat"><div class="ms-val"><?php echo number_format($veTotal); ?></div><div class="ms-lbl">Total Submissions</div></div>
                    <div class="mini-stat"><div class="ms-val"><?php echo number_format($veApproved); ?></div><div class="ms-lbl">Approved</div></div>
                    <div class="mini-stat"><div class="ms-val"><?php echo number_format($vePending); ?></div><div class="ms-lbl">Pending</div></div>
                    <div class="mini-stat"><div class="ms-val"><?php echo number_format($vePhotos); ?></div><div class="ms-lbl">Photos Shared</div></div>
                </div>
                <?php
                try {
                    $recentVe = $db->query("
                        SELECT ve.display_name, e.event_name, ve.submitted_at, ve.status
                        FROM tbl_visitor_experiences ve
                        LEFT JOIN tbl_events e ON e.event_id=ve.event_id
                        ORDER BY ve.submitted_at DESC LIMIT 5
                    ")->fetchAll(PDO::FETCH_ASSOC);
                } catch(Exception $ex) { $recentVe=[]; }
                ?>
                <?php if(!empty($recentVe)): ?>
                <div style="font-size:.78rem;font-weight:700;color:var(--wood-medium);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.4rem;">Recent Submissions</div>
                <?php foreach($recentVe as $ve): ?>
                <div style="display:flex;align-items:center;gap:.6rem;padding:.4rem 0;border-bottom:1px solid rgba(200,161,101,.1);">
                    <span style="font-size:.78rem;font-weight:600;color:var(--wood-dark);flex:1;"><?php echo htmlspecialchars($ve['display_name']??'Anonymous'); ?></span>
                    <span class="text-xs text-muted"><?php echo htmlspecialchars(mb_strimwidth($ve['event_name']??'',0,22,'…')); ?></span>
                    <span class="badge <?php echo $ve['status']==='Approved'?'badge-success':($ve['status']==='Rejected'?'badge-danger':'badge-warning'); ?>" style="font-size:.6rem;"><?php echo htmlspecialchars($ve['status']); ?></span>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Feedback & Inquiry Analytics -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem;">
        <div class="card">
            <div class="card-header"><div class="card-title"><i class="fas fa-comments"></i> Feedback &amp; Inquiry Analytics</div></div>
            <div class="card-body">
                <div class="mini-stat-row" style="grid-template-columns:repeat(2,1fr);margin-bottom:.75rem;">
                    <div class="mini-stat"><div class="ms-val"><?php echo number_format($feedbackTotal); ?></div><div class="ms-lbl">Total Feedback</div></div>
                    <div class="mini-stat"><div class="ms-val"><?php echo number_format($feedbackMonthly); ?></div><div class="ms-lbl">This Month</div></div>
                    <div class="mini-stat"><div class="ms-val"><?php echo number_format($contactClicks); ?></div><div class="ms-lbl">Contact Clicks</div></div>
                    <div class="mini-stat"><div class="ms-val"><?php echo number_format($eventViews); ?></div><div class="ms-lbl">Event Page Views</div></div>
                </div>
                <?php if(!empty($feedbackByArtwork)): ?>
                <div style="font-size:.78rem;font-weight:700;color:var(--wood-medium);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.4rem;">Most Feedback by Artwork</div>
                <table class="table">
                    <thead><tr><th>Artwork</th><th>Artist</th><th>Feedback</th></tr></thead>
                    <tbody>
                    <?php foreach($feedbackByArtwork as $fb): ?>
                    <tr>
                        <td class="fw-600 text-brown text-sm"><?php echo htmlspecialchars(mb_strimwidth($fb['title'],0,28,'…')); ?></td>
                        <td class="text-xs text-muted"><?php echo htmlspecialchars(mb_strimwidth($fb['artist_name']??'—',0,18,'…')); ?></td>
                        <td><strong style="color:var(--gold-dark);"><?php echo number_format($fb['cnt']); ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><div class="card-title"><i class="fas fa-hand-pointer"></i> Most Contacted Artworks</div></div>
            <div class="card-body" style="padding:0;">
                <?php if(!empty($mostContactedArtwork)): ?>
                <table class="table">
                    <thead><tr><th>#</th><th>Artwork</th><th>Artist</th><th>Contact Clicks</th></tr></thead>
                    <tbody>
                    <?php foreach($mostContactedArtwork as $i=>$ca): ?>
                    <tr>
                        <td><span class="rank-badge r<?php echo $i+1;?>"><?php echo $i+1;?></span></td>
                        <td class="fw-600 text-brown text-sm"><?php echo htmlspecialchars(mb_strimwidth($ca['title'],0,28,'…')); ?></td>
                        <td class="text-xs text-muted"><?php echo htmlspecialchars($ca['artist_name']??'—'); ?></td>
                        <td><strong style="color:var(--gold-dark);"><?php echo number_format($ca['clicks']); ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="text-center" style="padding:2rem;color:var(--wood-medium);font-style:italic;font-size:.82rem;">
                    No contact clicks tracked yet.<br><small style="font-size:.72rem;">Data appears when visitors click contact buttons on artwork pages.</small>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════════════
     MODALS
     ═══════════════════════════════════════════════════════════════════ -->

<!-- Artists Detail Modal -->
<div class="modal-overlay" id="artistsModal">
    <div class="modal modal-wide">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-palette"></i> Registered Artists — Detailed View</h3>
            <div style="display:flex;align-items:center;gap:.5rem;">
                <input type="text" class="modal-search" placeholder="Search artists…" oninput="filterTable('artistModalTable',this.value)">
                <button class="btn btn-gold btn-sm" onclick="exportModalTable('artistModalTable','artists_report')"><i class="fas fa-file-csv"></i> Export</button>
                <button class="btn btn-secondary btn-sm" onclick="printModal('artistsPrintArea')"><i class="fas fa-print"></i></button>
                <button class="modal-close" onclick="closeModal('artistsModal')">&times;</button>
            </div>
        </div>
        <div class="modal-body" style="max-height:65vh;overflow-y:auto;padding:0;" id="artistsPrintArea">
            <table class="table" id="artistModalTable">
                <thead><tr><th>#</th><th>Artist Name</th><th>Email</th><th>Published</th><th>Profile Views</th><th>Artwork Views</th><th>Status</th><th>Registered</th></tr></thead>
                <tbody>
                <?php if(!empty($detailedArtists)): foreach($detailedArtists as $i=>$ar): ?>
                <tr>
                    <td class="text-xs text-muted"><?php echo $i+1; ?></td>
                    <td class="fw-600 text-brown"><?php echo htmlspecialchars($ar['name']); ?></td>
                    <td class="text-xs"><?php echo htmlspecialchars($ar['email']); ?></td>
                    <td><strong style="color:var(--gold-dark);"><?php echo number_format($ar['published_artworks']); ?></strong></td>
                    <td><?php echo number_format($ar['profile_views']); ?></td>
                    <td><?php echo number_format($ar['artwork_views']); ?></td>
                    <td><span class="badge <?php echo $ar['account_status']==='Active'?'badge-success':($ar['account_status']==='Suspended'?'badge-danger':'badge-secondary'); ?>" style="font-size:.62rem;"><?php echo htmlspecialchars($ar['account_status']); ?></span></td>
                    <td class="text-xs text-muted"><?php echo date('M j, Y',strtotime($ar['created_at'])); ?></td>
                </tr>
                <?php endforeach; else: ?>
                <tr><td colspan="8" class="text-center" style="padding:2rem;font-style:italic;color:var(--wood-medium);">No verified artists found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Artworks Detail Modal -->
<div class="modal-overlay" id="artworksModal">
    <div class="modal modal-wide">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-image"></i> Published Artworks — Detailed View</h3>
            <div style="display:flex;align-items:center;gap:.5rem;">
                <input type="text" class="modal-search" placeholder="Search artworks…" oninput="filterTable('artworkModalTable',this.value)">
                <button class="btn btn-gold btn-sm" onclick="exportModalTable('artworkModalTable','artworks_report')"><i class="fas fa-file-csv"></i> Export</button>
                <button class="btn btn-secondary btn-sm" onclick="printModal('artworksPrintArea')"><i class="fas fa-print"></i></button>
                <button class="modal-close" onclick="closeModal('artworksModal')">&times;</button>
            </div>
        </div>
        <div class="modal-body" style="max-height:65vh;overflow-y:auto;padding:0;" id="artworksPrintArea">
            <table class="table" id="artworkModalTable">
                <thead><tr><th>#</th><th>Title</th><th>Artist</th><th>Category</th><th>Medium</th><th>Views</th><th>Published</th></tr></thead>
                <tbody>
                <?php if(!empty($detailedArtworks)): foreach($detailedArtworks as $i=>$aw): ?>
                <tr>
                    <td class="text-xs text-muted"><?php echo $i+1; ?></td>
                    <td class="fw-600 text-brown"><?php echo htmlspecialchars($aw['title']); ?></td>
                    <td class="text-sm"><?php echo htmlspecialchars($aw['artist_name']??'—'); ?></td>
                    <td class="text-xs"><?php echo htmlspecialchars($aw['category_name']??'—'); ?></td>
                    <td class="text-xs"><?php echo htmlspecialchars($aw['medium']??'—'); ?></td>
                    <td><strong style="color:var(--gold-dark);"><?php echo number_format($aw['view_count']); ?></strong></td>
                    <td class="text-xs text-muted"><?php echo date('M j, Y',strtotime($aw['created_at'])); ?></td>
                </tr>
                <?php endforeach; else: ?>
                <tr><td colspan="7" class="text-center" style="padding:2rem;font-style:italic;color:var(--wood-medium);">No published artworks found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Members Detail Modal -->
<div class="modal-overlay" id="membersModal">
    <div class="modal modal-wide">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-users"></i> Registered Members — Detailed View</h3>
            <div style="display:flex;align-items:center;gap:.5rem;">
                <input type="text" class="modal-search" placeholder="Search members…" oninput="filterTable('memberModalTable',this.value)">
                <button class="btn btn-gold btn-sm" onclick="exportModalTable('memberModalTable','members_report')"><i class="fas fa-file-csv"></i> Export</button>
                <button class="btn btn-secondary btn-sm" onclick="printModal('membersPrintArea')"><i class="fas fa-print"></i></button>
                <button class="modal-close" onclick="closeModal('membersModal')">&times;</button>
            </div>
        </div>
        <div class="modal-body" style="max-height:65vh;overflow-y:auto;padding:0;" id="membersPrintArea">
            <table class="table" id="memberModalTable">
                <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Artist Status</th><th>Account</th><th>Last Login</th><th>Registered</th></tr></thead>
                <tbody>
                <?php if(!empty($detailedMembers)): foreach($detailedMembers as $i=>$m): ?>
                <tr>
                    <td class="text-xs text-muted"><?php echo $i+1; ?></td>
                    <td class="fw-600 text-brown"><?php echo htmlspecialchars($m['full_name']); ?></td>
                    <td class="text-xs"><?php echo htmlspecialchars($m['email']); ?></td>
                    <td><span class="badge <?php echo $m['role']==='Super Administrator'?'badge-dark':'badge-gold'; ?>" style="font-size:.62rem;"><?php echo htmlspecialchars($m['role']); ?></span></td>
                    <td><?php echo $m['verification_status'] ? '<span class="badge '.($m['verification_status']==='Verified'?'badge-success':($m['verification_status']==='Rejected'?'badge-danger':'badge-warning')).'" style="font-size:.62rem;">'.htmlspecialchars($m['verification_status']).'</span>' : '<span class="text-xs text-muted">—</span>'; ?></td>
                    <td><span class="badge <?php echo $m['status']==='Active'?'badge-success':($m['status']==='Suspended'?'badge-danger':'badge-secondary'); ?>" style="font-size:.62rem;"><?php echo htmlspecialchars($m['status']); ?></span></td>
                    <td class="text-xs text-muted"><?php echo $m['last_login'] ? date('M j, Y',strtotime($m['last_login'])) : 'Never'; ?></td>
                    <td class="text-xs text-muted"><?php echo date('M j, Y',strtotime($m['created_at'])); ?></td>
                </tr>
                <?php endforeach; else: ?>
                <tr><td colspan="8" class="text-center" style="padding:2rem;font-style:italic;color:var(--wood-medium);">No members found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Report Generator Modal -->
<div class="modal-overlay" id="reportGenModal">
    <div class="modal" style="max-width:560px;">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-print"></i> Generate Report</h3>
            <button class="modal-close" onclick="closeModal('reportGenModal')">&times;</button>
        </div>
        <div class="modal-body">
            <p style="font-size:.83rem;color:var(--wood-medium);margin-bottom:.75rem;">Select sections to include:</p>
            <div class="section-checkbox-grid">
                <label class="section-checkbox-row"><input type="checkbox" name="rpt" value="impact" checked> Cultural Impact Summary</label>
                <label class="section-checkbox-row"><input type="checkbox" name="rpt" value="artists" checked> Registered Artists</label>
                <label class="section-checkbox-row"><input type="checkbox" name="rpt" value="artworks" checked> Published Artworks</label>
                <label class="section-checkbox-row"><input type="checkbox" name="rpt" value="members"> Registered Members</label>
                <label class="section-checkbox-row"><input type="checkbox" name="rpt" value="events"> Events</label>
                <label class="section-checkbox-row"><input type="checkbox" name="rpt" value="analytics"> Public Visitor Analytics</label>
                <label class="section-checkbox-row"><input type="checkbox" name="rpt" value="top_artworks"> Top Viewed Artworks</label>
                <label class="section-checkbox-row"><input type="checkbox" name="rpt" value="top_artists"> Top Viewed Artists</label>
                <label class="section-checkbox-row"><input type="checkbox" name="rpt" value="categories"> Category Breakdown</label>
                <label class="section-checkbox-row"><input type="checkbox" name="rpt" value="experiences"> Visitor Experience Stats</label>
            </div>
            <div style="background:rgba(200,161,101,.08);border:1px solid rgba(200,161,101,.25);border-radius:.4rem;padding:.65rem .9rem;margin-top:.5rem;">
                <label class="section-checkbox-row" style="background:transparent;border:none;padding:.1rem 0;">
                    <input type="checkbox" id="chkCharts"> <span style="font-weight:600;font-size:.83rem;">Include Charts and Graphs</span>
                </label>
            </div>
        </div>
        <div class="modal-footer">
            <label class="section-checkbox-row" style="background:transparent;border:none;padding:0;flex:1;">
                <input type="checkbox" id="chkAllSections" onchange="toggleAllSections(this.checked)"> <span style="font-size:.78rem;color:var(--wood-medium);">Select / Deselect All</span>
            </label>
            <button class="btn btn-secondary btn-sm" onclick="closeModal('reportGenModal')">Cancel</button>
            <button class="btn btn-gold btn-sm" onclick="launchReport()"><i class="fas fa-arrow-up-right-from-square"></i> Generate</button>
        </div>
    </div>
</div>

<!-- ══ JAVASCRIPT ═══════════════════════════════════════════════════════════ -->
<!-- Load Chart.js before our script so Chart.defaults is available immediately -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
/* ── Chart defaults ── */
Chart.defaults.font.family = "'Lato','Segoe UI',sans-serif";
Chart.defaults.color       = '#6B4F3A';
Chart.defaults.borderColor = 'rgba(200,161,101,0.15)';
const WOOD='#5C4033', GOLD='#C8A165', CREAM='#F5F1E8';
const CAT_COLORS = <?php echo json_encode($catColors); ?>;

/* ══ PHP data for lazy chart init ══════════════════════════════════════ */
const DATA = {
    catLabels:        <?php echo json_encode($catLabels); ?>,
    catData:          <?php echo json_encode($catData); ?>,
    monthlyLabels:    <?php echo json_encode($monthlyLabels); ?>,
    monthlyPublished: <?php echo json_encode($monthlyPublished); ?>,
    monthlyPending:   <?php echo json_encode($monthlyPending); ?>,
    vgLabels:         <?php echo json_encode($vgLabels); ?>,
    vgVisits:         <?php echo json_encode($vgVisits); ?>,
    vgUnique:         <?php echo json_encode($vgUnique); ?>,
    deviceLabels:     <?php echo json_encode(array_column($deviceStats,'device_type')); ?>,
    deviceData:       <?php echo json_encode(array_map('intval',array_column($deviceStats,'cnt'))); ?>,
    browserLabels:    <?php echo json_encode(array_column($browserStats,'browser')); ?>,
    browserData:      <?php echo json_encode(array_map('intval',array_column($browserStats,'cnt'))); ?>,
    aeLabels:         <?php
        $aeLabels  = array_map(fn($ar) => mb_strimwidth($ar['full_name'],0,15,'…'), array_slice($topViewedArtists,0,10));
        $aeProfile = array_map(fn($ar) => (int)$ar['profile_views'], array_slice($topViewedArtists,0,10));
        $artistViewMap = [];
        foreach($detailedArtists as $da) { $artistViewMap[$da['name']] = (int)$da['artwork_views']; }
        $aeArtwork = array_map(fn($ar) => $artistViewMap[$ar['full_name']] ?? 0, array_slice($topViewedArtists,0,10));
        echo json_encode($aeLabels); ?>,
    aeProfile:        <?php echo json_encode($aeProfile); ?>,
    aeArtwork:        <?php echo json_encode($aeArtwork); ?>,
    hasArtists:       <?php echo !empty($topViewedArtists) ? 'true' : 'false'; ?>,
    hasDevice:        <?php echo !empty($deviceStats) ? 'true' : 'false'; ?>,
    hasBrowser:       <?php echo !empty($browserStats) ? 'true' : 'false'; ?>,
};

/* ══ Chart instances (null until the tab is first opened) ══════════════ */
var engCatChart       = null;
var monthlyChart      = null;
var visitorChart      = null;
var deviceChartInst   = null;
var browserChartInst  = null;
var artistEngChart    = null;
var peakLoaded        = false;

var tabInited = { engagement:false, artwork:false, visitor:false, artist:false, community:false };

/* ── Shared chart option helpers ── */
function barOpts(stacked) {
    var scales = stacked
        ? { x:{stacked:true,grid:{display:false}}, y:{stacked:true,beginAtZero:true,ticks:{precision:0}} }
        : { y:{beginAtZero:true,ticks:{precision:0}}, x:{grid:{display:false}} };
    return { responsive:true, maintainAspectRatio:false,
             plugins:{legend:{position:'top'},tooltip:{backgroundColor:WOOD,titleColor:GOLD,bodyColor:CREAM}},
             scales:scales };
}
function lineOpts() {
    return { responsive:true, maintainAspectRatio:false,
             plugins:{legend:{position:'top'},tooltip:{backgroundColor:WOOD,titleColor:GOLD,bodyColor:CREAM}},
             scales:{y:{beginAtZero:true,ticks:{precision:0}},x:{grid:{display:false}}} };
}
function donutOpts(pos) {
    return { responsive:true, maintainAspectRatio:false,
             plugins:{legend:{position:pos||'bottom',labels:{font:{size:10}}}} };
}

/* ══ Per-tab lazy init functions ═══════════════════════════════════════ */
function initEngagementCharts() {
    if (tabInited.engagement) { engCatChart && engCatChart.resize(); return; }
    tabInited.engagement = true;
    var el = document.getElementById('engCatChart');
    if (!el) return;
    engCatChart = new Chart(el, {
        type: 'bar',
        data: { labels:DATA.catLabels, datasets:[{ label:'Artworks', data:DATA.catData, backgroundColor:CAT_COLORS, borderWidth:0, borderRadius:6 }] },
        options: Object.assign(barOpts(false), { plugins:{ legend:{display:false}, tooltip:{backgroundColor:WOOD,titleColor:GOLD,bodyColor:CREAM} } })
    });
}

function initArtworkCharts() {
    if (tabInited.artwork) { monthlyChart && monthlyChart.resize(); return; }
    tabInited.artwork = true;
    var el = document.getElementById('monthlyUploadChart');
    if (!el) return;
    monthlyChart = new Chart(el, {
        type: 'bar',
        data: {
            labels: DATA.monthlyLabels,
            datasets: [
                { label:'Published', data:DATA.monthlyPublished, backgroundColor:'rgba(200,161,101,0.8)', borderRadius:4, stack:'a' },
                { label:'Pending',   data:DATA.monthlyPending,   backgroundColor:'rgba(92,64,51,0.4)',   borderRadius:4, stack:'a' },
            ]
        },
        options: barOpts(true)
    });
}

function initVisitorCharts() {
    if (tabInited.visitor) {
        visitorChart    && visitorChart.resize();
        deviceChartInst && deviceChartInst.resize();
        browserChartInst&& browserChartInst.resize();
        loadPeakAnalytics();
        return;
    }
    tabInited.visitor = true;

    /* Visitor growth line chart */
    var vgEl = document.getElementById('visitorGrowthChart');
    if (vgEl) {
        visitorChart = new Chart(vgEl, {
            type: 'line',
            data: {
                labels: DATA.vgLabels,
                datasets: [
                    { label:'Total Visits',    data:DATA.vgVisits,  borderColor:GOLD, backgroundColor:'rgba(200,161,101,0.12)', borderWidth:2.5, tension:0.4, fill:true, pointBackgroundColor:GOLD, pointRadius:3 },
                    { label:'Unique Visitors', data:DATA.vgUnique,  borderColor:WOOD, backgroundColor:'transparent', borderWidth:1.5, tension:0.4, pointBackgroundColor:WOOD, pointRadius:3, borderDash:[4,4] },
                ]
            },
            options: lineOpts()
        });
    }

    /* Device doughnut */
    if (DATA.hasDevice) {
        var dEl = document.getElementById('deviceChart');
        if (dEl) {
            deviceChartInst = new Chart(dEl, {
                type:'doughnut',
                data:{ labels:DATA.deviceLabels, datasets:[{ data:DATA.deviceData, backgroundColor:[GOLD,'#2980B9','#27AE60'], borderWidth:2, borderColor:'#fff' }] },
                options: donutOpts('bottom')
            });
        }
    }

    /* Browser doughnut */
    if (DATA.hasBrowser) {
        var bEl = document.getElementById('browserChart');
        if (bEl) {
            browserChartInst = new Chart(bEl, {
                type:'doughnut',
                data:{ labels:DATA.browserLabels, datasets:[{ data:DATA.browserData, backgroundColor:CAT_COLORS, borderWidth:2, borderColor:'#fff' }] },
                options: donutOpts('bottom')
            });
        }
    }

    loadPeakAnalytics();
}

function initArtistCharts() {
    if (tabInited.artist) { artistEngChart && artistEngChart.resize(); return; }
    tabInited.artist = true;
    if (!DATA.hasArtists) return;
    var el = document.getElementById('artistEngagementChart');
    if (!el) return;
    artistEngChart = new Chart(el, {
        type: 'bar',
        data: {
            labels: DATA.aeLabels,
            datasets: [
                { label:'Profile Views', data:DATA.aeProfile, backgroundColor:'rgba(200,161,101,0.8)', borderRadius:4, stack:'s' },
                { label:'Artwork Views', data:DATA.aeArtwork, backgroundColor:'rgba(92,64,51,0.6)',    borderRadius:4, stack:'s' },
            ]
        },
        options: Object.assign(barOpts(true), { scales:{ x:{stacked:true,grid:{display:false},ticks:{font:{size:9}}}, y:{stacked:true,beginAtZero:true,ticks:{precision:0}} } })
    });
}

/* ══ Tab switching (with lazy chart init + requestAnimationFrame) ══════ */
document.querySelectorAll('.rpt-tab-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.rpt-tab-btn').forEach(b=>b.classList.remove('active'));
        document.querySelectorAll('.rpt-tab-panel').forEach(p=>p.classList.remove('active'));
        btn.classList.add('active');
        var panel = document.getElementById('tab-' + btn.dataset.tab);
        if (panel) panel.classList.add('active');

        /* After the panel is visible, init/resize its charts */
        requestAnimationFrame(function() {
            switch (btn.dataset.tab) {
                case 'engagement': initEngagementCharts(); break;
                case 'artwork':    initArtworkCharts();    break;
                case 'visitor':    initVisitorCharts();    break;
                case 'artist':     initArtistCharts();     break;
            }
        });
    });
});

/* Init the default visible tab immediately */
requestAnimationFrame(initEngagementCharts);

/* ══ Engagement category chart type toggle ══════════════════════════════ */
function setCatChartType(type) {
    if (!engCatChart) return;
    engCatChart.destroy();
    var el = document.getElementById('engCatChart');
    if (!el) return;
    if (type === 'bar') {
        engCatChart = new Chart(el, {
            type:'bar',
            data:{ labels:DATA.catLabels, datasets:[{ label:'Artworks', data:DATA.catData, backgroundColor:CAT_COLORS, borderWidth:0, borderRadius:6 }] },
            options: Object.assign(barOpts(false), {plugins:{legend:{display:false},tooltip:{backgroundColor:WOOD,titleColor:GOLD,bodyColor:CREAM}}})
        });
    } else {
        engCatChart = new Chart(el, {
            type:'doughnut',
            data:{ labels:DATA.catLabels, datasets:[{ data:DATA.catData, backgroundColor:CAT_COLORS, borderWidth:2, borderColor:'#fff' }] },
            options: { responsive:true, maintainAspectRatio:false, plugins:{ legend:{position:'right',labels:{font:{size:11}}}, tooltip:{backgroundColor:WOOD,titleColor:GOLD,bodyColor:CREAM} } }
        });
    }
}

/* ══ Visitor growth period toggle ════════════════════════════════════════ */
function setVisitorPeriod(btn) {
    document.querySelectorAll('.period-btn').forEach(b=>b.classList.remove('active'));
    btn.classList.add('active');
    fetch('analytics-api.php?action=visitor_growth&period=' + btn.dataset.period)
        .then(r=>r.json()).then(function(d) {
            if (!d.success || !visitorChart) return;
            visitorChart.data.labels           = d.labels;
            visitorChart.data.datasets[0].data = d.visits;
            visitorChart.data.datasets[1].data = d.unique;
            visitorChart.update();
        }).catch(function(){});
}

/* ══ Monthly upload filter ════════════════════════════════════════════════ */
function applyUploadFilter() {
    var year  = document.getElementById('uploadYear').value;
    var catId = document.getElementById('uploadCategory').value;
    fetch('analytics-api.php?action=monthly_uploads&year=' + year + '&category_id=' + catId)
        .then(r=>r.json()).then(function(d) {
            if (!d.success || !monthlyChart) return;
            monthlyChart.data.labels           = d.data.map(r=>r.month_label);
            monthlyChart.data.datasets[0].data = d.data.map(r=>parseInt(r.published));
            monthlyChart.data.datasets[1].data = d.data.map(r=>parseInt(r.pending));
            monthlyChart.update();
            var tc = document.getElementById('uploadTopCat');
            if (tc) tc.textContent = d.top_category && d.top_category!=='—' ? 'Most Uploaded Category: ' + d.top_category : '';
        }).catch(function(){});
}

/* ══ Peak analytics (loaded once when visitor tab first opens) ════════════ */
function loadPeakAnalytics() {
    if (peakLoaded) return;
    peakLoaded = true;
    fetch('analytics-api.php?action=peak_analytics')
        .then(r=>r.json()).then(function(d) {
            if (!d.success) return;
            var hEl = document.getElementById('hourlyChart');
            if (hEl) {
                new Chart(hEl, {
                    type:'bar',
                    data:{ labels:d.hourly_data.map(r=>r.hr+'h'), datasets:[{ data:d.hourly_data.map(r=>parseInt(r.cnt)), backgroundColor:GOLD+'99', borderRadius:3, borderColor:GOLD, borderWidth:1 }] },
                    options:{ responsive:true, maintainAspectRatio:false, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true,ticks:{precision:0,font:{size:8}}},x:{ticks:{font:{size:8}},grid:{display:false}}} }
                });
            }
            var dEl = document.getElementById('dayChart');
            if (dEl) {
                new Chart(dEl, {
                    type:'bar',
                    data:{ labels:d.day_data.map(r=>r.day.substring(0,3)), datasets:[{ data:d.day_data.map(r=>parseInt(r.cnt)), backgroundColor:WOOD+'99', borderRadius:3, borderColor:WOOD, borderWidth:1 }] },
                    options:{ responsive:true, maintainAspectRatio:false, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true,ticks:{precision:0,font:{size:8}}},x:{ticks:{font:{size:9}},grid:{display:false}}} }
                });
            }
            var ps = document.getElementById('peakSummary');
            if (ps) {
                var s = 'padding:.3rem .9rem;border-radius:1rem;background:rgba(200,161,101,.12);border:1px solid rgba(200,161,101,.2);font-size:.78rem;color:var(--wood-dark);';
                var h = d.peak_hour ? parseInt(d.peak_hour.hr) : null;
                var hLbl = h===null ? '—' : h===0 ? '12 AM' : h<12 ? h+' AM' : h===12 ? '12 PM' : (h-12)+' PM';
                ps.innerHTML = [
                    '<span style="'+s+'">&#9200; Peak Hour: <strong>'+hLbl+'</strong></span>',
                    '<span style="'+s+'">&#128197; Peak Day: <strong>'+(d.peak_day?d.peak_day.day_name:'—')+'</strong></span>',
                    '<span style="'+s+'">&#128196; Most Visited: <strong>'+(d.most_visited?d.most_visited.page_title:'—')+'</strong></span>',
                ].join('');
            }
        }).catch(function(){});
}

/* ══ rptSwitchTab — programmatic tab navigation (used by engage-cards) ═ */
function rptSwitchTab(name) {
    var btn = document.querySelector('.rpt-tab-btn[data-tab="' + name + '"]');
    if (!btn) return;
    document.querySelectorAll('.rpt-tab-btn').forEach(function(b) { b.classList.remove('active'); });
    document.querySelectorAll('.rpt-tab-panel').forEach(function(p) { p.classList.remove('active'); });
    btn.classList.add('active');
    var panel = document.getElementById('tab-' + name);
    if (panel) {
        panel.classList.add('active');
        panel.scrollIntoView({ behavior:'smooth', block:'start' });
    }
    requestAnimationFrame(function() {
        switch (name) {
            case 'engagement': initEngagementCharts(); break;
            case 'artwork':    initArtworkCharts();    break;
            case 'visitor':    initVisitorCharts();    break;
            case 'artist':     initArtistCharts();     break;
        }
    });
}

/* ── Artwork Type Filter ── */
function applyArtworkFilter() {
    var params = new URLSearchParams({
        action:      'artwork_type_stats',
        date_from:   document.getElementById('awFrom').value,
        date_to:     document.getElementById('awTo').value,
        artist_id:   document.getElementById('awArtist').value,
        category_id: document.getElementById('awCategory').value,
        medium:      document.getElementById('awMedium').value,
    });
    document.getElementById('awTypeLoading').style.display = '';
    fetch('analytics-api.php?' + params.toString())
        .then(r=>r.json()).then(function(d) {
            document.getElementById('awTypeLoading').style.display = 'none';
            if (!d.success) return;
            var tbody = document.getElementById('artworkTypeBody');
            tbody.innerHTML = '';
            if (!d.data.length) {
                tbody.innerHTML = '<tr><td colspan="8" class="text-center" style="padding:2rem;font-style:italic;color:var(--wood-medium);">No results for selected filters.</td></tr>';
                return;
            }
            d.data.forEach(function(row) {
                tbody.innerHTML += '<tr>' +
                    '<td><strong>' + row.category_name + '</strong></td>' +
                    '<td>' + Number(row.total).toLocaleString() + '</td>' +
                    '<td><strong style="color:var(--gold-dark);">' + Number(row.published).toLocaleString() + '</strong></td>' +
                    '<td>' + Number(row.pending).toLocaleString() + '</td>' +
                    '<td>' + Number(row.views).toLocaleString() + '</td>' +
                    '<td>' + row.avg_views + '</td>' +
                    '<td>' + Number(row.inquiries).toLocaleString() + '</td>' +
                    '<td><div class="pct-bar-wrap"><div class="pct-bar"><div class="pct-bar-fill" style="width:' + row.pct + '%;"></div></div><span style="font-size:.72rem;font-weight:700;color:var(--gold-dark);min-width:32px;">' + row.pct + '%</span></div></td>' +
                    '</tr>';
            });
        }).catch(function(){
            document.getElementById('awTypeLoading').style.display = 'none';
        });
}

function clearArtworkFilter() {
    ['awFrom','awTo','awArtist','awCategory','awMedium'].forEach(function(id){
        var el = document.getElementById(id);
        if (el) el.value = '';
    });
    // Restore default table from PHP-rendered rows
    location.reload();
}

/* ── Modal helpers ── */
function filterTable(tableId, query) {
    var q = query.toLowerCase();
    document.querySelectorAll('#'+tableId+' tbody tr').forEach(function(tr){
        tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}
function exportModalTable(tableId, filename) {
    var rows = [];
    document.querySelectorAll('#'+tableId+' tr').forEach(function(tr){
        var cells = [];
        tr.querySelectorAll('th,td').forEach(function(td){ cells.push('"'+td.innerText.replace(/"/g,'""')+'"'); });
        rows.push(cells.join(','));
    });
    var blob = new Blob(['﻿'+rows.join('\n')], {type:'text/csv;charset=utf-8'});
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = filename+'_'+new Date().toISOString().slice(0,10)+'.csv';
    a.click();
}
function printModal(areaId) {
    var content = document.getElementById(areaId).innerHTML;
    var w = window.open('','_blank','width=900,height=700');
    w.document.write('<html><head><title>Report</title><style>body{font-family:Arial,sans-serif;font-size:12px;}table{width:100%;border-collapse:collapse;}th,td{border:1px solid #ccc;padding:6px 8px;}th{background:#f5f1e8;font-weight:bold;}.badge{padding:2px 6px;border-radius:3px;font-size:10px;}</style></head><body>');
    w.document.write('<h2 style="font-family:Georgia,serif;color:#5C4033;">Lakbay Sining Cultural Art Hub</h2>');
    w.document.write('<p style="color:#888;font-size:11px;">Generated: '+new Date().toLocaleString()+' · <?php echo addslashes($adminName); ?></p><hr>');
    w.document.write(content+'</body></html>');
    w.document.close(); w.focus(); w.print();
}
function toggleAllSections(checked) {
    document.querySelectorAll('input[name="rpt"]').forEach(function(cb){ cb.checked=checked; });
}
function launchReport() {
    var sections = [];
    document.querySelectorAll('input[name="rpt"]:checked').forEach(function(cb){ sections.push(cb.value); });
    if (!sections.length) { alert('Select at least one section.'); return; }
    var charts = document.getElementById('chkCharts').checked ? '1' : '0';
    window.open('report-print.php?sections='+sections.join(',')+'&charts='+charts,'_blank','width=1100,height=800,scrollbars=yes');
    closeModal('reportGenModal');
}
function exportMainCSV() {
    var rows = [
        ['Metric','Value'],
        ['Generated', new Date().toLocaleString()],
        ['---','---'],
        ['Published Artworks',<?php echo $publishedCount; ?>],
        ['Pending Artworks',<?php echo $pendingCount; ?>],
        ['Registered Artists',<?php echo $totalArtists; ?>],
        ['Registered Members',<?php echo $totalUsers; ?>],
        ['Total Events',<?php echo $totalEvents; ?>],
        ['Total Website Visits',<?php echo $totalVisits; ?>],
        ['Unique Visitors',<?php echo $uniqueVisitors; ?>],
        ['Returning Visitors',<?php echo $returningVisitors; ?>],
        ['Today\'s Visits',<?php echo $todayVisits; ?>],
        ['Artwork Views',<?php echo $artworkViews; ?>],
        ['Artist Profile Views',<?php echo $artistViews; ?>],
        ['QR Code Scans',<?php echo $qrScans; ?>],
        ['Contact Clicks',<?php echo $contactClicks; ?>],
        ['Search Uses',<?php echo $searchUses; ?>],
        ['Visitor Experience Submissions',<?php echo $veTotal; ?>],
        ['Platform Feedback',<?php echo $feedbackTotal; ?>],
        ['---','---'],
        <?php foreach($artworkTypeStats as $at): ?>
        [<?php echo json_encode('Category: '.$at['category_name']); ?>, <?php echo (int)$at['published']; ?>],
        <?php endforeach; ?>
    ];
    var blob = new Blob(['﻿'+rows.map(r=>r.map(c=>'"'+String(c).replace(/"/g,'""')+'"').join(',')).join('\n')],{type:'text/csv;charset=utf-8'});
    var a = document.createElement('a'); a.href = URL.createObjectURL(blob);
    a.download = 'lakbaysining_report_'+new Date().toISOString().slice(0,10)+'.csv'; a.click();
}
</script>

<?php require_once 'footer.php'; ?>
