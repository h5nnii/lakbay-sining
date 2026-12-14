<?php
/**
 * Munimuni — Lakbay Sining's chat companion (widget)
 * "Muni-muni" is Filipino for quiet reflection: pausing to ponder and wonder.
 *
 * Included once by public/footer.php on every public page and talks to
 * public/chatbot.php. The conversation is kept in sessionStorage, so it
 * continues while the visitor moves between pages (same tab).
 */
$lsbIcon      = BASE_URL . 'assets/images/munimuni.png?v=' . @filemtime(__DIR__ . '/../assets/images/munimuni.png');
$lsbIconSmall = BASE_URL . 'assets/images/munimuni-96.png?v=' . @filemtime(__DIR__ . '/../assets/images/munimuni-96.png');   // small avatar beside each message
?>
<style>
/* Munimuni palette — taken from the character icon */
.lsb-launcher, .lsb-panel, .lsb-hint {
  --mm-green: #3E4A35; --mm-green-2: #56613F; --mm-cream: #F3E7CF; --mm-paper: #FBF6EC;
  --mm-gold: #C9A057; --mm-wood: #6B4F3A; --mm-ink: #2C2418;
}

/* ── Launcher: Munimuni's face + name ── */
.lsb-launcher {
  position: fixed; right: 1rem; bottom: calc(1.1rem + env(safe-area-inset-bottom, 0px)); z-index: 930;
  display: flex; align-items: center; gap: .5rem; padding: 0; border: none; background: none;
  cursor: pointer; font-family: 'Lato', sans-serif; -webkit-tap-highlight-color: transparent;
}
.lsb-launcher .lsb-face {
  width: 64px; height: 64px; border-radius: 50%; display: block; position: relative;
  box-shadow: 0 6px 20px rgba(0,0,0,.35), 0 0 0 3px rgba(201,160,87,.9);
  transition: transform .25s ease; animation: lsbBreathe 4s ease-in-out infinite;
}
.lsb-launcher .lsb-face img { width: 100%; height: 100%; border-radius: 50%; display: block; }
.lsb-launcher:hover .lsb-face { transform: scale(1.06) rotate(-3deg); }
.lsb-launcher .lsb-dot { position: absolute; right: 2px; top: 3px; width: 13px; height: 13px; border-radius: 50%; background: #4ade80; border: 2px solid var(--mm-green); }
.lsb-launcher .lsb-text {
  order: -1; background: var(--mm-green); color: var(--mm-cream); border: 1.5px solid var(--mm-gold);
  padding: .4rem .8rem; border-radius: 2rem; font-weight: 700; font-size: .85rem; letter-spacing: .02em;
  box-shadow: 0 4px 14px rgba(0,0,0,.25); white-space: nowrap;
}
.lsb-launcher.lsb-hidden { display: none; }
@keyframes lsbBreathe { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-3px); } }

