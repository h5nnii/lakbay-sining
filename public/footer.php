
<!-- Lightbox -->
<div class="vp-lightbox" id="vpLightbox" role="dialog" aria-modal="true" aria-label="Image viewer">
  <div class="vp-lightbox-inner">
    <button class="vp-lightbox-close" id="vpLightboxClose" aria-label="Close image viewer">
      <i class="fas fa-xmark"></i>
    </button>
    <img id="vpLightboxImg" src="" alt="">
    <div class="vp-lightbox-caption" id="vpLightboxCaption"></div>
  </div>
</div>

<style>
/* Footer layout override */
.vp-footer-grid        { display: block !important; margin-bottom: 2.5rem !important; }
.vp-footer-brand       { text-align: center !important; padding-bottom: 2rem !important; margin-bottom: 2rem !important; border-bottom: 1px solid rgba(200,161,101,0.2) !important; }
.vp-footer-brand h3    { text-align: center !important; }
.vp-footer-brand p     { max-width: 500px !important; margin: 0 auto !important; text-align: center !important; }
.vp-footer-socials     { justify-content: center !important; }
.vp-footer-cols-wrap   { display: flex !important; justify-content: center !important; gap: 5rem !important; }
.vp-footer-cols-wrap .vp-footer-col:first-child { text-align: right !important; min-width: 170px !important; }
.vp-footer-cols-wrap .vp-footer-col:last-child  { text-align: left  !important; min-width: 170px !important; }
@media (max-width: 600px) {
  .vp-footer-cols-wrap { flex-direction: column !important; align-items: center !important; gap: 2rem !important; }
  .vp-footer-cols-wrap .vp-footer-col:first-child,
  .vp-footer-cols-wrap .vp-footer-col:last-child  { text-align: center !important; }
}
</style>

<footer class="vp-footer" role="contentinfo">
  <div class="container">
    <div class="vp-footer-grid">
      <div class="vp-footer-brand">
        <h3>SAN JUAN CULTURAL ART HUB</h3>
        <p>A Web-Based Cultural Preservation Platform dedicated to uplifting and highlighting the artworks of local artists in San Juan, Batangas.</p>
        <div class="vp-footer-socials">
          <a href="https://www.facebook.com/profile.php?id=61576752158222" target="_blank" rel="noopener" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
        </div>
      </div>
      <div class="vp-footer-cols-wrap">
        <div class="vp-footer-col">
          <h4>Explore</h4>
          <ul class="vp-footer-links">
            <li><a href="<?php echo BASE_URL; ?>public/discover.php"><i class="fas fa-chevron-right fa-xs" style="margin-right:0.4rem;"></i>Discover Artworks</a></li>
            <li><a href="<?php echo BASE_URL; ?>public/gallery.php"><i class="fas fa-chevron-right fa-xs" style="margin-right:0.4rem;"></i>Virtual Gallery</a></li>
            <li><a href="<?php echo BASE_URL; ?>public/artists.php"><i class="fas fa-chevron-right fa-xs" style="margin-right:0.4rem;"></i>Local Artists</a></li>
            <li><a href="<?php echo BASE_URL; ?>public/search.php"><i class="fas fa-chevron-right fa-xs" style="margin-right:0.4rem;"></i>Search</a></li>
          </ul>
        </div>
        <div class="vp-footer-col">
          <h4>Community</h4>
          <ul class="vp-footer-links">
            <li><a href="<?php echo BASE_URL; ?>public/events.php"><i class="fas fa-chevron-right fa-xs" style="margin-right:0.4rem;"></i>Cultural Events</a></li>
            <li><a href="<?php echo BASE_URL; ?>public/announcements.php"><i class="fas fa-chevron-right fa-xs" style="margin-right:0.4rem;"></i>Announcements</a></li>
            <li><a href="<?php echo BASE_URL; ?>register.php"><i class="fas fa-chevron-right fa-xs" style="margin-right:0.4rem;"></i>Join as Artist</a></li>
            <li><a href="<?php echo BASE_URL; ?>login.php"><i class="fas fa-chevron-right fa-xs" style="margin-right:0.4rem;"></i>Artist Login</a></li>
          </ul>
        </div>
      </div>
    </div>
    <div class="vp-footer-bottom">
      <span>&copy; <?php echo date('Y'); ?> Lakbay Sining Cultural Art Hub &mdash; San Juan, Batangas, Philippines</span>
      <span>A capstone project for Cultural Heritage Preservation</span>
    </div>
  </div>
</footer>

<script>
// Navbar scroll effect
(function(){
  var nav    = document.getElementById('vpNav');
  if (!nav) return;
  var isHome = <?php echo (isset($currentPage) && $currentPage === 'index.php') ? 'true' : 'false'; ?>;
  function setScroll() {
    if (!isHome || window.scrollY > 40) {
      nav.classList.add('scrolled');
    } else {
      nav.classList.remove('scrolled');
    }
  }
  setScroll();
  window.addEventListener('scroll', setScroll, { passive: true });
})();

// Mobile menu
(function(){
  var btn   = document.getElementById('vpHamburger');
  var menu  = document.getElementById('vpMobileMenu');
  var close = document.getElementById('vpMobileClose');
  if (!btn || !menu) return;
  function open()  { menu.classList.add('open');  document.body.style.overflow='hidden'; btn.setAttribute('aria-expanded','true'); }
  function shut()  { menu.classList.remove('open'); document.body.style.overflow=''; btn.setAttribute('aria-expanded','false'); }
  btn.addEventListener('click', open);
  if (close) close.addEventListener('click', shut);
  menu.addEventListener('click', function(e) { if (e.target === menu) shut(); });
})();

// Lightbox
(function(){
  var lb    = document.getElementById('vpLightbox');
  var img   = document.getElementById('vpLightboxImg');
  var cap   = document.getElementById('vpLightboxCaption');
  var close = document.getElementById('vpLightboxClose');
  if (!lb) return;

  window.openLightbox = function(src, caption) {
    img.src = src;
    if (cap) cap.textContent = caption || '';
    lb.classList.add('open');
    document.body.style.overflow = 'hidden';
  };
  function closeLb() { lb.classList.remove('open'); document.body.style.overflow=''; img.src=''; }
  if (close) close.addEventListener('click', closeLb);
  lb.addEventListener('click', function(e) { if(e.target===lb) closeLb(); });
  document.addEventListener('keydown', function(e) { if(e.key==='Escape') closeLb(); });
})();

// Scroll reveal
(function(){
  var els = document.querySelectorAll('.reveal');
  if (!els.length) return;
  var io = new IntersectionObserver(function(entries){
    entries.forEach(function(e){
      if(e.isIntersecting){ e.target.classList.add('visible'); io.unobserve(e.target); }
    });
  }, { threshold: 0.12 });
  els.forEach(function(el){ io.observe(el); });
})();
</script>
<?php include __DIR__ . '/chatbot-widget.php'; ?>
</body>
</html>
