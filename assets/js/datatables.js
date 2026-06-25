/**
 * ANII Admin Dashboard — DataTables Custom Initialization
 */

/**
 * Initialize a DataTable with ANII theme settings.
 *
 * @param {string} selector  - CSS selector of the table element
 * @param {object} options   - Additional DataTables options to merge
 * @returns {DataTables.Api}
 */
function initDataTable(selector, options = {}) {
  if (typeof $.fn.DataTable === 'undefined') {
    console.warn('DataTables not loaded yet');
    return null;
  }

  const defaults = {
    responsive: false,
    pageLength: 25,
    lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
    language: {
      search: '',
      searchPlaceholder: 'Search...',
      lengthMenu: 'Show _MENU_ per page',
      info: 'Showing _START_–_END_ of _TOTAL_ records',
      infoEmpty: 'No records found',
      infoFiltered: '(filtered from _MAX_)',
      paginate: {
        first: '<i class="ti ti-chevrons-left"></i>',
        last:  '<i class="ti ti-chevrons-right"></i>',
        next:  '<i class="ti ti-chevron-right"></i>',
        previous: '<i class="ti ti-chevron-left"></i>',
      },
      emptyTable: '<div class="empty-state"><i class="ti ti-database-off"></i><h3>No data available</h3><p>There are no records matching your criteria.</p></div>',
      zeroRecords: '<div class="empty-state"><i class="ti ti-search-off"></i><h3>No results found</h3><p>Try adjusting your search or filter.</p></div>',
    },
    dom: "<'dt-top-bar'<'d-flex gap-8 align-center'l><'d-flex gap-8 align-center'f>>" +
         "<'table-wrapper'tr>" +
         "<'dt-bottom-bar'<'d-flex align-center'i><'d-flex align-center'p>>",
    drawCallback: function() {
      // Re-attach toggle listeners after table redraw
      document.querySelectorAll('.toggle-input[data-table]').forEach(toggle => {
        toggle.removeEventListener('change', handleToggle);
        toggle.addEventListener('change', handleToggle);
      });
    }
  };

  return $(selector).DataTable({ ...defaults, ...options });
}

// Export search query from URL to DataTable on page load
function applyUrlSearch(dt) {
  const params = new URLSearchParams(window.location.search);
  const q = params.get('search');
  if (q && dt) {
    dt.search(q).draw();
  }
}
