<?php
/**
 * Munimuni — Lakbay Sining's chat companion (FAQ chatbot endpoint)
 * "Muni-muni" is Filipino for quiet reflection; Munimuni invites visitors to
 * pause and ponder the art of San Juan, Batangas.
 *
 * POST JSON { message: string, lang: "auto"|"en"|"fil", topic?: string }
 *   → JSON { reply, links:[{label,url}], chips:[{id,label}], image?:{src,alt,href}, lang }
 *
 * Free and self-contained: matches the question against the FAQ topics in
 * includes/chatbot-knowledge.php (English + Filipino, tolerant of typos),
 * adds live data from the database (events, news, counts, contact info),
 * and can look up artworks/artists by name. No external AI service is used.
 * Questions are logged anonymously so admins can see what visitors ask.
 */

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['error' => 'POST only']));
}

$in      = json_decode(file_get_contents('php://input'), true) ?: [];
$message = trim(mb_substr((string)($in['message'] ?? ''), 0, 300));
$langPref = in_array($in['lang'] ?? 'auto', ['auto', 'en', 'fil'], true) ? ($in['lang'] ?? 'auto') : 'auto';
$topicReq = preg_replace('/[^a-z_]/', '', (string)($in['topic'] ?? ''));   // tapped suggestion chip

/* ── Gentle rate limit: 40 messages per 5 minutes per visitor session ── */
$now = time();
$_SESSION['lsb_hits'] = array_values(array_filter($_SESSION['lsb_hits'] ?? [], function ($t) use ($now) { return $t > $now - 300; }));
if (count($_SESSION['lsb_hits']) >= 40) {
    exit(json_encode(['reply' => "Let's slow down and muni-muni for a moment 🌿 — please wait a little before your next question. / Dahan-dahan lang muna 🌿 — maghintay sandali bago magtanong ulit.", 'links' => [], 'chips' => [], 'lang' => 'en'], JSON_UNESCAPED_UNICODE));
}
$_SESSION['lsb_hits'][] = $now;

$KB = require __DIR__ . '/../includes/chatbot-knowledge.php';

/* ═══ Text helpers ═══════════════════════════════════════════════════ */

function lsbNormalize(string $s): string {
    $s = mb_strtolower($s, 'UTF-8');
    $s = strtr($s, ['ñ' => 'n', 'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', '’' => "'"]);
    $s = preg_replace("/[^a-z0-9' -]+/u", ' ', $s);
    $s = str_replace(['-', "'"], [' ', ''], $s);
    return trim(preg_replace('/\s+/', ' ', $s));
}

// Words that carry no topic meaning (English + Filipino)
const LSB_STOP = ['the','a','an','is','are','am','i','me','my','you','your','to','of','in','on','for','and','or','it','this','that','do','does','can','could','would','how','what','please','pls','plz','po','ba','ang','ng','na','sa','mga','ko','mo','ka','ako','ikaw','si','ni','kay','at','ay','yung','yong','lang','naman','din','rin','pa','eh','ano','paano','pano','pwede','puwede','may','meron','gusto','want','need','know','tell','about','there','any','be','with','from','i m','im'];

// Markers that a message is in Filipino/Taglish
const LSB_FIL = ['ano','paano','pano','saan','nasaan','kailan','sino','bakit','ilan','magkano','pwede','puwede','po','ba','ang','ng','mga','sa','ko','mo','ako','ikaw','naman','lang','yung','gusto','kailangan','mag','nakalimutan','salamat','kumusta','kamusta','opo','hindi','wala','meron','paki','sige','talaga','dito','iyan','ito','yan','gaano','katagal','bago','para','bilang','kung','nang','dahil','kasi','pero','nga','ho','alin','nasa','akin','namin','natin','sila','siya','iyon','doon','sumali','maging','gumawa','tayo','kami','kayo','naman','sana','paki'];

function lsbDetectLang(string $norm): string {
    $words = explode(' ', $norm);
    $hits = count(array_intersect($words, LSB_FIL));
    return ($hits >= 1 && $hits >= count($words) * 0.15) ? 'fil' : 'en';
}

