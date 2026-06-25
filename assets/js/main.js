/**
 * ANII Admin Dashboard — Main JavaScript
 * Handles: sidebar toggle, profile dropdown, count-up, global search, profile dropdown
 */

// ─── Sidebar ──────────────────────────────────────────────────────────────────
function toggleSidebar() {
  const sidebar  = document.getElementById('sidebar');
  const overlay  = document.getElementById('sidebarOverlay');
  if (!sidebar) return;
  sidebar.classList.toggle('mobile-open');
  overlay.classList.toggle('active');
  document.body.style.overflow = sidebar.classList.contains('mobile-open') ? 'hidden' : '';
}

function closeSidebar() {
  const sidebar = document.getElementById('sidebar');
  const overlay = document.getElementById('sidebarOverlay');
  if (!sidebar) return;
  sidebar.classList.remove('mobile-open');
  overlay.classList.remove('active');
  document.body.style.overflow = '';
}

// Close sidebar on Escape key
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') closeSidebar();
});

// ─── Profile Dropdown ─────────────────────────────────────────────────────────
function toggleProfileDropdown() {
  const trigger  = document.getElementById('profileDropdownTrigger');
  const dropdown = document.getElementById('profileDropdown');
  if (!dropdown) return;
  const isHidden = dropdown.hidden;
  dropdown.hidden = !isHidden;
  if (trigger) {
    trigger.classList.toggle('open', isHidden);
    trigger.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
  }
}

// Close dropdown when clicking outside
document.addEventListener('click', function(e) {
  const trigger  = document.getElementById('profileDropdownTrigger');
  const dropdown = document.getElementById('profileDropdown');
  if (trigger && dropdown && !trigger.contains(e.target)) {
    dropdown.hidden = true;
    trigger.classList.remove('open');
    trigger.setAttribute('aria-expanded', 'false');
  }
});

// ─── Count-Up Animation ───────────────────────────────────────────────────────
function animateCountUp(el, target, duration = 1200) {
  const prefix = el.dataset.countupPrefix || '';
  const suffix = el.dataset.countupSuffix || '';
  const isFloat = String(target).includes('.');
  let start = null;

  function step(timestamp) {
    if (!start) start = timestamp;
    const progress = Math.min((timestamp - start) / duration, 1);
    // Ease out cubic
    const eased = 1 - Math.pow(1 - progress, 3);
    const current = eased * target;
    el.textContent = prefix + (isFloat ? current.toFixed(1) : Math.floor(current).toLocaleString('en-IN')) + suffix;
    if (progress < 1) requestAnimationFrame(step);
    else el.textContent = prefix + (isFloat ? target.toFixed(1) : target.toLocaleString('en-IN')) + suffix;
  }

  requestAnimationFrame(step);
}

// ─── Toast Notification System ────────────────────────────────────────────────
function showToast(message, type = 'success', title = '', duration = 3500) {
  const container = document.getElementById('toastContainer');
  if (!container) return;

  const icons = {
    success: 'ti-circle-check',
    error:   'ti-alert-circle',
    warning: 'ti-alert-triangle',
    info:    'ti-info-circle',
  };

  const titles = {
    success: title || 'Success',
    error:   title || 'Error',
    warning: title || 'Warning',
    info:    title || 'Info',
  };

  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  toast.setAttribute('role', 'alert');
  toast.innerHTML = `
    <div class="toast-icon"><i class="ti ${icons[type] || icons.info}"></i></div>
    <div class="toast-body">
      <div class="toast-title">${escHtml(titles[type])}</div>
      <div class="toast-message">${escHtml(message)}</div>
    </div>
    <button class="toast-close" onclick="dismissToast(this.parentElement)" aria-label="Dismiss">
      <i class="ti ti-x"></i>
    </button>
  `;

  container.appendChild(toast);

  setTimeout(() => dismissToast(toast), duration);
}

function dismissToast(toast) {
  if (!toast || !toast.parentElement) return;
  toast.classList.add('hiding');
  setTimeout(() => toast.remove(), 280);
}

function escHtml(str) {
  const div = document.createElement('div');
  div.appendChild(document.createTextNode(str));
  return div.innerHTML;
}

// ─── Toggle Password (generic) ────────────────────────────────────────────────
function togglePassword(fieldId, btn) {
  const field = document.getElementById(fieldId);
  const icon  = btn.querySelector('i');
  if (!field || !icon) return;
  if (field.type === 'password') {
    field.type = 'text';
    icon.className = 'ti ti-eye-off';
    btn.title = 'Hide password';
  } else {
    field.type = 'password';
    icon.className = 'ti ti-eye';
    btn.title = 'Show password';
  }
}

// ─── Modal Helpers ────────────────────────────────────────────────────────────
function openModal(id) {
  const backdrop = document.getElementById(id);
  if (!backdrop) return;
  backdrop.classList.add('open');
  document.body.style.overflow = 'hidden';
  // Focus first focusable element
  setTimeout(() => {
    const focusable = backdrop.querySelector('button, [href], input, select, textarea');
    if (focusable) focusable.focus();
  }, 100);
}