.lsb-hint {
  position: fixed; right: 1rem; bottom: calc(5.6rem + env(safe-area-inset-bottom, 0px)); z-index: 930;
  background: var(--mm-paper); color: var(--mm-ink); border: 1.5px solid var(--mm-gold);
  border-radius: 16px 16px 4px 16px; padding: .65rem .9rem; font-size: .86rem; max-width: 240px; line-height: 1.45;
  box-shadow: 0 8px 24px rgba(0,0,0,.2); font-family: 'Lato', sans-serif; animation: lsbPop .35s ease; cursor: pointer;
}
.lsb-hint b { color: var(--mm-green); }
.lsb-hint-x { position: absolute; top: -9px; left: -9px; width: 22px; height: 22px; border-radius: 50%; border: none; background: var(--mm-green); color: #fff; font-size: .7rem; cursor: pointer; }

/* ── Panel ── */
.lsb-panel {
  position: fixed; right: 1rem; bottom: calc(1.1rem + env(safe-area-inset-bottom, 0px)); z-index: 9600;
  width: 380px; height: min(600px, calc(100vh - 2.2rem)); height: min(600px, calc(100dvh - 2.2rem));
  background: var(--mm-paper); border-radius: 20px; overflow: hidden;
  border: 1.5px solid rgba(201,160,87,.6); box-shadow: 0 20px 55px rgba(0,0,0,.35);
  display: none; flex-direction: column; font-family: 'Lato', sans-serif;
}
.lsb-panel.lsb-open { display: flex; animation: lsbPop .25s ease; }
@keyframes lsbPop { from { opacity: 0; transform: translateY(12px) scale(.98); } to { opacity: 1; transform: none; } }

.lsb-head {
  display: flex; align-items: center; gap: .65rem; padding: .7rem .8rem;
  background: linear-gradient(135deg, var(--mm-green), var(--mm-green-2)); color: var(--mm-cream);
  border-bottom: 2px solid var(--mm-gold);
}
.lsb-head-face { width: 46px; height: 46px; border-radius: 50%; flex-shrink: 0; box-shadow: 0 0 0 2px var(--mm-gold); }
.lsb-title { flex: 1; min-width: 0; line-height: 1.2; }
.lsb-title strong { display: block; font-family: 'Playfair Display', Georgia, serif; font-size: 1.12rem; color: #F1D9A0; letter-spacing: .01em; }
.lsb-title span { font-size: .72rem; opacity: .9; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.lsb-title span::before { content: ''; display: inline-block; width: 7px; height: 7px; border-radius: 50%; background: #4ade80; margin-right: .3rem; vertical-align: middle; }
.lsb-icon-btn { background: rgba(255,255,255,.12); border: none; color: var(--mm-cream); width: 32px; height: 32px; border-radius: 50%; cursor: pointer; font-size: .9rem; flex-shrink: 0; }
.lsb-icon-btn:hover { background: rgba(255,255,255,.24); }

.lsb-body {
  flex: 1; overflow-y: auto; padding: 1rem .8rem .6rem; display: flex; flex-direction: column; gap: .65rem;
  -webkit-overflow-scrolling: touch;
  background: radial-gradient(circle at 15% 10%, rgba(201,160,87,.08), transparent 45%), var(--mm-paper);
}
.lsb-row { display: flex; gap: .45rem; align-items: flex-end; }
.lsb-row.user { justify-content: flex-end; }
.lsb-row .lsb-mini { width: 30px; height: 30px; border-radius: 50%; flex-shrink: 0; box-shadow: 0 0 0 1.5px var(--mm-gold); }
.lsb-msg { max-width: 82%; padding: .62rem .82rem; border-radius: 16px; font-size: .9rem; line-height: 1.55; word-wrap: break-word; overflow-wrap: anywhere; }
.lsb-msg.bot { background: #fff; color: var(--mm-ink); border: 1px solid rgba(201,160,87,.4); border-bottom-left-radius: 4px; box-shadow: 0 1px 3px rgba(62,74,53,.08); }
.lsb-msg.user { background: linear-gradient(135deg, var(--mm-wood), #8B6347); color: #fff; border-bottom-right-radius: 4px; }
.lsb-msg b { color: var(--mm-green); }
.lsb-msg.user b { color: #fff; }
.lsb-msg i { color: #5A5137; }
.lsb-msg .lsb-li { display: block; padding-left: 1em; text-indent: -1em; margin: .15rem 0; }
.lsb-art { display: block; margin: .55rem 0 .2rem; border-radius: 10px; overflow: hidden; border: 3px solid var(--mm-cream); box-shadow: 0 0 0 1.5px var(--mm-gold), 0 4px 12px rgba(0,0,0,.15); }
.lsb-art img { width: 100%; max-height: 210px; object-fit: cover; display: block; }
.lsb-msg .lsb-art + b { display: inline-block; margin-top: .2rem; font-family: 'Playfair Display', Georgia, serif; font-size: 1.05rem; font-weight: 700; color: var(--mm-green); }
.lsb-links { display: flex; flex-wrap: wrap; gap: .4rem; margin-top: .55rem; }
.lsb-links a { display: inline-flex; align-items: center; gap: .3rem; background: var(--mm-green); color: #fff !important; text-decoration: none; padding: .42rem .75rem; border-radius: 2rem; font-size: .78rem; font-weight: 700; }
.lsb-links a:hover { background: var(--mm-green-2); }
.lsb-typing { display: flex; align-items: center; gap: .5rem; background: #fff; border: 1px solid rgba(201,160,87,.4); border-radius: 16px; border-bottom-left-radius: 4px; padding: .55rem .8rem; font-size: .78rem; color: #6E6448; font-style: italic; }
.lsb-typing .dots { display: flex; gap: 4px; }
.lsb-typing .dots i { width: 6px; height: 6px; border-radius: 50%; background: var(--mm-gold); animation: lsbDot 1.1s infinite ease-in-out; }
.lsb-typing .dots i:nth-child(2) { animation-delay: .15s; } .lsb-typing .dots i:nth-child(3) { animation-delay: .3s; }
@keyframes lsbDot { 0%, 80%, 100% { opacity: .3; transform: translateY(0); } 40% { opacity: 1; transform: translateY(-4px); } }

.lsb-chips { display: flex; flex-wrap: wrap; gap: .4rem; padding: .5rem .8rem; max-height: 5.9rem; overflow-y: auto; flex-shrink: 0; scrollbar-width: thin; border-top: 1px solid rgba(201,160,87,.3); background: #F4ECDB; }
.lsb-chips:empty { display: none; }
.lsb-chips::-webkit-scrollbar { width: 4px; } .lsb-chips::-webkit-scrollbar-thumb { background: rgba(62,74,53,.25); border-radius: 2px; }
.lsb-chips button { flex-shrink: 0; max-width: 100%; overflow: hidden; text-overflow: ellipsis; background: #fff; border: 1.5px solid rgba(62,74,53,.35); color: var(--mm-green); border-radius: 2rem; padding: .4rem .78rem; font-size: .78rem; font-weight: 700; cursor: pointer; white-space: nowrap; }
.lsb-chips button:hover { background: var(--mm-green); color: #fff; border-color: var(--mm-green); }

.lsb-form { display: flex; gap: .5rem; padding: .6rem .7rem; background: #fff; border-top: 1px solid rgba(201,160,87,.35); flex-shrink: 0; }
.lsb-form input { flex: 1; min-width: 0; border: 1.5px solid rgba(201,160,87,.5); border-radius: 2rem; padding: .62rem .95rem; font-size: 16px; font-family: inherit; color: var(--mm-ink); outline: none; background: var(--mm-paper); }
.lsb-form input:focus { border-color: var(--mm-green); background: #fff; }
.lsb-form button { width: 44px; height: 44px; border-radius: 50%; border: none; background: linear-gradient(135deg, var(--mm-green), var(--mm-green-2)); color: #F1D9A0; cursor: pointer; flex-shrink: 0; font-size: .95rem; }
.lsb-form button:disabled { opacity: .5; cursor: default; }
.lsb-foot { text-align: center; font-size: .66rem; color: #8B826A; padding: 0 .5rem .45rem; background: #fff; }

/* ── Phones: full-screen sheet ── */
@media (max-width: 600px) {
  .lsb-launcher { right: .75rem; }
  .lsb-launcher .lsb-text { display: none; }
  .lsb-launcher .lsb-face { width: 58px; height: 58px; }
  .lsb-hint { right: .75rem; bottom: calc(5rem + env(safe-area-inset-bottom, 0px)); }
  .lsb-panel { inset: 0; right: 0; bottom: 0; width: 100%; height: 100%; border-radius: 0; border: none; }
  .lsb-msg { font-size: .95rem; max-width: 84%; }
}
@media (prefers-reduced-motion: reduce) { .lsb-launcher .lsb-face { animation: none; } }
/* Text-size widget sits above Munimuni */
.fs-widget { bottom: calc(5.9rem + env(safe-area-inset-bottom, 0px)) !important; }
@media (max-width: 768px) { .fs-widget { bottom: calc(5.2rem + env(safe-area-inset-bottom, 0px)) !important; } }
body.lsb-open-body .fs-widget { display: none; }
@media print { .lsb-launcher, .lsb-panel, .lsb-hint { display: none !important; } }
</style>

<button type="button" class="lsb-launcher" id="lsbLauncher" aria-label="Chat with Munimuni, the Lakbay Sining companion" aria-haspopup="dialog">
  <span class="lsb-face"><img src="<?php echo $lsbIcon; ?>" alt=""><span class="lsb-dot"></span></span>
  <span class="lsb-text">Ask Munimuni</span>
</button>

<div class="lsb-panel" id="lsbPanel" role="dialog" aria-modal="false" aria-label="Munimuni — Lakbay Sining companion">
  <div class="lsb-head">
    <img class="lsb-head-face" src="<?php echo $lsbIcon; ?>" alt="">
    <div class="lsb-title"><strong>Munimuni</strong><span id="lsbSub">Your companion in reflecting on art</span></div>
    <button type="button" class="lsb-icon-btn" id="lsbReset" title="Start over" aria-label="Start over"><i class="fas fa-rotate-left"></i></button>
    <button type="button" class="lsb-icon-btn" id="lsbClose" title="Close" aria-label="Close chat"><i class="fas fa-xmark"></i></button>
  </div>
  <div class="lsb-body" id="lsbBody" aria-live="polite"></div>
  <div class="lsb-chips" id="lsbChips"></div>
  <form class="lsb-form" id="lsbForm" autocomplete="off">
    <input type="text" id="lsbInput" maxlength="300" placeholder="What's on your mind?" aria-label="Your question">
    <button type="submit" id="lsbSend" aria-label="Send"><i class="fas fa-paper-plane"></i></button>
  </form>
  <div class="lsb-foot" id="lsbFoot">Munimuni is an automated guide · answers common questions</div>
</div>

<script>
(function(){
  var API  = <?php echo json_encode(BASE_URL . 'public/chatbot.php'); ?>;
  var ICON = <?php echo json_encode($lsbIconSmall); ?>;   // avatar beside each message
  var KEY  = 'lsb_munimuni_v1';
  var $ = function(id){ return document.getElementById(id); };
  var launcher = $('lsbLauncher'), panel = $('lsbPanel'), body = $('lsbBody'), chipsEl = $('lsbChips'),
      form = $('lsbForm'), input = $('lsbInput'), send = $('lsbSend');

  var UI = {
    en:  { ph: "What's on your mind?", sub: 'Your companion in reflecting on art', foot: 'Munimuni is an automated guide · answers common questions',
           typing: 'Munimuni is reflecting…',
           hello: "Hello! 🌿 I'm **Munimuni**. *Muni-muni* means to pause and reflect — and that's what art invites us to do.\nI can help you explore artworks and artists, find events, or guide you as an artist. Or say **surprise me** and I'll show you a piece to muni-muni on. ✨",
           hint: "<b>Hi, I'm Munimuni! 🌿</b><br>Let's muni-muni over art together — ask me anything about Lakbay Sining.",
           err: "Sorry, I couldn't connect right now. Please check your internet and try again." },
    fil: { ph: 'Ano ang nasa isip mo?', sub: 'Kasama mong magmuni-muni sa sining', foot: 'Si Munimuni ay automated na gabay · sumasagot sa mga karaniwang tanong',
           typing: 'Nagmumuni-muni si Munimuni…',
           hello: "Kumusta! 🌿 Ako si **Munimuni**. Ang *muni-muni* ay ang sandaling pagninilay — at iyan mismo ang inaanyaya ng sining.\nMatutulungan kitang tumuklas ng mga likha at artist, maghanap ng events, o gabayan ka bilang artist. O sabihin ang **surprise me** at magpapakita ako ng isang likhang pagmumuni-munian. ✨",
           hint: '<b>Kumusta, ako si Munimuni! 🌿</b><br>Magmuni-muni tayo sa sining — magtanong ka tungkol sa Lakbay Sining.',
           err: 'Pasensya na, hindi ako makakonekta ngayon. Pakisuri ang internet at subukan muli.' }
  };
  var START_CHIPS = {
    en:  [['surprise','✨ Surprise me'],['about','What is Lakbay Sining?'],['events','Upcoming events'],['register_artist','Join as an artist']],
    fil: [['surprise','✨ Magpakita ng likha'],['about','Ano ang Lakbay Sining?'],['events','Mga event'],['register_artist','Sumali bilang artist']]
  };

  // ── State (kept for this browser tab) ──
  var state = { lang: 'auto', msgs: [], chips: null, open: false };
  try { var saved = JSON.parse(sessionStorage.getItem(KEY) || 'null'); if (saved) state = saved; } catch (e) {}
  function save(){ try { sessionStorage.setItem(KEY, JSON.stringify(state)); } catch (e) {} }
  state.lang = 'auto';   // language is detected from how the visitor types
  function uiLang(){ return state.lastLang || 'en'; }

  // ── Rendering (text is escaped; only **bold**, *italic*, bullets and our own links/images become HTML) ──
  function esc(s){ return String(s).replace(/[&<>"']/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
  function inline(line){ return line.replace(/\*\*(.+?)\*\*/g, '<b>$1</b>').replace(/(^|[^*])\*([^*\n]+?)\*(?!\*)/g, '$1<i>$2</i>'); }
  function fmt(s){
    var lines = esc(s).split('\n'), out = '';
    lines.forEach(function(line, i){
      line = inline(line);
      if (/^•\s/.test(line)) { out += '<span class="lsb-li">' + line + '</span>'; return; }
      out += line;
      if (i < lines.length - 1 && !/^•\s/.test(lines[i + 1] || '')) out += '<br>';
    });
    return out;
  }
  function safeUrl(u){ return /^(https?:\/\/|mailto:|\/)/i.test(u) ? u : '#'; }
  function addBubble(m){
    var row = document.createElement('div'); row.className = 'lsb-row ' + m.who;
    if (m.who === 'bot') { var f = document.createElement('img'); f.className = 'lsb-mini'; f.src = ICON; f.alt = ''; row.appendChild(f); }
    var d = document.createElement('div'); d.className = 'lsb-msg ' + m.who;
    d.innerHTML = m.who === 'bot' ? fmt(m.text) : esc(m.text);
    if (m.image && m.image.src) {
      var a = document.createElement('a'); a.className = 'lsb-art'; a.href = safeUrl(m.image.href || m.image.src);
      var im = document.createElement('img'); im.src = safeUrl(m.image.src); im.alt = m.image.alt || ''; im.loading = 'lazy';
      im.onerror = function(){ a.remove(); };
      a.appendChild(im);
      // picture goes right after the first line (the intro), before the title & reflection prompt
      var firstBreak = d.querySelector('br'); firstBreak ? d.insertBefore(a, firstBreak.nextSibling) : d.appendChild(a);
    }
    if (m.links && m.links.length) {
      var wrap = document.createElement('div'); wrap.className = 'lsb-links';
      m.links.forEach(function(l){
        var a = document.createElement('a'); a.href = safeUrl(l.url); a.textContent = l.label;
        if (/^https?:\/\//i.test(l.url) && l.url.indexOf(location.host) === -1) { a.target = '_blank'; a.rel = 'noopener'; }
        wrap.appendChild(a);
      });
      d.appendChild(wrap);
    }
    row.appendChild(d); body.appendChild(row);
  }
  function renderChips(list){
    chipsEl.innerHTML = '';
    (list || []).forEach(function(c){
      var b = document.createElement('button'); b.type = 'button'; b.textContent = c.label;
      b.addEventListener('click', function(){ ask(c.label.replace(/^✨\s*/, ''), c.id); });
      chipsEl.appendChild(b);
    });
  }
  function renderAll(){
    body.innerHTML = '';
    var L = uiLang();
    if (!state.msgs.length) addBubble({ who: 'bot', text: UI[L].hello });
    state.msgs.forEach(addBubble);
    renderChips(state.chips || START_CHIPS[L].map(function(c){ return { id: c[0], label: c[1] }; }));
    input.placeholder = UI[L].ph; $('lsbSub').textContent = UI[L].sub; $('lsbFoot').textContent = UI[L].foot;
    body.scrollTop = body.scrollHeight;
  }

  // ── Talking to Munimuni ──
  var busy = false;
  function ask(text, topic){
    text = (text || '').trim();
    if (!text || busy) return;
    busy = true; send.disabled = true;
    state.msgs.push({ who: 'user', text: text }); state.chips = []; save();
    addBubble({ who: 'user', text: text }); renderChips([]);
    var typing = document.createElement('div'); typing.className = 'lsb-row bot';
    typing.innerHTML = '<img class="lsb-mini" src="' + esc(ICON) + '" alt=""><div class="lsb-typing"><span class="dots"><i></i><i></i><i></i></span><span>' + esc(UI[uiLang()].typing) + '</span></div>';
    body.appendChild(typing); body.scrollTop = body.scrollHeight;
    var started = Date.now();
    fetch(API, { method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin',
                 body: JSON.stringify({ message: text, lang: state.lang, topic: topic || '' }) })
      .then(function(r){ return r.json(); })
      .then(function(res){
        // a short, unhurried pause — Munimuni takes a moment to reflect
        setTimeout(function(){
          typing.remove();
          state.lastLang = res.lang || state.lastLang;
          var m = { who: 'bot', text: res.reply || UI[uiLang()].err, links: res.links || [], image: res.image || null };
          state.msgs.push(m); state.chips = res.chips || []; save();
          addBubble(m); renderChips(state.chips);
          body.scrollTop = body.scrollHeight;
          busy = false; send.disabled = false;
        }, Math.max(0, 750 - (Date.now() - started)));
      })
      .catch(function(){
        typing.remove();
        addBubble({ who: 'bot', text: UI[uiLang()].err });
        busy = false; send.disabled = false;
      });
  }

  // ── Open / close ──
  function openChat(){
    state.open = true; save();
    panel.classList.add('lsb-open'); launcher.classList.add('lsb-hidden'); document.body.classList.add('lsb-open-body');
    var h = $('lsbHint'); if (h) h.remove();
    renderAll();
    if (window.matchMedia('(min-width: 601px)').matches) input.focus();
  }
  function closeChat(){
    state.open = false; save();
    panel.classList.remove('lsb-open'); launcher.classList.remove('lsb-hidden'); document.body.classList.remove('lsb-open-body');
  }
  launcher.addEventListener('click', openChat);
  $('lsbClose').addEventListener('click', closeChat);
  document.addEventListener('keydown', function(e){ if (e.key === 'Escape' && state.open) closeChat(); });
  $('lsbReset').addEventListener('click', function(){ state.msgs = []; state.chips = null; save(); renderAll(); });
  form.addEventListener('submit', function(e){ e.preventDefault(); var t = input.value; input.value = ''; ask(t); });

  // Restore an open chat when moving between pages; otherwise greet once per visit
  if (state.open) { openChat(); }
  else {
    try {
      if (!sessionStorage.getItem('lsb_hint_seen')) {
        sessionStorage.setItem('lsb_hint_seen', '1');
        setTimeout(function(){
          if (state.open) return;
          var h = document.createElement('div'); h.className = 'lsb-hint'; h.id = 'lsbHint';
          h.innerHTML = UI[uiLang()].hint + '<button type="button" class="lsb-hint-x" aria-label="Dismiss">✕</button>';
          h.addEventListener('click', function(e){ if (e.target.classList.contains('lsb-hint-x')) { h.remove(); } else { openChat(); } });
          document.body.appendChild(h);
          setTimeout(function(){ if (h.parentNode) h.remove(); }, 9000);
        }, 2500);
      }
    } catch (e) {}
  }
})();
</script>
