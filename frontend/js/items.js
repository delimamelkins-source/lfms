/**
 * Campus Lost & Found Items Portal Controller
 * Communicates with:
 *   GET    /api/users/me
 *   POST   /api/auth/logout
 *   GET    /api/categories
 *   GET    /api/items
 *   POST   /api/items
 *   GET    /api/items/{id}
 *   PATCH  /api/items/{id}
 *   DELETE /api/items/{id}
 */

let currentUser = null;
let categoriesList = [];
let viewMineOnly = false;

document.addEventListener('DOMContentLoaded', async () => {
  if (!AuthStore.getToken()) {
    window.location.href = 'index.html';
    return;
  }

  try {
    currentUser = await apiRequest('/users/me');
    AuthStore.setSession(AuthStore.getToken(), currentUser);
  } catch {
    return;
  }

  document.getElementById('navUserName').textContent = `${currentUser.full_name} (${currentUser.school_id})`;
  document.getElementById('navUserRole').textContent = currentUser.role;
  if (currentUser.role === 'admin') {
    document.getElementById('adminNavLink').style.display = 'inline-block';
  }

  await loadCategories();
  await loadItems();
  bindEvents();
});

async function loadCategories() {
  try {
    const res = await apiRequest('/categories');
    categoriesList = res.categories || [];

    const filterSelect = document.getElementById('filterCategory');
    const formSelect = document.getElementById('itemCategory');
    formSelect.innerHTML = '';

    categoriesList.forEach((c) => {
      const opt1 = document.createElement('option');
      opt1.value = c.category_id;
      opt1.textContent = c.category_name;
      filterSelect.appendChild(opt1);

      const opt2 = document.createElement('option');
      opt2.value = c.category_id;
      opt2.textContent = c.category_name;
      formSelect.appendChild(opt2);
    });
  } catch (err) {
    showToast(formatApiError(err), 'error');
  }
}

async function loadItems() {
  const container = document.getElementById('itemsContainer');
  container.innerHTML = '<div class="empty-state">Loading item reports...</div>';

  const params = new URLSearchParams();
  const q = document.getElementById('filterKeyword').value.trim();
  const categoryId = document.getElementById('filterCategory').value;
  const type = document.getElementById('filterType').value;
  const status = document.getElementById('filterStatus').value;

  if (q) params.set('q', q);
  if (categoryId) params.set('category_id', categoryId);
  if (type) params.set('type', type);
  if (status) params.set('status', status);
  if (viewMineOnly) {
    params.set('mine', '1');
  } else if (currentUser.role === 'admin') {
    // On the public campus feed tab, show verified reports by default
    params.set('verification_status', 'verified');
  }

  try {
    const queryStr = params.toString() ? `?${params.toString()}` : '';
    const data = await apiRequest(`/items${queryStr}`);
    let items = data.items || [];

    // On Verified Campus Feed, students only see verified items (their pending ones show in "My Submitted Reports")
    if (!viewMineOnly) {
      items = items.filter((it) => it.verification_status === 'verified');
    }

    renderItems(items);
  } catch (err) {
    container.innerHTML = `<div class="empty-state">${escapeHtml(formatApiError(err))}</div>`;
  }
}

function renderItems(items) {
  const container = document.getElementById('itemsContainer');
  if (!items.length) {
    container.innerHTML = `
      <div class="empty-state" style="grid-column: 1 / -1;">
        <h3>No matching item reports found</h3>
        <p>Try adjusting your search filters or submit a new lost/found report.</p>
      </div>`;
    return;
  }

  container.innerHTML = items.map((item) => {
    const canManage = currentUser.role === 'admin' || item.user_id === currentUser.user_id;
    const verifyBadge = item.verification_status === 'pending'
      ? '<span class="badge badge-pending">Pending Admin Verification</span>'
      : '<span class="badge badge-verified">Verified</span>';

    return `
      <article class="item-card">
        <div>
          <div class="card-badges">
            <span class="badge badge-${escapeHtml(item.item_type)}">${escapeHtml(item.item_type)}</span>
            <span class="badge badge-${escapeHtml(item.status)}">${escapeHtml(item.status)}</span>
            ${verifyBadge}
          </div>
          <h3 class="item-title">${escapeHtml(item.item_name)}</h3>
          <p class="item-desc">${escapeHtml(item.description)}</p>
        </div>

        <div>
          <div class="item-meta">
            <div><strong>Category:</strong> ${escapeHtml(item.category_name)}</div>
            <div><strong>Location:</strong> ${escapeHtml(item.location)}</div>
            <div><strong>Date:</strong> ${escapeHtml(item.date_reported)}</div>
            <div><strong>Reported by:</strong> ${escapeHtml(item.reporter_name)}</div>
          </div>

          <div class="card-footer">
            <button type="button" class="btn btn-outline btn-sm" onclick="openItemDetails(${item.item_id})">
              View Details
            </button>
            <div style="display:flex; gap:0.35rem;">
              ${canManage ? `
                <button type="button" class="btn btn-outline btn-sm" onclick="openEditModal(${item.item_id})">Edit</button>
                <button type="button" class="btn btn-danger btn-sm" onclick="deleteItem(${item.item_id})">Delete</button>
              ` : ''}
            </div>
          </div>
        </div>
      </article>
    `;
  }).join('');
}