/**
 * Score how well the message matches one topic's keywords.
 * Phrases score by their length; single words allow prefix (word*) and
 * small typos (1 letter for 5–6 letter words, 2 for longer words).
 * A leading ~ marks a weak, generic keyword ("where", "edit"…) worth less.
 */
function lsbScoreTopic(string $norm, array $tokens, array $keywords): float {
    $score = 0.0;
    $padded = ' ' . $norm . ' ';
    foreach ($keywords as $kw) {
        $weight = 1.0;
        if ($kw !== '' && $kw[0] === '~') { $weight = 0.45; $kw = substr($kw, 1); }
        $k = lsbNormalize(rtrim($kw, '*'));
        if ($k === '') continue;
        $isPrefix = substr($kw, -1) === '*';
        if (strpos($k, ' ') !== false) {                       // phrase
            if (strpos($padded, ' ' . $k . ' ') !== false) $score += (2.2 * substr_count($k, ' ') + 2.5) * $weight;
            continue;
        }
        foreach ($tokens as $t) {
            if ($t === $k)                                       { $score += 2.0 * $weight; break; }
            if ($isPrefix && strpos($t, $k) === 0)               { $score += 1.8 * $weight; break; }
            $len = strlen($k);
            if ($len >= 5 && abs(strlen($t) - $len) <= 2) {
                $d = levenshtein($t, $k);
                // a typo of a 5-letter word only helps; it can't win a topic on its own
                if (($len <= 6 && $d === 1) || ($len >= 7 && $d <= 2)) { $score += ($len === 5 ? 1.0 : 1.3) * $weight; break; }
            }
        }
    }
    return $score;
}

function lsbPick(array $topic, string $lang): string { return $topic[$lang] ?? $topic['en']; }

function lsbLinks(array $topic, string $lang): array {
    $out = [];
    foreach ($topic['links'] ?? [] as $l) {
        $out[] = ['label' => $lang === 'fil' ? $l[1] : $l[0], 'url' => BASE_URL . $l[2]];
    }
    return $out;
}

// Short labels for suggestion chips
function lsbChipLabel(string $id, string $lang): string {
    $L = [
        'about'           => ['What is Lakbay Sining?', 'Ano ang Lakbay Sining?'],
        'events'          => ['Upcoming events', 'Mga paparating na event'],
        'register_artist' => ['Join as an artist', 'Sumali bilang artist'],
        'gallery'         => ['Virtual Gallery', 'Virtual Gallery'],
        'upload'          => ['Upload artwork', 'Mag-upload ng artwork'],
        'contact_artist'  => ['Contact / buy from an artist', 'Kontakin / bumili sa artist'],
        'discover'        => ['Find artworks', 'Maghanap ng artworks'],
        'artists_list'    => ['Meet the artists', 'Kilalanin ang mga artist'],
        'artist_of_month' => ['Artist of the Month', 'Artist of the Month'],
        'featured_artwork'=> ['Featured artworks', 'Mga tampok na likha'],
        'verification'    => ['Account verification', 'Pag-verify ng account'],
        'requirements'    => ['Requirements', 'Mga kailangan'],
        'rejected'        => ['Artwork rejected?', 'Na-reject ang artwork?'],
        'edit_artwork'    => ['Edit my artwork', 'I-edit ang artwork'],
        'forgot_password' => ['Forgot password', 'Nakalimutan ang password'],
        'login'           => ['Artist login', 'Artist login'],
        'join_event'      => ['Join an event', 'Sumali sa event'],
        'experience'      => ['Share my experience', 'Ibahagi ang karanasan'],
        'news'            => ['Latest news', 'Pinakabagong balita'],
        'contact_us'      => ['Contact the team', 'Kontakin ang team'],
        'coa'             => ['Authenticity / COA', 'Authenticity / COA'],
        'qr'              => ['QR codes', 'QR codes'],
        'stats'           => ['How many artists?', 'Ilan ang mga artist?'],
        'help'            => ['What can I ask?', 'Ano ang pwedeng itanong?'],
        'free'            => ['Is it free?', 'Libre ba?'],
        'surprise'        => ['✨ Surprise me', '✨ Magpakita ng likha'],
        'munimuni'        => ['Why "Munimuni"?', 'Bakit "Munimuni"?'],
        'location'        => ['Where is San Juan?', 'Nasaan ang San Juan?'],
        'who_made'        => ['Who made Lakbay Sining?', 'Sino ang gumawa ng Lakbay Sining?'],
        'privacy'         => ['Privacy', 'Privacy'],
        'accessibility'   => ['Bigger text / language', 'Mas malaking letra / wika'],
        'profile'         => ['Edit my artist profile', 'I-edit ang artist profile'],
    ];
    return isset($L[$id]) ? $L[$id][$lang === 'fil' ? 1 : 0] : $id;
}

