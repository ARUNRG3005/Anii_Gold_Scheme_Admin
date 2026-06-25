<?php
/**
 * ANII Admin Dashboard — Compose Notification
 */
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$page_title  = 'Compose Notification';
$active_page = 'notifications';
?>
<!DOCTYPE html>
<html lang="en">
<?php include ROOT_PATH . '/includes/partials/head.php'; ?>
<body>
<meta name="base-url" content="<?= BASE_URL ?>">
<meta name="csrf-token" content="<?= csrf_token() ?>">

<div class="app-wrapper">
  <?php include ROOT_PATH . '/includes/partials/sidebar.php'; ?>

  <div class="main-content">
    <?php include ROOT_PATH . '/includes/partials/navbar.php'; ?>

    <div class="page-content">

      <!-- Page Header -->
      <div class="page-header">
        <div class="page-header-left">
          <h1 class="page-title"><i class="ti ti-mail-forward"></i> Broadcast Notifications</h1>
          <p class="text-muted">Compose push notifications, emails, SMS alerts, or WhatsApp reminders.</p>
        </div>
        <div class="page-header-right">
          <a href="<?= BASE_URL ?>/modules/notifications/history.php" class="btn btn-outline btn-sm">
            <i class="ti ti-history"></i> Broadcast History
          </a>
        </div>
      </div>

      <div style="max-width:800px; margin:0 auto;">
        <div class="card">
          <div class="card-header">
            <span class="card-title">Compose Message</span>
          </div>
          <div class="card-body" style="padding:32px;">
            <form id="broadcastForm">
              <?= csrf_field() ?>

              <!-- Target Type Selector -->
              <div class="form-group">
                <label class="form-label" for="target_type">Target Audience *</label>
                <select name="target_type" id="target_type" class="form-control" onchange="toggleTargetSelector(this.value)">
                  <option value="all">All Customers</option>
                  <option value="customer">Specific Customer</option>
                </select>
              </div>

              <!-- Specific Customer Autocomplete Search (Shown only when target_type = 'customer') -->
              <div class="form-group autocomplete-wrapper" id="custSelectorWrapper" style="display:none;">
                <label class="form-label">Search Customer *</label>
                <div class="input-group">
                  <i class="ti ti-search input-group-icon"></i>
                  <input type="text" id="custSearchInput" class="form-control" placeholder="Type customer name, email or phone...">
                  <input type="hidden" name="target_id" id="custSearchVal">
                </div>
                <div class="autocomplete-list" id="custSearchList"></div>
                <div id="selectedCustName" class="text-mono" style="font-size:12px; color:var(--color-gold); margin-top:6px; display:none;"></div>
              </div>

              <!-- Channel selection (push, sms, email, whatsapp) -->
              <div class="form-group">
                <label class="form-label">Delivery Channels *</label>
                <div class="channel-grid">
                  <div class="channel-option">
                    <input type="checkbox" name="channels[]" id="chan_push" value="push" checked>
                    <label class="channel-label" for="chan_push">
                      <i class="ti ti-device-mobile"></i> Push Notify
                    </label>
                  </div>
                  <div class="channel-option">
                    <input type="checkbox" name="channels[]" id="chan_email" value="email">
                    <label class="channel-label" for="chan_email">
                      <i class="ti ti-mail"></i> Email
                    </label>
                  </div>
                  <div class="channel-option">
                    <input type="checkbox" name="channels[]" id="chan_sms" value="sms">
                    <label class="channel-label" for="chan_sms">
                      <i class="ti ti-message-dots"></i> SMS Alert
                    </label>
                  </div>
                  <div class="channel-option">
                    <input type="checkbox" name="channels[]" id="chan_whatsapp" value="whatsapp">
                    <label class="channel-label" for="chan_whatsapp">
                      <i class="ti ti-brand-whatsapp"></i> WhatsApp
                    </label>
                  </div>
                </div>
              </div>

              <!-- Title -->
              <div class="form-group">
                <label class="form-label" for="title">Broadcast Title / Subject *</label>
                <div class="input-group">
                  <i class="ti ti-heading input-group-icon"></i>
                  <input type="text" id="title" name="title" class="form-control" placeholder="e.g. Special Gold Scheme Bonus Offer!" required>
                </div>
              </div>

              <!-- Body Message -->
              <div class="form-group">
                <label class="form-label" for="body">Message Body *</label>
                <textarea id="body" name="body" class="form-control" rows="5" placeholder="Write your broadcast message details here..." required></textarea>
              </div>

              <!-- Actions -->
              <div style="display:flex; justify-content:flex-end; gap:12px; margin-top:32px;">
                <button type="button" class="btn btn-outline" onclick="dispatchBroadcast(false, this)" id="draftBtn">
                  <span class="btn-spinner"></span>
                  <span class="btn-text"><i class="ti ti-folder"></i> Save to Drafts</span>
                </button>
                <button type="button" class="btn btn-gold" onclick="dispatchBroadcast(true, this)" id="sendBtn">
                  <span class="btn-spinner"></span>
                  <span class="btn-text"><i class="ti ti-send"></i> Dispatch Broadcast</span>
                </button>
              </div>

            </form>
          </div>
        </div>
      </div>

    </div><!-- /.page-content -->
  </div><!-- /.main-content -->
