/* =============================================
   CampusP2P — Dashboard App JS (Mono)
   ============================================= */

// Sidebar toggle (mobile)
const sidebar        = document.getElementById('sidebar');
const sidebarOverlay = document.getElementById('sidebarOverlay');
const sidebarToggle  = document.getElementById('sidebarToggle');

function openSidebar()  { sidebar?.classList.add('open'); sidebarOverlay?.classList.add('show'); document.body.style.overflow='hidden'; }
function closeSidebar() { sidebar?.classList.remove('open'); sidebarOverlay?.classList.remove('show'); document.body.style.overflow=''; }

sidebarToggle?.addEventListener('click', openSidebar);
sidebarOverlay?.addEventListener('click', closeSidebar);

function checkWidth() {
  const isMobile = window.innerWidth <= 1024;
  if (sidebarToggle) sidebarToggle.style.display = isMobile ? 'flex' : 'none';
  if (!isMobile) closeSidebar();
}
window.addEventListener('resize', checkWidth);
checkWidth();

// Faculty tabs
document.querySelectorAll('.tab-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    const tab = btn.dataset.tab;
    btn.closest('.tab-bar').querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('[id^="tab-"]').forEach(el => el.style.display = 'none');
    const target = document.getElementById('tab-' + tab);
    if (target) target.style.display = '';
  });
});

// Flash message auto-dismiss
document.querySelectorAll('.alert').forEach(alert => {
  setTimeout(() => {
    alert.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
    alert.style.opacity = '0';
    alert.style.transform = 'translateY(-8px)';
    setTimeout(() => alert.remove(), 400);
  }, 4000);
});

// Animate metric numbers
document.querySelectorAll('.metric-num').forEach(el => {
  const text = el.textContent.trim().replace(/,/g,'');
  const num  = parseInt(text);
  if (!isNaN(num) && num > 0) {
    const duration = 1000;
    const start = performance.now();
    const fmt = n => n.toLocaleString();
    const update = now => {
      const p = Math.min((now - start) / duration, 1);
      const ease = 1 - Math.pow(1 - p, 3);
      el.textContent = fmt(Math.round(ease * num));
      if (p < 1) requestAnimationFrame(update);
      else el.textContent = fmt(num);
    };
    el.textContent = '0';
    requestAnimationFrame(update);
  }
});

// Global search
const globalSearch = document.getElementById('globalSearch');
globalSearch?.addEventListener('keydown', e => {
  if (e.key === 'Enter' && globalSearch.value.trim())
    window.location.href = `/campusp2p/search.php?q=${encodeURIComponent(globalSearch.value.trim())}`;
});

// Smooth hover on nav items
document.querySelectorAll('.nav-item').forEach(item => {
  item.addEventListener('mouseenter', function() {
    if (!this.classList.contains('active')) {
      this.style.paddingLeft = '14px';
    }
  });
  item.addEventListener('mouseleave', function() {
    this.style.paddingLeft = '';
  });
});

// Notifications dropdown
(function() {
  const btn = document.getElementById('notifBtn');
  const dropdown = document.getElementById('notifDropdown');
  const list = dropdown?.querySelector('.notif-list');

  if (!btn || !dropdown) return;

  function closeDropdown() {
    btn.setAttribute('aria-expanded', 'false');
    dropdown.hidden = true;
  }

  function openDropdown() {
    btn.setAttribute('aria-expanded', 'true');
    dropdown.hidden = false;
    // remove visual dot when opened
    btn.classList.remove('notif-dot');
    // try fetching notifications from API; if fails, show empty
    fetch('/campusp2p/api/notifications.php')
      .then(r => {
        if (!r.ok) throw new Error('no-api');
        return r.json();
      })
      .then(data => {
        // expected data = [{id, title, body, time, unread}]
        if (!Array.isArray(data) || data.length === 0) {
          list.innerHTML = '<div class="notif-empty">No notifications</div>';
          return;
        }
        list.innerHTML = '';
        data.forEach(n => {
          const item = document.createElement('div');
          item.className = 'list-item';
          item.innerHTML = `
            <div class="list-item-icon">🔔</div>
            <div class="list-item-info">
              <div class="list-item-title">${(n.title||'Notification')}</div>
              <div class="list-item-sub">${(n.body||'')}</div>
            </div>
            <div class="list-item-meta">${(n.time||'')}</div>
          `;
          list.appendChild(item);
        });
      })
      .catch(() => {
        // show fallback
        list.innerHTML = '<div class="notif-empty">No notifications</div>';
      });
  }

  btn.addEventListener('click', (e) => {
    e.stopPropagation();
    if (dropdown.hidden) openDropdown(); else closeDropdown();
  });

  // close when clicking elsewhere
  document.addEventListener('click', (e) => {
    if (!dropdown.contains(e.target) && e.target !== btn) closeDropdown();
  });

})();
