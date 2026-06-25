<?php
/**
 * ANII Admin Dashboard — Edit Customer Details
 */
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: ' . BASE_URL . '/modules/customers/list.php');
    exit;
}

// Fetch Customer
$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$id]);
$customer = $stmt->fetch();

if (!$customer) {
    header('Location: ' . BASE_URL . '/modules/customers/list.php');
    exit;
}

$page_title  = 'Edit Customer: ' . $customer['full_name'];
$active_page = 'customers';

$error   = '';
$success = '';

// Handle Submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_customer'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token. Please try again.';
    } else {
        $name    = sanitize($_POST['full_name'] ?? '');
        $email   = trim($_POST['email'] ?? '');
        $phone   = sanitize($_POST['phone'] ?? '');
        $dob     = $_POST['dob'] ?? null;
        $address = sanitize($_POST['address'] ?? '');
        $id_type = $_POST['id_proof_type'] ?? null;
        $id_num  = sanitize($_POST['id_proof_number'] ?? '');
        $kyc     = $_POST['kyc_status'] ?? 'pending';

        if (strlen($name) < 2) {
            $error = 'Full Name must be at least 2 characters.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            // Check email uniqueness (excluding current customer)
            $check = $pdo->prepare("SELECT id FROM customers WHERE email = ? AND id != ?");
            $check->execute([$email, $id]);
            if ($check->fetch()) {
                $error = 'Email address is already in use by another customer.';
            } else {
                $photo_path = $customer['photo_path'];
                $id_path    = $customer['id_doc_path'];

                $pdo->beginTransaction();
                try {
                    // Photo Upload
                    if (!empty($_FILES['profile_photo']['name'])) {
                        $photo_path = secure_upload($_FILES['profile_photo'], ALLOWED_IMAGE_MIMES, 'customer_photos');
                    }

                    // ID Document Upload
                    if (!empty($_FILES['id_document']['name'])) {
                        $id_path = secure_upload($_FILES['id_document'], ALLOWED_DOC_MIMES, 'id_docs');
                    }

                    // Prepare old details for audit
                    $old_details = [
                        'full_name'       => $customer['full_name'],
                        'email'           => $customer['email'],
                        'phone'           => $customer['phone'],
                        'dob'             => $customer['dob'],
                        'address'         => $customer['address'],
                        'id_proof_type'   => $customer['id_proof_type'],
                        'id_proof_number' => $customer['id_proof_number'],
                        'kyc_status'      => $customer['kyc_status'],
                        'photo_path'      => $customer['photo_path'],
                        'id_doc_path'     => $customer['id_doc_path']
                    ];

                    $new_details = [
                        'full_name'       => $name,
                        'email'           => $email,
                        'phone'           => $phone,
                        'dob'             => $dob ?: null,
                        'address'         => $address,
                        'id_proof_type'   => $id_type ?: null,
                        'id_proof_number' => $id_num,
                        'kyc_status'      => $kyc,
                        'photo_path'      => $photo_path,
                        'id_doc_path'     => $id_path
                    ];

                    // Update SQL
                    $upd = $pdo->prepare("
                        UPDATE customers
                        SET full_name = ?, email = ?, phone = ?, dob = ?, address = ?,
                            id_proof_type = ?, id_proof_number = ?, kyc_status = ?,
                            photo_path = ?, id_doc_path = ?
                        WHERE id = ?
                    ");
                    $upd->execute([
                        $name, $email, $phone, $dob ?: null, $address,
                        $id_type ?: null, $id_num, $kyc,
                        $photo_path, $id_path, $id
                    ]);

                    // Audit
                    log_audit($_SESSION['admin_id'], 'update_customer', 'customers', $id, $old_details, $new_details);

                    $pdo->commit();
                    $success = 'Customer details updated successfully.';

                    // Refresh page info
                    $customer = array_merge($customer, $new_details);

                } catch (Exception $e) {
                    $pdo->rollBack();
                    $error = 'Update failed: ' . $e->getMessage();
                }
            }
        }
    }
}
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
            <a href="<?= BASE_URL ?>/modules/customers/list.php">Customers</a> &gt;
            <a href="<?= BASE_URL ?>/modules/customers/view.php?id=<?= $customer['id'] ?>"><?= h($customer['full_name']) ?></a> &gt;
            <span>Edit</span>
          </div>
          <h1 class="page-title"><i class="ti ti-pencil"></i> Edit Customer Profile</h1>
        </div>
        <div class="page-header-right">
          <a href="<?= BASE_URL ?>/modules/customers/view.php?id=<?= $customer['id'] ?>" class="btn btn-outline btn-sm">
            <i class="ti ti-eye"></i> View Profile
          </a>
        </div>
      </div>

      <!-- Alerts -->
      <?php if ($error): ?>
        <div class="alert alert-danger" role="alert" style="margin-bottom:20px;">
          <i class="ti ti-alert-circle"></i> <?= h($error) ?>
        </div>
      <?php endif; ?>

      <?php if ($success): ?>
        <div class="alert alert-success" role="alert" style="margin-bottom:20px;">
          <i class="ti ti-circle-check"></i> <?= h($success) ?>
        </div>
      <?php endif; ?>

      <!-- Form Card -->
      <div class="card" style="max-width:800px; margin: 0 auto;">
        <div class="card-header">
          <span class="card-title">Customer Information</span>
        </div>
        <div class="card-body" style="padding:28px;">
          <form method="POST" action="" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="update_customer" value="1">

            <div class="grid-2">
              <div class="form-group">
                <label class="form-label" for="full_name">Full Name *</label>
                <input type="text" id="full_name" name="full_name" class="form-control" value="<?= h($customer['full_name']) ?>" required>
              </div>

              <div class="form-group">
                <label class="form-label" for="email">Email Address *</label>
                <input type="email" id="email" name="email" class="form-control" value="<?= h($customer['email']) ?>" required>
              </div>
            </div>

            <div class="grid-2">
              <div class="form-group">
                <label class="form-label" for="phone">Phone Number</label>
                <input type="text" id="phone" name="phone" class="form-control" value="<?= h($customer['phone'] ?? '') ?>">
              </div>

              <div class="form-group">
                <label class="form-label" for="dob">Date of Birth</label>
                <input type="date" id="dob" name="dob" class="form-control" value="<?= h($customer['dob'] ?? '') ?>">
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="address">Address</label>
              <textarea id="address" name="address" class="form-control" rows="3"><?= h($customer['address'] ?? '') ?></textarea>
            </div>

            <div class="grid-2">
              <div class="form-group">
                <label class="form-label" for="id_proof_type">ID Proof Type</label>
                <select id="id_proof_type" name="id_proof_type" class="form-control">
                  <option value="">Select Option</option>
                  <option value="Aadhaar"  <?= $customer['id_proof_type'] === 'Aadhaar'  ? 'selected' : '' ?>>Aadhaar</option>
                  <option value="PAN"      <?= $customer['id_proof_type'] === 'PAN'      ? 'selected' : '' ?>>PAN Card</option>
                  <option value="Passport" <?= $customer['id_proof_type'] === 'Passport' ? 'selected' : '' ?>>Passport</option>
                  <option value="VoterID"  <?= $customer['id_proof_type'] === 'VoterID'  ? 'selected' : '' ?>>Voter ID</option>
                </select>
              </div>

              <div class="form-group">
                <label class="form-label" for="id_proof_number">ID Proof Number</label>
                <input type="text" id="id_proof_number" name="id_proof_number" class="form-control" value="<?= h($customer['id_proof_number'] ?? '') ?>">
              </div>
            </div>

            <div class="form-group">
              <label class="form-label">KYC Status</label>
              <div class="segmented-control" style="max-width:400px;">
                <input type="radio" name="kyc_status" id="kyc_pending" value="pending" <?= $customer['kyc_status'] === 'pending' ? 'checked' : '' ?>>
                <label for="kyc_pending">Pending</label>
                <input type="radio" name="kyc_status" id="kyc_verified" value="verified" <?= $customer['kyc_status'] === 'verified' ? 'checked' : '' ?>>
                <label for="kyc_verified">Verified</label>
                <input type="radio" name="kyc_status" id="kyc_rejected" value="rejected" <?= $customer['kyc_status'] === 'rejected' ? 'checked' : '' ?>>
                <label for="kyc_rejected">Rejected</label>
              </div>
            </div>

            <hr style="border:none; border-bottom:1px solid var(--color-border); margin:24px 0;">

            <div class="grid-2">
              <div class="form-group">
                <label class="form-label">Update Profile Photo</label>
                <div class="upload-area">
                  <input type="file" name="profile_photo" accept="image/*" onchange="previewUpload(this, 'photoPreviewEdit')">
                  <i class="ti ti-camera upload-icon"></i>
                  <p class="text-muted" style="font-size:12px;">Click to replace current photo</p>
                  <?php
                    $photo_src = $customer['photo_path']
                      ? BASE_URL . '/uploads/serve.php?file=' . urlencode($customer['photo_path'])
                      : null;
                  ?>
                  <img id="photoPreviewEdit"
                       src="<?= h($photo_src) ?>"
                       style="margin:8px auto 0; width:65px; height:65px; object-fit:cover; border-radius:50%; border:2px solid var(--color-gold); <?= $photo_src ? 'display:block;' : 'display:none;' ?>">
                </div>
              </div>

              <div class="form-group">
                <label class="form-label">Update ID Document</label>
                <div class="upload-area">
                  <input type="file" name="id_document" accept="image/*,.pdf">
                  <i class="ti ti-file-upload upload-icon"></i>
                  <p class="text-muted" style="font-size:12px;">Replace current document (JPG, PNG or PDF)</p>
                  <?php if ($customer['id_doc_path']): ?>
                    <div style="font-size:11px; margin-top:8px; color:var(--color-gold);">
                      <i class="ti ti-file-check"></i> <?= basename($customer['id_doc_path']) ?>
                    </div>
                  <?php endif; ?>
                </div>
              </div>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:12px; margin-top:32px;">
              <a href="<?= BASE_URL ?>/modules/customers/view.php?id=<?= $customer['id'] ?>" class="btn btn-outline">Cancel</a>
              <button type="submit" class="btn btn-gold">
                <i class="ti ti-check"></i> Save Changes
              </button>
            </div>

          </form>
        </div>
      </div>

    </div><!-- /.page-content -->
  </div><!-- /.main-content -->
</div><!-- /.app-wrapper -->

<?php include ROOT_PATH . '/includes/partials/footer.php'; ?>
<script>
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
</script>
</body>
</html>
