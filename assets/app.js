/* NSA Employee Management System - dashboard */

const EMPLOYEE_API = 'api/employees.php';
const STATS_API    = 'api/stats.php';
const DEPARTMENT_API = 'api/departments.php';

/* employees view */
const rowsEl    = document.getElementById('employeeRows');
const countEl   = document.getElementById('employeeCount');
const pageAlert = document.getElementById('pageAlert');

const searchInput = document.getElementById('employeeSearch');
const searchClear  = document.getElementById('searchClear');
const deptFilter   = document.getElementById('departmentFilter');

/* departments view */
const deptRowsEl  = document.getElementById('departmentRows');
const deptCountEl = document.getElementById('departmentCount');

/* navigation */
const sidebar         = document.getElementById('sidebar');
const sidebarBackdrop = document.getElementById('sidebarBackdrop');
const menuToggle      = document.getElementById('menuToggle');
const topbarTitle     = document.getElementById('topbarTitle');
const navItems        = document.querySelectorAll('.nav-item');
const navEmployeeCnt  = document.getElementById('navEmployeeCount');
const navDeptCnt      = document.getElementById('navDepartmentCount');

/* modals */
const formModal = document.getElementById('formModal');
const form      = document.getElementById('employeeForm');
const formTitle = document.getElementById('formTitle');
const formAlert = document.getElementById('formAlert');
const saveBtn   = document.getElementById('saveBtn');

const viewModal = document.getElementById('viewModal');
const viewBody  = document.getElementById('viewBody');

const deptFormModal  = document.getElementById('deptFormModal');
const departmentForm = document.getElementById('departmentForm');
const deptFormTitle  = document.getElementById('deptFormTitle');
const deptFormAlert  = document.getElementById('deptFormAlert');
const deptSaveBtn    = document.getElementById('deptSaveBtn');

const deptDeleteModal      = document.getElementById('deptDeleteModal');
const deptDeleteText       = document.getElementById('deptDeleteText');
const deptDeleteAlert      = document.getElementById('deptDeleteAlert');
const deptDeleteChoices    = document.getElementById('deptDeleteChoices');
const deptTarget           = document.getElementById('deptTarget');
const confirmDeptDeleteBtn = document.getElementById('confirmDeptDeleteBtn');

const deleteModal      = document.getElementById('deleteModal');
const deleteText       = document.getElementById('deleteText');
const deleteAlert      = document.getElementById('deleteAlert');
const deleteChoices    = document.getElementById('deleteChoices');
const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');

const STATUS_LABELS = {
  active:     'Active',
  on_leave:   'On leave',
  terminated: 'Terminated',
};

// Every staff number is Namibian, so the field starts with the country code.
const PHONE_PREFIX = '+264 ';

const VIEW_TITLES = {
  overview:    'Overview',
  employees:   'Employees',
  departments: 'Departments',
};

const HTML_ESCAPES = {
  '&': '&amp;',
  '<': '&lt;',
  '>': '&gt;',
  '"': '&quot;',
  "'": '&#39;',
};

let employees = [];
let departments = [];
let pendingDeleteId = null;
let pendingDeleteDeptId = null;

/* ---------- helpers ---------- */