function lsbChips(array $ids, string $lang): array {
    return array_map(function ($id) use ($lang) { return ['id' => $id, 'label' => lsbChipLabel($id, $lang)]; }, $ids);
}

/* ═══ Live data ══════════════════════════════════════════════════════ */

// Gentle reflection prompts for "surprise me" — the heart of muni-muni
const LSB_PROMPTS = [
    'en'  => ['What feeling does this piece stir in you?', 'What do you notice first — and what do you notice after a longer look?', 'If this artwork could speak, what story would it tell?', 'Which colour or detail draws you in the most?', 'What memory of home or of San Juan does this bring to mind?', 'Why do you think the artist chose to create this?'],
    'fil' => ['Anong damdamin ang pinupukaw ng likhang ito sa iyo?', 'Ano ang una mong napansin — at ano pa ang nakita mo nang mas matagal kang tumingin?', 'Kung makapagsasalita ang likhang ito, anong kuwento kaya ang ikukuwento nito?', 'Aling kulay o detalye ang pinakanakakaakit sa iyo?', 'Anong alaala ng tahanan o ng San Juan ang naaalala mo rito?', 'Bakit kaya ito piniling likhain ng artist?'],
];

function lsbLive(string $kind, string $lang, PDO $db): array {
    $fil = $lang === 'fil';
    $text = ''; $links = []; $image = null;
    try {
        switch ($kind) {
            case 'events':
                $rows = $db->query("
                    SELECT event_id, event_name, event_date, event_end_date, venue, status
                    FROM tbl_events
                    WHERE status IN ('Published','Ongoing') AND (event_date >= CURDATE() OR status = 'Ongoing')
                    ORDER BY event_date ASC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
                if ($rows) {
                    foreach ($rows as $e) {
                        $when = date('M j, Y', strtotime($e['event_date']));
                        if (!empty($e['event_end_date']) && substr($e['event_end_date'], 0, 10) !== substr($e['event_date'], 0, 10)) {
                            $when .= ' – ' . date('M j, Y', strtotime($e['event_end_date']));
                        }
                        $text .= "\n• **" . $e['event_name'] . "** — " . $when . (!empty($e['venue']) ? ' · ' . $e['venue'] : '')
                               . ($e['status'] === 'Ongoing' ? ($fil ? ' (nagaganap ngayon)' : ' (happening now)') : '');
                        $links[] = ['label' => mb_strimwidth($e['event_name'], 0, 28, '…'), 'url' => BASE_URL . 'public/events.php?id=' . $e['event_id']];
                    }
                } else {
                    $text = "\n" . ($fil
                        ? "Wala pang naka-schedule na paparating na event sa ngayon. Bumalik ka ulit — o tingnan ang mga nakaraang event at ang mga karanasang ibinahagi ng mga bisita."
                        : "There are no upcoming events scheduled right now. Check back soon — or look at past events and the experiences visitors shared.");
                }
                break;

            case 'news':
                $rows = $db->query("
                    SELECT title, created_at FROM tbl_announcements
                    WHERE is_published = 1 AND (expires_at IS NULL OR expires_at >= CURDATE())
                    ORDER BY created_at DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
                if ($rows) {
                    foreach ($rows as $a) $text .= "\n• **" . $a['title'] . "** — " . date('M j, Y', strtotime($a['created_at']));
                } else {
                    $text = "\n" . ($fil ? "Wala pang bagong anunsyo sa ngayon." : "There are no announcements right now.");
                }
                break;

            case 'stats':
                $s = $db->query("
                    SELECT (SELECT COUNT(*) FROM tbl_artworks WHERE status IN ('Approved','Featured')) AS artworks,
                           (SELECT COUNT(*) FROM tbl_artists  WHERE verification_status = 'Verified')  AS artists,
                           (SELECT COUNT(*) FROM tbl_events   WHERE status IN ('Published','Ongoing','Completed')) AS events")->fetch(PDO::FETCH_ASSOC);
                $text = "\n" . ($fil
                    ? "Sa kasalukuyan ay may **{$s['artists']} verified na artist**, **{$s['artworks']} na-publish na artwork** at **{$s['events']} event** sa Lakbay Sining."
                    : "Right now Lakbay Sining has **{$s['artists']} verified artists**, **{$s['artworks']} published artworks** and **{$s['events']} events**.");
                break;

            case 'artist_of_month':
                $a = $db->query("
                    SELECT art.artist_id, u.full_name AS name, art.specialization
                    FROM tbl_artists art LEFT JOIN tbl_users u ON art.user_id = u.user_id
                    WHERE art.is_artist_of_month = 1 AND art.verification_status = 'Verified' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
                if ($a) {
                    $text  = "\n" . ($fil ? "Ngayong buwan, ang itinatampok ay si **{$a['name']}**" : "This month's spotlight is **{$a['name']}**")
                           . (!empty($a['specialization']) ? ' (' . $a['specialization'] . ')' : '') . '. 🌟';
                    $links[] = ['label' => $fil ? 'Tingnan ang profile' : 'View profile', 'url' => BASE_URL . 'public/artist.php?id=' . $a['artist_id']];
                } else {
                    $text = "\n" . ($fil ? "Wala pang napiling Artist of the Month sa ngayon." : "No Artist of the Month has been chosen yet.");
                }
                break;

            case 'featured':
                $rows = $db->query("
                    SELECT a.artwork_id, a.title, COALESCE(u.full_name, a.contributor_name) AS artist
                    FROM tbl_artworks a
                    LEFT JOIN tbl_artists art ON a.artist_id = art.artist_id
                    LEFT JOIN tbl_users u ON art.user_id = u.user_id
                    WHERE a.status IN ('Approved','Featured') AND a.is_featured = 1
                    ORDER BY a.created_at DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
                foreach ($rows as $w) {
                    $text .= "\n• **" . $w['title'] . "**" . (!empty($w['artist']) ? ($fil ? ' ni ' : ' by ') . $w['artist'] : '');
                    $links[] = ['label' => mb_strimwidth($w['title'], 0, 28, '…'), 'url' => BASE_URL . 'public/artwork.php?id=' . $w['artwork_id']];
                }
                break;

            case 'random_artwork':
                $w = $db->query("
                    SELECT a.artwork_id, a.title, a.image_url, c.category_name,
                           COALESCE(u.full_name, a.contributor_name) AS artist
                    FROM tbl_artworks a
                    LEFT JOIN tbl_artists art ON a.artist_id = art.artist_id
                    LEFT JOIN tbl_users u ON art.user_id = u.user_id
                    LEFT JOIN tbl_categories c ON a.category_id = c.category_id
                    WHERE a.status IN ('Approved','Featured') AND a.image_url IS NOT NULL AND a.image_url <> ''
                    ORDER BY RAND() LIMIT 1")->fetch(PDO::FETCH_ASSOC);
                if ($w) {
                    $href  = BASE_URL . 'public/artwork.php?id=' . $w['artwork_id'];
                    $image = ['src' => BASE_URL . ltrim($w['image_url'], '/'), 'alt' => $w['title'], 'href' => $href];
                    $p     = LSB_PROMPTS[$fil ? 'fil' : 'en'];
                    $text  = "\n**" . $w['title'] . "**" . (!empty($w['artist']) ? ($fil ? ' ni ' : ' by ') . $w['artist'] : '')
                           . (!empty($w['category_name']) ? ' · ' . $w['category_name'] : '')
                           . "\n\n💭 *" . $p[array_rand($p)] . "*";
                    $links[] = ['label' => $fil ? 'Buksan ang likha' : 'View this artwork', 'url' => $href];
                } else {
                    $text = "\n" . ($fil ? "Wala pang na-publish na likha sa ngayon — bumalik ka mamaya!" : "There are no published artworks yet — come back soon!");
                }
                break;

            case 'contact':
                $set = [];
                foreach ($db->query("SELECT setting_key, setting_value FROM tbl_settings WHERE setting_key IN ('contact_email','contact_phone')")->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    $set[$r['setting_key']] = $r['setting_value'];
                }
                if (!empty($set['contact_email'])) {
                    $text .= "\n• Email: **" . $set['contact_email'] . "**";
                    $links[] = ['label' => $fil ? 'Mag-email' : 'Send an email', 'url' => 'mailto:' . $set['contact_email']];
                }
                if (!empty($set['contact_phone'])) $text .= "\n• " . ($fil ? 'Telepono' : 'Phone') . ": **" . $set['contact_phone'] . "**";
                $text .= "\n• Facebook: **Lakbay Sining**";
                $links[] = ['label' => 'Facebook Page', 'url' => 'https://www.facebook.com/profile.php?id=61576752158222'];
                break;
        }
    } catch (Exception $e) { /* a missing table must never break the chat */ }
    return [$text, $links, $image];
}

/** Look up artworks and artists whose name appears in the question. */
function lsbSearchNames(array $tokens, string $lang, PDO $db, string $raw = ''): ?array {
    $words = array_values(array_filter($tokens, function ($t) { return strlen($t) >= 3 && !in_array($t, LSB_STOP, true); }));
    if (!$words && $raw === '') return null;
    $phrase = implode(' ', $words);
    // the exact text typed (e.g. "TESTING_3") first, then the meaningful words
    $tries  = array_values(array_filter(array_unique(array_merge([trim($raw, " ?!."), $phrase], $words)), 'strlen'));
    $found  = [];
    try {
        foreach ($tries as $q) {
            $like = '%' . $q . '%';
            $st = $db->prepare("
                (SELECT 'artwork' AS type, artwork_id AS id, title AS label
                   FROM tbl_artworks WHERE status IN ('Approved','Featured') AND title LIKE ? LIMIT 4)
                UNION ALL
                (SELECT 'artist' AS type, art.artist_id AS id, u.full_name AS label
                   FROM tbl_artists art LEFT JOIN tbl_users u ON art.user_id = u.user_id
                  WHERE art.verification_status = 'Verified' AND u.full_name LIKE ? LIMIT 4)");
            $st->execute([$like, $like]);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) $found[$r['type'] . $r['id']] = $r;
            if (count($found) >= 4 || ($found && $q === trim($raw, " ?!."))) break;   // exact match → stop
        }
    } catch (Exception $e) { return null; }
    if (!$found) return null;

    $fil = $lang === 'fil';
    $text = $fil ? "Narito ang nahanap ko:" : "Here's what I found:";
    $links = [];
    foreach (array_slice(array_values($found), 0, 5) as $r) {
        $isArt = $r['type'] === 'artwork';
        $text .= "\n• " . ($isArt ? '🖼️ ' : '🎨 ') . "**" . $r['label'] . "** — " . ($isArt ? ($fil ? 'artwork' : 'artwork') : ($fil ? 'artist' : 'artist'));
        $links[] = ['label' => mb_strimwidth($r['label'], 0, 28, '…'),
                    'url'   => BASE_URL . ($isArt ? 'public/artwork.php?id=' : 'public/artist.php?id=') . $r['id']];
    }
    return [$text, $links];
}

/* ═══ Answer ═════════════════════════════════════════════════════════ */

$db     = getDB();
$norm   = lsbNormalize($message);
$tokens = $norm === '' ? [] : explode(' ', $norm);
$lang   = $langPref === 'auto' ? ($norm !== '' ? lsbDetectLang($norm) : 'en') : $langPref;

$bestId = null; $bestScore = 0.0; $near = [];   // $near: runner-up topics for "did you mean…?"
if ($topicReq !== '' && isset($KB[$topicReq])) {
    $bestId = $topicReq; $bestScore = 99;                   // a tapped suggestion chip
} elseif ($norm !== '') {
    foreach ($KB as $id => $topic) {
        $s = lsbScoreTopic($norm, $tokens, $topic['keywords']);
        // greetings/thanks only win when the message is short (so "hi, how do I upload" → upload)
        if (in_array($id, ['greeting', 'thanks', 'bye'], true) && count($tokens) > 4) $s *= 0.4;
        if ($s > 0 && !in_array($id, ['greeting', 'thanks', 'bye'], true)) $near[$id] = $s;
        if ($s > $bestScore) { $bestScore = $s; $bestId = $id; }
    }
}

$reply = ''; $links = []; $chips = []; $answered = 0; $intent = null; $image = null;

if ($bestId !== null && $bestScore >= 1.3) {
    $topic  = $KB[$bestId];
    $intent = $bestId; $answered = 1;
    $reply  = lsbPick($topic, $lang);
    if (!empty($topic['live'])) {
        [$liveText, $liveLinks, $image] = lsbLive($topic['live'], $lang, $db);
        $reply .= $liveText;
        $links  = $liveLinks;
    }
    $links = array_merge($links, lsbLinks($topic, $lang));
    $chips = lsbChips($topic['chips'] ?? [], $lang);
    // A loosely matched question may also name an artwork or artist ("Hannah Mae Aguila artworks").
    // Only search the words that are not ordinary FAQ words, so "register as an artist"
    // doesn't list every artist whose name contains "artist".
    $kbWords = [];
    foreach ($KB as $t) foreach ($t['keywords'] as $kw) foreach (explode(' ', lsbNormalize(ltrim(rtrim($kw, '*'), '~'))) as $w) $kbWords[$w] = 1;
    $nameTokens = array_values(array_filter($tokens, function ($t) use ($kbWords) { return !isset($kbWords[$t]); }));
    if ($bestScore < 4.5 && $topicReq === '' && $nameTokens && ($hit = lsbSearchNames($nameTokens, $lang, $db))) {
        $reply .= "

" . $hit[0];
        $links  = array_merge($hit[1], $links);
    }
} elseif ($norm !== '' && ($hit = lsbSearchNames($tokens, $lang, $db, $message))) {
    // Not a known topic — maybe an artwork or artist name
    [$reply, $links] = $hit;
    $intent = 'name_search'; $answered = 1;
    $chips  = lsbChips(['discover', 'artists_list', 'contact_artist'], $lang);
} else {
    arsort($near);
    $guess = array_slice(array_keys($near), 0, 3);
    if ($guess) {
        $reply = $lang === 'fil'
            ? "Hmm, pinagmumuni-munian ko pa 'yan… 🌿 Ito ba ang ibig mong sabihin? Pumili sa ibaba, o itanong sa ibang paraan."
            : "Hmm, I'm still pondering that one… 🌿 Did you mean one of these? Pick below, or try asking another way.";
        $chips = lsbChips(array_merge($guess, ['help']), $lang);
    } else {
        $reply = $lang === 'fil'
            ? "Hmm, pinagmumuni-munian ko pa 'yan, pero wala pa akong sagot. 🌿 Subukang itanong sa ibang paraan, pumili sa mga mungkahi sa ibaba, o direktang kontakin ang Lakbay Sining team."
            : "Hmm, I've been pondering that, but I don't have an answer yet. 🌿 Try asking another way, pick a suggestion below, or contact the Lakbay Sining team directly.";
        $chips = lsbChips(['help', 'surprise', 'events', 'contact_us'], $lang);
    }
}

/* ── Anonymous log (no personal data) — powers the admin "Chatbot Questions" card ── */
if ($message !== '' && $topicReq === '') {
    try {
        $db->exec("CREATE TABLE IF NOT EXISTS tbl_chatbot_logs (
            log_id      BIGINT AUTO_INCREMENT PRIMARY KEY,
            session_hash VARCHAR(64) NOT NULL,
            question    VARCHAR(300) NOT NULL,
            intent      VARCHAR(60)  DEFAULT NULL,
            lang        VARCHAR(3)   NOT NULL DEFAULT 'en',
            answered    TINYINT(1)   NOT NULL DEFAULT 0,
            created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_created (created_at),
            INDEX idx_answered (answered)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->prepare("INSERT INTO tbl_chatbot_logs (session_hash, question, intent, lang, answered) VALUES (?,?,?,?,?)")
           ->execute([hash('sha256', session_id() . 'lsb'), $message, $intent, $lang, $answered]);
    } catch (Exception $e) {}
}

echo json_encode(['reply' => $reply, 'links' => $links, 'chips' => $chips, 'image' => $image, 'lang' => $lang], JSON_UNESCAPED_UNICODE);
