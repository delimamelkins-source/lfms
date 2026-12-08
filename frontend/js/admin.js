/**
 * Administrator Dashboard Controller
 * Communicates with:
 *   GET    /api/users/me
 *   GET    /api/dashboard/summary
 *   GET    /api/items
 *   GET    /api/items/{id}
 *   PATCH  /api/items/{id}/verify
 *   PATCH  /api/items/{id}
 *   DELETE /api/items/{id}
 *   POST   /api/auth/logout
 */

document.addEventListener('DOMContentLoaded', async () => {
  if (!AuthStore.getToken()) {
    window.location.href = 'index.html';
    return;
  }

  try {
    const me = await apiRequest('/users/me');
    if (me.role !== 'admin') {
      window.location.href = 'items.html';
      return;
    }
    document.getElementById('navUserName').textContent = `${me.full_name} (${me.school_id})`;
  } catch {
    return;
  }

  await refreshAll();
  bindAdminEvents();
});

async function refreshAll() {
  await Promise.all([
    loadDashboardSummary(),
    loadPendingReports(),
    loadAllReports()
  ]);
}

// GET /api/dashboard/summary
async function loadDashboardSummary() {
  try {
    const s = await apiRequest('/dashboard/summary');
    document.getElementById('statTotal').textContent = s.total ?? 0;
    document.getElementById('statPending').textContent = s.pending ?? 0;
    document.getElementById('statLost').textContent = s.lost ?? 0;
    document.getElementById('statFound').textContent = s.found ?? 0;
    document.getElementById('statOpen').textContent = s.open ?? 0;
    document.getElementById('statClaimed').textContent = s.claimed ?? 0;
    document.getElementById('statReturned').textContent = s.returned ?? 0;
  } catch (err) {
    showToast(formatApiError(err), 'error');
  }
}

// GET /api/items?verification_status=pending
async function loadPendingReports() {
  const tbody = document.getElementById('pendingTableBody');
  try {
    const res = await apiRequest('/items?verification_status=pending&limit=50');
    const items = res.items || [];

    if (!items.length) {
      tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; color:#64748b;">No pending lost-item reports awaiting verification.</td></tr>';
      return;
    }

    tbody.innerHTML = items.map((it) => `
      <tr>
        <td>#${it.item_id}</td>
        <td>
          <strong>${escapeHtml(it.item_name)}</strong>
          <div style="font-size:0.78rem; color:#64748b;">${escapeHtml(it.description)}</div>
        </td>
        <td>${escapeHtml(it.category_name)}</td>
        <td>${escapeHtml(it.reporter_name)}<br><small style="color:#64748b;">${escapeHtml(it.reporter_school_id)}</small></td>
        <td>${escapeHtml(it.location)}<br><small style="color:#64748b;">${escapeHtml(it.date_reported)}</small></td>
        <td>${escapeHtml(it.contact_info)}</td>
        <td>
          <div style="display:flex; gap:0.4rem; flex-wrap:wrap;">
            <button type="button" class="btn btn-success btn-sm" onclick="verifyReport(${it.item_id})">
              Verify
            </button>
            <button type="button" class="btn btn-outline btn-sm" onclick="inspectReport(${it.item_id})">
              View
            </button>
            <button type="button" class="btn btn-danger btn-sm" onclick="adminDeleteReport(${it.item_id})">
              Delete
            </button>
          </div>
        </td>
      </tr>
    `).join('');
  } catch (err) {
    tbody.innerHTML = `<tr><td colspan="7">${escapeHtml(formatApiError(err))}</td></tr>`;
  }
}

// GET /api/items (with optional admin filters)
async function loadAllReports() {
  const tbody = document.getElementById('allItemsTableBody');
  const params = new URLSearchParams({ limit: '50' });

  const vStatus = document.getElementById('adminFilterVerification').value;
  const type = document.getElementById('adminFilterType').value;
  const status = document.getElementById('adminFilterStatus').value;

  if (vStatus) params.set('verification_status', vStatus);
  if (type) params.set('type', type);
  if (status) params.set('status', status);

  try {
    const res = await apiRequest(`/items?${params.toString()}`);
    const items = res.items || [];

    if (!items.length) {
      tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; color:#64748b;">No item reports match the selected filters.</td></tr>';
      return;
    }

    tbody.innerHTML = items.map((it) => `
      <tr>
        <td>#${it.item_id}</td>
        <td>
          <strong>${escapeHtml(it.item_name)}</strong>
          <div style="font-size:0.78rem; color:#64748b;">${escapeHtml(it.category_name)} • ${escapeHtml(it.location)}</div>
        </td>
        <td><span class="badge badge-${escapeHtml(it.item_type)}">${escapeHtml(it.item_type)}</span></td>
        <td><span class="badge badge-${escapeHtml(it.verification_status)}">${escapeHtml(it.verification_status)}</span></td>
        <td>${escapeHtml(it.reporter_name)}</td>
        <td>${escapeHtml(it.date_reported)}</td>
        <td>
          <select aria-label="Update status" onchange="changeItemStatus(${it.item_id}, this.value)" style="width:auto; padding:0.3rem 0.5rem; font-size:0.82rem;">
            <option value="open" ${it.status === 'open' ? 'selected' : ''}>Open</option>
            <option value="claimed" ${it.status === 'claimed' ? 'selected' : ''}>Claimed</option>
            <option value="returned" ${it.status === 'returned' ? 'selected' : ''}>Returned</option>
          </select>
        </td>
        <td>
          <div style="display:flex; gap:0.35rem;">
            ${it.verification_status === 'pending' && it.item_type === 'lost'
              ? `<button type="button" class="btn btn-success btn-sm" onclick="verifyReport(${it.item_id})">Verify</button>`
              : ''}
            <button type="button" class="btn btn-outline btn-sm" onclick="inspectReport(${it.item_id})">View</button>
            <button type="button" class="btn btn-danger btn-sm" onclick="adminDeleteReport(${it.item_id})">Delete</button>
          </div>
        </td>
      </tr>
    `).join('');
  } catch (err) {
    tbody.innerHTML = `<tr><td colspan="8">${escapeHtml(formatApiError(err))}</td></tr>`;
  }
}