// View single record via GET /api/items/{id}
window.openItemDetails = async function (itemId) {
  const modal = document.getElementById('detailModal');
  const content = document.getElementById('detailContent');
  const actions = document.getElementById('detailActions');
  content.innerHTML = '<p>Loading details...</p>';
  actions.innerHTML = '';
  modal.classList.add('open');

  try {
    const item = await apiRequest(`/items/${itemId}`);
    const canManage = currentUser.role === 'admin' || item.user_id === currentUser.user_id;

    content.innerHTML = `
      <div class="detail-list">
        <div class="detail-row">
          <span class="detail-label">Report ID</span>
          <span>#${item.item_id}</span>
        </div>
        <div class="detail-row">
          <span class="detail-label">Item Name</span>
          <strong>${escapeHtml(item.item_name)}</strong>
        </div>
        <div class="detail-row">
          <span class="detail-label">Type &amp; Status</span>
          <div class="card-badges">
            <span class="badge badge-${escapeHtml(item.item_type)}">${escapeHtml(item.item_type)}</span>
            <span class="badge badge-${escapeHtml(item.status)}">${escapeHtml(item.status)}</span>
            <span class="badge badge-${escapeHtml(item.verification_status)}">${escapeHtml(item.verification_status)}</span>
          </div>
        </div>
        <div class="detail-row">
          <span class="detail-label">Category</span>
          <span>${escapeHtml(item.category_name)}</span>
        </div>
        <div class="detail-row">
          <span class="detail-label">Description</span>
          <span>${escapeHtml(item.description)}</span>
        </div>
        <div class="detail-row">
          <span class="detail-label">Location</span>
          <span>${escapeHtml(item.location)}</span>
        </div>
        <div class="detail-row">
          <span class="detail-label">Date Reported</span>
          <span>${escapeHtml(item.date_reported)}</span>
        </div>
        <div class="detail-row">
          <span class="detail-label">Reported By</span>
          <span>${escapeHtml(item.reporter_name)} (${escapeHtml(item.reporter_school_id)})</span>
        </div>
        <div class="detail-row">
          <span class="detail-label">Contact Details</span>
          <strong>${escapeHtml(item.contact_info)}</strong>
        </div>
      </div>
    `;

    let btns = `<button type="button" class="btn btn-outline" onclick="closeDetail()">Close</button>`;
    if (canManage) {
      btns = `
        <button type="button" class="btn btn-danger" onclick="closeDetail(); deleteItem(${item.item_id})">Delete Report</button>
        <button type="button" class="btn btn-primary" onclick="closeDetail(); openEditModal(${item.item_id})">Edit Report</button>
      ` + btns;
    }
    actions.innerHTML = btns;
  } catch (err) {
    content.innerHTML = `<div class="alert alert-error">${escapeHtml(formatApiError(err))}</div>`;
  }
};

window.closeDetail = function () {
  document.getElementById('detailModal').classList.remove('open');
};

// Open Edit Modal populated via GET /api/items/{id}
window.openEditModal = async function (itemId) {
  try {
    const item = await apiRequest(`/items/${itemId}`);
    document.getElementById('formAlert').style.display = 'none';
    document.getElementById('formModalTitle').textContent = `Edit Item Report #${item.item_id}`;
    document.getElementById('saveItemBtn').textContent = 'Save Changes';
    document.getElementById('editItemId').value = item.item_id;
    document.getElementById('itemType').value = item.item_type;
    document.getElementById('itemCategory').value = item.category_id;
    document.getElementById('itemName').value = item.item_name;
    document.getElementById('itemDescription').value = item.description;
    document.getElementById('itemLocation').value = item.location;
    document.getElementById('itemDate').value = item.date_reported;
    document.getElementById('itemContact').value = item.contact_info;
    document.getElementById('itemStatus').value = item.status;
    document.getElementById('statusGroup').style.display = 'block';

    document.getElementById('formModal').classList.add('open');
  } catch (err) {
    showToast(formatApiError(err), 'error');
  }
};

