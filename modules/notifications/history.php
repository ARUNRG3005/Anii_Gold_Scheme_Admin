<?php
/**
 * ANII Admin Dashboard — Broadcast History
 */
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$page_title  = 'Broadcast History';
$active_page = 'notifications';

// Fetch all notifications from DB
$notifications = $pdo->query("
  SELECT n.*, a.name AS sender_name,
         CASE
           WHEN n.target_type = 'customer' THEN (SELECT full_name FROM customers WHERE id=n.target_id)
           WHEN n.target_type = 'admin' THEN (SELECT name FROM admins WHERE id=n.target_id)
           ELSE 'All Customers'
         END AS target_name
  FROM notifications n
  LEFT JOIN admins a ON n.created_by = a.id
  ORDER BY n.created_at DESC
")->fetchAll();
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
          <div class="breadcrumbs" style="font-size:12px; margin-bottom:6px; color:var(--color-text-secondary);">
            <a href="<?= BASE_URL ?>/dashboard.php">Dashboard</a> &gt;
            <a href="<?= BASE_URL ?>/modules/notifications/compose.php">Notifications</a> &gt;
            <span>History</span>
          </div>
          <h1 class="page-title"><i class="ti ti-history"></i> Broadcast Logs</h1>
          <p class="text-muted">Review dispatched messages and broadcast history.</p>
        </div>
        <div class="page-header-right">
          <a href="<?= BASE_URL ?>/modules/notifications/compose.php" class="btn btn-gold btn-sm">
            <i class="ti ti-mail-forward"></i> Compose Message
          </a>
        </div>
      </div>

      <!-- Table Card -->
      <div class="card">
        <div class="table-wrapper" style="border:none; border-radius:0;">
          <table class="data-table" id="notifTable" style="width:100%">
            <thead>
              <tr>
                <th>Recipient Audience</th>
                <th>Channels</th>
                <th>Title / Subject</th>
                <th>Message Content</th>
                <th>Status</th>
                <th>Sent / Created At</th>
                <th>Created By</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($notifications as $n): ?>
                <tr>
                  <td>
                    <strong><?= h($n['target_name']) ?></strong>
                    <br><span class="text-muted text-mono" style="font-size:10px; text-transform:uppercase;"><?= h($n['target_type']) ?></span>
                  </td>
                  <td>
                    <?php
                      $chans = explode(',', $n['channel']);
                      foreach ($chans as $ch) {
                        echo '<span class="badge badge-secondary" style="font-size:10px; margin-right:2px; text-transform:uppercase;">' . h($ch) . '</span>';
                      }
                    ?>
                  </td>
                  <td><strong><?= h($n['title']) ?></strong></td>
                  <td>
                    <div style="max-width:280px; font-size:12.5px; line-height:1.4; color:var(--color-text-secondary); display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden;" title="<?= h($n['body']) ?>">
                      <?= h($n['body']) ?>
                    </div>
                  </td>
                  <td><?= status_badge($n['status']) ?></td>
                  <td class="cell-mono text-muted">
                    <?= $n['sent_at'] ? format_datetime($n['sent_at']) : format_datetime($n['created_at']) . ' (Draft)' ?>
                  </td>
                  <td><?= h($n['sender_name'] ?? 'System') ?></td>
                  <td>
                    <div class="table-actions">
                      <button class="table-action-btn" title="View details" onclick="viewMessage(<?= $n['id'] ?>)">
                        <i class="ti ti-eye"></i>
                      </button>
                      <?php if (has_permission('manager')): ?>
                        <button class="table-action-btn danger" title="Delete Log" onclick="deleteNotif(<?= $n['id'] ?>)">
                          <i class="ti ti-trash"></i>
                        </button>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div><!-- /.page-content -->
  </div><!-- /.main-content -->
</div><!-- /.app-wrapper -->

<!-- Detail Modal -->
<div class="modal-backdrop" id="notifDetailModal">
  <div class="modal" style="max-width:560px;">
    <div class="modal-header">
      <span class="modal-title" id="m_title">Broadcast Details</span>
      <button class="modal-close" onclick="closeModal('notifDetailModal')" aria-label="Close"><i class="ti ti-x"></i></button>
    </div>
    <div class="modal-body" style="padding:24px; font-size:14px; line-height:1.5; color:var(--color-text-primary);">
      <div style="display:grid; grid-template-columns:100px 1fr; gap:12px; margin-bottom:20px; border-bottom:1px solid var(--color-border); padding-bottom:14px;">
        <span class="text-muted" style="font-size:12px; text-transform:uppercase;">Recipient:</span>
        <strong id="m_target"></strong>
        
        <span class="text-muted" style="font-size:12px; text-transform:uppercase;">Channels:</span>
        <span id="m_channels" class="text-mono"></span>
        
        <span class="text-muted" style="font-size:12px; text-transform:uppercase;">Sent Time:</span>
        <span id="m_time" class="text-mono"></span>
      </div>

      <div>
        <span class="text-muted" style="font-size:12px; text-transform:uppercase; display:block; margin-bottom:4px;">Message Subject:</span>
        <strong id="m_subject" style="font-size:15px; color:var(--color-gold); display:block; margin-bottom:14px;"></strong>

        <span class="text-muted" style="font-size:12px; text-transform:uppercase; display:block; margin-bottom:4px;">Message Content:</span>
        <div id="m_body" style="background:var(--color-primary-dark); padding:16px; border-radius:8px; border:1px solid var(--color-border); white-space:pre-wrap;"></div>
      </div>
    </div>
    <div class="modal-footer" style="justify-content:flex-end;">
      <button class="btn btn-gold" onclick="closeModal('notifDetailModal')">Close</button>
    </div>
  </div>
</div>

<?php include ROOT_PATH . '/includes/partials/footer.php'; ?>
<script src="<?= BASE_URL ?>/assets/js/datatables.js"></script>
<script>
  let dt;

  document.addEventListener('DOMContentLoaded', function() {
    dt = initDataTable('#notifTable', {
      order: [[5, 'desc']],
      columnDefs: [
        { orderable: false, targets: [3, 7] }
      ]
    });
  });

  async function viewMessage(id) {
    try {
      const resp = await fetch('<?= BASE_URL ?>/api/notifications.php?id=' + id);
      const json = await resp.json();
      if (json.success) {
        document.getElementById('m_target').textContent = json.data.target_type === 'all' ? 'All Customers' : 'Recipient ID: #' + json.data.target_id;
        document.getElementById('m_channels').textContent = json.data.channel.toUpperCase();
        document.getElementById('m_time').textContent = json.data.sent_at || json.data.created_at + ' (Draft)';
        document.getElementById('m_subject').textContent = json.data.title;
        document.getElementById('m_body').textContent = json.data.body;
        openModal('notifDetailModal');
      } else {
        showToast(json.message, 'error');
      }
    } catch (e) {
      showToast('Error fetching message details.', 'error');
    }
  }

  async function deleteNotif(id) {
    if (!confirm('Are you sure you want to delete this notification record?')) return;
    try {
      const resp = await fetch('<?= BASE_URL ?>/api/notifications.php?id=' + id, {
        method: 'DELETE',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf_token: '<?= csrf_token() ?>' })
      });
      const json = await resp.json();
      showToast(json.message, json.success ? 'success' : 'error');
      if (json.success) {
        setTimeout(() => location.reload(), 800);
      }
    } catch (e) {
      showToast('Network error.', 'error');
    }
  }
</script>
</body>
</html>
