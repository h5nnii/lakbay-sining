/**
 * Lakbay Sining — Filipino / English translation engine
 * Usage:  data-i18n="key"             → replaces element's textContent
 *         data-i18n-placeholder="key" → replaces input placeholder
 *         data-i18n-html="key"        → replaces innerHTML (for rich text)
 * Language stored in localStorage as 'lsLang' ('en' | 'fil').
 */
(function () {
  'use strict';

  /* ──────────────────────────────────────────────────────────
     DICTIONARY
  ────────────────────────────────────────────────────────── */
  var D = {
    en: {
      /* Nav */
      nav_home:              'Home',
      nav_discover:          'Discover',
      nav_gallery:           'Gallery',
      nav_artists:           'Artists',
      nav_events:            'Events',
      nav_news:              'News',
      nav_search_ph:         'Search artworks, artists…',
      nav_login:             'Login',
      nav_join_artist:       'Join as Artist',
      nav_artist_login:      'Artist Login',
      nav_artist_login_sub:  'Access your creative portfolio',
      nav_admin_login:       'Administrator Login',
      nav_admin_login_sub:   'Administrative portal access',
      lang_toggle_label:     'Language',
      /* Mobile nav */
      mob_discover:          'Discover Artworks',
      mob_gallery:           'Virtual Gallery',
      mob_artists:           'Local Artists',
      mob_events:            'Cultural Events',
      mob_news:              'News & Announcements',
      mob_search:            'Search',
      /* Buttons */
      btn_view_profile:      'View Profile',
      btn_view_all:          'View All',
      btn_register:          'Register as an Artist',
      btn_contact:           'Contact',
      btn_search:            'Search',
      btn_clear:             'Clear',
      btn_register_now:      'Register Now',
      btn_registered:        'Registered',
      /* Labels */
      lbl_verified:          'Verified Artist',
      lbl_biography:         'Biography',
      lbl_specialization:    'Specialization',
      lbl_experience:        'Experience',
      lbl_birthday:          'Birthday',
      lbl_artworks:          'Artworks',
      lbl_artwork:           'Artwork',
      lbl_featured:          'Featured',
      lbl_about:             'About',
      lbl_exhibitions:       'Exhibitions',
      lbl_awards:            'Awards & Recognition',
      lbl_years:             'years',
      lbl_approved:          'approved',
      lbl_today:             'Today!',
      lbl_view_profile:      'View profile',
      lbl_send_msg:          'Send a message',
      /* Section headings */
      sec_local_artists:     'Local Artists',
      sec_featured_artists:  'Featured Artists',
      sec_featured_artworks: 'Featured Artworks',
      sec_cultural_events:   'Cultural Events',
      sec_latest_news:       'Latest News',
      sec_join:              'Join Our Community',
      sec_are_artist:        'Are you an artist?',
      sec_join_sub:          "Register to share your artworks with the public and be part of San Juan’s cultural legacy.",
      /* Gallery / Art Walk */
      gal_hint:              'Use arrows or swipe to walk through the gallery',
      gal_change_companion:  'Change Companion',
      gal_art_guide:         'Art Guide',
      gal_preparing:         'Gallery is being prepared',
      gal_no_artworks:       'No artworks yet',
      /* Artist page tabs */
      tab_artworks:          'ARTWORKS',
      tab_about:             'ABOUT',
      /* Artists listing */
      art_search_ph:         'Search by name or specialization…',
      art_meet:              'Meet the',
      art_verified_of:       'verified artists of San Juan, Batangas',
      art_no_found:          'No artists found',
      art_no_yet:            'No artists yet',
      /* Events */
      evt_upcoming:          'Upcoming',
      evt_ongoing:           'Ongoing',
      evt_completed:         'Completed',
      evt_free:              'Free',
      /* Footer */
      foot_hub:              'Cultural Art Hub',
      foot_tagline:          'Celebrating the cultural heritage of San Juan, Batangas through art and creativity.',
      foot_links:            'Quick Links',
      foot_contact:          'Contact Us',
      foot_rights:           'All rights reserved.',
      foot_made:             'Made with ❤️ for San Juan, Batangas',
      /* Artist details */
      det_artist_details:    'ARTIST DETAILS',
      det_contact:           'Contact',
      det_choose_channel:    'Choose your preferred way to reach out:',
    },

    fil: {
      /* Nav */
      nav_home:              'Tahanan',
      nav_discover:          'Tuklasin',
      nav_gallery:           'Galeriya',
      nav_artists:           'Mga Artista',
      nav_events:            'Mga Kaganapan',
      nav_news:              'Balita',
      nav_search_ph:         'Maghanap ng obra, artista…',
      nav_login:             'Mag-login',
      nav_join_artist:       'Sumali bilang Artista',
      nav_artist_login:      'Login ng Artista',
      nav_artist_login_sub:  'Buksan ang iyong portfolio',
      nav_admin_login:       'Login ng Administrador',
      nav_admin_login_sub:   'Para sa mga awtorisadong tauhan',
      lang_toggle_label:     'Wika',
      /* Mobile nav */
      mob_discover:          'Tuklasin ang mga Obra',
      mob_gallery:           'Virtual na Galeriya',
      mob_artists:           'Mga Lokal na Artista',
      mob_events:            'Mga Pangkulturang Kaganapan',
      mob_news:              'Balita at Anunsyo',
      mob_search:            'Maghanap',
      /* Buttons */
      btn_view_profile:      'Tingnan ang Profile',
      btn_view_all:          'Tingnan Lahat',
      btn_register:          'Mag-rehistro bilang Artista',
      btn_contact:           'Makipag-ugnayan',
      btn_search:            'Maghanap',
      btn_clear:             'I-alis',
      btn_register_now:      'Mag-rehistro Ngayon',
      btn_registered:        'Nakarehistrong na',
      /* Labels */
      lbl_verified:          'Verified na Artista',
      lbl_biography:         'Talambuhay',
      lbl_specialization:    'Espesyalidad',
      lbl_experience:        'Karanasan',
      lbl_birthday:          'Kaarawan',
      lbl_artworks:          'Mga Obra',
      lbl_artwork:           'Obra',
      lbl_featured:          'Tampok',
      lbl_about:             'Tungkol',
      lbl_exhibitions:       'Mga Eksibisyon',
      lbl_awards:            'Mga Parangal at Pagkilala',
      lbl_years:             'taon',
      lbl_approved:          'naaprubahan',
      lbl_today:             'Ngayon!',
      lbl_view_profile:      'Tingnan ang profile',
      lbl_send_msg:          'Magpadala ng mensahe',
      /* Section headings */
      sec_local_artists:     'Mga Lokal na Artista',
      sec_featured_artists:  'Mga Tampok na Artista',
      sec_featured_artworks: 'Mga Tampok na Obra',
      sec_cultural_events:   'Mga Pangkulturang Kaganapan',
      sec_latest_news:       'Pinakabagong Balita',
      sec_join:              'Sumali sa Aming Komunidad',
      sec_are_artist:        'Ikaw ba ay isang Artista?',
      sec_join_sub:          'Mag-rehistro upang ibahagi ang iyong mga obra sa publiko at maging bahagi ng kultura ng San Juan.',
      /* Gallery / Art Walk */
      gal_hint:              'Gamitin ang mga pana o mag-swipe para maglakad sa galeriya',
      gal_change_companion:  'Palitan ang Kasama',
      gal_art_guide:         'Gabay sa Sining',
      gal_preparing:         'Inihahanda ang galeriya',
      gal_no_artworks:       'Wala pang mga obra',
      /* Artist page tabs */
      tab_artworks:          'MGA OBRA',
      tab_about:             'TUNGKOL',
      /* Artists listing */
      art_search_ph:         'Maghanap ng pangalan o espesyalidad…',
      art_meet:              'Kilalanin ang',
      art_verified_of:       'verified na artista ng San Juan, Batangas',
      art_no_found:          'Walang nahanap na artista',
      art_no_yet:            'Wala pang artista',
      /* Events */
      evt_upcoming:          'Paparating',
      evt_ongoing:           'Nagaganap',
      evt_completed:         'Tapos na',
      evt_free:              'Libre',
      /* Footer */
      foot_hub:              'Sentro ng Sining at Kultura',
      foot_tagline:          'Ipinagdiriwang ang kultura ng San Juan, Batangas sa pamamagitan ng sining at pagkamalikhain.',
      foot_links:            'Mga Mabilis na Link',
      foot_contact:          'Makipag-ugnayan',
      foot_rights:           'Lahat ng karapatan ay nakalaan.',
      foot_made:             'Ginawa nang may ❤️ para sa San Juan, Batangas',
      /* Artist details */
      det_artist_details:    'DETALYE NG ARTISTA',
      det_contact:           'Makipag-ugnayan',
      det_choose_channel:    'Pumili ng paraan upang makipag-ugnayan:',
    }
  };

  /* ──────────────────────────────────────────────────────────
     STATE
  ────────────────────────────────────────────────────────── */
  var STORAGE_KEY = 'lsLang';
  var current = localStorage.getItem(STORAGE_KEY) || 'en';

  /* ──────────────────────────────────────────────────────────
     APPLY TRANSLATIONS
  ────────────────────────────────────────────────────────── */
  function t(key) {
    return (D[current] && D[current][key]) || (D['en'][key]) || key;
  }

  function applyAll() {
    var lang = D[current];

    /* data-i18n → textContent */
    document.querySelectorAll('[data-i18n]').forEach(function (el) {
      var key = el.getAttribute('data-i18n');
      if (lang[key] !== undefined) el.textContent = lang[key];
    });

    /* data-i18n-placeholder → placeholder */
    document.querySelectorAll('[data-i18n-placeholder]').forEach(function (el) {
      var key = el.getAttribute('data-i18n-placeholder');
      if (lang[key] !== undefined) el.placeholder = lang[key];
    });

    /* data-i18n-html → innerHTML (trusted static strings only) */
    document.querySelectorAll('[data-i18n-html]').forEach(function (el) {
      var key = el.getAttribute('data-i18n-html');
      if (lang[key] !== undefined) el.innerHTML = lang[key];
    });

    /* data-i18n-aria → aria-label */
    document.querySelectorAll('[data-i18n-aria]').forEach(function (el) {
      var key = el.getAttribute('data-i18n-aria');
      if (lang[key] !== undefined) el.setAttribute('aria-label', lang[key]);
    });

    /* Update html lang attribute */
    document.documentElement.lang = current === 'fil' ? 'fil' : 'en';

    /* Update toggle buttons */
    document.querySelectorAll('.ls-lang-btn').forEach(function (btn) {
      var lng = btn.getAttribute('data-lang');
      btn.classList.toggle('active', lng === current);
      btn.setAttribute('aria-pressed', lng === current ? 'true' : 'false');
    });
  }

  /* ──────────────────────────────────────────────────────────
     PUBLIC API
  ────────────────────────────────────────────────────────── */
  window.lsI18n = {
    get: function () { return current; },
    t:   t,
    set: function (lang) {
      if (!D[lang]) return;
      current = lang;
      localStorage.setItem(STORAGE_KEY, lang);
      applyAll();
    },
    toggle: function () {
      window.lsI18n.set(current === 'en' ? 'fil' : 'en');
    },
    apply: applyAll
  };

  /* Run on DOMContentLoaded */
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', applyAll);
  } else {
    applyAll();
  }
})();
