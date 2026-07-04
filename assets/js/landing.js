/* =============================================
   CampusP2P — Landing Page JS (Mono)
   ============================================= */

// Counter animation
function animateCounter(el, target, duration = 1800) {
  const start = performance.now();
  const update = now => {
    const p = Math.min((now - start) / duration, 1);
    const ease = 1 - Math.pow(1 - p, 3);
    el.textContent = Math.round(ease * target).toLocaleString();
    if (p < 1) requestAnimationFrame(update);
    else el.textContent = target.toLocaleString();
  };
  requestAnimationFrame(update);
}

// Trigger counters on scroll into view
const statEls = document.querySelectorAll('.stat-num[data-target]');
if (statEls.length) {
  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        animateCounter(entry.target, parseInt(entry.target.dataset.target));
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.5 });
  statEls.forEach(el => observer.observe(el));
}

// Staggered feature card reveal
const featureCards = document.querySelectorAll('.feature-card');
if (featureCards.length) {
  featureCards.forEach((card, i) => {
    card.style.opacity = '0';
    card.style.transform = 'translateY(20px)';
    card.style.transition = `opacity 0.5s ease ${i * 0.07}s, transform 0.5s ease ${i * 0.07}s`;
  });
  const fObserver = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.style.opacity = '1';
        entry.target.style.transform = 'translateY(0)';
      }
    });
  }, { threshold: 0.1 });
  featureCards.forEach(c => fObserver.observe(c));
}

// Mobile nav
const mobileBtn = document.getElementById('mobileMenuBtn');
const navLinks  = document.querySelector('.nav-links');
if (mobileBtn && navLinks) {
  mobileBtn.addEventListener('click', () => {
    const open = navLinks.style.display === 'flex';
    navLinks.style.cssText = open ? '' :
      'display:flex;flex-direction:column;position:absolute;top:68px;left:0;right:0;background:rgba(0,0,0,0.98);border-bottom:1px solid rgba(255,255,255,0.1);padding:16px;gap:8px;z-index:99;backdrop-filter:blur(20px);';
  });
}