// PATCH /api/items/{id}/verify
window.verifyReport = async function (itemId) {
  try {
    const res = await apiRequest(`/items/${itemId}/verify`, { method: 'PATCH' });
    showToast(`${res.message} (#${itemId})`, 'success');
    await refreshAll();
  } catch (err) {
    showToast(formatApiError(err), 'error');
  }
};

// PATCH /api/items/{id}
window.changeItemStatus = async function (itemId, newStatus) {
  try {
    await apiRequest(`/items/${itemId}`, {
      method: 'PATCH',
      body: { status: newStatus }
    });
    showToast(`Report #${itemId} status updated to "${newStatus}"`, 'success');
    await loadDashboardSummary();
  } catch (err) {
    showToast(formatApiError(err), 'error');
    await loadAllReports();
  }
};

// DELETE /api/items/{id}
window.adminDeleteReport = async function (itemId) {
  if (!confirm(`Delete item report #${itemId}? This action cannot be undone.`)) {
    return;
  }
  try {
    const res = await apiRequest(`/items/${itemId}`, { method: 'DELETE' });
    showToast(res.message || 'Item report deleted', 'success');
    await refreshAll();
  } catch (err) {
    showToast(formatApiError(err), 'error');
  }
};

// GET /api/items/{id}
window.inspectReport = async function (itemId) {
  const modal = document.getElementById('adminDetailModal');
  const content = document.getElementById('adminDetailContent');
  content.innerHTML = '<p>Loading...</p>';
  modal.classList.add('open');

  try {
    const it = await apiRequest(`/items/${itemId}`);
    content.innerHTML = `
      <div class="detail-list">
        <div class="detail-row"><span class="detail-label">Report ID</span><span>#${it.item_id}</span></div>
        <div class="detail-row"><span class="detail-label">Item Name</span><strong>${escapeHtml(it.item_name)}</strong></div>
        <div class="detail-row">
          <span class="detail-label">Badges</span>
          <div class="card-badges">
            <span class="badge badge-${escapeHtml(it.item_type)}">${escapeHtml(it.item_type)}</span>
            <span class="badge badge-${escapeHtml(it.status)}">${escapeHtml(it.status)}</span>
            <span class="badge badge-${escapeHtml(it.verification_status)}">${escapeHtml(it.verification_status)}</span>
          </div>
        </div>
        <div class="detail-row"><span class="detail-label">Category</span><span>${escapeHtml(it.category_name)}</span></div>
        <div class="detail-row"><span class="detail-label">Description</span><span>${escapeHtml(it.description)}</span></div>
        <div class="detail-row"><span class="detail-label">Location</span><span>${escapeHtml(it.location)}</span></div>
        <div class="detail-row"><span class="detail-label">Date Reported</span><span>${escapeHtml(it.date_reported)}</span></div>
        <div class="detail-row"><span class="detail-label">Reporter</span><span>${escapeHtml(it.reporter_name)} (${escapeHtml(it.reporter_school_id)})</span></div>
        <div class="detail-row"><span class="detail-label">Contact Info</span><strong>${escapeHtml(it.contact_info)}</strong></div>
      </div>
    `;
  } catch (err) {
    content.innerHTML = `<div class="alert alert-error">${escapeHtml(formatApiError(err))}</div>`;
  }
};

function bindAdminEvents() {
  document.getElementById('refreshDashboardBtn').addEventListener('click', refreshAll);

  ['adminFilterVerification', 'adminFilterType', 'adminFilterStatus'].forEach((id) => {
    document.getElementById(id).addEventListener('change', loadAllReports);
  });

  const closeDetail = () => document.getElementById('adminDetailModal').classList.remove('open');
  document.getElementById('closeAdminDetail').addEventListener('click', closeDetail);
  document.getElementById('closeAdminDetailBtn').addEventListener('click', closeDetail);

  document.getElementById('logoutBtn').addEventListener('click', async () => {
    try {
      await apiRequest('/auth/logout', { method: 'POST' });
    } catch {
      // Ignore logout network failure
    }
    AuthStore.clear();
    window.location.href = 'index.html';
  });
}