// Delete via DELETE /api/items/{id}
window.deleteItem = async function (itemId) {
  if (!confirm(`Are you sure you want to permanently delete report #${itemId}?`)) {
    return;
  }
  try {
    const res = await apiRequest(`/items/${itemId}`, { method: 'DELETE' });
    showToast(res.message || 'Item report deleted', 'success');
    await loadItems();
  } catch (err) {
    showToast(formatApiError(err), 'error');
  }
};

function bindEvents() {
  // Logout -> POST /api/auth/logout
  document.getElementById('logoutBtn').addEventListener('click', async () => {
    try {
      await apiRequest('/auth/logout', { method: 'POST' });
    } catch {
      // Ignore logout failure and clear local token
    }
    AuthStore.clear();
    window.location.href = 'index.html';
  });

  // View Tabs
  const tabAll = document.getElementById('tabAllItems');
  const tabMine = document.getElementById('tabMyItems');

  tabAll.addEventListener('click', () => {
    viewMineOnly = false;
    tabAll.classList.add('active');
    tabMine.classList.remove('active');
    loadItems();
  });

  tabMine.addEventListener('click', () => {
    viewMineOnly = true;
    tabMine.classList.add('active');
    tabAll.classList.remove('active');
    loadItems();
  });

  // Filters
  document.getElementById('filterForm').addEventListener('submit', (e) => {
    e.preventDefault();
    loadItems();
  });

  document.getElementById('resetFiltersBtn').addEventListener('click', () => {
    document.getElementById('filterForm').reset();
    loadItems();
  });

  // Open Create Modal
  document.getElementById('openReportModalBtn').addEventListener('click', () => {
    document.getElementById('itemForm').reset();
    document.getElementById('editItemId').value = '';
    document.getElementById('formModalTitle').textContent = 'Report Lost or Found Item';
    document.getElementById('saveItemBtn').textContent = 'Submit Report';
    document.getElementById('statusGroup').style.display = 'none';
    document.getElementById('formAlert').style.display = 'none';
    document.getElementById('itemDate').value = new Date().toISOString().slice(0, 10);
    document.getElementById('itemContact').value = currentUser.email || '';
    document.getElementById('formModal').classList.add('open');
  });

  const closeForm = () => document.getElementById('formModal').classList.remove('open');
  document.getElementById('closeFormModal').addEventListener('click', closeForm);
  document.getElementById('cancelFormBtn').addEventListener('click', closeForm);
  document.getElementById('closeDetailModal').addEventListener('click', window.closeDetail);

  // Create (POST /api/items) or Update (PATCH /api/items/{id})
  document.getElementById('itemForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const editId = document.getElementById('editItemId').value;
    const alertBox = document.getElementById('formAlert');
    const saveBtn = document.getElementById('saveItemBtn');
    alertBox.style.display = 'none';
    saveBtn.disabled = true;

    const payload = {
      item_name: document.getElementById('itemName').value.trim(),
      description: document.getElementById('itemDescription').value.trim(),
      item_type: document.getElementById('itemType').value,
      category_id: Number(document.getElementById('itemCategory').value),
      location: document.getElementById('itemLocation').value.trim(),
      date_reported: document.getElementById('itemDate').value,
      contact_info: document.getElementById('itemContact').value.trim()
    };

    if (editId) {
      payload.status = document.getElementById('itemStatus').value;
    }

    try {
      if (editId) {
        const res = await apiRequest(`/items/${editId}`, {
          method: 'PATCH',
          body: payload
        });
        showToast(
          res.verification_status === 'pending'
            ? 'Report updated and returned to Pending Admin Verification.'
            : 'Report updated successfully.',
          'success'
        );
      } else {
        const res = await apiRequest('/items', {
          method: 'POST',
          body: payload
        });
        showToast(res.message, 'success');
        if (res.verification_status === 'pending') {
          // Switch to My Submitted Reports so student immediately sees their pending report
          viewMineOnly = true;
          tabMine.classList.add('active');
          tabAll.classList.remove('active');
        }
      }
      closeForm();
      await loadItems();
    } catch (err) {
      alertBox.textContent = formatApiError(err);
      alertBox.style.display = 'block';
    } finally {
      saveBtn.disabled = false;
    }
  });
}
