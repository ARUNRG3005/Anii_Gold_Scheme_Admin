/**
 * ANII Admin Dashboard — Universal Toggle Switch Handler
 * Handles all .toggle-input elements with data-table, data-field, data-id
 */

document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('.toggle-input[data-table]').forEach(toggle => {
    toggle.addEventListener('change', handleToggle);
  });
});

// Also handle dynamically added toggles (DataTables)
document.addEventListener('change', function(e) {
  if (e.target.classList.contains('toggle-input') && e.target.dataset.table) {
    handleToggle.call(e.target, e);
  }
});

async function handleToggle(e) {
  const toggle = this;
  const { id, field, table } = toggle.dataset;
  const value = toggle.checked ? 1 : 0;

  // Disable toggle during request
  toggle.disabled = true;

  try {
    const resp = await fetch(getBaseUrl() + '/api/toggle_update.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        table,
        field,
        id: parseInt(id),
        value,
        csrf_token: getCSRFToken(),
      }),
    });

    if (!resp.ok) {
      throw new Error('HTTP ' + resp.status);
    }

    const json = await resp.json();

    if (!json.success) {
      toggle.checked = !toggle.checked; // revert
      showToast(json.message || 'Update failed', 'error');
    } else {
      showToast(json.message || 'Updated successfully', 'success');
      // Update label if present
      const label = toggle.closest('.toggle-switch')?.querySelector('.toggle-label');
      if (label) {
        if (field === 'is_active' || field === 'auto_renew') {
          label.textContent = toggle.checked ? 'Active' : 'Inactive';
        }
      }
    }
  } catch (err) {
    toggle.checked = !toggle.checked; // revert
    showToast('Network error. Please try again.', 'error');
    console.error('Toggle error:', err);
  } finally {
    toggle.disabled = false;
  }
}

function getBaseUrl() {
  return document.querySelector('meta[name="base-url"]')?.content || '';
}

function getCSRFToken() {
  return document.querySelector('meta[name="csrf-token"]')?.content
      || document.querySelector('input[name="csrf_token"]')?.value
      || '';
}
