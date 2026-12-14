<?php
/**
 * Virtual Gallery — Masonry / Grid / Art Walk (horizontal panels)
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../models/VisitorPortal.php';

$vp         = new VisitorPortal();
$page       = max(1,(int)($_GET['page'] ?? 1));
$result     = $vp->browseArtworks([], $page, 24);
$artworks   = $result['artworks'];
$totalPages = $result['total_pages'];
$totalCount = $result['total'] ?? count($artworks);

$pageTitle = 'Virtual Gallery';

/* ── Fetch ALL gallery music tracks — active track plays first, then the rest ── */
$galleryPlaylist   = [];
$galleryMusicTitle = 'Gallery Music';
try {
    $_mdb   = getDB();
    $_mstmt = $_mdb->query("
        SELECT title, file_path
        FROM tbl_gallery_music
        ORDER BY is_active DESC, uploaded_at ASC
    ");
    foreach ($_mstmt->fetchAll() as $_mrow) {
        $galleryPlaylist[] = [
            'title' => $_mrow['title'],
            'src'   => BASE_URL . $_mrow['file_path'],
        ];
    }
    if (!empty($galleryPlaylist)) {
        $galleryMusicTitle = htmlspecialchars($galleryPlaylist[0]['title']);
    }
} catch (Exception $_me) { /* table may not exist yet — silently skip */ }
$_hasMusic = !empty($galleryPlaylist);

/* ── Fetch companions from DB (fallback to built-in if table not yet created) ── */
$_companions = ['girl' => [], 'boy' => [], 'other' => []];
try {
    $_cdb   = getDB();
    $_cstmt = $_cdb->query("
        SELECT gender, image_path, name
        FROM   tbl_gallery_companions
        WHERE  is_active = 1
        ORDER  BY sort_order ASC, created_at ASC
    ");
    foreach ($_cstmt->fetchAll() as $_crow) {
        $g = in_array($_crow['gender'], ['girl','boy','other']) ? $_crow['gender'] : 'girl';
        $_companions[$g][] = [
            'src'  => BASE_URL . $_crow['image_path'],
            'name' => $_crow['name'],
        ];
    }
} catch (Exception $_ce) { /* table not yet created — use built-in fallback below */ }

/* If DB companions list is empty, fall back to original built-in PNGs */
if (empty($_companions['girl']) && empty($_companions['boy'])) {
    $_companions['girl'] = [
        ['src' => BASE_URL . 'assets/images/girl-1.png', 'name' => 'Character'],
        ['src' => BASE_URL . 'assets/images/girl-2.png', 'name' => 'Character'],
        ['src' => BASE_URL . 'assets/images/girl-3.png', 'name' => 'Character'],
        ['src' => BASE_URL . 'assets/images/girl-4.png', 'name' => 'Character'],
    ];
    $_companions['boy'] = [
        ['src' => BASE_URL . 'assets/images/boy-1.png', 'name' => 'Character'],
        ['src' => BASE_URL . 'assets/images/boy-2.png', 'name' => 'Character'],
        ['src' => BASE_URL . 'assets/images/boy-3.png', 'name' => 'Character'],
    ];
}

require_once __DIR__ . '/header.php';
?>

<style>
/* ═══════════════════════════════════════════════════════════
   ART WALK  — continuous museum wall, fully scoped to .mw-*
   ═══════════════════════════════════════════════════════════ */

/* ── Hall container ──────────────────────────────────────── */
.mw-hall {
  width:100vw; height:calc(100vh - 130px); min-height:480px;
  margin-left:calc(-50vw + 50%);
  position:relative; overflow:hidden;
  display:flex; flex-direction:column;
  /* Note: overflow:hidden is kept for the wall-rail but character
     overflows floor-area upward — both share the same hall clip. */
}

/* ── Wall area (top 72%) ─────────────────────────────────── */
.mw-wall-area {
  flex:0 0 72%;
  position:relative; overflow:hidden;
  background:linear-gradient(180deg,#0E0303 0%,#2D0C08 18%,#3A1410 65%,#2A0B07 100%);
}
/* Ceiling strip */
.mw-wall-area::before {
  content:''; position:absolute; top:0; left:0; right:0; height:52px;
  background:linear-gradient(180deg,#060101 0%,transparent 100%);
  z-index:2; pointer-events:none;
}
/* Ambient overhead light */
.mw-wall-area::after {
  content:''; position:absolute; top:0; left:50%; transform:translateX(-50%);
  width:80%; height:60%;
  background:radial-gradient(ellipse at top,rgba(200,161,101,.075) 0%,transparent 65%);
  pointer-events:none; z-index:1;
}

/* ── Continuous painting rail ────────────────────────────── */
.mw-wall-rail {
  position:absolute; top:0; bottom:0; left:0;
  display:flex; align-items:center;
  padding:0 15vw;
  gap:70px;
  will-change:transform;
  transition:transform .72s cubic-bezier(.4,0,.2,1);
  z-index:3;
}

/* ── Individual wall piece ───────────────────────────────── */
.mw-wall-piece {
  flex:0 0 auto;
  display:flex; flex-direction:column; align-items:center;
  cursor:pointer; position:relative;
}
/* Hanging wire */
.mw-wall-piece::before {
  content:''; position:absolute;
  top:-42px; left:50%; transform:translateX(-50%);
  width:1px; height:42px;
  background:linear-gradient(180deg,transparent 0%,rgba(200,161,101,.25) 100%);
  z-index:1; pointer-events:none;
}
/* Spotlight glow on focused painting */
.mw-wall-piece.focused .mw-frame {
  box-shadow:
    inset 0 3px 3px rgba(200,161,101,.22), inset 0 -3px 4px rgba(0,0,0,.45),
    inset 3px 0 3px rgba(200,161,101,.1),  inset -3px 0 4px rgba(0,0,0,.35),
    0 40px 90px rgba(0,0,0,.78), 0 10px 30px rgba(0,0,0,.55),
    0 0 0 1px rgba(200,161,101,.3),
    0 0 60px rgba(240,210,140,.06);
}

/* ── Frame ───────────────────────────────────────────────── */
.mw-frame {
  background:linear-gradient(145deg,#B09070 0%,#7A5C4A 18%,#5C4033 42%,#7A5C4A 62%,#9A7E6B 82%,#6B4F3A 100%);
  padding:clamp(10px,1.4vw,15px);
  box-shadow:
    inset 0 3px 3px rgba(200,161,101,.22), inset 0 -3px 4px rgba(0,0,0,.45),
    inset 3px 0 3px rgba(200,161,101,.1),  inset -3px 0 4px rgba(0,0,0,.35),
    0 28px 75px rgba(0,0,0,.68), 0 8px 22px rgba(0,0,0,.45),
    0 0 0 1px rgba(200,161,101,.1);
  position:relative;
  transition:transform .32s ease, box-shadow .32s ease;
}
.mw-wall-piece:hover .mw-frame {
  transform:translateY(-8px) scale(1.02);
  box-shadow:
    inset 0 3px 3px rgba(200,161,101,.22), inset 0 -3px 4px rgba(0,0,0,.45),
    inset 3px 0 3px rgba(200,161,101,.1),  inset -3px 0 4px rgba(0,0,0,.35),
    0 45px 100px rgba(0,0,0,.82), 0 14px 38px rgba(0,0,0,.62),
    0 0 0 1px rgba(200,161,101,.32);
}
.mw-frame::before,.mw-frame::after {
  content:''; position:absolute; width:15px; height:15px;
  border-color:rgba(200,161,101,.38); border-style:solid;
}
.mw-frame::before { top:4px; left:4px; border-width:1px 0 0 1px; }
.mw-frame::after  { bottom:4px; right:4px; border-width:0 1px 1px 0; }

/* Mat board */
.mw-mat { background:#EDE8DC; padding:clamp(6px,.8vw,10px); }

/* Canvas */
.mw-canvas { line-height:0; overflow:hidden; }
.mw-canvas img {
  display:block; object-fit:contain;
  height:clamp(145px,25vh,255px);
  width:auto; max-width:min(28vw,235px);
  transition:transform .4s ease;
}
.mw-wall-piece:hover .mw-canvas img { transform:scale(1.04); }
.mw-canvas-ph {
  width:min(22vw,195px); height:clamp(145px,25vh,215px);
  background:linear-gradient(135deg,#2C1810,#3D2B1F);
  display:flex; align-items:center; justify-content:center;
  font-size:3rem; color:rgba(200,161,101,.2);
}

/* ── Plaque (light cream for wall contrast) ──────────────── */
.mw-plaque {
  margin-top:11px; text-align:center;
  padding:.58rem 1.2rem;
  background:linear-gradient(150deg,#F5F1E8,#EDE8DC);
  border:1px solid rgba(166,128,90,.38); border-radius:1px;
  box-shadow:0 4px 16px rgba(0,0,0,.5);
  min-width:125px; max-width:min(26vw,225px);
}
.mw-plaque-title  { font-family:'Playfair Display',serif; font-size:.86rem; color:#3D2B1F; margin-bottom:.18rem; line-height:1.3; }
.mw-plaque-artist { font-family:'Cinzel',serif; font-size:.54rem; letter-spacing:.15em; text-transform:uppercase; color:#7A5C4A; }
.mw-plaque-cat    { font-size:.53rem; color:rgba(92,64,51,.5); font-style:italic; margin-top:.14rem; }

/* ── Floor area (bottom 28%) ─────────────────────────────── */
.mw-floor-area {
  flex:0 0 28%;
  position:relative; overflow:visible;  /* character overflows upward into wall */
  background:
    repeating-linear-gradient(90deg,
      transparent 0px, transparent 79px,
      rgba(0,0,0,.16) 79px, rgba(0,0,0,.16) 80px),
    repeating-linear-gradient(180deg,
      rgba(255,255,255,.022) 0px, rgba(255,255,255,.022) 19px,
      transparent 19px, transparent 20px),
    linear-gradient(180deg,#7B4E28 0%,#6B4020 38%,#5A3518 100%);
}
/* Wall-to-floor shadow */
.mw-floor-area::before {
  content:''; position:absolute; top:0; left:0; right:0; height:11px;
  background:rgba(0,0,0,.52); z-index:4; pointer-events:none;
}

/* Baseboard trim */
.mw-baseboard {
  position:absolute; top:0; left:0; right:0; height:16px; z-index:5;
  background:linear-gradient(180deg,#3D2010 0%,#4A2810 55%,#5A3018 100%);
  box-shadow:0 3px 10px rgba(0,0,0,.58);
}

/* ── Walking character ───────────────────────────────────── */
/*
 * Walker lives inside .mw-floor-area (overflow:visible).
 * bottom:100% pins the walker's bottom to the floor-area's top edge
 * = the exact wall/floor junction. No percentage guesswork needed.
 */
.mw-char-walker {
  position:absolute;
  /* Walker is a direct child of mw-hall (position:relative).
     Floor strip = bottom 28%. Midpoint of floor = 14% from hall bottom.
     bottom:14% pins the walker's FEET to the middle of the wooden planks. */
  bottom:14%;
  left:4%;   /* JS overrides this — starting position only */
  z-index:15; pointer-events:none;
  transition: left 1.1s cubic-bezier(.4,0,.2,1);
}
.mw-char-flip {
  display:block;   /* plain block — exact image height, no flex centering gap */
  transition:transform .25s ease;
}
.mw-char-flip.face-right { transform:scaleX(1); }
.mw-char-flip.face-left  { transform:scaleX(-1); }
.mw-char-img {
  display:block;
  height:clamp(200px,42vh,400px); width:auto; object-fit:contain;
  filter:drop-shadow(0 10px 28px rgba(0,0,0,.75));
  animation:mwBob .62s ease-in-out infinite;
}
.mw-char-fallback {
  height:clamp(200px,42vh,400px); width:100px;
  display:flex; align-items:flex-end; justify-content:center;
  font-size:8rem; color:rgba(200,161,101,.4);
}
/* Shadow — sits on the floor just below the feet */
.mw-char-shadow {
  position:absolute;
  bottom:-12px; left:50%; transform:translateX(-50%);
  width:72px; height:14px; border-radius:50%;
  background:radial-gradient(ellipse,rgba(0,0,0,.62) 0%,transparent 70%);
  animation:mwShadow .62s ease-in-out infinite;
}
/* Label — below the shadow, on the wooden floor */
.mw-char-label {
  position:absolute;
  bottom:-30px; left:50%; transform:translateX(-50%);
  font-family:'Cinzel',serif; font-size:.52rem; letter-spacing:.22em;
  text-transform:uppercase; color:rgba(200,161,101,.5); white-space:nowrap;
}
@keyframes mwBob {
  0%,100% { transform:translateY(0); }
  25%,75% { transform:translateY(-9px); }
  50%     { transform:translateY(0); }
}
@keyframes mwShadow {
  0%,100% { transform:translateX(-50%) scaleX(1); opacity:.55; }
  50%     { transform:translateX(-50%) scaleX(.65); opacity:.2; }
}
.mw-char-walker.idle .mw-char-img { animation:mwIdleSway 3.5s ease-in-out infinite; }
@keyframes mwIdleSway {
  0%,100% { transform:translateY(0); }
  50%     { transform:translateY(-4px); }
}

/* ── No companion — hide walker ──────────────────────────── */
.mw-hall.no-companion .mw-char-walker { display:none !important; }

/* ── Guide speech bubble — beside companion, below paintings ─ */
.mw-guide-card {
  position:absolute;
  bottom:38%;                    /* companion mid-body — stays in floor zone */
  left:calc(100% + 0.7rem);     /* default: to the RIGHT of companion */
  transform:translateX(8px);
  width:195px;
  background:rgba(10,4,1,.93);
  border:1px solid rgba(200,161,101,.42);
  border-radius:7px;
  padding:.75rem .9rem .7rem;
  box-shadow:0 8px 28px rgba(0,0,0,.72), 0 0 0 1px rgba(200,161,101,.08);
  -webkit-backdrop-filter:blur(6px);
  backdrop-filter:blur(6px);
  pointer-events:auto;
  cursor:pointer;
  opacity:0;
  transition:opacity .38s ease, transform .38s ease, border-color .2s ease;
  z-index:20;
  white-space:normal;
  text-decoration:none;
}
.mw-guide-card:hover {
  border-color:rgba(200,161,101,.75);
  box-shadow:0 8px 28px rgba(0,0,0,.82), 0 0 0 1px rgba(200,161,101,.22);
}
.mw-guide-card.mw-guide-visible {
  opacity:1;
  transform:translateX(0);
}
/* LEFT variant — card to the LEFT of companion */
.mw-guide-card.mw-guide-left {
  left:auto;
  right:calc(100% + 0.7rem);
  transform:translateX(-8px);
}
.mw-guide-card.mw-guide-left.mw-guide-visible {
  transform:translateX(0);
}
/* Arrow pointing LEFT (companion is to the right of card) */
.mw-guide-card::before {
  content:''; position:absolute;
  top:50%; left:-8px; transform:translateY(-50%);
  width:0; height:0;
  border-top:7px solid transparent;
  border-bottom:7px solid transparent;
  border-right:8px solid rgba(200,161,101,.42);
}
.mw-guide-card::after {
  content:''; position:absolute;
  top:50%; left:-5px; transform:translateY(-50%);
  width:0; height:0;
  border-top:6px solid transparent;
  border-bottom:6px solid transparent;
  border-right:6px solid rgba(10,4,1,.95);
  z-index:1;
}
/* Arrow pointing RIGHT (companion is to the left of card) */
.mw-guide-card.mw-guide-left::before {
  left:auto; right:-8px;
  border-right:none; border-left:8px solid rgba(200,161,101,.42);
}
.mw-guide-card.mw-guide-left::after {
  left:auto; right:-5px;
  border-right:none; border-left:6px solid rgba(10,4,1,.95);
}
.mw-guide-eyebrow {
  font-family:'Cinzel',serif; font-size:.5rem;
  letter-spacing:.2em; text-transform:uppercase;
  color:rgba(200,161,101,.55); margin-bottom:.42rem;
  display:flex; align-items:center; gap:.3rem;
}
.mw-guide-desc {
  font-size:.76rem; color:rgba(245,241,232,.78);
  line-height:1.6;
}
.mw-guide-desc.no-desc {
  font-style:italic; color:rgba(245,241,232,.3); font-size:.7rem;
}
.mw-guide-cta {
  margin-top:.5rem; padding-top:.4rem;
  border-top:1px solid rgba(200,161,101,.14);
  font-family:'Cinzel',serif; font-size:.55rem;
  letter-spacing:.14em; text-transform:uppercase;
  color:rgba(200,161,101,.65);
  transition:color .2s;
}
.mw-guide-card:hover .mw-guide-cta { color:rgba(200,161,101,1); }

/* ── Navigation arrows ───────────────────────────────────── */
.mw-nav {
  position:absolute; top:36%; transform:translateY(-50%);
  z-index:20; background:rgba(14,5,2,.78);
  border:1px solid rgba(200,161,101,.22);
  color:rgba(245,241,232,.72); width:46px; height:68px;
  cursor:pointer; display:flex; align-items:center; justify-content:center;
  font-size:1.35rem; border-radius:3px;
  transition:all .2s; box-shadow:0 4px 20px rgba(0,0,0,.5);
}
.mw-nav:hover { background:rgba(44,24,16,.92); border-color:rgba(200,161,101,.55); color:#E8C98A; }
.mw-nav:disabled { opacity:.18; cursor:not-allowed; }
.mw-nav-l { left:1rem; }
.mw-nav-r { right:1rem; }

/* ── Counter ─────────────────────────────────────────────── */
.mw-counter {
  position:absolute; top:1rem; left:50%; transform:translateX(-50%);
  z-index:20; font-family:'Cinzel',serif; font-size:.62rem; letter-spacing:.2em;
  color:rgba(200,161,101,.45); background:rgba(14,5,2,.68);
  padding:.3rem .85rem; border-radius:50px;
  border:1px solid rgba(200,161,101,.14); white-space:nowrap;
}

/* ── Progress bar ────────────────────────────────────────── */
.mw-progress {
  position:absolute; bottom:0; left:0; right:0; height:2px; z-index:20;
  background:rgba(200,161,101,.08);
}
.mw-progress-fill {
  height:100%; background:linear-gradient(90deg,#C8A165,#E8C98A);
  transition:width .4s ease; width:0%;
}

/* ════════════════════════════════════════════════════════════
   CHARACTER SELECTOR OVERLAY
   ════════════════════════════════════════════════════════════ */
.mwcs-overlay {
  position:fixed; top:0; right:0; bottom:0; left:0; z-index:9800;
  background:rgba(14,7,3,.97);       /* no backdrop-filter — avoids transparency rendering bug */
  display:none;                       /* truly hidden until JS opens it */
  align-items:center; justify-content:center; padding:2rem;
  opacity:0; transition:opacity .35s ease;
}
.mwcs-overlay.mwcs-open { display:flex; opacity:1; }
.mwcs-card { text-align:center; max-width:540px; width:100%; }
.mwcs-eyebrow {
  font-family:'Cinzel',serif; font-size:.6rem; letter-spacing:.45em;
  text-transform:uppercase; color:rgba(200,161,101,.45); margin-bottom:1.25rem;
}
.mwcs-title {
  font-family:'Playfair Display',serif;
  font-size:clamp(1.5rem,4vw,2.1rem);
  color:rgba(245,241,232,.95); font-weight:400; margin-bottom:.5rem;
}
.mwcs-sub {
  font-size:.83rem; color:rgba(200,161,101,.5); margin-bottom:1.75rem; letter-spacing:.04em;
}
/* Gender tabs */
.mwcs-tabs {
  display:flex; justify-content:center; margin-bottom:1.25rem;
  border-bottom:1px solid rgba(200,161,101,.18);
}
.mwcs-tab {
  background:none; border:none; padding:.6rem 2rem;
  font-family:'Cinzel',serif; font-size:.65rem; letter-spacing:.2em;
  text-transform:uppercase; color:rgba(200,161,101,.38); cursor:pointer;
  border-bottom:2px solid transparent; margin-bottom:-1px;
  transition:color .2s,border-color .2s;
  display:flex; align-items:center; gap:.45rem;
}
.mwcs-tab.active { color:#C8A165; border-bottom-color:#C8A165; }
.mwcs-tab:hover:not(.active):not(.soon) { color:rgba(200,161,101,.65); }
.mwcs-tab.soon { opacity:.45; cursor:default; }
.mwcs-soon-badge {
  font-family:'Lato',sans-serif; font-size:.48rem; letter-spacing:.08em;
  background:rgba(200,161,101,.18); color:rgba(200,161,101,.7);
  padding:.1rem .38rem; border-radius:20px; text-transform:uppercase;
}
/* Horizontal scroll of character cards */
.mwcs-scroll {
  display:flex; gap:.85rem; overflow-x:auto; padding:.6rem .25rem 1.1rem;
  scroll-snap-type:x mandatory; -webkit-overflow-scrolling:touch;
  scrollbar-width:thin; scrollbar-color:rgba(200,161,101,.18) transparent;
  margin-bottom:1.6rem; min-height:160px; align-items:flex-end;
}
.mwcs-scroll::-webkit-scrollbar { height:4px; }
.mwcs-scroll::-webkit-scrollbar-thumb { background:rgba(200,161,101,.2); border-radius:2px; }
.mwcs-char-card {
  flex:0 0 105px; display:flex; flex-direction:column; align-items:center; gap:.5rem;
  cursor:pointer; scroll-snap-align:start; outline:none; position:relative;
  border:1.5px solid rgba(200,161,101,.15); border-radius:6px;
  padding:.85rem .5rem .65rem; background:transparent;
  transition:border-color .22s,background .22s,transform .22s;
}
.mwcs-char-card:hover,.mwcs-char-card:focus {
  border-color:rgba(200,161,101,.55); background:rgba(200,161,101,.06); transform:translateY(-4px);
}
.mwcs-char-card.selected {
  border-color:#C8A165; background:rgba(200,161,101,.1);
  box-shadow:0 0 0 2px rgba(200,161,101,.18),0 6px 20px rgba(0,0,0,.45);
}
.mwcs-char-card.selected::after {
  content:'\f00c'; font-family:'Font Awesome 6 Free'; font-weight:900;
  position:absolute; top:.35rem; right:.45rem; font-size:.55rem; color:#C8A165;
}
.mwcs-char-card img { height:100px; width:auto; max-width:80px; object-fit:contain;
  filter:drop-shadow(0 4px 10px rgba(0,0,0,.55)); }
.mwcs-char-icon {
  height:100px; width:60px; font-size:3rem; color:rgba(200,161,101,.35);
  display:flex; align-items:flex-end; justify-content:center;
}
.mwcs-char-num {
  font-family:'Cinzel',serif; font-size:.55rem; letter-spacing:.15em;
  text-transform:uppercase; color:rgba(200,161,101,.45);
}
.mwcs-scroll-empty {
  width:100%; display:flex; flex-direction:column; align-items:center;
  justify-content:center; gap:.75rem; color:rgba(200,161,101,.35);
  font-family:'Cinzel',serif; font-size:.68rem; letter-spacing:.1em; text-transform:uppercase; padding:1.5rem 0;
}
.mwcs-scroll-empty .mwcs-soon-msg {
  font-family:'Lato',sans-serif; font-size:.78rem; letter-spacing:.03em;
  text-transform:none; color:rgba(200,161,101,.4); max-width:240px; text-align:center; line-height:1.6;
}
.mwcs-enter {
  display:inline-flex; align-items:center; gap:.55rem;
  padding:.82rem 2.25rem;
  background:linear-gradient(135deg,#7A5C4A,#A07842);
  color:#fff; border:none; border-radius:3px;
  font-family:'Cinzel',serif; font-size:.72rem; letter-spacing:.18em; text-transform:uppercase;
  cursor:pointer; box-shadow:0 4px 20px rgba(92,64,51,.45);
  transition:opacity .2s,transform .2s; margin-bottom:1rem;
}
.mwcs-enter:hover { opacity:.9; transform:translateY(-2px); }
.mwcs-enter:disabled { opacity:.35; cursor:not-allowed; transform:none; }
.mwcs-skip {
  background:none; border:none; color:rgba(200,161,101,.38);
  font-size:.72rem; letter-spacing:.08em; cursor:pointer;
  font-family:'Lato',sans-serif; display:block; margin:0 auto; transition:color .2s;
}
.mwcs-skip:hover { color:rgba(200,161,101,.65); }

/* ── Companion switcher (floating) ───────────────────────── */
.mw-companion-btn {
  position:fixed; left:1.25rem; bottom:5.5rem; z-index:800;
  background:rgba(30,15,8,.88); border:1px solid rgba(200,161,101,.28);
  border-radius:50px; padding:.45rem 1rem .45rem .7rem;
  display:none; align-items:center; gap:.5rem; cursor:pointer;
  transition:all .2s; -webkit-backdrop-filter:blur(6px); backdrop-filter:blur(6px); box-shadow:0 4px 18px rgba(0,0,0,.45);
}
.mw-companion-btn:hover { background:rgba(44,24,16,.95); border-color:rgba(200,161,101,.55); }
.mw-companion-thumb { width:26px; height:32px; object-fit:contain; filter:drop-shadow(0 2px 4px rgba(0,0,0,.4)); }
.mw-companion-thumb-icon { font-size:1.15rem; color:rgba(200,161,101,.55); }
.mw-companion-label {
  font-family:'Cinzel',serif; font-size:.58rem; letter-spacing:.12em;
  text-transform:uppercase; color:rgba(200,161,101,.6); white-space:nowrap;
}

/* ════════════════════════════════════════════════════════════
   MUSIC PLAYER (fixed bottom-right)
   ════════════════════════════════════════════════════════════ */
.mwmp {
  position:fixed; right:1.25rem; bottom:1.25rem; z-index:800;
  background:rgba(22,10,5,.92); border:1px solid rgba(200,161,101,.22);
  border-radius:50px; padding:.55rem .85rem .55rem .65rem;
  display:none; align-items:center; gap:.75rem;
  -webkit-backdrop-filter:blur(8px); backdrop-filter:blur(8px);
  box-shadow:0 6px 28px rgba(0,0,0,.55);
}
.mwmp-btn {
  width:36px; height:36px; border-radius:50%; flex-shrink:0;
  background:linear-gradient(135deg,#7A5C4A,#C8A165);
  border:none; color:#fff; cursor:pointer; position:relative;
  display:flex; align-items:center; justify-content:center; font-size:.85rem;
  transition:transform .18s; box-shadow:0 2px 10px rgba(0,0,0,.45);
}
.mwmp-btn:hover { transform:scale(1.1); }
.mwmp-btn.playing::before {
  content:''; position:absolute; width:36px; height:36px; border-radius:50%;
  border:2px solid rgba(200,161,101,.4); animation:mwmpPulse 1.6s ease-out infinite;
}
@keyframes mwmpPulse { 0%{transform:scale(1);opacity:.7} 100%{transform:scale(1.7);opacity:0} }
.mwmp-info { display:flex; flex-direction:column; }
.mwmp-title { font-family:'Cinzel',serif; font-size:.6rem; letter-spacing:.12em; text-transform:uppercase; color:rgba(200,161,101,.7); white-space:nowrap; }
.mwmp-hint  { font-size:.58rem; color:rgba(245,241,232,.28); white-space:nowrap; max-width:180px; overflow:hidden; text-overflow:ellipsis; }
.mwmp-vol {
  -webkit-appearance:none; appearance:none;
  width:64px; height:3px; border-radius:2px; outline:none; cursor:pointer;
  /* Fallback solid track for browsers that don't support the gradient trick */
  background:rgba(255,255,255,.18);
}
/* WebKit/Blink (Chrome/Safari/Android) */
.mwmp-vol::-webkit-slider-runnable-track {
  height:3px; border-radius:2px;
  background:rgba(255,255,255,.18);
}
.mwmp-vol::-webkit-slider-thumb {
  -webkit-appearance:none; width:12px; height:12px; border-radius:50%;
  background:#C8A165; cursor:pointer; margin-top:-4.5px;
  box-shadow:0 1px 4px rgba(0,0,0,.4);
}
/* Firefox */
.mwmp-vol::-moz-range-track  { height:3px; border-radius:2px; background:rgba(255,255,255,.18); }
.mwmp-vol::-moz-range-progress { height:3px; border-radius:2px; background:#C8A165; }
.mwmp-vol::-moz-range-thumb  { width:12px; height:12px; border-radius:50%; background:#C8A165; cursor:pointer; border:none; box-shadow:0 1px 4px rgba(0,0,0,.4); }
/* Skip / next-track button */
.mwmp-skip {
  width:28px; height:28px; border-radius:50%; flex-shrink:0;
  background:rgba(200,161,101,.15); border:1px solid rgba(200,161,101,.3);
  color:rgba(200,161,101,.85); cursor:pointer; font-size:.72rem;
  display:flex; align-items:center; justify-content:center;
  transition:background .18s, color .18s;
}
.mwmp-skip:hover { background:rgba(200,161,101,.3); color:#E8C98A; }

/* ════════════════════════════════════════════════════════════
   MUSEUM MODAL
   ════════════════════════════════════════════════════════════ */

/* Artwork detail language toggle */
.mw-lang-wrap {
  display:flex; align-items:center; gap:.6rem;
  margin-bottom:1.1rem;
}
.mw-lang-label {
  font-family:'Cinzel',serif; font-size:.7rem; letter-spacing:.18em;
  text-transform:uppercase; color:rgba(200,161,101,.88);
}
.mw-lang-toggle {
  display:inline-flex; align-items:center;
  background:rgba(200,161,101,.12);
  border:1px solid rgba(200,161,101,.45);
  border-radius:2rem; overflow:hidden;
}
.mw-lang-btn {
  background:none; border:none; cursor:pointer;
  padding:.4rem 1rem;
  font-family:'Cinzel',serif; font-size:.78rem; letter-spacing:.1em;
  color:rgba(245,241,232,.85);
  transition:background .2s,color .2s; line-height:1.6;
}
.mw-lang-btn:hover { color:#fff; background:rgba(200,161,101,.15); }
.mw-lang-btn.mw-lang-active {
  background:#C8A165; color:#fff; font-weight:700;
}
.mw-lang-sep { width:1px; height:14px; background:rgba(200,161,101,.4); flex-shrink:0; }

.mw-modal {
  position:fixed; top:0; right:0; bottom:0; left:0; background:rgba(16,8,4,.95); z-index:9500;
  display:none; align-items:center; justify-content:center;
  padding:1.5rem; opacity:0; transition:opacity .32s ease;
  -webkit-backdrop-filter:blur(6px);
  backdrop-filter:blur(6px);
}
.mw-modal.mw-open    { display:flex; opacity:1; }
.mw-modal.mw-closing { opacity:0; }
.mw-modal-inner {
  position:relative; display:flex; gap:2.75rem;
  max-width:1080px; width:100%; max-height:92vh; align-items:flex-start;
}
.mw-modal-close {
  position:absolute; top:-2.75rem; right:0;
  background:none; border:none; color:rgba(245,241,232,.45);
  font-size:1.25rem; cursor:pointer; padding:.4rem .65rem;
  transition:color .2s; display:flex; align-items:center; gap:.4rem;
}
.mw-modal-close:hover { color:rgba(200,161,101,.9); }
.mw-modal-close span { font-size:.68rem; letter-spacing:.1em; font-family:'Cinzel',serif; }
.mw-modal-img-panel { flex:0 0 52%; overflow-y:auto; max-height:92vh; display:flex; flex-direction:column; align-items:center; }
.mw-modal-frame { width:100%; background:linear-gradient(145deg,#9A7E6B,#5C4033,#7A5C4A); padding:12px; box-shadow:0 30px 90px rgba(0,0,0,.85); }
.mw-modal-mat  { background:#EDE8DC; padding:8px; }
.mw-modal-canvas img { width:100%; max-height:62vh; object-fit:contain; display:block; }
.mw-modal-canvas-ph { width:100%; height:260px; background:linear-gradient(135deg,#2C1810,#3D2B1F); display:flex; align-items:center; justify-content:center; font-size:4rem; color:rgba(200,161,101,.22); }
.mw-modal-nav { display:flex; gap:.65rem; margin-top:1.25rem; justify-content:center; align-items:center; }
.mw-modal-nav-btn {
  background:rgba(200,161,101,.1); border:1px solid rgba(200,161,101,.28);
  color:rgba(245,241,232,.7); padding:.48rem 1.1rem; cursor:pointer;
  font-family:'Cinzel',serif; font-size:.65rem; letter-spacing:.12em; text-transform:uppercase;
  transition:all .2s; border-radius:2px;
}
.mw-modal-nav-btn:hover:not(:disabled) { background:rgba(200,161,101,.22); color:#E8C98A; }
.mw-modal-nav-btn:disabled { opacity:.22; cursor:not-allowed; }
.mw-modal-nav-count { font-family:'Cinzel',serif; font-size:.72rem; color:rgba(200,161,101,.75); letter-spacing:.1em; min-width:60px; text-align:center; }
.mw-modal-info { flex:1; overflow-y:auto; max-height:92vh; padding-top:.25rem; }
.mw-modal-eyebrow { font-family:'Cinzel',serif; font-size:.72rem; letter-spacing:.28em; text-transform:uppercase; color:rgba(200,161,101,.88); margin-bottom:.85rem; }
.mw-modal-title { font-family:'Playfair Display',serif; font-size:clamp(1.45rem,2.8vw,2rem); color:#F5F1E8; line-height:1.2; margin-bottom:.45rem; }
.mw-modal-artist { font-family:'Cinzel',serif; font-size:.82rem; letter-spacing:.1em; color:rgba(200,161,101,.95); margin-bottom:1.5rem; }
.mw-modal-div { height:1px; background:linear-gradient(90deg,rgba(200,161,101,.45),transparent); margin-bottom:1.5rem; }
.mw-modal-meta { display:grid; grid-template-columns:1fr 1fr; gap:1.1rem 1.25rem; margin-bottom:1.6rem; }
.mw-modal-meta-item label { display:block; font-family:'Cinzel',serif; font-size:.72rem; letter-spacing:.18em; text-transform:uppercase; color:rgba(200,161,101,.9); margin-bottom:.3rem; }
.mw-modal-meta-item span  { font-size:.95rem; color:rgba(245,241,232,.95); font-weight:600; }
.mw-modal-desc-lbl { font-family:'Cinzel',serif; font-size:.72rem; letter-spacing:.18em; text-transform:uppercase; color:rgba(200,161,101,.9); margin-bottom:.6rem; }
.mw-modal-desc { font-size:.92rem; color:rgba(245,241,232,.88); line-height:1.85; margin-bottom:2rem; }
.mw-modal-actions { display:flex; flex-direction:column; gap:.6rem; }
.mw-modal-btn {
  display:flex; align-items:center; justify-content:center; gap:.5rem;
  padding:.88rem 1.5rem; font-family:'Cinzel',serif; font-size:.82rem; letter-spacing:.12em;
  text-transform:uppercase; cursor:pointer; text-decoration:none;
  transition:all .2s; border-radius:4px; border:none; text-align:center;
}
.mw-modal-btn-primary { background:linear-gradient(135deg,#7A5C4A,#A07842); color:#fff; box-shadow:0 4px 20px rgba(92,64,51,.45); }
.mw-modal-btn-primary:hover { opacity:.9; transform:translateY(-1px); color:#fff; }
.mw-modal-btn-outline { background:transparent; color:rgba(200,161,101,.92); border:1.5px solid rgba(200,161,101,.55); }
.mw-modal-btn-outline:hover { background:rgba(200,161,101,.1); color:#E8C98A; }

/* ── Responsive ──────────────────────────────────────────── */

/* Support dynamic viewport height on modern mobile browsers */
@supports (height: 100dvh) {
  .mw-hall { height:calc(100dvh - 130px); }
}

@media(max-width:820px){
  .mw-canvas img { height:clamp(110px,18vh,190px); max-width:min(24vw,180px); }
  .mw-canvas-ph  { height:clamp(110px,18vh,170px); width:min(24vw,160px); }
  .mw-wall-rail  { gap:48px; padding:0 10vw; }
  .mwcs-char-card{ flex:0 0 88px; }
  .mwcs-char-card img{ height:80px; }
  .mw-modal-inner{ flex-direction:column; overflow-y:auto; max-height:94vh; gap:1.5rem; }
  .mw-modal-img-panel{ flex:none; width:100%; max-height:none; }
  .mw-modal-info{ max-height:none; }
  .mw-modal-canvas img{ max-height:40vh; }
  .mwmp-hint{ display:none; }
  .mwmp-vol{ width:48px; }
  /* Nav arrows — bigger touch targets */
  .mw-nav { width:44px; height:64px; }
}
@media(max-width:520px){
  .mw-hall { height:calc(100vh - 110px); }
  @supports (height: 100dvh) { .mw-hall { height:calc(100dvh - 110px); } }
  .mw-wall-rail { gap:36px; padding:0 7vw; }
  .mw-canvas img { height:clamp(90px,16vh,150px); max-width:min(32vw,155px); }
  .mw-canvas-ph  { height:clamp(90px,16vh,135px); width:min(32vw,140px); }
  .mw-nav { width:40px; height:56px; font-size:1.1rem; }
  .mw-nav-l { left:.4rem; }
  .mw-nav-r { right:.4rem; }
  .mw-char-img { height:clamp(130px,30vh,240px); }
  .mw-modal { padding:.75rem; }
  .mw-modal-close { top:-2.25rem; }
  .mw-modal-meta { grid-template-columns:1fr 1fr; gap:.85rem; }

  /* ── Mobile readability boosts ── */
  .mw-lang-label        { font-size:.72rem; }
  .mw-lang-btn          { font-size:.82rem; padding:.45rem 1.05rem; }
  .mw-modal-eyebrow     { font-size:.75rem; letter-spacing:.2em; margin-bottom:.6rem; }
  .mw-modal-title       { font-size:1.45rem; }
  .mw-modal-artist      { font-size:.85rem; margin-bottom:1.1rem; }
  .mw-modal-meta-item label { font-size:.76rem; letter-spacing:.15em; }
  .mw-modal-meta-item span  { font-size:1rem; }
  .mw-modal-desc-lbl    { font-size:.76rem; }
  .mw-modal-desc        { font-size:.92rem; line-height:1.8; }
  .mw-modal-btn         { font-size:.82rem; padding:.9rem 1.25rem; }
  /* Music player + companion — respect safe-area on notched phones */
  .mwmp {
    right:.75rem;
    bottom:calc(.75rem + env(safe-area-inset-bottom, 0px));
  }
  .mw-companion-btn {
    left:.75rem;
    bottom:calc(4.5rem + env(safe-area-inset-bottom, 0px));
  }
  /* Hint bar */
  #galleryHint { font-size:.65rem; }
}
@media(max-width:360px){
  .mw-hall { height:calc(100vh - 100px); }
  .mw-canvas img { height:clamp(70px,14vh,120px); max-width:min(34vw,130px); }
  .mw-nav { width:34px; height:50px; font-size:1rem; }
  .mwmp-title { display:none; }
  .mwmp-vol  { width:36px; }
}
/* Touch devices — ensure arrows are big enough */
@media(pointer:coarse){
  .mw-nav { min-width:44px; min-height:56px; }
}

/* ── Phones & tablets: detail panel + floating controls ───── */
@media(max-width:820px){
  /* Detail panel: info column and its buttons use the full width */
  .mw-modal-inner { align-items:stretch; }
  .mw-modal-info  { width:100%; padding-bottom:1rem; }
  .mw-modal-close { position:sticky; top:0; align-self:flex-end; z-index:5;
                    background:rgba(16,8,4,.85); border-radius:50px; margin-bottom:-.5rem; }
}
@media(max-width:600px){
  /* Bubble: a bit more compact on phones (width is set by JS to fit) */
  .mw-guide-card  { padding:.6rem .7rem .55rem; bottom:52%; }
  .mw-guide-desc  { font-size:.72rem; line-height:1.5; }
  .mw-guide-eyebrow { font-size:.48rem; letter-spacing:.14em; }

  /* Bottom controls in one tidy row: [companion] ……… [music] — text-size sits above music */
  .mw-companion-btn {
    left:.6rem; bottom:calc(.75rem + env(safe-area-inset-bottom, 0px));
    padding:.35rem .5rem; gap:0;
  }
  .mw-companion-label { display:none; }           /* icon-only: just the companion thumbnail */
  .mw-companion-thumb { width:24px; height:30px; }
  .mwmp { right:.6rem; bottom:calc(.75rem + env(safe-area-inset-bottom, 0px)); padding:.4rem .6rem .4rem .45rem; gap:.5rem; }
  .mwmp-info { display:none; }
  .fs-widget { bottom:calc(4.6rem + env(safe-area-inset-bottom, 0px)) !important; }

  /* Hint bar shorter */
  #galleryHint { font-size:.62rem; }
}
/* Munimuni chat: sit above the music player (bottom-right) on this page,
   with the text-size button above it */
body .lsb-launcher { bottom: calc(5rem + env(safe-area-inset-bottom, 0px)); }
body .lsb-hint     { bottom: calc(10.2rem + env(safe-area-inset-bottom, 0px)); }
body .fs-widget    { bottom: calc(9.9rem + env(safe-area-inset-bottom, 0px)) !important; }
@media(max-width:600px){
  body .lsb-launcher { bottom: calc(4.4rem + env(safe-area-inset-bottom, 0px)); }
  body .lsb-hint     { bottom: calc(9rem + env(safe-area-inset-bottom, 0px)); }
  body .fs-widget    { bottom: calc(8.7rem + env(safe-area-inset-bottom, 0px)) !important; }
}

/* Landscape phones: short screen — smaller companion & paintings */
@media (orientation:landscape) and (max-height:520px){
  .mw-char-img { height:clamp(110px,34vh,170px); }
  .mw-canvas img { height:clamp(80px,26vh,140px); }
  .mw-modal-inner { flex-direction:row; }
  .mw-modal-img-panel { flex:0 0 45%; }
  .mw-modal-close { position:absolute; top:.25rem; right:.25rem; margin:0; }
  .mw-modal-canvas img { max-height:70vh; }
}
</style>

<!-- ── Hero ────────────────────────────────────────────────── -->
<div class="vp-page-hero">
  <div class="container vp-page-hero-content">
    <div class="vp-breadcrumb">
      <a href="<?php echo BASE_URL; ?>">Home</a>
      <i class="fas fa-chevron-right"></i>
      <span>Gallery</span>
    </div>
    <h1>Virtual Gallery</h1>
    <p>An immersive gallery experience of San Juan's finest artworks</p>
  </div>
</div>

<!-- ── Art Walk hint bar ──────────────────────────────────── -->
<div style="background:#fff;border-bottom:1px solid var(--border);padding:.65rem 0;position:sticky;top:70px;z-index:100;">
  <div class="container" style="display:flex;align-items:center;justify-content:flex-end;">
    <div style="font-size:.75rem;color:var(--text-muted);">
      <i class="fas fa-info-circle" style="margin-right:.3rem;"></i>
      <span id="galleryHint">Use arrows or swipe to walk through the gallery</span>
    </div>
  </div>
</div>

<!-- ── Gallery Section ─────────────────────────────────────── -->
<section class="vp-section" id="gallerySection" style="padding:0;">

  <!-- Art Walk is the only view -->
  <div id="galleryMuseum">
    <div class="mw-hall" id="mwHall">

      <!-- Wall area: paintings rail -->
      <div class="mw-wall-area" id="mwWallArea">
        <div class="mw-wall-rail" id="mwWallRail">

          <?php if (!empty($artworks)): ?>
          <?php foreach ($artworks as $i => $aw):
            $imgUrl = $aw['image_url'] ? BASE_URL.htmlspecialchars($aw['image_url'],ENT_QUOTES) : '';
            $awData = [
              'id'         => (int)$aw['artwork_id'],
              'title'      => (string)($aw['title'] ?? ''),
              'artist'     => (string)($aw['artist_name'] ?? 'Unknown Artist'),
              'artist_group' => (string)($aw['contributor_group'] ?? ''),
              'is_community' => !empty($aw['added_by_admin']) && empty($aw['artist_id']),
              'artist_id'  => (int)($aw['artist_id'] ?? 0),
              'image'      => $imgUrl,
              'category'   => (string)($aw['category_name'] ?? ''),
              'medium'     => (string)($aw['medium'] ?? ''),
              'dimensions' => (string)($aw['dimensions'] ?? ''),
              'desc'       => (string)($aw['description'] ?? ''),
              'year'       => !empty($aw['date_created']) ? substr($aw['date_created'],0,4) : '',
              'url'        => BASE_URL.'public/artwork.php?id='.(int)$aw['artwork_id'],
              'artist_url' => ($aw['artist_id']??0) ? BASE_URL.'public/artist.php?id='.(int)$aw['artist_id'] : '',
            ];
            $awJson = htmlspecialchars(json_encode($awData),ENT_QUOTES,'UTF-8');
          ?>
          <div class="mw-wall-piece<?php echo $i===0?' focused':''; ?>"
               data-idx="<?php echo $i; ?>"
               data-artwork="<?php echo $awJson; ?>"
               onclick="mwOpenModal(<?php echo $i; ?>)"
               role="button" tabindex="0"
               aria-label="<?php echo htmlspecialchars($aw['title']); ?>">
            <div class="mw-frame">
              <div class="mw-mat">
                <div class="mw-canvas">
                  <?php if ($imgUrl): ?>
                    <img src="<?php echo $imgUrl; ?>" alt="<?php echo htmlspecialchars($aw['title']); ?>" loading="lazy">
                  <?php else: ?>
                    <div class="mw-canvas-ph"><i class="fas fa-image"></i></div>
                  <?php endif; ?>
                </div>
              </div>
            </div>
            <div class="mw-plaque">
              <div class="mw-plaque-title"><?php echo htmlspecialchars($aw['title']); ?></div>
              <div class="mw-plaque-artist">
                <?php
                $isCommunityArt = !empty($aw['added_by_admin']) && empty($aw['artist_id']);
                echo htmlspecialchars($aw['artist_name'] ?? 'Unknown Artist');
                if ($isCommunityArt && !empty($aw['contributor_group'])):
                ?>
                <span style="display:block;font-size:.68rem;opacity:.8;font-style:italic;margin-top:.1rem;"><?php echo htmlspecialchars($aw['contributor_group']); ?></span>
                <?php endif; ?>
              </div>
              <?php if (!empty($aw['category_name'])): ?>
              <div class="mw-plaque-cat"><?php echo htmlspecialchars($aw['category_name']); ?></div>
              <?php endif; ?>
            </div>
          </div>
          <?php endforeach; ?>
          <?php else: ?>
          <div style="display:flex;align-items:center;justify-content:center;height:100%;width:100vw;">
            <p style="font-family:'Cinzel',serif;font-size:.68rem;letter-spacing:.3em;color:rgba(200,161,101,.3);text-transform:uppercase;">Gallery is being prepared</p>
          </div>
          <?php endif; ?>

        </div><!-- /mw-wall-rail -->
      </div><!-- /mw-wall-area -->

      <!-- Wooden floor -->
      <div class="mw-floor-area">
        <div class="mw-baseboard"></div>
      </div>

      <!-- Walking companion — sits at half the floor height from bottom -->
      <div class="mw-char-walker idle" id="mwCharWalker" style="display:none;">

        <!-- Guide speech bubble — pops up when companion stops at an artwork -->
        <div class="mw-guide-card" id="mwGuideCard">
          <div class="mw-guide-eyebrow"><i class="fas fa-book-open"></i> About this work</div>
          <div class="mw-guide-desc" id="mwGuideDesc"></div>
          <div class="mw-guide-cta">View artwork &rarr;</div>
        </div>

        <div class="mw-char-flip face-right" id="mwCharFlip">
          <img class="mw-char-img" id="mwCharImg" src="" alt="Gallery companion"
               onerror="this.style.display='none';document.getElementById('mwCharFallback').style.display='flex';">
          <div class="mw-char-fallback" id="mwCharFallback" style="display:none;">
            <i class="fas fa-person-walking"></i>
          </div>
        </div>
        <div class="mw-char-shadow"></div>
        <div class="mw-char-label" id="mwCharLabel">ART GUIDE</div>
      </div>

      <!-- Navigation arrows -->
      <button class="mw-nav mw-nav-l" id="mwNavPrev" disabled aria-label="Previous painting">
        <i class="fas fa-chevron-left"></i>
      </button>
      <button class="mw-nav mw-nav-r" id="mwNavNext" aria-label="Next painting">
        <i class="fas fa-chevron-right"></i>
      </button>

      <!-- Counter -->
      <div class="mw-counter" id="mwCounter">1 / <?php echo count($artworks); ?></div>

      <!-- Progress bar -->
      <div class="mw-progress"><div class="mw-progress-fill" id="mwProgressFill"></div></div>

    </div><!-- /mw-hall -->
  </div><!-- /galleryMuseum -->

  <!-- Pagination (outside museum section) -->
  <div class="container">
  <?php if ($totalPages > 1): ?>
  <nav class="vp-pagination" aria-label="Gallery pages" id="galleryPagination">
    <a href="?page=<?php echo max(1,$page-1); ?>" class="vp-page-btn <?php echo $page<=1?'disabled':''; ?>"><i class="fas fa-chevron-left"></i></a>
    <?php for ($p=max(1,$page-2);$p<=min($totalPages,$page+2);$p++): ?>
    <a href="?page=<?php echo $p; ?>" class="vp-page-btn <?php echo $p===$page?'active':''; ?>"><?php echo $p; ?></a>
    <?php endfor; ?>
    <a href="?page=<?php echo min($totalPages,$page+1); ?>" class="vp-page-btn <?php echo $page>=$totalPages?'disabled':''; ?>"><i class="fas fa-chevron-right"></i></a>
  </nav>
  <?php endif; ?>
  </div>

</section>

<?php require_once __DIR__ . '/footer.php'; ?>

<!-- ══ Character Selector Overlay ═══════════════════════════ -->
<div class="mwcs-overlay" id="mwcsOverlay" role="dialog" aria-modal="true">
  <div class="mwcs-card">
    <p class="mwcs-eyebrow">Art Walk &mdash; Lakbay Sining</p>
    <h3 class="mwcs-title">Who walks with you today?</h3>
    <p class="mwcs-sub">Pick a companion — scroll to see all options</p>
    <div class="mwcs-tabs" role="tablist">
      <button class="mwcs-tab active" id="mwcsTabGirl" role="tab" aria-selected="true" onclick="mwcsTab('girl')">Her</button>
      <button class="mwcs-tab"        id="mwcsTabBoy"  role="tab" aria-selected="false" onclick="mwcsTab('boy')">Him</button>
    </div>
    <div class="mwcs-scroll" id="mwcsScroll" role="listbox"></div>
    <button class="mwcs-enter" id="mwcsEnterBtn" onclick="mwcsEnter()" disabled>
      <i class="fas fa-door-open"></i> Enter the Gallery
    </button>
    <button class="mwcs-skip" onclick="mwcsEnter(true)">Browse without a companion</button>
  </div>
</div>

<!-- ══ Companion Switcher ════════════════════════════════════ -->
<button class="mw-companion-btn" id="mwCompanionBtn" onclick="mwShowSelector()">
  <img class="mw-companion-thumb" id="mwCompanionThumb" src="" alt="" style="display:none;"
       onerror="this.style.display='none';document.getElementById('mwCompanionIcon').style.display='flex';">
  <div class="mw-companion-thumb-icon" id="mwCompanionIcon"><i class="fas fa-person-walking"></i></div>
  <span class="mw-companion-label">Change<br>Companion</span>
</button>

<!-- ══ Music Player ══════════════════════════════════════════ -->
<!-- Playlist data for JS -->
<script>
var mwPlaylist = <?php echo json_encode($galleryPlaylist, JSON_HEX_TAG | JSON_HEX_QUOT); ?>;
</script>

<div class="mwmp" id="mwMusicPlayer">
  <!-- No loop attr — JS handles looping through all tracks -->
  <audio id="mwAudio" preload="none">
    <?php if ($_hasMusic): ?>
    <source src="<?php echo htmlspecialchars($galleryPlaylist[0]['src']); ?>" type="audio/mpeg">
    <?php endif; ?>
  </audio>

  <button class="mwmp-btn" id="mwmpBtn" onclick="mwmpToggle()" aria-label="Play/pause">
    <i class="fas fa-play" id="mwmpIcon"></i>
  </button>

  <div class="mwmp-info">
    <span class="mwmp-title" id="mwmpTitle"><?php echo $galleryMusicTitle; ?></span>
    <span class="mwmp-hint" id="mwmpHint"><?php echo $_hasMusic ? 'Click ▶ to play' : 'No music — upload tracks in the admin panel'; ?></span>
  </div>

  <?php if ($_hasMusic && count($galleryPlaylist) > 1): ?>
  <!-- Skip button — only shown when there are multiple tracks -->
  <button class="mwmp-skip" id="mwmpSkip" onclick="mwmpNext()" aria-label="Next track" title="Next track">
    <i class="fas fa-forward-step"></i>
  </button>
  <?php endif; ?>

  <input type="range" class="mwmp-vol" id="mwmpVol" min="0" max="1" step="0.05" value="0.4"
         aria-label="Volume" oninput="mwmpVolume(this.value)">
</div>

<!-- ══ Museum Modal ══════════════════════════════════════════ -->
<div class="mw-modal" id="mwModal" role="dialog" aria-modal="true">
  <div class="mw-modal-inner">
    <button class="mw-modal-close" id="mwModalClose"><i class="fas fa-xmark"></i><span>Close</span></button>
    <div class="mw-modal-img-panel">
      <div class="mw-modal-frame"><div class="mw-modal-mat"><div class="mw-modal-canvas">
        <img id="mwModalImg" src="" alt="" style="display:none;">
        <div id="mwModalImgPh" class="mw-modal-canvas-ph" style="display:none;"><i class="fas fa-image"></i></div>
      </div></div></div>
      <div class="mw-modal-nav">
        <button class="mw-modal-nav-btn" id="mwModalPrev"><i class="fas fa-chevron-left"></i> Prev</button>
        <span class="mw-modal-nav-count" id="mwModalCount"></span>
        <button class="mw-modal-nav-btn" id="mwModalNext">Next <i class="fas fa-chevron-right"></i></button>
      </div>
    </div>
    <div class="mw-modal-info">
      <!-- Language toggle — artwork detail only -->
      <div class="mw-lang-wrap">
        <span class="mw-lang-label">🌐 Wika / Language</span>
        <div class="mw-lang-toggle" role="group" aria-label="Wika / Language">
          <button class="mw-lang-btn mw-lang-active" data-mlang="en"  onclick="mwSetLang('en')">EN</button>
          <div class="mw-lang-sep"></div>
          <button class="mw-lang-btn" data-mlang="fil" onclick="mwSetLang('fil')">🇵🇭 FIL</button>
        </div>
      </div>

      <div class="mw-modal-eyebrow" id="mwModalCat"></div>
      <h2 class="mw-modal-title" id="mwModalTitle"></h2>
      <div class="mw-modal-artist" id="mwModalArtist"></div>
      <div class="mw-modal-div"></div>
      <div class="mw-modal-meta">
        <div class="mw-modal-meta-item"><label class="mw-lbl" data-en="Medium"      data-fil="Midyum">Medium</label><span id="mwModalMedium">—</span></div>
        <div class="mw-modal-meta-item"><label class="mw-lbl" data-en="Year"        data-fil="Taon">Year</label><span id="mwModalYear">—</span></div>
        <div class="mw-modal-meta-item"><label class="mw-lbl" data-en="Dimensions"  data-fil="Sukat">Dimensions</label><span id="mwModalDims">—</span></div>
        <div class="mw-modal-meta-item"><label class="mw-lbl" data-en="Collection"  data-fil="Koleksyon">Collection</label><span>San Juan, Batangas</span></div>
      </div>
      <div id="mwModalDescRow" style="display:none;margin-bottom:1.75rem;">
        <div class="mw-modal-desc-lbl mw-lbl" data-en="About this work" data-fil="Tungkol sa Obra">About this work</div>
        <div class="mw-modal-desc" id="mwModalDesc"></div>
      </div>
      <div class="mw-modal-actions">
        <a href="#" id="mwModalBtnDetail" class="mw-modal-btn mw-modal-btn-primary mw-lbl" data-en="View Full Details" data-fil="Tingnan ang Buong Detalye"><i class="fas fa-expand"></i> View Full Details</a>
        <a href="#" id="mwModalBtnArtist" class="mw-modal-btn mw-modal-btn-outline mw-lbl" data-en="View Artist Profile" data-fil="Tingnan ang Profile ng Artista" style="display:none;"><i class="fas fa-user"></i> View Artist Profile</a>
      </div>
    </div>
  </div>
</div>

<script>
/* ══════════════════════════════════════════════════════════
   Art Walk — always on, initialise music + companion
   ══════════════════════════════════════════════════════════ */
(function(){
  var player  = document.getElementById('mwMusicPlayer');
  var compBtn = document.getElementById('mwCompanionBtn');
  if (player)  player.style.display  = 'flex';
  if (compBtn) compBtn.style.display = 'flex';

  // Restore saved companion
  var saved = localStorage.getItem('mwCompanion');
  if (saved) {
    try {
      var p = JSON.parse(saved);
      if (p && p.g && typeof p.i === 'number') {
        mwApplyCompanion(p.g, p.i);
        mwUpdateCompanionBtn(p.g, p.i);
      }
    } catch(e){}
  }

  // Start wall at first painting
  requestAnimationFrame(function(){ mwResetToStart(); });
})();


/* ══════════════════════════════════════════════════════════
   Art Walk — Continuous Museum Wall Navigation
   ══════════════════════════════════════════════════════════ */
var mwNavPrev   = document.getElementById('mwNavPrev');
var mwNavNext   = document.getElementById('mwNavNext');
var mwCounterEl = document.getElementById('mwCounter');
var mwFillEl    = document.getElementById('mwProgressFill');
var mwWalker    = document.getElementById('mwCharWalker');
var mwFlip      = document.getElementById('mwCharFlip');
var mwHall      = document.getElementById('mwHall');
var mwWallRail  = document.getElementById('mwWallRail');

var mwArtItems  = Array.from(document.querySelectorAll('.mw-wall-piece'));
var mwCurrent   = -1; // -1 = entrance (empty wall, no guide)
var mwAnimating = false;

function mwResetToStart() {
  mwCurrent = -1;
  requestAnimationFrame(function(){ mwScrollTo(-1, true); });
}

function mwScrollTo(idx, instant) {
  idx = Math.max(-1, Math.min(mwArtItems.length - 1, idx));
  mwCurrent = idx;

  // ── Entrance state: natural rail position, companion at far left ──
  if (idx === -1) {
    if (mwWallRail) {
      if (instant) {
        mwWallRail.style.transition = 'none';
        mwWallRail.style.transform  = 'translateX(0)';
        requestAnimationFrame(function(){ mwWallRail.style.transition = ''; });
      } else {
        mwWallRail.style.transform = 'translateX(0)';
      }
    }
    mwArtItems.forEach(function(el){ el.classList.remove('focused'); });
    mwUpdateUI();
    mwUpdateWalkerPosition(instant);
    return;
  }

  if (!mwWallRail || !mwArtItems.length) { mwUpdateUI(); return; }

  var piece = mwArtItems[idx];
  if (!piece) return;

  // Focus paintings at 22%→78% — same feel as before but with visible
  // empty wall at both ends so the gallery has entrance/exit breathing room
  var _prog = mwArtItems.length > 1 ? idx / (mwArtItems.length - 1) : 0.5;
  var anchorX = (0.22 + _prog * 0.56) * window.innerWidth - piece.offsetWidth / 2;
  var tx = anchorX - piece.offsetLeft;

  // Clamp: no positive shift (can't scroll right past natural start)
  // and no shift past the right end of the rail
  var railW = mwWallRail.offsetWidth;
  var minTx = -(railW - window.innerWidth + 100);
  tx = Math.max(minTx, Math.min(0, tx));

  if (instant) {
    mwWallRail.style.transition = 'none';
    mwWallRail.style.transform  = 'translateX(' + tx + 'px)';
    requestAnimationFrame(function(){ mwWallRail.style.transition = ''; });
  } else {
    mwWallRail.style.transform = 'translateX(' + tx + 'px)';
  }

  // Update focused highlight
  mwArtItems.forEach(function(el, i){
    el.classList.toggle('focused', i === mwCurrent);
  });

  mwUpdateUI();
  mwUpdateWalkerPosition(instant);
}

/* ── Guide speech bubble ─────────────────────────────────── */
var mwGuideTimer = null;

/* Companion always tracks mwCurrent exactly after DOM settle */
function mwFindFrontArtwork() {
  return mwCurrent;
}

function mwShowGuideCard() {
  clearTimeout(mwGuideTimer);
  if (mwCurrent === -1) return; // no guide in entrance — companion is in empty wall space
  mwGuideTimer = setTimeout(function() {
    var card    = document.getElementById('mwGuideCard');
    var walker  = document.getElementById('mwCharWalker');
    if (!card || !walker || walker.style.display === 'none') return;

    // Use the artwork the companion is physically in front of, not mwCurrent
    var frontIdx = mwFindFrontArtwork();
    var piece = mwArtItems[frontIdx];
    if (!piece) return;
    var aw;
    try { aw = JSON.parse(piece.dataset.artwork); } catch(e) { return; }
    if (!aw) return;

    // Populate description only (title/artist already on the plaque below the painting)
    var d = document.getElementById('mwGuideDesc');
    if (d) {
      var desc = (aw.desc || '').trim();
      if (desc) {
        d.textContent = desc.length > 150 ? desc.slice(0, 147) + '…' : desc;
        d.className = 'mw-guide-desc';
      } else {
        d.textContent = 'No description provided for this artwork.';
        d.className = 'mw-guide-desc no-desc';
      }
    }

    // Put the card on whichever side of the companion has more room, and
    // shrink it to fit so it never runs off the screen on phones.
    // Uses the walker's *target* position (it may still be sliding there).
    var hallW   = (mwHall ? mwHall.offsetWidth : window.innerWidth) || window.innerWidth;
    var walkerL = (parseFloat(mwWalker.style.left) || 0) / 100 * hallW;
    var walkerW = mwWalker.offsetWidth || 80;
    var gap     = 18; // arrow + breathing room
    var spaceR  = hallW - (walkerL + walkerW) - gap - 8;
    var spaceL  = walkerL - gap - 8;
    var useLeft = spaceL > spaceR;
    card.classList.toggle('mw-guide-left', useLeft);
    card.style.width = Math.round(Math.max(110, Math.min(195, useLeft ? spaceL : spaceR))) + 'px';

    // Shorter excerpt when the card is narrow
    if (d && (aw.desc || '').trim()) {
      var max = parseInt(card.style.width, 10) < 160 ? 90 : 150;
      var full = aw.desc.trim();
      d.textContent = full.length > max ? full.slice(0, max - 3) + '…' : full;
    }

    // Open the artwork modal (same as clicking the painting directly)
    card.onclick = function() { mwOpenModal(frontIdx); };

    card.classList.add('mw-guide-visible');
  }, 300); // show guide quickly — companion slides with the card so it always looks right
}

function mwHideGuideCard() {
  clearTimeout(mwGuideTimer);
  var card = document.getElementById('mwGuideCard');
  if (card) { card.classList.remove('mw-guide-visible'); card.classList.remove('mw-guide-left'); }
}

/* ── Companion position: entrance = far left, artworks = aligned with painting ── */
function mwUpdateWalkerPosition(instant) {
  if (!mwWalker || mwWalker.style.display === 'none') return;
  var total = mwArtItems.length;
  if (total <= 0) return;

  var leftPct;
  if (mwCurrent === -1) {
    // Entrance: companion stands in the empty wall before painting 1
    leftPct = 5;
  } else {
    var progress = total > 1 ? mwCurrent / (total - 1) : 0.5;
    var paintingCenterPct  = 22 + progress * 56;
    var hallW = (mwHall ? mwHall.offsetWidth : window.innerWidth) || window.innerWidth;
    var companionHalfPct   = (mwWalker.offsetWidth / 2) / hallW * 100;
    leftPct = Math.max(8, Math.min(94, paintingCenterPct - companionHalfPct));
  }

  if (instant) {
    var prev = mwWalker.style.transition;
    mwWalker.style.transition = 'none';
    mwWalker.style.left = leftPct + '%';
    requestAnimationFrame(function(){
      requestAnimationFrame(function(){ mwWalker.style.transition = prev; });
    });
  } else {
    mwWalker.style.left = leftPct + '%';
  }
}

function mwNavigate(dir) {
  if (mwAnimating) return;
  var next = mwCurrent + dir;
  if (next < -1 || next >= mwArtItems.length) return;

  mwHideGuideCard(); // hide bubble the moment we start moving

  mwAnimating = true;

  // Lock navigation for 1.6 s total from afterScroll:
  // companion finishes sliding at ~1.1 s, guide shows at ~0.3 s,
  // so guide is visible for at least ~1.3 s before next nav is allowed.
  if (mwWalker && mwWalker.style.display !== 'none') {
    mwStartWalk(dir, function(){
      mwScrollTo(next);
      setTimeout(function(){ mwAnimating = false; }, 1600);
    });
  } else {
    mwScrollTo(next);
    setTimeout(function(){ mwAnimating = false; }, 1600);
  }
}

function mwUpdateUI() {
  if (mwNavPrev) mwNavPrev.disabled = (mwCurrent <= -1);
  if (mwNavNext) mwNavNext.disabled = (mwCurrent >= mwArtItems.length - 1);

  if (mwCounterEl) {
    if (mwCurrent === -1) {
      mwCounterEl.textContent = '→ Press to begin';
    } else if (!mwArtItems.length) {
      mwCounterEl.textContent = 'No artworks';
    } else {
      mwCounterEl.textContent = (mwCurrent + 1) + ' / ' + mwArtItems.length;
    }
  }

  if (mwFillEl) {
    var pct = (mwCurrent >= 0 && mwArtItems.length > 1)
      ? Math.round(mwCurrent / (mwArtItems.length - 1) * 100) : 0;
    mwFillEl.style.width = pct + '%';
  }

  if (mwWalker) {
    setTimeout(function(){ mwWalker.classList.add('idle'); }, 1100);
  }

  // Show guide card after companion arrives at the artwork
  mwShowGuideCard();
}

/* ── Character walk animation ────────────────────────────── */
function mwStartWalk(dir, afterScroll) {
  if (!mwWalker || !mwFlip) { afterScroll && afterScroll(); return; }
  mwWalker.classList.remove('idle');
  // Face direction of travel
  mwFlip.classList.toggle('face-right', dir > 0);
  mwFlip.classList.toggle('face-left',  dir < 0);
  // After brief walk pose, scroll wall then return to idle
  setTimeout(function(){
    afterScroll && afterScroll();
    setTimeout(function(){
      mwFlip.classList.add('face-right');
      mwFlip.classList.remove('face-left');
    }, 600);
  }, 360);
}

/* ── Keyboard navigation ─────────────────────────────────── */
document.addEventListener('keydown', function(e){
  var modal = document.getElementById('mwModal');
  if (modal && modal.classList.contains('mw-open')) return;
  if (document.getElementById('galleryMuseum').style.display === 'none') return;
  if (e.key === 'ArrowRight') { e.preventDefault(); mwNavigate(1); }
  if (e.key === 'ArrowLeft')  { e.preventDefault(); mwNavigate(-1); }
});

/* ── Wire nav buttons ────────────────────────────────────── */
if (mwNavPrev) mwNavPrev.addEventListener('click', function(){ mwNavigate(-1); });
if (mwNavNext) mwNavNext.addEventListener('click', function(){ mwNavigate(1);  });

/* ── Keyboard on wall pieces ─────────────────────────────── */
document.querySelectorAll('.mw-wall-piece').forEach(function(el, i){
  el.addEventListener('keydown', function(e){
    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); mwOpenModal(i); }
  });
});

/* ── Touch swipe support ─────────────────────────────────── */
(function(){
  var tx0 = 0;
  var hall = document.getElementById('mwHall');
  if (!hall) return;
  hall.addEventListener('touchstart', function(e){ tx0 = e.touches[0].clientX; }, {passive:true});
  hall.addEventListener('touchend',   function(e){
    var dx = e.changedTouches[0].clientX - tx0;
    if (Math.abs(dx) > 55) mwNavigate(dx < 0 ? 1 : -1);
  });
})();


/* ══════════════════════════════════════════════════════════
   Character Selector
   ══════════════════════════════════════════════════════════ */
/* Companions loaded from database (admin-managed) */
var mwCharSrc = <?php
    $jsCompanions = [];
    foreach ($_companions as $gender => $list) {
        $jsCompanions[$gender] = array_map(function($c){ return $c['src']; }, $list);
    }
    echo json_encode($jsCompanions, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
?>;
var mwSel = { g: 'girl', i: -1 };

function mwcsRenderScroll(gender) {
  var scroll = document.getElementById('mwcsScroll');
  if (!scroll) return;
  var chars = mwCharSrc[gender] || [];
  scroll.innerHTML = '';
  if (!chars.length) {
    scroll.innerHTML = '<div class="mwcs-scroll-empty"><i class="fas fa-image" style="font-size:2rem"></i><span>No characters available</span></div>';
    return;
  }
  chars.forEach(function(src, i){
    var card = document.createElement('button');
    card.className = 'mwcs-char-card';
    card.dataset.g = gender; card.dataset.i = i;
    card.setAttribute('role','option');
    card.onclick = function(){ mwcsPickChar(gender, i); };
    var img = document.createElement('img');
    img.src = src; img.alt = 'Character '+(i+1);
    img.onerror = function(){
      this.style.display='none';
      var ico = document.createElement('div');
      ico.className='mwcs-char-icon';
      ico.innerHTML = gender==='girl' ? '<i class="fas fa-person-dress"></i>' : '<i class="fas fa-person"></i>';
      card.insertBefore(ico, card.querySelector('.mwcs-char-num'));
    };
    var num = document.createElement('span');
    num.className='mwcs-char-num'; num.textContent='#'+(i+1);
    card.appendChild(img); card.appendChild(num);
    if (mwSel.g === gender && mwSel.i === i) card.classList.add('selected');
    scroll.appendChild(card);
  });
}

function mwcsTab(gender) {
  mwSel.g = gender; mwSel.i = -1;
  document.getElementById('mwcsTabGirl').classList.toggle('active', gender==='girl');
  document.getElementById('mwcsTabBoy').classList.toggle('active',  gender==='boy');
  document.getElementById('mwcsTabGirl').setAttribute('aria-selected', gender==='girl'?'true':'false');
  document.getElementById('mwcsTabBoy').setAttribute('aria-selected',  gender==='boy'?'true':'false');
  mwcsRenderScroll(gender);
  document.getElementById('mwcsEnterBtn').disabled = true;
}

function mwcsPickChar(gender, idx) {
  mwSel.g = gender; mwSel.i = idx;
  document.querySelectorAll('.mwcs-char-card').forEach(function(c){
    c.classList.toggle('selected', c.dataset.g===gender && parseInt(c.dataset.i)===idx);
  });
  document.getElementById('mwcsEnterBtn').disabled = false;
}

function mwShowSelector() {
  var raw = localStorage.getItem('mwCompanion');
  if (raw) {
    try { var p=JSON.parse(raw); if(p&&p.g){mwSel.g=p.g;mwSel.i=typeof p.i==='number'?p.i:-1;} } catch(e){}
  }
  var g = mwSel.g || 'girl';
  document.getElementById('mwcsTabGirl').classList.toggle('active', g==='girl');
  document.getElementById('mwcsTabBoy').classList.toggle('active',  g==='boy');
  document.getElementById('mwcsTabGirl').setAttribute('aria-selected', g==='girl'?'true':'false');
  document.getElementById('mwcsTabBoy').setAttribute('aria-selected',  g==='boy'?'true':'false');
  mwcsRenderScroll(g);
  document.getElementById('mwcsEnterBtn').disabled = (mwSel.i < 0);

  // Step 1: display:flex so layout works, then step 2: fade in via class
  var overlay = document.getElementById('mwcsOverlay');
  overlay.style.opacity = '0';
  overlay.style.display = 'flex';
  requestAnimationFrame(function(){
    requestAnimationFrame(function(){
      overlay.style.opacity = '';
      overlay.classList.add('mwcs-open');
    });
  });
  document.body.style.overflow = 'hidden';
}

// Close overlay on Escape key or clicking the dark backdrop
document.addEventListener('keydown', function(e){
  var overlay = document.getElementById('mwcsOverlay');
  if (e.key === 'Escape' && overlay && overlay.classList.contains('mwcs-open')) {
    mwcsEnter(true);
  }
});
document.getElementById('mwcsOverlay').addEventListener('click', function(e){
  if (e.target === this) mwcsEnter(true);
});

function mwcsEnter(skip) {
  var overlay = document.getElementById('mwcsOverlay');
  overlay.classList.remove('mwcs-open');
  overlay.style.opacity = '0';
  setTimeout(function(){
    overlay.style.display = 'none';   /* fully remove from hit-testing */
    overlay.style.opacity = '';
  }, 380);
  document.body.style.overflow = '';
  if (skip || mwSel.i < 0) {
    if (mwHall) mwHall.classList.add('no-companion');
    if (mwWalker) mwWalker.style.display = 'none';
    localStorage.removeItem('mwCompanion');
    mwUpdateCompanionBtn(null,-1);
  } else {
    localStorage.setItem('mwCompanion', JSON.stringify({g:mwSel.g,i:mwSel.i}));
    mwApplyCompanion(mwSel.g, mwSel.i);
    mwUpdateCompanionBtn(mwSel.g, mwSel.i);
    if (mwHall) mwHall.classList.remove('no-companion');
    if (mwWalker) mwWalker.style.display = '';
  }
}

function mwApplyCompanion(gender, idx) {
  var chars = mwCharSrc[gender] || [];
  var src   = chars[idx] || '';
  var img   = document.getElementById('mwCharImg');
  var fb    = document.getElementById('mwCharFallback');
  var lbl   = document.getElementById('mwCharLabel');
  if (img) {
    img.src = src; img.style.display = src ? 'block' : 'none';
    if (fb) fb.style.display = src ? 'none' : 'flex';
  }
  if (mwWalker) {
    mwWalker.style.display = src ? '' : 'none';
    // Snap companion to the correct position for current artwork (no slide)
    if (src) mwUpdateWalkerPosition(true);
  }
  if (lbl) lbl.textContent = 'ART GUIDE';
}

function mwUpdateCompanionBtn(gender, idx) {
  var thumb = document.getElementById('mwCompanionThumb');
  var icon  = document.getElementById('mwCompanionIcon');
  if (!thumb||!icon) return;
  var src = (gender&&mwCharSrc[gender]&&idx>=0) ? mwCharSrc[gender][idx]||'' : '';
  if (src) { thumb.src=src; thumb.style.display='block'; icon.style.display='none'; }
  else     { thumb.style.display='none'; icon.style.display='flex'; }
}

// Restore on page load — default to girl-1 when nothing is saved
(function(){
  var raw = localStorage.getItem('mwCompanion');
  if (!raw) {
    // First visit: default companion is girl-1
    mwSel.g = 'girl'; mwSel.i = 0;
    mwApplyCompanion('girl', 0);
    mwUpdateCompanionBtn('girl', 0);
    return;
  }
  try {
    var p = JSON.parse(raw);
    if (p&&p.g&&typeof p.i==='number'&&p.i>=0) {
      mwSel.g=p.g; mwSel.i=p.i;
      mwApplyCompanion(p.g,p.i);
      mwUpdateCompanionBtn(p.g,p.i);
    }
  } catch(e){}
})();


/* ══════════════════════════════════════════════════════════
   Music Player
   ══════════════════════════════════════════════════════════ */
/* ── Music Player — Playlist with loop ───────────────────── */
var mwAudio      = null;
var mwPlaying    = false;
var mwTrackIndex = 0;   // current track index in mwPlaylist

function mwmpInit() {
  mwAudio = document.getElementById('mwAudio');
  var vol = parseFloat(localStorage.getItem('mwVol') || '0.4');
  if (mwAudio) mwAudio.volume = vol;
  var s = document.getElementById('mwmpVol');
  if (s) {
    s.value = vol;
    var pct = Math.round(vol * 100);
    s.style.background = 'linear-gradient(90deg,#C8A165 ' + pct + '%,rgba(255,255,255,.18) ' + pct + '%)';
  }

  if (mwAudio && mwPlaylist.length > 0) {
    // When a track finishes, auto-advance to next (loops back to 0)
    mwAudio.addEventListener('ended', function() { mwmpNext(); });
    mwAudio.addEventListener('error', function() {
      document.getElementById('mwmpHint').textContent = 'Audio unavailable — try next track';
    });
    mwUpdateDisplay();
  }
}

/* Load a specific track index and (optionally) auto-play */
function mwLoadTrack(index, autoplay) {
  if (!mwAudio || mwPlaylist.length === 0) return;
  mwTrackIndex = ((index % mwPlaylist.length) + mwPlaylist.length) % mwPlaylist.length;
  mwAudio.src = mwPlaylist[mwTrackIndex].src;
  mwAudio.load();
  mwUpdateDisplay();
  if (autoplay) mwmpPlay();
}

/* Advance to next track (loops) */
function mwmpNext() {
  mwLoadTrack(mwTrackIndex + 1, true);
}

/* Update title + hint */
function mwUpdateDisplay() {
  var titleEl = document.getElementById('mwmpTitle');
  var hintEl  = document.getElementById('mwmpHint');
  if (titleEl && mwPlaylist[mwTrackIndex]) {
    titleEl.textContent = mwPlaylist[mwTrackIndex].title;
  }
  if (hintEl && mwPlaylist.length > 1) {
    hintEl.textContent = 'Track ' + (mwTrackIndex + 1) + ' of ' + mwPlaylist.length;
  }
}

function mwmpToggle() { mwPlaying ? mwmpPause() : mwmpPlay(); }

function mwmpPlay() {
  if (!mwAudio) return;
  mwAudio.play().then(function() {
    mwPlaying = true;
    document.getElementById('mwmpIcon').className = 'fas fa-pause';
    document.getElementById('mwmpBtn').classList.add('playing');
    if (mwPlaylist.length === 1) {
      document.getElementById('mwmpHint').textContent = 'Now playing…';
    }
  }).catch(function() {
    document.getElementById('mwmpHint').textContent = 'Music file not found';
  });
}

function mwmpPause() {
  if (!mwAudio || !mwPlaying) return;
  mwAudio.pause();
  mwPlaying = false;
  var icon = document.getElementById('mwmpIcon');
  var btn  = document.getElementById('mwmpBtn');
  if (icon) icon.className = 'fas fa-play';
  if (btn)  btn.classList.remove('playing');
}

function mwmpVolume(val) {
  var v = parseFloat(val);
  if (mwAudio) mwAudio.volume = v;
  localStorage.setItem('mwVol', v);
  var s = document.getElementById('mwmpVol');
  if (s) {
    /* Drive the filled track with a gradient on the element itself —
       CSS custom-property painting is unreliable on Android Chrome */
    var pct = Math.round(v * 100);
    s.style.background = 'linear-gradient(90deg,#C8A165 ' + pct + '%,rgba(255,255,255,.18) ' + pct + '%)';
  }
}

mwmpInit();


/* ══════════════════════════════════════════════════════════
   Museum Modal
   ══════════════════════════════════════════════════════════ */
(function(){
  var mwData = [];
  document.querySelectorAll('.mw-wall-piece').forEach(function(el){
    try{ mwData.push(JSON.parse(el.dataset.artwork)); } catch(e){ mwData.push(null); }
  });

  var modal      = document.getElementById('mwModal');
  var curIdx = 0;

  function renderModal(idx) {
    var aw = mwData[idx]; if(!aw) return; curIdx=idx;
    var img=document.getElementById('mwModalImg'), ph=document.getElementById('mwModalImgPh');
    if(aw.image){ img.src=aw.image; img.alt=aw.title||''; img.style.display='block'; if(ph) ph.style.display='none'; }
    else        { img.style.display='none'; if(ph) ph.style.display='flex'; }
    var f=function(id,v){ var el=document.getElementById(id); if(el) el.textContent=v||''; };
    f('mwModalTitle', aw.title);
    f('mwModalArtist', aw.artist ? '— '+aw.artist : '');
    f('mwModalCat',    aw.category);
    f('mwModalMedium', aw.medium||'—');
    f('mwModalDims',   aw.dimensions||'—');
    f('mwModalYear',   aw.year||'—');
    var dr=document.getElementById('mwModalDescRow'), dv=document.getElementById('mwModalDesc');
    if(aw.desc&&aw.desc.trim()){ if(dv) dv.textContent=aw.desc; if(dr) dr.style.display='block'; }
    else { if(dr) dr.style.display='none'; }
    var bd=document.getElementById('mwModalBtnDetail'), ba=document.getElementById('mwModalBtnArtist');
    if(bd) bd.href=aw.url||'#';
    if(ba){ if(aw.artist_url){ba.href=aw.artist_url;ba.style.display='flex';}else{ba.style.display='none';} }
    var cnt=document.getElementById('mwModalCount'); if(cnt) cnt.textContent=(idx+1)+' / '+mwData.length;
    var prev=document.getElementById('mwModalPrev'),next=document.getElementById('mwModalNext');
    if(prev) prev.disabled=(idx<=0); if(next) next.disabled=(idx>=mwData.length-1);
  }

  function openModal(idx) {
    renderModal(idx);
    modal.style.display='flex';
    requestAnimationFrame(function(){ requestAnimationFrame(function(){ modal.classList.add('mw-open'); }); });
    document.body.style.overflow='hidden';
  }
  function closeModal() {
    modal.classList.add('mw-closing'); modal.classList.remove('mw-open');
    setTimeout(function(){ modal.classList.remove('mw-closing'); modal.style.display='none';
      document.body.style.overflow=''; document.getElementById('mwModalImg').src=''; },340);
  }

  window.mwOpenModal = openModal;
  var cl=document.getElementById('mwModalClose'); if(cl) cl.addEventListener('click',closeModal);
  if(modal) modal.addEventListener('click',function(e){ if(e.target===modal) closeModal(); });
  var pv=document.getElementById('mwModalPrev'), nx=document.getElementById('mwModalNext');
  if(pv) pv.addEventListener('click',function(){ if(curIdx>0) renderModal(curIdx-1); });
  if(nx) nx.addEventListener('click',function(){ if(curIdx<mwData.length-1) renderModal(curIdx+1); });
  document.addEventListener('keydown',function(e){
    if(!modal||!modal.classList.contains('mw-open')) return;
    if(e.key==='Escape')     closeModal();
    if(e.key==='ArrowLeft'  && curIdx>0)               renderModal(curIdx-1);
    if(e.key==='ArrowRight' && curIdx<mwData.length-1) renderModal(curIdx+1);
  });
})();

/* ── Artwork Detail Language Toggle ──────────────────────── */
(function(){
  var mwLang = localStorage.getItem('mwDetailLang') || 'en';

  function applyModalLang(lang) {
    mwLang = lang;
    localStorage.setItem('mwDetailLang', lang);

    /* swap label text via data-en / data-fil */
    document.querySelectorAll('.mw-lbl').forEach(function(el) {
      var txt = el.getAttribute('data-' + lang);
      if (!txt) return;
      /* preserve inner icon if any */
      var icon = el.querySelector('i');
      if (icon) {
        el.childNodes.forEach(function(n){ if(n.nodeType===3) n.textContent=' '; });
        /* set text after icon */
        var nodes = Array.from(el.childNodes);
        var lastText = nodes.filter(function(n){ return n.nodeType===3; }).pop();
        if (lastText) lastText.textContent = ' ' + txt;
        else el.appendChild(document.createTextNode(' ' + txt));
      } else {
        el.textContent = txt;
      }
    });

    /* update toggle button states */
    document.querySelectorAll('.mw-lang-btn').forEach(function(btn){
      btn.classList.toggle('mw-lang-active', btn.getAttribute('data-mlang') === lang);
    });
  }

  window.mwSetLang = function(lang) { applyModalLang(lang); };

  /* Apply on page load so saved preference is remembered */
  document.addEventListener('DOMContentLoaded', function(){ applyModalLang(mwLang); });
})();
</script>
