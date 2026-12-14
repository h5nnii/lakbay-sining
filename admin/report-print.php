<?php
/**
 * Printable Report — Lakbay Sining Cultural Art Hub
 * Opened in a new tab from the Report Generator modal.
 * Reads ?sections=impact,artists,artworks,...&charts=1
 */

if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';

/* ── Auth guard: Super Administrators only (the report lists user emails) ── */
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'Super Administrator') {
    header('Location: ' . BASE_URL . 'login.php?msg=' . (empty($_SESSION['user_id']) ? 'session_expired' : 'access_denied'));
    exit;
}

$adminName = htmlspecialchars($_SESSION['full_name'] ?? 'Administrator');
$db        = getDB();

$sections     = array_filter(array_map('trim', explode(',', $_GET['sections'] ?? '')));
$showCharts   = ($_GET['charts'] ?? '0') === '1';
$generatedAt  = date('F j, Y \a\t g:i A');
$reportDate   = date('Y-m-d');

if (empty($sections)) $sections = ['impact'];

function inSec(array $sections, string $k): bool { return in_array($k, $sections, true); }

/* ══ COLLECT DATA ═══════════════════════════════════════════════════ */

/* ── Stats ── */
$publishedCount = (int)$db->query("SELECT COUNT(*) FROM tbl_artworks WHERE status='Approved'")->fetchColumn();
$totalArtists   = (int)$db->query("SELECT COUNT(*) FROM tbl_artists WHERE verification_status='Verified'")->fetchColumn();
$totalUsers     = (int)$db->query("SELECT COUNT(*) FROM tbl_users")->fetchColumn();
$totalEvents    = (int)$db->query("SELECT COUNT(*) FROM tbl_events")->fetchColumn();

try {
    $veTotal    = (int)$db->query("SELECT COUNT(*) FROM tbl_visitor_experiences")->fetchColumn();
    $veApproved = (int)$db->query("SELECT COUNT(*) FROM tbl_visitor_experiences WHERE status='Approved'")->fetchColumn();
    $vePending  = (int)$db->query("SELECT COUNT(*) FROM tbl_visitor_experiences WHERE status='Pending'")->fetchColumn();
} catch(Exception $e){$veTotal=$veApproved=$vePending=0;}

try {
    $totalVisits    = (int)$db->query("SELECT COUNT(*) FROM tbl_visitor_analytics")->fetchColumn();
    $uniqueSessions = (int)$db->query("SELECT COUNT(DISTINCT visitor_hash) FROM tbl_visitor_analytics")->fetchColumn();
    $artworkViews   = (int)$db->query("SELECT COUNT(*) FROM tbl_visitor_analytics WHERE action_type='artwork_view'")->fetchColumn();
    $artistViews    = (int)$db->query("SELECT COUNT(*) FROM tbl_visitor_analytics WHERE action_type='artist_view'")->fetchColumn();
    $eventViews     = (int)$db->query("SELECT COUNT(*) FROM tbl_visitor_analytics WHERE action_type='event_view'")->fetchColumn();
    $contactClicks  = (int)$db->query("SELECT COUNT(*) FROM tbl_visitor_analytics WHERE action_type='contact_click'")->fetchColumn();
    $searchUses     = (int)$db->query("SELECT COUNT(*) FROM tbl_visitor_analytics WHERE action_type='search_used'")->fetchColumn();
} catch(Exception $e){$totalVisits=$uniqueSessions=$artworkViews=$artistViews=$eventViews=$contactClicks=$searchUses=0;}
$qrScans = 0;
try { $qrScans = (int)$db->query("SELECT COUNT(*) FROM tbl_visitor_analytics WHERE action_type='qr_scan'")->fetchColumn(); } catch(Exception $e) {}