function closeModal(id) {
  const backdrop = document.getElementById(id);
  if (!backdrop) return;
  backdrop.classList.remove('open');
  document.body.style.overflow = '';
}

// Close modal on backdrop click
document.addEventListener('click', function(e) {
  if (e.target.classList.contains('modal-backdrop')) {
    e.target.classList.remove('open');
    document.body.style.overflow = '';
  }
});

// ─── Drawer Helpers ───────────────────────────────────────────────────────────
function openDrawer(id) {
  const backdrop = document.getElementById(id);
  if (!backdrop) return;
  backdrop.classList.add('open');
  document.body.style.overflow = 'hidden';
}

function closeDrawer(id) {
  const backdrop = document.getElementById(id);
  if (!backdrop) return;
  backdrop.classList.remove('open');
  document.body.style.overflow = '';
}

// ─── Tabs ─────────────────────────────────────────────────────────────────────
function switchTab(tabId, paneId) {
  // Deactivate all tabs and panes in the same group
  const tabGroup = document.querySelector(`[data-tab-group="${tabId.split('-')[0]}"]`) || document.body;

  document.querySelectorAll('.tab-btn').forEach(btn => {
    if (btn.getAttribute('onclick')?.includes(tabId.split('-')[0]) || btn.dataset.tabGroup === tabId.split('-')[0]) {
      btn.classList.remove('active');
    }
  });
  document.querySelectorAll('.tab-pane').forEach(pane => {
    pane.classList.remove('active');
  });

  // Activate clicked
  const clickedBtn = document.getElementById(tabId);
  const targetPane = document.getElementById(paneId);
  if (clickedBtn) clickedBtn.classList.add('active');
  if (targetPane) targetPane.classList.add('active');
}

// ─── Password Strength Meter ──────────────────────────────────────────────────
function checkPasswordStrength(value, meterId) {
  const meter = document.getElementById(meterId);
  if (!meter) return;
  let score = 0;
  if (value.length >= 8)                       score++;
  if (/[A-Z]/.test(value))                     score++;
  if (/[0-9]/.test(value))                     score++;
  if (/[^A-Za-z0-9]/.test(value))              score++;

  const classes = ['', 'strength-weak', 'strength-fair', 'strength-good', 'strength-strong'];
  meter.className = 'password-strength ' + (classes[score] || '');
}

// ─── Upload Preview ───────────────────────────────────────────────────────────
function previewUpload(inputEl, previewId) {
  const preview = document.getElementById(previewId);
  if (!inputEl.files || !inputEl.files[0] || !preview) return;
  const reader = new FileReader();
  reader.onload = e => {
    preview.src = e.target.result;
    preview.style.display = 'block';
  };
  reader.readAsDataURL(inputEl.files[0]);
}

// ─── Confirm Delete Helper ─────────────────────────────────────────────────────
function confirmDelete(message, onConfirm) {
  if (window.confirm(message || 'Are you sure you want to delete this record?')) {
    onConfirm();
  }
}

// ─── Generic AJAX form submit ─────────────────────────────────────────────────
async function submitForm(formEl, btnEl) {
  if (btnEl) btnEl.classList.add('loading');
  try {
    const formData = new FormData(formEl);
    const resp = await fetch(formEl.action, {
      method: formEl.method || 'POST',
      body: formData,
    });
    const json = await resp.json();
    showToast(json.message, json.success ? 'success' : 'error');
    return json;
  } catch (err) {
    showToast('Network error. Please try again.', 'error');
    return { success: false };
  } finally {
    if (btnEl) btnEl.classList.remove('loading');
  }
}

// ─── Global Search ────────────────────────────────────────────────────────────
const globalSearchInput = document.getElementById('globalSearch');
if (globalSearchInput) {
  let debounceTimer;
  globalSearchInput.addEventListener('input', function() {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
      const q = this.value.trim();
      if (q.length >= 2) {
        window.location.href = BASE_URL + '/modules/customers/list.php?search=' + encodeURIComponent(q);
      }
    }, 500);
  });
}

// ─── Page Init ────────────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
  // Count-up animation on all KPI values
  document.querySelectorAll('[data-countup]').forEach(el => {
    const target = parseFloat(el.dataset.countup);
    if (!isNaN(target)) {
      // Observe when in viewport
      const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
          if (entry.isIntersecting) {
            animateCountUp(el, target);
            observer.unobserve(el);
          }
        });
      }, { threshold: 0.2 });
      observer.observe(el);
    }
  });

  // Auto-dismiss alerts after 5s
  document.querySelectorAll('.login-alert').forEach(alert => {
    setTimeout(() => {
      alert.style.opacity = '0';
      alert.style.transition = 'opacity 0.5s';
      setTimeout(() => alert.remove(), 500);
    }, 5000);
  });
});

// BASE_URL placeholder — set by PHP on each page
const BASE_URL = document.querySelector('meta[name="base-url"]')?.content || '';