</div><!-- /.app-wrapper -->

<?php include ROOT_PATH . '/includes/partials/footer.php'; ?>
<script>
  function toggleTargetSelector(val) {
    const wrap = document.getElementById('custSelectorWrapper');
    if (val === 'customer') {
      wrap.style.display = 'block';
      document.getElementById('custSearchInput').required = true;
    } else {
      wrap.style.display = 'none';
      document.getElementById('custSearchInput').required = false;
      document.getElementById('custSearchVal').value = '';
      document.getElementById('selectedCustName').style.display = 'none';
    }
  }

  document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('custSearchInput');
    const searchVal   = document.getElementById('custSearchVal');
    const searchList  = document.getElementById('custSearchList');
    const selectedDiv = document.getElementById('selectedCustName');

    let debounce;
    searchInput.addEventListener('input', function() {
      clearTimeout(debounce);
      const query = this.value.trim();
      if (query.length < 2) {
        searchList.classList.remove('open');
        return;
      }

      debounce = setTimeout(async () => {
        const resp = await fetch('<?= BASE_URL ?>/api/customers.php?search=' + encodeURIComponent(query));
        const json = await resp.json();
        searchList.innerHTML = '';
        if (json.success && json.data.length > 0) {
          json.data.forEach(cust => {
            const item = document.createElement('div');
            item.className = 'autocomplete-item';
            item.innerHTML = `
              <div>
                <strong>${escHtml(cust.full_name)}</strong>
                <div style="font-size:11px;color:var(--color-text-secondary);">${escHtml(cust.email)}</div>
              </div>
              <div class="autocomplete-item-sub">${escHtml(cust.phone)}</div>
            `;
            item.addEventListener('click', () => {
              searchVal.value = cust.id;
              searchInput.value = '';
              selectedDiv.textContent = 'Selected Recipient: ' + cust.full_name + ' (' + cust.phone + ')';
              selectedDiv.style.display = 'block';
              searchList.classList.remove('open');
            });
            searchList.appendChild(item);
          });
          searchList.classList.add('open');
        } else {
          searchList.innerHTML = '<div class="autocomplete-item text-muted">No customers found.</div>';
          searchList.classList.add('open');
        }
      }, 300);
    });

    document.addEventListener('click', e => {
      if (!searchInput.contains(e.target) && !searchList.contains(e.target)) {
        searchList.classList.remove('open');
      }
    });
  });

  async function dispatchBroadcast(sendNow, btn) {
    const form = document.getElementById('broadcastForm');
    const targetType = document.getElementById('target_type').value;
    const targetVal  = document.getElementById('custSearchVal').value;

    if (targetType === 'customer' && !targetVal) {
      showToast('Please search and select a specific customer.', 'error');
      return;
    }

    const title = document.getElementById('title').value.trim();
    const body  = document.getElementById('body').value.trim();
    if (!title || !body) {
      showToast('Title and Message Body are required.', 'error');
      return;
    }

    // Check if at least one checkbox is checked
    const checked = form.querySelectorAll('input[name="channels[]"]:checked');
    if (checked.length === 0) {
      showToast('Please select at least one delivery channel.', 'error');
      return;
    }

    btn.classList.add('loading');
    btn.disabled = true;

    try {
      const formData = new FormData(form);
      if (sendNow) {
        formData.append('send_now', '1');
      }

      const resp = await fetch('<?= BASE_URL ?>/api/notifications.php', {
        method: 'POST',
        body: formData
      });
      const json = await resp.json();
      showToast(json.message, json.success ? 'success' : 'error');
      if (json.success) {
        setTimeout(() => window.location.href = '<?= BASE_URL ?>/modules/notifications/history.php', 1000);
      }
    } catch (e) {
      showToast('Network error dispatching broadcast.', 'error');
    } finally {
      btn.classList.remove('loading');
      btn.disabled = false;
    }
  }
</script>
</body>
</html>
