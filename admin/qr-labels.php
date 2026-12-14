<?php
/**
 * QR Code Exhibit Labels — Lakbay Sining Cultural Art Hub
 *
 *   qr-labels.php?id=12   → one large label for a single artwork
 *   qr-labels.php?all=1   → a sheet of labels for every published artwork
 *
 * Each QR code opens the artwork's public page with ?src=qr, so scans are
 * counted separately in Website Analytics and Reports. QR codes are drawn in
 * the browser (qrcodejs), so nothing extra is needed on the server.
 */

if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../models/Artwork.php';

/* ── Super Administrators only ── */
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'Super Administrator') {
    header('Location: ' . BASE_URL . 'login.php?msg=' . (empty($_SESSION['user_id']) ? 'session_expired' : 'access_denied'));
    exit;
}

new Artwork(); // makes sure the contributor columns exist
$db = getDB();

$singleId = (int)($_GET['id'] ?? 0);
$isSingle = $singleId > 0;

$sql = "
    SELECT a.artwork_id, a.title, a.date_created, a.created_at,
           COALESCE(u.full_name, a.contributor_name, 'Unknown Artist') AS artist_name,
           c.category_name
    FROM tbl_artworks a
    LEFT JOIN tbl_artists art ON a.artist_id = art.artist_id
    LEFT JOIN tbl_users u     ON art.user_id = u.user_id
    LEFT JOIN tbl_categories c ON a.category_id = c.category_id
    WHERE a.status IN ('Approved','Featured')" . ($isSingle ? " AND a.artwork_id = ?" : "") . "
    ORDER BY a.title ASC";
$stmt = $db->prepare($sql);
$stmt->execute($isSingle ? [$singleId] : []);
$artworks = $stmt->fetchAll(PDO::FETCH_ASSOC);

function lsCode(int $id): string { return 'LS-SJA-' . str_pad($id, 4, '0', STR_PAD_LEFT); }
function qrLink(int $id): string { return BASE_URL . 'public/artwork.php?id=' . $id . '&src=qr'; }

$templateUrl = BASE_URL . 'assets/images/qr-label-template.jpg?v=' . @filemtime(__DIR__ . '/../assets/images/qr-label-template.jpg');
$pageName = $isSingle
    ? 'QR Label — ' . ($artworks[0]['title'] ?? 'Artwork')
    : 'QR Labels — All Published Artworks';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#5C4033">