/* ── Category stats ── */
$categoryStats = $db->query("
    SELECT c.category_name, COUNT(aw.artwork_id) AS cnt
    FROM tbl_categories c
    LEFT JOIN tbl_artworks aw ON aw.category_id=c.category_id AND aw.status='Approved'
    GROUP BY c.category_id ORDER BY cnt DESC
")->fetchAll(PDO::FETCH_ASSOC);
$catTotal = max(array_sum(array_column($categoryStats,'cnt')),1);

/* ── Top viewed artwork/artist for cultural impact ── */
$topArtworkName='—'; $topArtworkViews=0; $topArtistName='—'; $topArtistViews=0; $topCatName='—';
try {
    $row=$db->query("SELECT aw.title,COUNT(*) AS v FROM tbl_visitor_analytics va JOIN tbl_artworks aw ON aw.artwork_id=va.reference_id WHERE va.action_type='artwork_view' GROUP BY va.reference_id ORDER BY v DESC LIMIT 1")->fetch();
    if($row){$topArtworkName=$row['title'];$topArtworkViews=(int)$row['v'];}
    $row=$db->query("SELECT u.full_name,COUNT(*) AS v FROM tbl_visitor_analytics va JOIN tbl_artists ar ON ar.artist_id=va.reference_id JOIN tbl_users u ON u.user_id=ar.user_id WHERE va.action_type='artist_view' GROUP BY va.reference_id ORDER BY v DESC LIMIT 1")->fetch();
    if($row){$topArtistName=$row['full_name'];$topArtistViews=(int)$row['v'];}
    $row=$db->query("SELECT c.category_name,COUNT(*) AS v FROM tbl_visitor_analytics va JOIN tbl_artworks aw ON aw.artwork_id=va.reference_id JOIN tbl_categories c ON c.category_id=aw.category_id WHERE va.action_type='artwork_view' GROUP BY aw.category_id ORDER BY v DESC LIMIT 1")->fetch();
    if($row) $topCatName=$row['category_name'];
} catch(Exception $e){}

/* ── Top 5 artists ── */
$top5Artists = $db->query("
    SELECT u.full_name, COUNT(aw.artwork_id) AS cnt
    FROM tbl_artists ar JOIN tbl_users u ON u.user_id=ar.user_id
    LEFT JOIN tbl_artworks aw ON aw.artist_id=ar.artist_id AND aw.status='Approved'
    WHERE ar.verification_status='Verified'
    GROUP BY ar.artist_id ORDER BY cnt DESC LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

/* ── Top 5 events ── */
$top5Events = $db->query("
    SELECT event_name AS title, event_date, venue AS location,
        CASE
            WHEN status='Cancelled' THEN 'Cancelled'
            WHEN event_date > NOW() THEN 'Upcoming'
            WHEN event_date <= NOW() AND (event_end_date IS NULL OR event_end_date >= NOW()) THEN 'Ongoing'
            ELSE 'Completed'
        END AS computed_status
    FROM tbl_events ORDER BY created_at DESC LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

/* ── Registered artists detail ── */
$artistRows = [];
if (inSec($sections,'artists')) {
    try {
        $artistRows = $db->query("
            SELECT u.full_name, u.email, u.status,
                   ar.verification_status, ar.registration_date,
                   COUNT(aw.artwork_id) AS artwork_count,
                   COALESCE(pv.profile_views,0) AS profile_views,
                   COALESCE(avs.artwork_views,0) AS artwork_views
            FROM tbl_artists ar
            JOIN tbl_users u ON u.user_id=ar.user_id
            LEFT JOIN tbl_artworks aw ON aw.artist_id=ar.artist_id AND aw.status='Approved'
            LEFT JOIN (SELECT reference_id,COUNT(*) AS profile_views FROM tbl_visitor_analytics WHERE action_type='artist_view' GROUP BY reference_id) pv ON pv.reference_id=ar.artist_id
            LEFT JOIN (SELECT aw2.artist_id,COUNT(*) AS artwork_views FROM tbl_visitor_analytics va2 JOIN tbl_artworks aw2 ON aw2.artwork_id=va2.reference_id WHERE va2.action_type='artwork_view' GROUP BY aw2.artist_id) avs ON avs.artist_id=ar.artist_id
            WHERE ar.verification_status='Verified'
            GROUP BY ar.artist_id ORDER BY artwork_count DESC LIMIT 50
        ")->fetchAll(PDO::FETCH_ASSOC);
    } catch(Exception $e){}
}

/* ── Published artworks detail ── */
$artworkRows = [];
if (inSec($sections,'artworks')) {
    try {
        $artworkRows = $db->query("
            SELECT aw.title, u.full_name AS artist, c.category_name, aw.medium, aw.created_at,
                   COALESCE(vc.views,0) AS views
            FROM tbl_artworks aw
            LEFT JOIN tbl_artists ar ON ar.artist_id=aw.artist_id
            LEFT JOIN tbl_users u ON u.user_id=ar.user_id
            LEFT JOIN tbl_categories c ON c.category_id=aw.category_id
            LEFT JOIN (SELECT reference_id,COUNT(*) AS views FROM tbl_visitor_analytics WHERE action_type='artwork_view' GROUP BY reference_id) vc ON vc.reference_id=aw.artwork_id
            WHERE aw.status='Approved'
            ORDER BY views DESC, aw.created_at DESC LIMIT 50
        ")->fetchAll(PDO::FETCH_ASSOC);
    } catch(Exception $e){}
}

/* ── Members detail ── */
$memberRows = [];
if (inSec($sections,'members')) {
    try {
        $memberRows = $db->query("
            SELECT u.full_name, u.email, u.role, u.status, u.last_login, u.created_at,
                   ar.verification_status
            FROM tbl_users u
            LEFT JOIN tbl_artists ar ON ar.user_id=u.user_id
            ORDER BY u.created_at DESC LIMIT 50
        ")->fetchAll(PDO::FETCH_ASSOC);
    } catch(Exception $e){}
}

/* ── Events detail ── */
$eventRows = [];
if (inSec($sections,'events')) {
    try {
        $eventRows = $db->query("
            SELECT event_name AS title, description, event_date, event_end_date, venue AS location,
                CASE
                    WHEN status='Cancelled' THEN 'Cancelled'
                    WHEN event_date > NOW() THEN 'Upcoming'
                    WHEN event_date <= NOW() AND (event_end_date IS NULL OR event_end_date >= NOW()) THEN 'Ongoing'
                    ELSE 'Completed'
                END AS computed_status
            FROM tbl_events ORDER BY event_date DESC LIMIT 30
        ")->fetchAll(PDO::FETCH_ASSOC);
    } catch(Exception $e){}
}

/* ── Public analytics ── */
$visitsByDevice = [];
if (inSec($sections,'analytics')) {
    try {
        $visitsByDevice = $db->query("
            SELECT device_type, COUNT(*) AS cnt FROM tbl_visitor_analytics GROUP BY device_type ORDER BY cnt DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
    } catch(Exception $e){}
}

/* ── Top viewed artworks ── */
$topArtworkRows = [];
if (inSec($sections,'top_artworks')) {
    try {
        $topArtworkRows = $db->query("
            SELECT aw.title, u.full_name AS artist, c.category_name, COUNT(*) AS views
            FROM tbl_visitor_analytics va
            JOIN tbl_artworks aw ON aw.artwork_id=va.reference_id
            LEFT JOIN tbl_artists ar ON ar.artist_id=aw.artist_id
            LEFT JOIN tbl_users u ON u.user_id=ar.user_id
            LEFT JOIN tbl_categories c ON c.category_id=aw.category_id
            WHERE va.action_type='artwork_view'
            GROUP BY va.reference_id ORDER BY views DESC LIMIT 10
        ")->fetchAll(PDO::FETCH_ASSOC);
    } catch(Exception $e){}
}

/* ── Top viewed artists ── */
$topArtistRows = [];
if (inSec($sections,'top_artists')) {
    try {
        $topArtistRows = $db->query("
            SELECT u.full_name, COUNT(*) AS profile_views,
                   (SELECT COUNT(*) FROM tbl_artworks aw WHERE aw.artist_id=va.reference_id AND aw.status='Approved') AS artworks
            FROM tbl_visitor_analytics va
            JOIN tbl_artists ar ON ar.artist_id=va.reference_id
            JOIN tbl_users u ON u.user_id=ar.user_id
            WHERE va.action_type='artist_view'
            GROUP BY va.reference_id ORDER BY profile_views DESC LIMIT 10
        ")->fetchAll(PDO::FETCH_ASSOC);
    } catch(Exception $e){}
}

/* ── Visitor experience stats ── */
$veRows = [];
if (inSec($sections,'experiences')) {
    try {
        $veRows = $db->query("
            SELECT ve.display_name, e.event_name, ve.submitted_at, ve.caption, ve.status
            FROM tbl_visitor_experiences ve
            LEFT JOIN tbl_events e ON e.event_id = ve.event_id
            ORDER BY ve.submitted_at DESC LIMIT 20
        ")->fetchAll(PDO::FETCH_ASSOC);
    } catch(Exception $e){}
}

/* ── Chart data (used by JS if $showCharts) ── */
$catLabels = array_column($categoryStats,'category_name');
$catData   = array_column($categoryStats,'cnt');

$monthlyRows = $db->query("
    SELECT DATE_FORMAT(created_at,'%Y-%m') AS mo, COUNT(*) AS cnt
    FROM tbl_artworks WHERE status='Approved' AND created_at >= DATE_SUB(NOW(),INTERVAL 12 MONTH)
    GROUP BY mo ORDER BY mo ASC
")->fetchAll(PDO::FETCH_ASSOC);
$monthLabels = []; $monthData = [];
foreach($monthlyRows as $r){
    $monthLabels[] = date('M Y',strtotime($r['mo'].'-01'));
    $monthData[]   = (int)$r['cnt'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#5C4033">
<title>Lakbay Sining — Report <?php echo $reportDate; ?></title>
<style>
/* ── Reset ── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
@page { size: A4; margin: 15mm 12mm 15mm 12mm; }

body {
    font-family: 'Arial', 'Helvetica Neue', sans-serif;
    font-size: 11px;
    color: #2c1a0e;
    background: #fff;
    line-height: 1.45;
}

/* ── Header ── */
.rpt-header {
    border-bottom: 3px solid #5C4033;
    padding-bottom: 10px;
    margin-bottom: 14px;
}
.rpt-logo-row {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
}
.rpt-org-name {
    font-size: 18px;
    font-weight: 900;
    color: #5C4033;
    letter-spacing: .04em;
    line-height: 1.1;
}
.rpt-org-sub {
    font-size: 10px;
    color: #8B6045;
    margin-top: 2px;
    letter-spacing: .06em;
    text-transform: uppercase;
}
.rpt-meta {
    text-align: right;
    font-size: 9.5px;
    color: #6B4F3A;
    line-height: 1.6;
}
.rpt-meta strong { color: #5C4033; }
.rpt-title {
    margin-top: 10px;
    font-size: 14px;
    font-weight: 800;
    color: #5C4033;
    border-left: 4px solid #C8A165;
    padding-left: 9px;
    letter-spacing: .03em;
}
.rpt-subtitle {
    font-size: 9.5px;
    color: #8B6045;
    padding-left: 13px;
    margin-top: 1px;
}

/* ── Section ── */
.rpt-section {
    margin-bottom: 18px;
    page-break-inside: avoid;
}
.rpt-section-title {
    font-size: 11px;
    font-weight: 800;
    color: #5C4033;
    text-transform: uppercase;
    letter-spacing: .08em;
    border-bottom: 1.5px solid #C8A165;
    padding-bottom: 3px;
    margin-bottom: 8px;
}
.rpt-section-title .ico { margin-right: 5px; font-style: normal; }

/* ── Impact grid ── */
.impact-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 5px;
    margin-bottom: 6px;
}
.impact-cell {
    border: 1px solid #d4b896;
    border-radius: 4px;
    padding: 5px 7px;
    background: #faf7f2;
}
.impact-cell .ic-label { font-size: 7.5px; text-transform: uppercase; letter-spacing: .06em; color: #8B6045; }
.impact-cell .ic-value { font-size: 13px; font-weight: 900; color: #5C4033; line-height: 1.2; }
.impact-cell .ic-sub   { font-size: 7.5px; color: #C8A165; font-weight: 700; }

/* ── Data table ── */
.rpt-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 9.5px;
    margin-bottom: 4px;
}
.rpt-table thead th {
    background: #5C4033;
    color: #F5F1E8;
    padding: 4px 6px;
    text-align: left;
    font-weight: 700;
    font-size: 8.5px;
    letter-spacing: .04em;
    text-transform: uppercase;
}
.rpt-table tbody tr:nth-child(even) { background: #faf7f2; }
.rpt-table tbody tr:nth-child(odd)  { background: #ffffff; }
.rpt-table tbody td {
    padding: 3.5px 6px;
    border-bottom: 1px solid #eee;
    vertical-align: top;
}
.rpt-table tbody tr:last-child td { border-bottom: none; }

/* ── Two-column layout ── */
.cols-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }

/* ── Badge ── */
.badge {
    display: inline-block;
    padding: 1px 5px;
    border-radius: 3px;
    font-size: 7.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .05em;
}
.badge-green  { background: #d4edda; color: #155724; }
.badge-gold   { background: #fff3cd; color: #856404; }
.badge-red    { background: #f8d7da; color: #721c24; }
.badge-blue   { background: #d1ecf1; color: #0c5460; }
.badge-gray   { background: #e2e3e5; color: #383d41; }

/* ── Rank number ── */
.rank { display:inline-block; width:16px; height:16px; border-radius:50%; background:#C8A165; color:#fff; text-align:center; line-height:16px; font-size:7.5px; font-weight:900; }
.rank-1{ background:#FFD700; color:#5C4033; }
.rank-2{ background:#C0C0C0; color:#333; }
.rank-3{ background:#CD7F32; color:#fff; }

/* ── Summary row ── */
.summary-row {
    display: flex;
    gap: 6px;
    margin-bottom: 6px;
    flex-wrap: wrap;
}
.summary-pill {
    padding: 3px 9px;
    background: #faf7f2;
    border: 1px solid #d4b896;
    border-radius: 12px;
    font-size: 9px;
    color: #5C4033;
}
.summary-pill strong { color: #C8A165; }

/* ── Footer ── */
.rpt-footer {
    margin-top: 20px;
    border-top: 1px solid #d4b896;
    padding-top: 6px;
    font-size: 8.5px;
    color: #8B6045;
    display: flex;
    justify-content: space-between;
}

/* ── Chart canvas ── */
.chart-wrap { max-width: 480px; margin: 0 auto 10px; }
canvas { max-width: 100%; }

/* ── Print controls (screen only) ── */
.print-controls {
    background: #5C4033;
    color: #F5F1E8;
    padding: 10px 18px;
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 11px;
}
.print-controls button {
    background: #C8A165;
    border: none;
    color: #fff;
    padding: 6px 14px;
    border-radius: 4px;
    cursor: pointer;
    font-weight: 700;
    font-size: 11px;
}
.print-controls button:hover { background: #a07846; }

/* ── Phones & tablets (screen only — printing/PDF keep the A4 layout) ── */
@media screen and (max-width: 768px) {
    html:not(.pdf-export) body { font-size: 13px; }
    html:not(.pdf-export) .print-controls { flex-wrap: wrap; position: sticky; top: 0; z-index: 50; padding: 10px 12px; gap: 8px; }
    html:not(.pdf-export) .print-controls .pc-title { flex-basis: 100%; font-size: 13px; }
    html:not(.pdf-export) .print-controls .pc-meta { flex-basis: 100%; margin-left: 0 !important; font-size: 10.5px !important; }
    html:not(.pdf-export) .print-controls button { flex: 1 1 0; padding: 11px 8px; font-size: 13px; justify-content: center; }
    html:not(.pdf-export) .report-body { padding: 14px 12px !important; }
    html:not(.pdf-export) .rpt-logo-row { flex-direction: column; gap: 10px; }
    html:not(.pdf-export) .rpt-meta { text-align: left; font-size: 11.5px; word-break: break-word; }
    html:not(.pdf-export) .rpt-org-name { font-size: 18px; }
    html:not(.pdf-export) .rpt-org-sub { font-size: 10.5px; }
    html:not(.pdf-export) .rpt-title { font-size: 16px; }
    html:not(.pdf-export) .rpt-subtitle { font-size: 11.5px; }
    html:not(.pdf-export) .rpt-section-title { font-size: 12.5px; }
    html:not(.pdf-export) .impact-grid { grid-template-columns: repeat(2, minmax(0,1fr)); gap: 8px; }
    html:not(.pdf-export) .impact-cell { padding: 8px 10px; }
    html:not(.pdf-export) .impact-cell .ic-label { font-size: 9.5px; }
    html:not(.pdf-export) .impact-cell .ic-value { font-size: 18px; }
    html:not(.pdf-export) .impact-cell .ic-value[style] { font-size: 12px !important; }
    html:not(.pdf-export) .impact-cell .ic-sub { font-size: 9.5px; }
    html:not(.pdf-export) .cols-2 { grid-template-columns: 1fr; }
    /* Tables: readable size, swipe sideways */
    html:not(.pdf-export) .rpt-table { display: block; overflow-x: auto; -webkit-overflow-scrolling: touch; white-space: nowrap; font-size: 12px; }
    html:not(.pdf-export) .rpt-table thead th { font-size: 10.5px; padding: 7px 9px; }
    html:not(.pdf-export) .rpt-table tbody td { padding: 7px 9px; }
    html:not(.pdf-export) .badge { font-size: 9.5px; padding: 2px 6px; }
    html:not(.pdf-export) .summary-pill { font-size: 11.5px; padding: 4px 10px; }
    html:not(.pdf-export) .rpt-footer { flex-direction: column; gap: 4px; font-size: 10px; }
    html:not(.pdf-export) .chart-wrap { max-width: 100%; }
    html:not(.pdf-export) .swipe-hint { display: block; }
}
.swipe-hint { display: none; font-size: 11px; color: #8B6045; margin: 0 0 8px; }
.print-controls button { display: inline-flex; align-items: center; gap: 6px; }
.print-controls button svg { width: 14px; height: 14px; fill: currentColor; flex-shrink: 0; }
.print-controls button:disabled { opacity: .6; cursor: wait; }
.pc-note { display: none; flex-basis: 100%; background: rgba(255,255,255,.12); border-radius: 6px; padding: 8px 10px; font-size: 11.5px; line-height: 1.45; }
.pc-note.show { display: block; }

@media print {
    .print-controls { display: none; }
    body { font-size: 10px; }
    .rpt-section { page-break-inside: avoid; }
}
</style>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js" defer></script>
<?php if ($showCharts): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<?php endif; ?>
</head>
<body>

<!-- Print controls (hidden on print) -->
<div class="print-controls">
    <strong class="pc-title">Lakbay Sining Report Preview</strong>
    <button type="button" id="btnPdf" onclick="downloadPdf()"><svg viewBox="0 0 24 24"><path d="M12 16l-5-5h3V4h4v7h3l-5 5zm-7 2h14v2H5v-2z"/></svg><span>Download PDF</span></button>
    <button type="button" onclick="printReport()"><svg viewBox="0 0 24 24"><path d="M6 2h12v5H6V2zm-2 7h16a2 2 0 012 2v6h-4v5H6v-5H2v-6a2 2 0 012-2zm4 8v3h8v-3H8z"/></svg><span>Print</span></button>
    <button type="button" onclick="closeReport()"><svg viewBox="0 0 24 24"><path d="M18.3 5.7L12 12l6.3 6.3-1.4 1.4L10.6 13.4 4.3 19.7 2.9 18.3 9.2 12 2.9 5.7 4.3 4.3l6.3 6.3 6.3-6.3z"/></svg><span>Close</span></button>
    <div class="pc-note" id="pcNote"></div>
    <span class="pc-meta" style="margin-left:auto;font-size:9px;opacity:.75;">Generated <?php echo $generatedAt; ?> by <?php echo $adminName; ?></span>
</div>

<!-- ══ REPORT BODY ══════════════════════════════════════════════════ -->
<div class="report-body" id="reportBody" style="padding:12px 14px;">

<!-- Report Header -->
<div class="rpt-header">
    <div class="rpt-logo-row">
        <div style="display:flex;align-items:center;gap:10px;">
            <?php if (file_exists(__DIR__ . '/../assets/images/logo.png')): ?>
            <img src="<?php echo BASE_URL; ?>assets/images/logo.png"
                 alt="Logo" style="height:48px;width:48px;object-fit:contain;border-radius:6px;">
            <?php endif; ?>
            <div>
                <div class="rpt-org-name">LAKBAY SINING</div>
                <div class="rpt-org-sub">Cultural Art Hub &nbsp;&bull;&nbsp; Official Platform Report</div>
            </div>
        </div>
        <div class="rpt-meta">
            <div><strong>Date Generated:</strong> <?php echo $generatedAt; ?></div>
            <div><strong>Prepared by:</strong> <?php echo $adminName; ?></div>
            <div><strong>Platform URL:</strong> <?php echo BASE_URL; ?></div>
        </div>
    </div>
    <div class="rpt-title">Platform Analytics &amp; Activity Report</div>
    <div class="rpt-subtitle">Sections included: <?php echo implode(', ', array_map('ucwords', array_map('str_replace', array_fill(0,count($sections),'_'), array_fill(0,count($sections),' '), $sections))); ?></div>
</div>

<?php /* ══ CULTURAL IMPACT SUMMARY ══════════════════════════════════ */
if (inSec($sections,'impact')): ?>
<div class="rpt-section">
    <div class="rpt-section-title"><span class="ico">&#127963;</span> Cultural Impact Summary</div>
    <div class="impact-grid">
        <div class="impact-cell"><div class="ic-label">Published Artworks</div><div class="ic-value"><?php echo number_format($publishedCount); ?></div><div class="ic-sub">Publicly Visible</div></div>
        <div class="impact-cell"><div class="ic-label">Registered Artists</div><div class="ic-value"><?php echo number_format($totalArtists); ?></div><div class="ic-sub">Verified &amp; Active</div></div>
        <div class="impact-cell"><div class="ic-label">Total Exhibitions</div><div class="ic-value"><?php echo number_format($totalEvents); ?></div><div class="ic-sub">All-time</div></div>
        <div class="impact-cell"><div class="ic-label">Website Visits</div><div class="ic-value"><?php echo number_format($totalVisits); ?></div><div class="ic-sub"><?php echo number_format($uniqueSessions); ?> Unique Visitors</div></div>
        <div class="impact-cell"><div class="ic-label">Artwork Views</div><div class="ic-value"><?php echo number_format($artworkViews); ?></div><div class="ic-sub">By Public Visitors</div></div>
        <div class="impact-cell"><div class="ic-label">Artist Profile Views</div><div class="ic-value"><?php echo number_format($artistViews); ?></div><div class="ic-sub">By Public Visitors</div></div>
        <div class="impact-cell"><div class="ic-label">QR Code Scans</div><div class="ic-value"><?php echo number_format($qrScans); ?></div><div class="ic-sub">From Exhibit Labels</div></div>
        <div class="impact-cell"><div class="ic-label">Visitor Experiences</div><div class="ic-value"><?php echo number_format($veTotal); ?></div><div class="ic-sub"><?php echo number_format($veApproved); ?> Approved</div></div>
        <div class="impact-cell"><div class="ic-label">Most Viewed Artwork</div><div class="ic-value" style="font-size:9px;line-height:1.3;"><?php echo htmlspecialchars(mb_strimwidth($topArtworkName,0,30,'…')); ?></div><div class="ic-sub"><?php echo number_format($topArtworkViews); ?> views</div></div>
        <div class="impact-cell"><div class="ic-label">Most Viewed Artist</div><div class="ic-value" style="font-size:9px;"><?php echo htmlspecialchars(mb_strimwidth($topArtistName,0,30,'…')); ?></div><div class="ic-sub"><?php echo number_format($topArtistViews); ?> views</div></div>
        <div class="impact-cell"><div class="ic-label">Top Art Category</div><div class="ic-value" style="font-size:9px;"><?php echo htmlspecialchars($topCatName); ?></div><div class="ic-sub">By Visitor Interest</div></div>
    </div>
    <div class="cols-2" style="margin-top:6px;">
        <div>
            <div style="font-size:8.5px;font-weight:700;color:#5C4033;margin-bottom:3px;text-transform:uppercase;letter-spacing:.05em;">Top 5 Artists</div>
            <table class="rpt-table">
                <thead><tr><th>#</th><th>Artist Name</th><th>Artworks</th></tr></thead>
                <tbody>
                <?php foreach($top5Artists as $i=>$a): ?>
                <tr><td><span class="rank rank-<?php echo $i+1;?>"><?php echo $i+1;?></span></td><td><?php echo htmlspecialchars($a['full_name']); ?></td><td><?php echo number_format($a['cnt']); ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div>
            <div style="font-size:8.5px;font-weight:700;color:#5C4033;margin-bottom:3px;text-transform:uppercase;letter-spacing:.05em;">Top 5 Events</div>
            <table class="rpt-table">
                <thead><tr><th>Event Title</th><th>Date</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach($top5Events as $e): ?>
                <tr>
                    <td><?php echo htmlspecialchars(mb_strimwidth($e['title'],0,28,'…')); ?></td>
                    <td style="white-space:nowrap;"><?php echo $e['event_date'] ? date('M j, Y',strtotime($e['event_date'])) : '—'; ?></td>
                    <td><span class="badge <?php
                        $cs=$e['computed_status'];
                        echo $cs==='Upcoming'?'badge-green':($cs==='Ongoing'?'badge-gold':($cs==='Completed'?'badge-gray':'badge-red'));
                    ?>"><?php echo htmlspecialchars($e['computed_status']); ?></span></td>
                </tr>
                <?php endforeach; if(empty($top5Events)): ?><tr><td colspan="3" style="color:#999;font-style:italic;">No events found</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?php /* ══ REGISTERED ARTISTS ════════════════════════════════════════ */
if (inSec($sections,'artists')): ?>
<div class="rpt-section">
    <div class="rpt-section-title"><span class="ico">&#127912;</span> Registered Artists (Verified) — <?php echo count($artistRows); ?> records</div>
    <div class="summary-row">
        <span class="summary-pill">Total: <strong><?php echo number_format($totalArtists); ?></strong></span>
        <span class="summary-pill">Published Artworks: <strong><?php echo number_format($publishedCount); ?></strong></span>
    </div>
    <table class="rpt-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Artist Name</th>
                <th>Email</th>
                <th>Published Artworks</th>
                <th>Profile Views</th>
                <th>Artwork Views</th>
                <th>Account Status</th>
                <th>Registered</th>
            </tr>
        </thead>
        <tbody>
        <?php if(!empty($artistRows)): foreach($artistRows as $i=>$a): ?>
        <tr>
            <td style="color:#999;"><?php echo $i+1; ?></td>
            <td style="font-weight:700;color:#5C4033;"><?php echo htmlspecialchars($a['full_name']); ?></td>
            <td style="color:#666;"><?php echo htmlspecialchars($a['email']); ?></td>
            <td style="text-align:center;font-weight:700;color:#C8A165;"><?php echo number_format($a['artwork_count']); ?></td>
            <td style="text-align:center;"><?php echo number_format($a['profile_views']); ?></td>
            <td style="text-align:center;"><?php echo number_format($a['artwork_views']); ?></td>
            <td><span class="badge <?php echo $a['status']==='Active'?'badge-green':($a['status']==='Suspended'?'badge-red':'badge-gray'); ?>"><?php echo htmlspecialchars($a['status']); ?></span></td>
            <td style="color:#999;white-space:nowrap;"><?php echo $a['registration_date'] ? date('M j, Y',strtotime($a['registration_date'])) : '—'; ?></td>
        </tr>
        <?php endforeach; else: ?>
        <tr><td colspan="8" style="text-align:center;color:#999;font-style:italic;padding:8px;">No verified artists found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php /* ══ PUBLISHED ARTWORKS ════════════════════════════════════════ */
if (inSec($sections,'artworks')): ?>
<div class="rpt-section">
    <div class="rpt-section-title"><span class="ico">&#128444;</span> Published Artworks — <?php echo count($artworkRows); ?> records</div>
    <div class="summary-row">
        <span class="summary-pill">Total Published: <strong><?php echo number_format($publishedCount); ?></strong></span>
        <span class="summary-pill">Total Artwork Views: <strong><?php echo number_format($artworkViews); ?></strong></span>
    </div>
    <table class="rpt-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Artwork Title</th>
                <th>Artist</th>
                <th>Category</th>
                <th>Medium</th>
                <th>Views</th>
                <th>Published</th>
            </tr>
        </thead>
        <tbody>
        <?php if(!empty($artworkRows)): foreach($artworkRows as $i=>$a): ?>
        <tr>
            <td style="color:#999;"><?php echo $i+1; ?></td>
            <td style="font-weight:700;color:#5C4033;"><?php echo htmlspecialchars($a['title']); ?></td>
            <td><?php echo htmlspecialchars($a['artist']??'—'); ?></td>
            <td><?php echo htmlspecialchars($a['category_name']??'—'); ?></td>
            <td style="color:#666;"><?php echo htmlspecialchars($a['medium']??'—'); ?></td>
            <td style="text-align:center;font-weight:700;color:#C8A165;"><?php echo number_format($a['views']); ?></td>
            <td style="color:#999;white-space:nowrap;"><?php echo date('M j, Y',strtotime($a['created_at'])); ?></td>
        </tr>
        <?php endforeach; else: ?>
        <tr><td colspan="7" style="text-align:center;color:#999;font-style:italic;padding:8px;">No published artworks found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php /* ══ REGISTERED MEMBERS ════════════════════════════════════════ */
if (inSec($sections,'members')): ?>
<div class="rpt-section">
    <div class="rpt-section-title"><span class="ico">&#128101;</span> Registered Members — <?php echo count($memberRows); ?> records</div>
    <table class="rpt-table">
        <thead>
            <tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Artist Status</th><th>Account</th><th>Last Login</th><th>Registered</th></tr>
        </thead>
        <tbody>
        <?php if(!empty($memberRows)): foreach($memberRows as $i=>$m): ?>
        <tr>
            <td style="color:#999;"><?php echo $i+1; ?></td>
            <td style="font-weight:700;color:#5C4033;"><?php echo htmlspecialchars($m['full_name']); ?></td>
            <td style="color:#666;font-size:8.5px;"><?php echo htmlspecialchars($m['email']); ?></td>
            <td><span class="badge <?php echo $m['role']==='Super Administrator'?'badge-blue':'badge-gold'; ?>"><?php echo htmlspecialchars($m['role']); ?></span></td>
            <td>
                <?php if($m['verification_status']): ?>
                <span class="badge <?php echo $m['verification_status']==='Verified'?'badge-green':($m['verification_status']==='Rejected'?'badge-red':'badge-gold'); ?>">
                    <?php echo htmlspecialchars($m['verification_status']); ?>
                </span>
                <?php else: echo '—'; endif; ?>
            </td>
            <td><span class="badge <?php echo $m['status']==='Active'?'badge-green':($m['status']==='Suspended'?'badge-red':'badge-gray'); ?>"><?php echo htmlspecialchars($m['status']); ?></span></td>
            <td style="color:#999;white-space:nowrap;"><?php echo $m['last_login'] ? date('M j, Y',strtotime($m['last_login'])) : 'Never'; ?></td>
            <td style="color:#999;white-space:nowrap;"><?php echo date('M j, Y',strtotime($m['created_at'])); ?></td>
        </tr>
        <?php endforeach; else: ?>
        <tr><td colspan="8" style="text-align:center;color:#999;font-style:italic;">No members found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php /* ══ EVENTS ════════════════════════════════════════════════════ */
if (inSec($sections,'events')): ?>
<div class="rpt-section">
    <div class="rpt-section-title"><span class="ico">&#127881;</span> Events &amp; Exhibitions — <?php echo count($eventRows); ?> records</div>
    <table class="rpt-table">
        <thead>
            <tr><th>#</th><th>Event Title</th><th>Date</th><th>End Date</th><th>Location</th><th>Status</th></tr>
        </thead>
        <tbody>
        <?php if(!empty($eventRows)): foreach($eventRows as $i=>$e):
            $cs = $e['computed_status'];
            $badgeCls = $cs==='Upcoming'?'badge-green':($cs==='Ongoing'?'badge-gold':($cs==='Completed'?'badge-gray':'badge-red'));
        ?>
        <tr>
            <td style="color:#999;"><?php echo $i+1; ?></td>
            <td style="font-weight:700;color:#5C4033;"><?php echo htmlspecialchars($e['title']); ?></td>
            <td style="white-space:nowrap;"><?php echo $e['event_date'] ? date('M j, Y',strtotime($e['event_date'])) : '—'; ?></td>
            <td style="white-space:nowrap;color:#999;"><?php echo $e['event_end_date'] ? date('M j, Y',strtotime($e['event_end_date'])) : '—'; ?></td>
            <td><?php echo htmlspecialchars($e['location']??'—'); ?></td>
            <td><span class="badge <?php echo $badgeCls; ?>"><?php echo htmlspecialchars($cs); ?></span></td>
        </tr>
        <?php endforeach; else: ?>
        <tr><td colspan="6" style="text-align:center;color:#999;font-style:italic;">No events found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php /* ══ PUBLIC ANALYTICS ═════════════════════════════════════════ */
if (inSec($sections,'analytics')): ?>
<div class="rpt-section">
    <div class="rpt-section-title"><span class="ico">&#128202;</span> Public User Analytics</div>
    <div class="summary-row">
        <span class="summary-pill">Total Visits: <strong><?php echo number_format($totalVisits); ?></strong></span>
        <span class="summary-pill">Unique Visitors: <strong><?php echo number_format($uniqueSessions); ?></strong></span>
        <span class="summary-pill">Artwork Views: <strong><?php echo number_format($artworkViews); ?></strong></span>
        <span class="summary-pill">Artist Profile Views: <strong><?php echo number_format($artistViews); ?></strong></span>
        <span class="summary-pill">Event Page Views: <strong><?php echo number_format($eventViews); ?></strong></span>
        <span class="summary-pill">Contact Clicks: <strong><?php echo number_format($contactClicks); ?></strong></span>
        <span class="summary-pill">Search Uses: <strong><?php echo number_format($searchUses); ?></strong></span>
    </div>
    <?php if(!empty($visitsByDevice)): ?>
    <table class="rpt-table" style="max-width:340px;">
        <thead><tr><th>Device Type</th><th>Visits</th><th>Share</th></tr></thead>
        <tbody>
        <?php
        $dvTotal = max(array_sum(array_column($visitsByDevice,'cnt')),1);
        foreach($visitsByDevice as $dv):
            $pct = round(($dv['cnt']/$dvTotal)*100,1);
        ?>
        <tr>
            <td style="font-weight:700;"><?php echo htmlspecialchars($dv['device_type']); ?></td>
            <td><?php echo number_format($dv['cnt']); ?></td>
            <td><?php echo $pct; ?>%</td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p style="color:#999;font-style:italic;font-size:9.5px;">No visitor analytics data yet.</p>
    <?php endif; ?>

    <?php if($showCharts && !empty($catLabels)): ?>
    <div class="chart-wrap" style="margin-top:10px;">
        <div style="font-size:8.5px;font-weight:700;color:#5C4033;margin-bottom:4px;text-transform:uppercase;letter-spacing:.05em;">Category Distribution</div>
        <canvas id="rptCatChart" height="120"></canvas>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php /* ══ TOP VIEWED ARTWORKS ══════════════════════════════════════ */
if (inSec($sections,'top_artworks')): ?>
<div class="rpt-section">
    <div class="rpt-section-title"><span class="ico">&#128293;</span> Top 10 Most Viewed Artworks</div>
    <table class="rpt-table" style="max-width:600px;">
        <thead><tr><th>#</th><th>Artwork Title</th><th>Artist</th><th>Category</th><th>Views</th></tr></thead>
        <tbody>
        <?php if(!empty($topArtworkRows)): foreach($topArtworkRows as $i=>$a): ?>
        <tr>
            <td><span class="rank rank-<?php echo $i+1;?>"><?php echo $i+1;?></span></td>
            <td style="font-weight:700;color:#5C4033;"><?php echo htmlspecialchars($a['title']); ?></td>
            <td><?php echo htmlspecialchars($a['artist']??'—'); ?></td>
            <td><?php echo htmlspecialchars($a['category_name']??'—'); ?></td>
            <td style="font-weight:900;color:#C8A165;text-align:center;"><?php echo number_format($a['views']); ?></td>
        </tr>
        <?php endforeach; else: ?>
        <tr><td colspan="5" style="text-align:center;color:#999;font-style:italic;">No artwork view data yet.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php /* ══ TOP VIEWED ARTISTS ═══════════════════════════════════════ */
if (inSec($sections,'top_artists')): ?>
<div class="rpt-section">
    <div class="rpt-section-title"><span class="ico">&#11088;</span> Top 10 Most Viewed Artists</div>
    <table class="rpt-table" style="max-width:480px;">
        <thead><tr><th>#</th><th>Artist Name</th><th>Published Artworks</th><th>Profile Views</th></tr></thead>
        <tbody>
        <?php if(!empty($topArtistRows)): foreach($topArtistRows as $i=>$a): ?>
        <tr>
            <td><span class="rank rank-<?php echo $i+1;?>"><?php echo $i+1;?></span></td>
            <td style="font-weight:700;color:#5C4033;"><?php echo htmlspecialchars($a['full_name']); ?></td>
            <td style="text-align:center;"><?php echo number_format($a['artworks']); ?></td>
            <td style="font-weight:900;color:#C8A165;text-align:center;"><?php echo number_format($a['profile_views']); ?></td>
        </tr>
        <?php endforeach; else: ?>
        <tr><td colspan="4" style="text-align:center;color:#999;font-style:italic;">No artist profile view data yet.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php /* ══ CATEGORY BREAKDOWN ════════════════════════════════════════ */
if (inSec($sections,'categories')): ?>
<div class="rpt-section">
    <div class="rpt-section-title"><span class="ico">&#127775;</span> Category Breakdown</div>
    <table class="rpt-table" style="max-width:400px;">
        <thead><tr><th>Category</th><th>Artworks</th><th>Share</th></tr></thead>
        <tbody>
        <?php foreach($categoryStats as $c):
            $pct = round(($c['cnt']/$catTotal)*100,1);
        ?>
        <tr>
            <td style="font-weight:700;color:#5C4033;"><?php echo htmlspecialchars($c['category_name']); ?></td>
            <td style="text-align:center;"><?php echo number_format($c['cnt']); ?></td>
            <td style="color:#C8A165;font-weight:700;"><?php echo $pct; ?>%</td>
        </tr>
        <?php endforeach; if(empty($categoryStats)): ?>
        <tr><td colspan="3" style="text-align:center;color:#999;font-style:italic;">No categories found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    <?php if($showCharts && !empty($catLabels)): ?>
    <div class="chart-wrap" style="margin-top:8px;max-width:360px;">
        <canvas id="rptCatChart2" height="110"></canvas>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php /* ══ VISITOR EXPERIENCE STATS ══════════════════════════════════ */
if (inSec($sections,'experiences')): ?>
<div class="rpt-section">
    <div class="rpt-section-title"><span class="ico">&#128247;</span> Visitor Experience Submissions</div>
    <div class="summary-row">
        <span class="summary-pill">Total: <strong><?php echo number_format($veTotal); ?></strong></span>
        <span class="summary-pill">Approved: <strong><?php echo number_format($veApproved); ?></strong></span>
        <span class="summary-pill">Pending: <strong><?php echo number_format($vePending); ?></strong></span>
    </div>
    <?php if(!empty($veRows)): ?>
    <table class="rpt-table">
        <thead><tr><th>#</th><th>Display Name</th><th>Event</th><th>Date</th><th>Caption</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach($veRows as $i=>$ve): ?>
        <tr>
            <td style="color:#999;"><?php echo $i+1; ?></td>
            <td style="font-weight:700;"><?php echo htmlspecialchars($ve['display_name']??'Anonymous'); ?></td>
            <td><?php echo htmlspecialchars(mb_strimwidth($ve['event_name']??'',0,28,'…')); ?></td>
            <td style="white-space:nowrap;color:#999;"><?php echo $ve['submitted_at'] ? date('M j, Y',strtotime($ve['submitted_at'])) : '—'; ?></td>
            <td style="color:#666;font-size:8.5px;"><?php echo htmlspecialchars(mb_strimwidth($ve['caption']??'',0,40,'…')); ?></td>
            <td><span class="badge <?php echo $ve['status']==='Approved'?'badge-green':($ve['status']==='Rejected'?'badge-red':'badge-gold'); ?>"><?php echo htmlspecialchars($ve['status']); ?></span></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p style="color:#999;font-style:italic;font-size:9.5px;">No visitor experience submissions yet.</p>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php /* ══ MONTHLY CHART ════════════════════════════════════════════ */
if ($showCharts && inSec($sections,'artworks') && !empty($monthLabels)): ?>
<div class="rpt-section">
    <div class="rpt-section-title"><span class="ico">&#128197;</span> Monthly Artwork Uploads (Last 12 Months)</div>
    <div class="chart-wrap" style="max-width:600px;">
        <canvas id="rptMonthChart" height="110"></canvas>
    </div>
</div>
<?php endif; ?>

<!-- Report Footer -->
<div class="rpt-footer">
    <span>Lakbay Sining Cultural Art Hub &nbsp;&bull;&nbsp; <?php echo BASE_URL; ?></span>
    <span>Generated by <?php echo $adminName; ?> &nbsp;&bull;&nbsp; <?php echo $generatedAt; ?> &nbsp;&bull;&nbsp; CONFIDENTIAL</span>
</div>

</div><!-- /body padding -->

<?php if($showCharts): ?>
<script>
(function(){
    // No animation: charts must be fully drawn when printed or saved as PDF
    Chart.defaults.animation = false;
    var W='#5C4033', G='#C8A165';
    var catColors=['#5C4033','#C8A165','#27AE60','#2980B9','#E67E22','#8E44AD','#C0392B','#16A085','#D35400','#7F8C8D'];
    var catLabels=<?php echo json_encode($catLabels); ?>;
    var catData=<?php echo json_encode($catData); ?>;

    if(document.getElementById('rptCatChart')){
        new Chart(document.getElementById('rptCatChart'),{
            type:'doughnut',
            data:{labels:catLabels,datasets:[{data:catData,backgroundColor:catColors,borderWidth:2,borderColor:'#fff'}]},
            options:{responsive:true,maintainAspectRatio:true,plugins:{legend:{position:'right',labels:{font:{size:9},padding:6}}}}
        });
    }
    if(document.getElementById('rptCatChart2')){
        new Chart(document.getElementById('rptCatChart2'),{
            type:'bar',
            data:{labels:catLabels,datasets:[{label:'Artworks',data:catData,backgroundColor:catColors,borderWidth:0,borderRadius:4}]},
            options:{responsive:true,maintainAspectRatio:true,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{precision:0,font:{size:8}}},x:{ticks:{font:{size:7.5}},grid:{display:false}}}}
        });
    }
    if(document.getElementById('rptMonthChart')){
        new Chart(document.getElementById('rptMonthChart'),{
            type:'bar',
            data:{labels:<?php echo json_encode($monthLabels); ?>,datasets:[{label:'Uploads',data:<?php echo json_encode($monthData); ?>,backgroundColor:'rgba(92,64,51,0.7)',borderColor:G,borderWidth:1,borderRadius:4}]},
            options:{responsive:true,maintainAspectRatio:true,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{precision:0,font:{size:8}}},x:{ticks:{font:{size:7.5}},grid:{display:false}}}}
        });
    }
})();
</script>
<?php endif; ?>

<script>
/* ── Report actions: Download PDF / Print / Close ─────────────────────
   window.print() and window.close() do nothing inside in-app browsers
   (Messenger, Facebook, Instagram), so the PDF is generated in the page
   with html2pdf, and Close falls back to going back to Reports. */
var REPORT_FILE = 'Lakbay-Sining-Report-<?php echo date('Y-m-d'); ?>.pdf';
function isInAppBrowser(){ return /FBAN|FBAV|FB_IAB|Messenger|Instagram|Line\/|; wv\)/i.test(navigator.userAgent || ''); }
function showNote(msg){ var n=document.getElementById('pcNote'); if(!n) return; n.textContent=msg; n.classList.add('show'); }

function isAndroid(){ return /Android/i.test(navigator.userAgent || ''); }
function showNoteHtml(html){ var n=document.getElementById('pcNote'); if(!n) return; n.innerHTML=html; n.classList.add('show'); }

function pdfOptions(){
    return {
        margin:      [10, 8, 12, 8],
        filename:    REPORT_FILE,
        image:       { type: 'jpeg', quality: 0.95 },
        html2canvas: { scale: 2, useCORS: true, backgroundColor: '#ffffff' },
        jsPDF:       { unit: 'mm', format: 'a4', orientation: 'portrait' },
        pagebreak:   { mode: ['css', 'legacy'], avoid: ['tr', '.impact-cell', '.rpt-section-title', '.chart-wrap'] }
    };
}

// In-app browsers: upload the PDF and download it through a normal link
function deliverViaServer(blob){
    var fd = new FormData();
    fd.append('pdf', blob, REPORT_FILE);
    return fetch('report-pdf.php', {
        method: 'POST', body: fd, credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function(r){
        return r.json().then(function(j){ if (!r.ok || !j.url) throw new Error(j.error || 'Upload failed'); return j; });
    }).then(function(j){
        var url = new URL(j.url, location.href).href;
        var u = new URL(url);
        var chrome = 'intent://' + u.host + u.pathname + u.search + '#Intent;scheme=' + u.protocol.replace(':','') + ';package=com.android.chrome;end';
        var btn = 'display:inline-block;margin:6px 6px 0 0;padding:9px 14px;border-radius:5px;font-weight:700;text-decoration:none;';
        showNoteHtml(
            '<strong>Your PDF is ready.</strong> The download should start now. If it doesn\'t:<br>' +
            '<a href="' + url + '" style="' + btn + 'background:#C8A165;color:#fff;">Download again</a>' +
            (isAndroid() ? '<a href="' + chrome + '" style="' + btn + 'background:#fff;color:#5C4033;">Open in Chrome</a>' : '') +
            '<div style="margin-top:6px;opacity:.8;font-size:11px;">This private link works for 1 hour.</div>'
        );
        location.href = url;   // starts the download (Content-Disposition: attachment)
    });
}

function downloadPdf(){
    var btn = document.getElementById('btnPdf');
    var lbl = btn ? btn.querySelector('span') : null;
    if (typeof html2pdf === 'undefined') { showNote('The PDF tool is still loading — please try again in a moment.'); return; }
    if (btn) btn.disabled = true;
    if (lbl) lbl.textContent = 'Preparing…';
    // Drop the phone layout while exporting so the PDF always uses the A4 layout
    document.documentElement.classList.add('pdf-export');
    var restore = function(){
        document.documentElement.classList.remove('pdf-export');
        if (btn) btn.disabled = false; if (lbl) lbl.textContent = 'Download PDF';
    };
    var worker = html2pdf().set(pdfOptions()).from(document.getElementById('reportBody'));

    if (!isInAppBrowser()) {
        worker.save().then(restore).catch(function(){
            restore(); showNote('Could not create the PDF. Please try again.');
        });
        return;
    }
    showNote('Creating your PDF…');
    worker.outputPdf('blob').then(function(blob){
        restore();
        return deliverViaServer(blob);
    }).catch(function(e){
        restore();
        showNote('Could not prepare the download: ' + (e && e.message ? e.message : 'please try again') + '.');
    });
}

function printReport(){
    if (isInAppBrowser()) {
        showNote('Printing is not available inside this app browser. Tap Download PDF, then open the PDF to print or share it.');
        return;
    }
    window.print();
}

function closeReport(){
    // Works when opened as a pop-up from Reports; otherwise go back to Reports
    if (window.opener && !window.opener.closed) window.close();
    setTimeout(function(){
        if (history.length > 1) history.back();
        else location.href = 'reports.php';
    }, 250);
}

// Small "swipe" hint above tables that are wider than the screen
window.addEventListener('load', function(){
    document.querySelectorAll('.rpt-table').forEach(function(t){
        if (t.scrollWidth > t.clientWidth + 4) {
            var h = document.createElement('div');
            h.className = 'swipe-hint';
            h.textContent = '↔ Swipe the table sideways to see all columns';
            t.parentNode.insertBefore(h, t);
        }
    });
});
</script>

</body>

</html>
