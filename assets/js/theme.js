/* =============================================
   CampusP2P — Theme Manager (B&W)
   ============================================= */

(function() {
  const KEY = 'campusp2p-theme';
  const DARK  = 'dark';
  const LIGHT = 'light';

  function getTheme() {
    try { return localStorage.getItem(KEY) || DARK; } catch(e) { return DARK; }
  }
  function setTheme(t) {
    try { localStorage.setItem(KEY, t); } catch(e) {}
    document.documentElement.setAttribute('data-theme', t);
    // Update all toggle buttons (use moon for dark, sun for light)
    document.querySelectorAll('.theme-toggle').forEach(btn => {
      var isDark = t === DARK;
      btn.textContent = isDark ? '🌙' : '☀';
      btn.title = isDark ? 'Switch to Light Mode' : 'Switch to Dark Mode';
      btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
    });
  }
  function toggle() {
    setTheme(getTheme() === DARK ? LIGHT : DARK);
  }

  // Apply immediately to avoid flash
  setTheme(getTheme());

  // Expose globally
  window.toggleTheme = toggle;
  window.initTheme   = function() { setTheme(getTheme()); };

  // After DOM ready
  document.addEventListener('DOMContentLoaded', function() {
    setTheme(getTheme());
    document.querySelectorAll('.theme-toggle').forEach(btn => {
      btn.addEventListener('click', toggle);
    });
  });
})();
