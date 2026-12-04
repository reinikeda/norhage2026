(function () {
  'use strict';

  var cfg = window.NH_CC || {};
  var root = document.getElementById('nh-cc');
  if (!root) return;

  window.dataLayer = window.dataLayer || [];
  function gtag() {
    window.dataLayer.push(arguments);
  }
  window.gtag = window.gtag || gtag;

  var prefs = root.querySelector('#nh-cc-prefs');
  var customizeBtn = root.querySelector('[data-nh-cc-customize]');
  var reopenBtns = document.querySelectorAll('[data-nh-cc-reopen]');
  var floatingReopen = document.getElementById('nh-cc-reopen');

  function boolCat(el) {
    return !!(el && el.checked);
  }

  function readCategoriesFromUi() {
    return {
      necessary: 1,
      preferences: boolCat(root.querySelector('[data-nh-cc-cat="preferences"]')),
      analytics: boolCat(root.querySelector('[data-nh-cc-cat="analytics"]')),
      marketing: boolCat(root.querySelector('[data-nh-cc-cat="marketing"]')),
    };
  }

  function setCategoriesOnUi(cats) {
    ['preferences', 'analytics', 'marketing'].forEach(function (key) {
      var el = root.querySelector('[data-nh-cc-cat="' + key + '"]');
      if (el) el.checked = !!(cats && cats[key]);
    });
  }

  function signalsFromCategories(cats) {
    var prefsOn = !!(cats && cats.preferences);
    var analyticsOn = !!(cats && cats.analytics);
    var marketingOn = !!(cats && cats.marketing);
    return {
      ad_storage: marketingOn ? 'granted' : 'denied',
      ad_user_data: marketingOn ? 'granted' : 'denied',
      ad_personalization: marketingOn ? 'granted' : 'denied',
      analytics_storage: analyticsOn ? 'granted' : 'denied',
      functionality_storage: 'granted',
      personalization_storage: prefsOn ? 'granted' : 'denied',
      security_storage: 'granted',
    };
  }

  function encodeCookie(cats) {
    var payload = {
      v: Number(cfg.revision) || 1,
      preferences: cats.preferences ? 1 : 0,
      analytics: cats.analytics ? 1 : 0,
      marketing: cats.marketing ? 1 : 0,
      ts: Math.floor(Date.now() / 1000),
    };
    return encodeURIComponent(JSON.stringify(payload));
  }

  function writeCookie(cats) {
    var days = Number(cfg.expiryDays) || 182;
    var maxAge = Math.max(1, days) * 24 * 60 * 60;
    var secure = location.protocol === 'https:' ? '; Secure' : '';
    document.cookie =
      (cfg.cookieName || 'nh_cc') +
      '=' +
      encodeCookie(cats) +
      '; Path=/; Max-Age=' +
      maxAge +
      '; SameSite=Lax' +
      secure;
  }

  function consentDataLayerFields(cats, signals, source) {
    return {
      nh_consent: cats,
      nh_consent_source: source || 'banner',
      // Prefixed fields for GTM Data Layer Variables.
      nh_cm_ad_storage: signals.ad_storage,
      nh_cm_ad_user_data: signals.ad_user_data,
      nh_cm_ad_personalization: signals.ad_personalization,
      nh_cm_analytics_storage: signals.analytics_storage,
      nh_cm_functionality_storage: signals.functionality_storage,
      nh_cm_personalization_storage: signals.personalization_storage,
      nh_cm_security_storage: signals.security_storage,
      // Unprefixed aliases (Simo Ahava / common Consent Mode templates).
      ad_storage: signals.ad_storage,
      ad_user_data: signals.ad_user_data,
      ad_personalization: signals.ad_personalization,
      analytics_storage: signals.analytics_storage,
      functionality_storage: signals.functionality_storage,
      personalization_storage: signals.personalization_storage,
      security_storage: signals.security_storage,
    };
  }

  function pushConsentDataLayer(cats, signals, source) {
    // Two-step push: set DLV values first, then fire the event.
    // Same-push event+values often leaves GTM variables empty → Consent Update tag writes "denied".
    window.dataLayer.push(consentDataLayerFields(cats, signals, source));
    window.dataLayer.push({ event: 'nh_consent_update' });
  }

  function applyConsent(cats, source) {
    cats = {
      necessary: 1,
      preferences: cats.preferences ? 1 : 0,
      analytics: cats.analytics ? 1 : 0,
      marketing: cats.marketing ? 1 : 0,
    };

    var signals = signalsFromCategories(cats);
    var updateVia = cfg.updateVia === 'plugin' ? 'plugin' : 'gtm';

    // Plugin mode updates Google here. GTM mode leaves update to the Consent - Update tag
    // (Google + Microsoft Clarity/Bing) so there is only one Consent Update command.
    if (updateVia === 'plugin') {
      gtag('consent', 'update', signals);
    }

    if (cfg.adsDataRedaction) {
      gtag('set', 'ads_data_redaction', signals.ad_storage === 'denied');
    }
    if (cfg.urlPassthrough) {
      gtag('set', 'url_passthrough', true);
    }

    pushConsentDataLayer(cats, signals, source || 'banner');

    writeCookie(cats);
    cfg.hasChoice = true;
    cfg.categories = cats;

    maybeInjectGtm(cats);
    hideBanner();
    showReopen();
  }

  function gtmAlreadyLoaded() {
    return !!document.getElementById('nh-cc-gtm') || !!window.google_tag_manager;
  }

  function injectGtm(id) {
    if (!id || gtmAlreadyLoaded()) return;
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({ 'gtm.start': new Date().getTime(), event: 'gtm.js' });
    var f = document.getElementsByTagName('script')[0];
    var j = document.createElement('script');
    j.id = 'nh-cc-gtm';
    j.async = true;
    j.src = 'https://www.googletagmanager.com/gtm.js?id=' + encodeURIComponent(id);
    f.parentNode.insertBefore(j, f);
  }

  function maybeInjectGtm(cats) {
    if (!cfg.injectGtm) return;
    var id = cfg.gtmId || window.NH_CC_GTM_DEFERRED || '';
    if (!id) return;
    if (cfg.mode === 'basic') {
      if (cats.analytics || cats.marketing) injectGtm(id);
      return;
    }
    injectGtm(id);
  }

  function showBanner() {
    root.hidden = false;
    root.setAttribute('data-open', '1');
    document.documentElement.classList.add('nh-cc-open');
    var focusBtn = root.querySelector('[data-nh-cc-accept]');
    if (focusBtn) focusBtn.focus();
  }

  function hideBanner() {
    root.hidden = true;
    root.removeAttribute('data-open');
    document.documentElement.classList.remove('nh-cc-open');
    if (prefs) {
      prefs.hidden = true;
      if (customizeBtn) customizeBtn.setAttribute('aria-expanded', 'false');
    }
  }

  function showReopen() {
    if (!cfg.showReopen) return;
    reopenBtns.forEach(function (btn) {
      if (btn === floatingReopen) btn.hidden = false;
    });
  }

  function openCustomize() {
    if (!prefs) return;
    prefs.hidden = false;
    if (customizeBtn) customizeBtn.setAttribute('aria-expanded', 'true');
  }

  var acceptBtn = root.querySelector('[data-nh-cc-accept]');
  var rejectBtn = root.querySelector('[data-nh-cc-reject]');
  var saveBtn = root.querySelector('[data-nh-cc-save]');

  if (acceptBtn) {
    acceptBtn.addEventListener('click', function () {
      applyConsent({ necessary: 1, preferences: 1, analytics: 1, marketing: 1 }, 'accept_all');
    });
  }

  if (rejectBtn) {
    rejectBtn.addEventListener('click', function () {
      applyConsent({ necessary: 1, preferences: 0, analytics: 0, marketing: 0 }, 'reject_all');
    });
  }

  if (customizeBtn) {
    customizeBtn.addEventListener('click', function () {
      openCustomize();
    });
  }

  if (saveBtn) {
    saveBtn.addEventListener('click', function () {
      applyConsent(readCategoriesFromUi(), 'save_preferences');
    });
  }

  reopenBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      setCategoriesOnUi(cfg.categories || {});
      showBanner();
      openCustomize();
    });
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && root.getAttribute('data-open') === '1' && cfg.hasChoice) {
      hideBanner();
    }
  });

  if (!cfg.hasChoice) {
    showBanner();
  } else {
    setCategoriesOnUi(cfg.categories || {});
    showReopen();
  }
})();