function escapeHtml(value) {
  return String(value === null || value === undefined ? '' : value)
    .replace(/[&<>"']/g, (char) => HTML_ESCAPES[char]);
}

function plural(n, word) {
  return n + ' ' + word + (n === 1 ? '' : 's');
}

function showAlert(message, type) {
  pageAlert.textContent = message;
  pageAlert.className = 'alert alert-' + (type || 'success');
  pageAlert.hidden = false;
  window.clearTimeout(showAlert.timer);
  showAlert.timer = window.setTimeout(function () { pageAlert.hidden = true; }, 4000);
}

async function api(options) {
  const settings = options || {};

  const response = await fetch(settings.url || EMPLOYEE_API, {
    method: settings.method || 'GET',
    headers: settings.body ? { 'Content-Type': 'application/json' } : {},
    body: settings.body ? JSON.stringify(settings.body) : undefined,
  });

  let payload;
  try {
    payload = await response.json();
  } catch (error) {
    throw new Error('The server returned an unexpected response.');
  }

  if (!response.ok || !payload.ok) {
    if (response.status === 401) {
      window.location.href = 'index.php';
    }
    throw new Error(payload.error || 'Request failed.');
  }

  return payload;
}

function openModal(modal) {
  modal.hidden = false;
  document.body.classList.add('modal-open');
}

function closeModal(modal) {
  modal.hidden = true;
  if (!document.querySelector('.modal:not([hidden])')) {
    document.body.classList.remove('modal-open');
  }
}

function findEmployee(id) {
  return employees.find(function (emp) { return String(emp.id) === String(id); });
}

/** Two-letter monogram for the row avatar. */
function initials(emp) {
  return ((emp.first_name || '?').charAt(0) + (emp.last_name || '').charAt(0)).toUpperCase();
}

/* ---------- side panel navigation ---------- */

function showView(name) {
  const view = VIEW_TITLES[name] ? name : 'overview';

  document.querySelectorAll('.view').forEach(function (section) {
    section.hidden = section.id !== 'view-' + view;
  });

  navItems.forEach(function (item) {
    item.classList.toggle('is-active', item.dataset.view === view);
  });

  topbarTitle.textContent = VIEW_TITLES[view];
  if (window.location.hash !== '#' + view) {
    window.location.hash = view;
  }

  closeSidebar();
}

function openSidebar() {
  sidebar.classList.add('is-open');
  sidebarBackdrop.hidden = false;
  document.body.classList.add('nav-open');
}

function closeSidebar() {
  sidebar.classList.remove('is-open');
  sidebarBackdrop.hidden = true;
  document.body.classList.remove('nav-open');
}

navItems.forEach(function (item) {
  item.addEventListener('click', function () { showView(item.dataset.view); });
});

menuToggle.addEventListener('click', function () {
  if (sidebar.classList.contains('is-open')) closeSidebar(); else openSidebar();
});

sidebarBackdrop.addEventListener('click', closeSidebar);

window.addEventListener('hashchange', function () {
  showView(window.location.hash.replace('#', ''));
});

/* ---------- overview ---------- */

function setBar(id, part, total) {
  const bar = document.getElementById(id);
  if (bar) bar.style.width = (total ? (part / total) * 100 : 0) + '%';
}

function share(part, total) {
  if (!total) return '0% of the workforce';
  return Math.round((part / total) * 100) + '% of the workforce';
}

function renderStats(data) {
  const emp = data.employees;

  document.getElementById('statTotal').textContent       = emp.total;
  document.getElementById('statActive').textContent      = emp.active;
  document.getElementById('statLeave').textContent       = emp.on_leave;
  document.getElementById('statTerminated').textContent  = emp.terminated;
  document.getElementById('statDepartments').textContent = data.departments;

  document.getElementById('statActiveShare').textContent     = share(emp.active, emp.total);
  document.getElementById('statLeaveShare').textContent      = share(emp.on_leave, emp.total);
  document.getElementById('statTerminatedShare').textContent = share(emp.terminated, emp.total);

  // the little bar under each figure shows the same share visually
  setBar('statActiveBar', emp.active, emp.total);
  setBar('statLeaveBar', emp.on_leave, emp.total);
  setBar('statTerminatedBar', emp.terminated, emp.total);

  navEmployeeCnt.textContent = emp.total;
}

async function loadStats() {
  try {
    const payload = await api({ url: STATS_API });
    renderStats(payload.data);
  } catch (error) {
    showAlert(error.message, 'error');
  }
}

/* ---------- employees: search + department filter ---------- */

/** The rows that survive the search box and the department drop-down. */
function visibleEmployees() {
  const term = searchInput.value.trim().toLowerCase();
  const dept = deptFilter.value;

  return employees.filter(function (emp) {
    if (dept === 'none') {
      if (emp.department_id !== null) return false;
    } else if (dept !== '' && String(emp.department_id) !== dept) {
      return false;
    }

    if (term === '') return true;

    return [emp.first_name, emp.last_name, emp.email, emp.job_title, emp.department]
      .some(function (field) {
        return (field || '').toLowerCase().includes(term);
      });
  });
}

function isFiltered() {
  return searchInput.value.trim() !== '' || deptFilter.value !== '';
}

function applyFilters() {
  searchClear.hidden = searchInput.value === '';
  renderRows();
}

searchInput.addEventListener('input', applyFilters);
deptFilter.addEventListener('change', applyFilters);

searchClear.addEventListener('click', function () {
  searchInput.value = '';
  applyFilters();
  searchInput.focus();
});

/* ---------- employees ---------- */

function renderRows() {
  const rows = visibleEmployees();

  if (employees.length === 0) {
    rowsEl.innerHTML = '<tr><td colspan="8" class="empty">No employees on record yet.<br>Use <b>+ Add Employee</b> to create the first one.</td></tr>';
    countEl.textContent = 'No employees on record';
    return;
  }

  if (rows.length === 0) {
    rowsEl.innerHTML = '<tr><td colspan="8" class="empty">No employees match this search.<br>'
      + '<button type="button" class="btn btn-sm" id="resetFilters">Clear filters</button></td></tr>';
    countEl.textContent = 'No matches out of ' + plural(employees.length, 'employee');
    document.getElementById('resetFilters').addEventListener('click', function () {
      searchInput.value = '';
      deptFilter.value = '';
      applyFilters();
    });
    return;
  }

  // data-label feeds the two-column layout used on narrow screens.
  rowsEl.innerHTML = rows.map(function (emp) {
    const id = escapeHtml(emp.id);

    return '<tr>'
      + '<td data-label="ID">' + id + '</td>'
      + '<td data-label="Name" class="cell-name">'
      + '<span class="name-wrap">'
      + '<span class="avatar">' + escapeHtml(initials(emp)) + '</span>'
      + '<span>' + escapeHtml(emp.first_name) + ' ' + escapeHtml(emp.last_name) + '</span>'
      + '</span></td>'
      + '<td data-label="Email">' + escapeHtml(emp.email) + '</td>'
      + '<td data-label="Phone">' + escapeHtml(emp.phone || '-') + '</td>'
      + '<td data-label="Job title">' + escapeHtml(emp.job_title || '-') + '</td>'
      + '<td data-label="Department">' + escapeHtml(emp.department || '-') + '</td>'
      + '<td data-label="Status"><span class="badge badge-' + escapeHtml(emp.status) + '">'
      + escapeHtml(STATUS_LABELS[emp.status] || emp.status) + '</span></td>'
      + '<td class="col-actions">'
      + '<button type="button" class="btn btn-sm btn-act" data-action="view" data-id="' + id + '">View</button>'
      + '<button type="button" class="btn btn-sm btn-act" data-action="edit" data-id="' + id + '">Edit</button>'
      + '<button type="button" class="btn btn-sm btn-act btn-danger" data-action="delete" data-id="' + id + '">Delete</button>'
      + '</td>'
      + '</tr>';
  }).join('');

  countEl.textContent = isFiltered()
    ? 'Showing ' + rows.length + ' of ' + plural(employees.length, 'employee')
    : plural(employees.length, 'employee') + ' on record';
}

async function loadEmployees() {
  try {
    const payload = await api();
    employees = payload.data;
    renderRows();
  } catch (error) {
    rowsEl.innerHTML = '<tr><td colspan="8" class="empty">' + escapeHtml(error.message) + '</td></tr>';
    countEl.textContent = 'Could not load employees';
  }
}

/** Employee data changed - the figures on the other two views are now stale. */
async function refreshAll() {
  await Promise.all([loadEmployees(), loadStats(), loadDepartments()]);
}

function openView(id) {
  const emp = findEmployee(id);
  if (!emp) return;

  const fields = [
    ['Employee ID', emp.id],
    ['First name', emp.first_name],
    ['Last name', emp.last_name],
    ['Email', emp.email],
    ['Phone', emp.phone || '-'],
    ['Job title', emp.job_title || '-'],
    ['Department', emp.department || '-'],
    ['Status', STATUS_LABELS[emp.status] || emp.status],
  ];

  viewBody.innerHTML = fields.map(function (field) {
    return '<dt>' + escapeHtml(field[0]) + '</dt><dd>' + escapeHtml(field[1]) + '</dd>';
  }).join('');

  openModal(viewModal);
}

/* ---------- create / update ---------- */

function openForm(id) {
  form.reset();
  formAlert.hidden = true;

  if (id) {
    const emp = findEmployee(id);
    if (!emp) return;

    formTitle.textContent    = 'Edit Employee';
    form.id.value            = emp.id;
    form.first_name.value    = emp.first_name;
    form.last_name.value     = emp.last_name;
    form.email.value         = emp.email;
    form.phone.value         = emp.phone || PHONE_PREFIX;
    form.job_title.value     = emp.job_title || '';
    form.department_id.value = emp.department_id || '';
    form.status.value        = emp.status;
  } else {
    formTitle.textContent = 'Add Employee';
    form.id.value     = '';
    form.phone.value  = PHONE_PREFIX;
    form.status.value = 'active';
  }

  openModal(formModal);
  form.first_name.focus();
}

form.addEventListener('submit', async function (event) {
  event.preventDefault();
  formAlert.hidden = true;

  const id = form.id.value;
  const body = {
    action:        id ? 'update' : 'create',
    id:            id,
    first_name:    form.first_name.value,
    last_name:     form.last_name.value,
    email:         form.email.value,
    phone:         form.phone.value.trim() === PHONE_PREFIX.trim() ? '' : form.phone.value,
    job_title:     form.job_title.value,
    department_id: form.department_id.value,
    status:        form.status.value,
  };

  saveBtn.disabled = true;
  saveBtn.textContent = 'Saving...';

  try {
    const payload = await api({ method: 'POST', body: body });
    closeModal(formModal);
    await refreshAll();
    showAlert(payload.message);
  } catch (error) {
    formAlert.textContent = error.message;
    formAlert.hidden = false;
  } finally {
    saveBtn.disabled = false;
    saveBtn.textContent = 'Save';
  }
});

/* ---------- delete ---------- */

/** The confirm button says what it is actually going to do. */
function syncRemoveButton() {
  const mode = removeMode();
  confirmDeleteBtn.textContent = mode === 'terminate' ? 'Terminate' : 'Delete record';
  // navy for the reversible option, red for the permanent one
  confirmDeleteBtn.className = 'btn ' + (mode === 'terminate' ? 'btn-primary' : 'btn-danger');
}

function removeMode() {
  if (deleteChoices.hidden) return 'delete';
  const chosen = deleteChoices.querySelector('input[name="removeMode"]:checked');
  return chosen ? chosen.value : 'terminate';
}

function openDelete(id) {
  const emp = findEmployee(id);
  if (!emp) return;

  pendingDeleteId = emp.id;
  deleteAlert.hidden = true;

  const name = '<b>' + escapeHtml(emp.first_name) + ' ' + escapeHtml(emp.last_name) + '</b>';

  if (emp.status === 'terminated') {
    // Already terminated, so the only thing left to offer is deletion.
    deleteChoices.hidden = true;
    deleteText.innerHTML = name + ' is already marked as terminated. '
      + 'Delete the record permanently? This cannot be undone.';
  } else {
    deleteChoices.hidden = false;
    deleteChoices.querySelector('input[value="terminate"]').checked = true;
    deleteText.innerHTML = 'What should happen to ' + name + '?';
  }

  syncRemoveButton();
  openModal(deleteModal);
}

deleteChoices.addEventListener('change', syncRemoveButton);

confirmDeleteBtn.addEventListener('click', async function () {
  const mode = removeMode();

  deleteAlert.hidden = true;
  confirmDeleteBtn.disabled = true;
  confirmDeleteBtn.textContent = mode === 'terminate' ? 'Terminating...' : 'Deleting...';

  try {
    const payload = await api({
      method: 'POST',
      body: { action: 'delete', id: pendingDeleteId, mode: mode },
    });
    closeModal(deleteModal);
    await refreshAll();
    showAlert(payload.message);
    pendingDeleteId = null;
  } catch (error) {
    deleteAlert.textContent = error.message;
    deleteAlert.hidden = false;
  } finally {
    confirmDeleteBtn.disabled = false;
    syncRemoveButton();
  }
});

/* ---------- wiring ---------- */

document.getElementById('addBtn').addEventListener('click', function () { openForm(null); });

rowsEl.addEventListener('click', function (event) {
  const button = event.target.closest('button[data-action]');
  if (!button) return;

  const id = button.dataset.id;
  if (button.dataset.action === 'view')   openView(id);
  if (button.dataset.action === 'edit')   openForm(id);
  if (button.dataset.action === 'delete') openDelete(id);
});

document.querySelectorAll('.modal').forEach(function (modal) {
  modal.querySelectorAll('[data-close]').forEach(function (el) {
    el.addEventListener('click', function () { closeModal(modal); });
  });
});

document.addEventListener('keydown', function (event) {
  if (event.key !== 'Escape') return;

  const open = document.querySelectorAll('.modal:not([hidden])');
  if (open.length) { open.forEach(closeModal); return; }
  closeSidebar();
});

/* ---------- departments ---------- */

/** Keeps the employee form's department drop-down in step with the real list. */
function fillDepartmentSelect(select, selectedId, placeholder, extraValue, extraLabel) {
  const previous = selectedId === undefined ? select.value : selectedId;

  select.innerHTML = (placeholder ? '<option value="">' + placeholder + '</option>' : '')
    + departments
      .filter(function (dept) { return dept.id !== null; })
      .map(function (dept) {
        return '<option value="' + dept.id + '">' + escapeHtml(dept.name) + '</option>';
      }).join('')
    + (extraValue ? '<option value="' + extraValue + '">' + extraLabel + '</option>' : '');

  select.value = previous === null || previous === undefined ? '' : previous;

  // the selected department may have just been deleted
  if (select.value === '' && previous !== '') select.value = '';
}

function renderDepartments() {
  deptCountEl.textContent = plural(realDepartments().length, 'department') + ' on record';

  if (!departments.length) {
    deptRowsEl.innerHTML = '<tr><td colspan="6" class="empty">No departments yet.<br>Use <b>+ Add Department</b> to create the first one.</td></tr>';
    return;
  }

  deptRowsEl.innerHTML = departments.map(function (dept) {
    // The "Unassigned" bucket is not a real row in the table, so it has no actions.
    const actions = dept.id === null
      ? '<span class="muted-note">&mdash;</span>'
      : '<button type="button" class="btn btn-sm btn-act" data-dept-action="edit" data-id="' + dept.id + '">Edit</button>'
        + '<button type="button" class="btn btn-sm btn-act btn-danger" data-dept-action="delete" data-id="' + dept.id + '">Delete</button>';

    return '<tr>'
      + '<td data-label="Department" class="cell-dept"><span class="name-wrap">'
      + '<span class="dept-mark">' + escapeHtml(dept.name.charAt(0).toUpperCase()) + '</span>'
      + '<span>' + escapeHtml(dept.name) + '</span></span></td>'
      + '<td data-label="Employees"><span class="num num-total">' + dept.headcount + '</span></td>'
      + '<td data-label="Active"><span class="num num-active">' + dept.active + '</span></td>'
      + '<td data-label="On leave"><span class="num num-leave">' + dept.on_leave + '</span></td>'
      + '<td data-label="Terminated"><span class="num num-terminated">' + dept.terminated + '</span></td>'
      + '<td class="col-actions">' + actions + '</td>'
      + '</tr>';
  }).join('');
}

/** Everything except the synthetic "Unassigned" bucket. */
function realDepartments() {
  return departments.filter(function (dept) { return dept.id !== null; });
}

function findDepartment(id) {
  return departments.find(function (dept) { return String(dept.id) === String(id); });
}

async function loadDepartments() {
  try {
    const payload = await api({ url: DEPARTMENT_API });
    departments = payload.data;
    renderDepartments();
    navDeptCnt.textContent = realDepartments().length;
    fillDepartmentSelect(form.department_id, undefined, '&mdash; None &mdash;');
    fillDepartmentSelect(deptFilter, undefined, 'All departments', 'none', 'No department');
    renderRows();
  } catch (error) {
    deptRowsEl.innerHTML = '<tr><td colspan="6" class="empty">' + escapeHtml(error.message) + '</td></tr>';
    deptCountEl.textContent = 'Could not load departments';
  }
}

/* --- add / edit --- */

function openDeptForm(id) {
  departmentForm.reset();
  deptFormAlert.hidden = true;

  if (id) {
    const dept = findDepartment(id);
    if (!dept) return;
    deptFormTitle.textContent = 'Edit Department';
    departmentForm.id.value   = dept.id;
    departmentForm.name.value = dept.name;
  } else {
    deptFormTitle.textContent = 'Add Department';
    departmentForm.id.value = '';
  }

  openModal(deptFormModal);
  departmentForm.name.focus();
}

departmentForm.addEventListener('submit', async function (event) {
  event.preventDefault();
  deptFormAlert.hidden = true;

  const id = departmentForm.id.value;
  const body = {
    action: id ? 'update' : 'create',
    id:     id,
    name:   departmentForm.name.value,
  };

  deptSaveBtn.disabled = true;
  deptSaveBtn.textContent = 'Saving...';

  try {
    const payload = await api({ url: DEPARTMENT_API, method: 'POST', body: body });
    closeModal(deptFormModal);
    await refreshAll();
    showAlert(payload.message);
  } catch (error) {
    deptFormAlert.textContent = error.message;
    deptFormAlert.hidden = false;
  } finally {
    deptSaveBtn.disabled = false;
    deptSaveBtn.textContent = 'Save';
  }
});

/* --- delete, with the reassign / terminate choice --- */

async function openDeptDelete(id) {
  // Re-read the headcount first: the number on screen could have been left
  // behind by work done in another tab, and it decides which dialog we show.
  try {
    const fresh = await api({ url: DEPARTMENT_API });
    departments = fresh.data;
    // deliberately not re-rendering the table here: the row that was just
    // clicked must stay in the DOM while its dialog opens
  } catch (error) {
    /* fall back to what we already have */
  }

  const dept = findDepartment(id);
  if (!dept) return;

  pendingDeleteDeptId = dept.id;
  deptDeleteAlert.hidden = true;

  const others = realDepartments().filter(function (d) { return d.id !== dept.id; });

  if (dept.headcount === 0) {
    deptDeleteText.innerHTML = 'Delete <b>' + escapeHtml(dept.name)
      + '</b>? It has no employees, so nothing else changes.';
    deptDeleteChoices.hidden = true;
  } else {
    deptDeleteText.innerHTML = '<b>' + escapeHtml(dept.name) + '</b> still has '
      + plural(dept.headcount, 'employee')
      + '. Choose what should happen to them before it is deleted.';
    deptDeleteChoices.hidden = false;

    // Reassigning needs somewhere to reassign to.
    const reassign = deptDeleteChoices.querySelector('input[value="reassign"]');
    reassign.disabled = others.length === 0;
    reassign.closest('.choice').classList.toggle('is-disabled', others.length === 0);
    deptTarget.disabled = others.length === 0;

    if (others.length === 0) {
      deptDeleteChoices.querySelector('input[value="terminate"]').checked = true;
      deptTarget.innerHTML = '<option value="">No other department available</option>';
    } else {
      reassign.checked = true;
      deptTarget.innerHTML = others.map(function (d) {
        return '<option value="' + d.id + '">' + escapeHtml(d.name) + '</option>';
      }).join('');
    }
  }

  openModal(deptDeleteModal);
}

confirmDeptDeleteBtn.addEventListener('click', async function () {
  const dept = findDepartment(pendingDeleteDeptId);
  if (!dept) return;

  const body = { action: 'delete', id: pendingDeleteDeptId };

  // no employees -> nothing to decide, so no mode is sent at all
  if (dept.headcount > 0 && !deptDeleteChoices.hidden) {
    const chosen = deptDeleteChoices.querySelector('input[name="deptMode"]:checked');
    body.mode = chosen ? chosen.value : '';
    if (body.mode === 'reassign') {
      body.target_id = deptTarget.value;
    }
  }

  deptDeleteAlert.hidden = true;
  confirmDeptDeleteBtn.disabled = true;
  confirmDeptDeleteBtn.textContent = 'Deleting...';

  try {
    const payload = await api({ url: DEPARTMENT_API, method: 'POST', body: body });
    closeModal(deptDeleteModal);
    await refreshAll();
    showAlert(payload.message);
  } catch (error) {
    deptDeleteAlert.textContent = error.message;
    deptDeleteAlert.hidden = false;
  } finally {
    confirmDeptDeleteBtn.disabled = false;
    confirmDeptDeleteBtn.textContent = 'Delete department';
  }
});

document.getElementById('addDeptBtn').addEventListener('click', function () { openDeptForm(null); });

deptRowsEl.addEventListener('click', function (event) {
  const button = event.target.closest('button[data-dept-action]');
  if (!button) return;

  const id = button.dataset.id;
  if (button.dataset.deptAction === 'edit')   openDeptForm(id);
  if (button.dataset.deptAction === 'delete') openDeptDelete(id);
});


/* ---------- light / dark theme ---------- */

const THEME_KEY = 'nsa-theme';

function currentTheme() {
  return document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
}

function applyTheme(theme) {
  document.documentElement.setAttribute('data-theme', theme);
  try { window.localStorage.setItem(THEME_KEY, theme); } catch (error) { /* private mode */ }

  document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
    const next = theme === 'dark' ? 'light' : 'dark';
    button.setAttribute('title', 'Switch to ' + next + ' mode');
    button.setAttribute('aria-label', 'Switch to ' + next + ' mode');
  });
}

document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
  button.addEventListener('click', function () {
    applyTheme(currentTheme() === 'dark' ? 'light' : 'dark');
  });
});

applyTheme(currentTheme());

showView(window.location.hash.replace('#', '') || 'overview');
refreshAll();