<title><?php echo htmlspecialchars($pageName); ?> | Lakbay Sining</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,500;0,700;0,800;1,500&family=Lato:wght@400;700&display=swap">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
@page { size: A4; margin: 10mm; }
body { font-family: 'Lato', Arial, sans-serif; background: #EDE5D0; color: #2C1810; }

/* ── Controls bar (screen only) ── */
.controls {
    background: #5C4033; color: #F5F1E8; padding: 10px 18px;
    display: flex; align-items: center; gap: 10px; flex-wrap: wrap;
    position: sticky; top: 0; z-index: 50; font-size: 13px;
}
.controls .c-title { font-weight: 700; margin-right: auto; }
.controls button {
    display: inline-flex; align-items: center; gap: 6px;
    background: #C8A165; border: none; color: #fff; padding: 8px 14px;
    border-radius: 5px; cursor: pointer; font-weight: 700; font-size: 13px;
}
.controls button:hover { background: #a07846; }
.controls button:disabled { opacity: .6; cursor: wait; }
.controls button svg { width: 15px; height: 15px; fill: currentColor; }
.c-note { display: none; flex-basis: 100%; background: rgba(255,255,255,.12); border-radius: 6px; padding: 8px 10px; font-size: 12px; line-height: 1.5; }
.c-note.show { display: block; }

.intro { max-width: 820px; margin: 18px auto 0; padding: 0 16px; font-size: 13px; color: #6B4F3A; line-height: 1.5; }

/* ── Sheet ── */
.sheet {
    background: #fff; max-width: 210mm; margin: 14px auto 30px; padding: 8mm;
    box-shadow: 0 4px 24px rgba(61,43,31,.18);
    display: grid; grid-template-columns: repeat(2, 92mm); gap: 4mm; justify-content: center;
}
.sheet.single { grid-template-columns: 130mm; padding: 12mm 8mm; }

/* ── Postcard label ─────────────────────────────────────────────
   Background: assets/images/qr-label-template.jpg (1608 × 978 design).
   Positions are % of the card; sizes are em, where 1em = 1% of the card
   width — so one design scales to the 92 mm sheet label, the 130 mm single
   label, and the phone preview (JS sets the em size there). */
.label {
    position: relative; width: 92mm; height: 55.95mm; font-size: .92mm;
    overflow: hidden; break-inside: avoid; page-break-inside: avoid;
    border: .2mm solid rgba(92,64,51,.35);           /* cut line */
    font-family: 'EB Garamond', Georgia, serif;
}
.label.lg { width: 130mm; height: 79.07mm; font-size: 1.3mm; }
.label .bg { position: absolute; inset: 0; width: 100%; height: 100%; display: block; }
.label .qr { position: absolute; left: 14.93%; top: 21.47%; width: 28.98%; height: 47.65%; }
.label .qr img, .label .qr canvas { width: 100% !important; height: 100% !important; display: block; }
.label .txt { position: absolute; left: 51.18%; width: 35.9%; line-height: 1.05; white-space: nowrap; overflow: hidden; }
.label .t-title  { bottom: 55.9%; white-space: normal; font-weight: 800; font-size: 8.0em; color: #263B27; letter-spacing: -.01em; }
.label .t-artist { top: 44.5%;  font-weight: 500; font-size: 3.9em; color: #6E4614; }
.label .t-meta   { top: 51.3%;  font-style: italic; font-weight: 500; font-size: 2.75em; color: #2C3D2E; letter-spacing: .07em; }
.label .t-code   { top: 60.6%;  font-weight: 500; font-size: 1.9em; color: #2E2B24; letter-spacing: .085em; }

.empty { text-align: center; padding: 3rem 1rem; color: #6B4F3A; grid-column: 1 / -1; }

/* ── Phones (screen only; printing and the PDF keep the real label size) ── */
@media screen and (max-width: 780px) {
    html:not(.pdf-export) .controls { padding: 10px 12px; gap: 8px; }
    html:not(.pdf-export) .controls .c-title { flex-basis: 100%; }
    html:not(.pdf-export) .controls button { flex: 1 1 0; justify-content: center; padding: 11px 8px; }
    html:not(.pdf-export) .sheet { grid-template-columns: 1fr; max-width: 100%; margin: 12px; padding: 10px; }
    html:not(.pdf-export) .label, html:not(.pdf-export) .label.lg { width: 100%; height: auto; aspect-ratio: 1608 / 978; }
}

@media print {
    body { background: #fff; }
    .controls, .intro { display: none !important; }
    .sheet { box-shadow: none; margin: 0 auto; padding: 0; max-width: none; }
    .sheet.single { padding: 0; justify-content: start; }
}
</style>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js" defer></script>
</head>
<body>

<div class="controls">
    <span class="c-title"><?php echo $isSingle ? 'QR Code Label' : 'QR Code Labels — ' . count($artworks) . ' artwork' . (count($artworks) === 1 ? '' : 's'); ?></span>
    <button type="button" id="btnPdf" onclick="downloadPdf()" <?php echo empty($artworks) ? 'disabled' : ''; ?>><svg viewBox="0 0 24 24"><path d="M12 16l-5-5h3V4h4v7h3l-5 5zm-7 2h14v2H5v-2z"/></svg><span>Download PDF</span></button>
    <button type="button" onclick="printLabels()" <?php echo empty($artworks) ? 'disabled' : ''; ?>><svg viewBox="0 0 24 24"><path d="M6 2h12v5H6V2zm-2 7h16a2 2 0 012 2v6h-4v5H6v-5H2v-6a2 2 0 012-2zm4 8v3h8v-3H8z"/></svg><span>Print</span></button>
    <button type="button" onclick="closePage()"><svg viewBox="0 0 24 24"><path d="M18.3 5.7L12 12l6.3 6.3-1.4 1.4L10.6 13.4 4.3 19.7 2.9 18.3 9.2 12 2.9 5.7 4.3 4.3l6.3 6.3 6.3-6.3z"/></svg><span>Close</span></button>
    <div class="c-note" id="cNote"></div>
</div>

<p class="intro">
    <?php if ($isSingle): ?>
        Print this label and place it beside the artwork at an exhibit. Visitors scan it with their phone camera to open the artwork's page — no app needed.
    <?php else: ?>
        One label for every published artwork. Print on A4 and cut along the thin borders. Each scan is counted in Website Analytics and Reports.
    <?php endif; ?>
</p>

<div class="sheet<?php echo $isSingle ? ' single' : ''; ?>" id="sheet">
    <?php if (empty($artworks)): ?>
        <div class="empty">
            <?php echo $isSingle ? 'This artwork is not published, so it has no public page to link to yet.' : 'There are no published artworks yet.'; ?>
        </div>
    <?php endif; ?>
    <?php foreach ($artworks as $aw):
        $year = !empty($aw['date_created']) ? date('Y', strtotime($aw['date_created'])) : date('Y', strtotime($aw['created_at']));
    ?>
    <div class="label<?php echo $isSingle ? ' lg' : ''; ?>">
        <img class="bg" src="<?php echo $templateUrl; ?>" alt="">
        <div class="qr" data-url="<?php echo htmlspecialchars(qrLink((int)$aw['artwork_id'])); ?>"></div>
        <div class="txt t-title"><?php echo htmlspecialchars($aw['title']); ?></div>
        <div class="txt t-artist"><?php echo htmlspecialchars($aw['artist_name']); ?></div>
        <div class="txt t-meta"><?php echo htmlspecialchars(trim(($aw['category_name'] ?? '') . ' · ' . $year, ' ·')); ?></div>
        <div class="txt t-code"><?php echo lsCode((int)$aw['artwork_id']); ?> · San Juan, Batangas</div>
    </div>
    <?php endforeach; ?>
</div>

<script>
/* ── Draw the QR codes (transparent background → sits on the stamp paper) ── */
document.querySelectorAll('.qr[data-url]').forEach(function(el){
    new QRCode(el, {
        text: el.getAttribute('data-url'),
        width: 512, height: 512,               // drawn large, scaled down by CSS = crisp print
        colorDark: '#3A2010', colorLight: 'rgba(255,255,255,0)',
        correctLevel: QRCode.CorrectLevel.M
    });
});

/* ── Fit text: 1em = 1% of card width; long titles/names shrink to fit.
      The title may use 2 lines but never grows past maxH (up into the logo). ── */
var FIT = { 't-title': { max: 8.0, maxH: 8.6 }, 't-artist': { max: 3.9 }, 't-meta': { max: 2.75 }, 't-code': { max: 1.9 } };
function sizeLabels(){
    document.querySelectorAll('.label').forEach(function(card){
        card.style.fontSize = (card.getBoundingClientRect().width / 100) + 'px';
    });
}
function fitLabels(){
    sizeLabels();
    document.querySelectorAll('.label .txt').forEach(function(el){
        var key = Object.keys(FIT).filter(function(k){ return el.classList.contains(k); })[0];
        var cfg = FIT[key], em = cfg.max;
        var unit = parseFloat(getComputedStyle(el.parentNode).fontSize);   // px per 1em of the card
        el.style.fontSize = em + 'em';
        var tooBig = function(){
            if (el.scrollWidth > el.clientWidth + 1) return true;
            return cfg.maxH ? el.offsetHeight > cfg.maxH * unit : false;
        };
        while (tooBig() && em > cfg.max * 0.25) { em *= 0.94; el.style.fontSize = em + 'em'; }
    });
}
function clearLabelSizes(){ document.querySelectorAll('.label').forEach(function(c){ c.style.fontSize = ''; }); }
(document.fonts ? document.fonts.ready : Promise.resolve()).then(fitLabels);
window.addEventListener('resize', sizeLabels);
window.addEventListener('beforeprint', clearLabelSizes);     // print uses the real mm sizes
window.addEventListener('afterprint', sizeLabels);

/* ── Download PDF / Print / Close (same approach as the report page:
      in-app browsers like Messenger get the PDF through a private link) ── */
var PDF_FILE = 'Lakbay-Sining-QR-Labels-<?php echo date('Y-m-d'); ?>.pdf';
function isInAppBrowser(){ return /FBAN|FBAV|FB_IAB|Messenger|Instagram|Line\/|; wv\)/i.test(navigator.userAgent || ''); }
function isAndroid(){ return /Android/i.test(navigator.userAgent || ''); }
function showNote(msg){ var n=document.getElementById('cNote'); n.textContent=msg; n.classList.add('show'); }
function showNoteHtml(html){ var n=document.getElementById('cNote'); n.innerHTML=html; n.classList.add('show'); }

function deliverViaServer(blob){
    var fd = new FormData();
    fd.append('pdf', blob, PDF_FILE);
    fd.append('kind', 'qr');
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
        location.href = url;
    });
}

function downloadPdf(){
    var btn = document.getElementById('btnPdf');
    var lbl = btn.querySelector('span');
    if (typeof html2pdf === 'undefined') { showNote('The PDF tool is still loading — please try again in a moment.'); return; }
    btn.disabled = true; lbl.textContent = 'Preparing…';
    // Real label sizes (not the phone preview) go into the PDF
    document.documentElement.classList.add('pdf-export');
    var restore = function(){
        document.documentElement.classList.remove('pdf-export');
        btn.disabled = false; lbl.textContent = 'Download PDF';
    };
    var worker = html2pdf().set({
        margin: [8, 0, 8, 0],
        filename: PDF_FILE,
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2, useCORS: true, backgroundColor: '#ffffff' },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
        pagebreak: { mode: ['css', 'legacy'], avoid: ['.label'] }
    }).from(document.getElementById('sheet'));

    if (!isInAppBrowser()) {
        worker.save().then(restore).catch(function(){ restore(); showNote('Could not create the PDF. Please try again.'); });
        return;
    }
    showNote('Creating your PDF…');
    worker.outputPdf('blob').then(function(blob){ restore(); return deliverViaServer(blob); })
          .catch(function(e){ restore(); showNote('Could not prepare the download: ' + (e && e.message ? e.message : 'please try again') + '.'); });
}

function printLabels(){
    if (isInAppBrowser()) {
        showNote('Printing is not available inside this app browser. Tap Download PDF, then open the PDF to print it.');
        return;
    }
    window.print();
}

function closePage(){
    if (window.opener && !window.opener.closed) window.close();
    setTimeout(function(){
        if (history.length > 1) history.back();
        else location.href = 'artworks.php';
    }, 250);
}
</script>
</body>
</html>
