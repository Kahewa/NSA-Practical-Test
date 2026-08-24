<?php
declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';

auth_require();

$user = (string) auth_user();

// Departments fill the drop-down in the add/edit modal.
try {
    $departments = db_query('SELECT id, name FROM departments ORDER BY name');
} catch (Throwable $e) {
    error_log('dashboard.php: ' . $e->getMessage());
    $departments = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#2A3985">
  <title>Dashboard &middot; NSA Employee Management System</title>
  <script>
    // Applied before first paint so the page never flashes the wrong theme.
    (function () {
      try {
        var saved = localStorage.getItem('nsa-theme');
        if (!saved) {
          saved = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }
        document.documentElement.setAttribute('data-theme', saved);
      } catch (e) {
        document.documentElement.setAttribute('data-theme', 'light');
      }
    })();
  </script>
  <link rel="icon" href="assets/img/nsa-mark.png" type="image/png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/style.css?v=<?= filemtime(__DIR__ . '/assets/style.css') ?>">
</head>
<body class="app">

  <!-- ---------- side panel ---------- -->
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
      <span class="logo-plate">
        <img src="assets/img/nsa-mark.png" alt="Namibia Statistics Agency">
      </span>
      <span class="sidebar-brand-text">
        <strong>Employee</strong>
        <small>Management System</small>
      </span>
    </div>

    <nav class="sidebar-nav">
      <p class="sidebar-label">Menu</p>

      <button type="button" class="nav-item is-active" data-view="overview">
        <span class="nav-icon" aria-hidden="true">
          <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
            <rect x="2.5" y="2.5" width="6.5" height="6.5" rx="1.6"/>
            <rect x="11" y="2.5" width="6.5" height="4" rx="1.4"/>
            <rect x="2.5" y="11" width="6.5" height="6.5" rx="1.6"/>
            <rect x="11" y="8.5" width="6.5" height="9" rx="1.6"/>
          </svg>
        </span>
        Overview
      </button>

      <button type="button" class="nav-item" data-view="employees">
        <span class="nav-icon" aria-hidden="true">
          <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="8" cy="6.5" r="3"/>
            <path d="M2.5 16.5c0-3 2.5-4.8 5.5-4.8s5.5 1.8 5.5 4.8"/>
            <path d="M14 4.2a2.9 2.9 0 0 1 0 5.4M15.5 12.2c1.4.6 2.4 1.9 2.4 3.6"/>
          </svg>
        </span>
        Employees
        <span class="nav-count" id="navEmployeeCount"></span>
      </button>

      <button type="button" class="nav-item" data-view="departments">
        <span class="nav-icon" aria-hidden="true">
          <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
            <path d="M2.5 17.5h15"/>
            <path d="M4 17.5V4.2c0-.9.7-1.7 1.6-1.7h4.3c.9 0 1.6.8 1.6 1.7v13.3"/>
            <path d="M11.5 17.5V8.3h3.4c.9 0 1.6.7 1.6 1.6v7.6"/>
            <path d="M6.3 6h2.8M6.3 9.2h2.8M6.3 12.4h2.8"/>
          </svg>
        </span>
        Departments
        <span class="nav-count" id="navDepartmentCount"></span>
      </button>
    </nav>

    <div class="sidebar-foot">
      <div class="sidebar-user">
        <span class="avatar"><?= htmlspecialchars(strtoupper(substr($user, 0, 2)), ENT_QUOTES, 'UTF-8') ?></span>
        <span class="sidebar-user-text">
          <strong><?= htmlspecialchars($user, ENT_QUOTES, 'UTF-8') ?></strong>
          <small>Administrator</small>
        </span>
      </div>
      <div class="sidebar-actions">
        <a class="btn" href="logout.php">Log out</a>
        <button type="button" class="icon-btn theme-toggle" data-theme-toggle
                aria-label="Switch between light and dark mode" title="Light / dark mode">
          <svg class="icon-moon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16.5 11.6A7 7 0 0 1 8.4 3.5a7 7 0 1 0 8.1 8.1z"/></svg><svg class="icon-sun" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10" cy="10" r="3.6"/><path d="M10 1.6v2M10 16.4v2M1.6 10h2M16.4 10h2M4.1 4.1l1.4 1.4M14.5 14.5l1.4 1.4M15.9 4.1l-1.4 1.4M5.5 14.5l-1.4 1.4"/></svg>
        </button>
      </div>
    </div>
  </aside>

  <div class="sidebar-backdrop" id="sidebarBackdrop" hidden></div>

  <!-- ---------- main column ---------- -->
  <div class="app-main">

    <header class="topbar">
      <button type="button" class="menu-toggle" id="menuToggle" aria-label="Open menu" aria-controls="sidebar">
        <span></span><span></span><span></span>
      </button>
      <span class="logo-plate logo-plate-sm">
        <img src="assets/img/nsa-mark.png" alt="">
      </span>
      <span class="topbar-title" id="topbarTitle">Overview</span>
      <button type="button" class="icon-btn theme-toggle" data-theme-toggle
              aria-label="Switch between light and dark mode" title="Light / dark mode">
        <svg class="icon-moon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16.5 11.6A7 7 0 0 1 8.4 3.5a7 7 0 1 0 8.1 8.1z"/></svg><svg class="icon-sun" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10" cy="10" r="3.6"/><path d="M10 1.6v2M10 16.4v2M1.6 10h2M16.4 10h2M4.1 4.1l1.4 1.4M14.5 14.5l1.4 1.4M15.9 4.1l-1.4 1.4M5.5 14.5l-1.4 1.4"/></svg>
      </button>
      <span class="topbar-user">
        <span class="avatar"><?= htmlspecialchars(strtoupper(substr($user, 0, 2)), ENT_QUOTES, 'UTF-8') ?></span>
        <strong><?= htmlspecialchars($user, ENT_QUOTES, 'UTF-8') ?></strong>
      </span>
    </header>

    <main class="page">

      <p class="alert" id="pageAlert" hidden></p>

      <!-- ========== OVERVIEW ========== -->
      <section class="view" id="view-overview">

        <div class="hero">
          <div class="hero-inner">
            <p class="hero-eyebrow">Namibia Statistics Agency</p>
            <h1>Welcome back, <span><?= htmlspecialchars($user, ENT_QUOTES, 'UTF-8') ?></span></h1>
            <p class="hero-lede">
              One accurate, up-to-date record for every person employed by the Namibia Statistics Agency.
              Displaying contact details, job title, department and employment status, all in one place,
              so headcount can be read at a glance instead of pieced together from spreadsheets.
            </p>
          </div>
          <img class="hero-mark" src="assets/img/nsa-mark.png" alt="" aria-hidden="true">
        </div>

        <h2 class="section-title">Employees at a glance</h2>

        <div class="stat-grid">
          <article class="stat stat-lead">
            <span class="stat-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="9" cy="8" r="3.4"/>
                <path d="M2.8 19.2c0-3.4 2.8-5.4 6.2-5.4s6.2 2 6.2 5.4"/>
                <path d="M16.5 5.1a3.3 3.3 0 0 1 0 6.1M18.4 14.3c1.7.7 2.8 2.2 2.8 4.2"/>
              </svg>
            </span>
            <p class="stat-label">Total employees</p>
            <p class="stat-value" id="statTotal">&mdash;</p>
            <p class="stat-note">Every record on file</p>
          </article>

          <article class="stat stat-active">
            <span class="stat-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="9"/><path d="m8.2 12.3 2.6 2.6 5-5.2"/>
              </svg>
            </span>
            <p class="stat-label">Active</p>
            <p class="stat-value" id="statActive">&mdash;</p>
            <div class="stat-bar"><span id="statActiveBar"></span></div>
            <p class="stat-note" id="statActiveShare">Currently working</p>
          </article>

          <article class="stat stat-leave">
            <span class="stat-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="9"/><path d="M12 7.4v5l3.2 1.9"/>
              </svg>
            </span>
            <p class="stat-label">On leave</p>
            <p class="stat-value" id="statLeave">&mdash;</p>
            <div class="stat-bar"><span id="statLeaveBar"></span></div>
            <p class="stat-note" id="statLeaveShare">Temporarily away</p>
          </article>

          <article class="stat stat-terminated">
            <span class="stat-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="9"/><path d="M9 9l6 6M15 9l-6 6"/>
              </svg>
            </span>
            <p class="stat-label">Terminated</p>
            <p class="stat-value" id="statTerminated">&mdash;</p>
            <div class="stat-bar"><span id="statTerminatedBar"></span></div>
            <p class="stat-note" id="statTerminatedShare">No longer employed</p>
          </article>
        </div>

        <h2 class="section-title">Structure &amp; getting around</h2>

        <div class="panel-grid">
          <article class="stat stat-dept">
            <span class="stat-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 21h18"/>
                <path d="M5 21V5.2c0-1 .8-1.9 1.8-1.9h5.4c1 0 1.8.9 1.8 1.9V21"/>
                <path d="M14 21V10.4h4c1 0 1.8.8 1.8 1.8V21"/>
                <path d="M7.7 7.3h3.4M7.7 11h3.4M7.7 14.7h3.4"/>
              </svg>
            </span>
            <p class="stat-label">Departments</p>
            <p class="stat-value" id="statDepartments">&mdash;</p>
            <p class="stat-note">Units employees are grouped into</p>
          </article>

          <article class="guide">
            <ol class="guide-list">
              <li>
                <span class="guide-mark">1</span>
                <div>
                  <strong>Employees</strong>
                  <small>Add a new member of staff, correct a record, or remove someone
                  who has left &mdash; terminating them keeps their history.</small>
                </div>
              </li>
              <li>
                <span class="guide-mark">2</span>
                <div>
                  <strong>Departments</strong>
                  <small>See how people are distributed, rename a unit, or dissolve one
                  and decide where its staff go.</small>
                </div>
              </li>
              <li>
                <span class="guide-mark">3</span>
                <div>
                  <strong>Search &amp; filter</strong>
                  <small>Find anyone by name, email or job title, or narrow the register
                  to a single department.</small>
                </div>
              </li>
            </ol>
          </article>
        </div>
      </section>


      <!-- ========== EMPLOYEES ========== -->
      <section class="view" id="view-employees" hidden>
        <div class="page-head">
          <div>
            <h1>Employees</h1>
            <span class="count-pill" id="employeeCount">Loading&hellip;</span>
          </div>
          <button type="button" class="btn btn-primary" id="addBtn">+ Add Employee</button>
        </div>

        <div class="toolbar">
          <div class="search">
            <svg class="search-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor"
                 stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
              <circle cx="8.7" cy="8.7" r="5.7"/><path d="m13 13 4 4"/>
            </svg>
            <input type="text" id="employeeSearch" autocomplete="off"
                   placeholder="Search name, email or job title" aria-label="Search employees">
            <button type="button" class="search-clear" id="searchClear" aria-label="Clear search" hidden>&times;</button>
          </div>
          <select class="filter" id="departmentFilter" aria-label="Filter by department">
            <option value="">All departments</option>
          </select>
        </div>

        <section class="table-card">
          <div class="table-scroll">
            <table class="table">
              <thead>
                <tr>
                  <th>ID</th>
                  <th><span class="th-wide">Name</span><span class="th-more">Employee</span></th>
                  <th>Email</th>
                  <th>Phone</th>
                  <th>Job title</th>
                  <th>Department</th>
                  <th>Status</th>
                  <th class="col-actions">Actions</th>
                </tr>
              </thead>
              <tbody id="employeeRows">
                <tr><td colspan="8" class="empty">Loading employees&hellip;</td></tr>
              </tbody>
            </table>
          </div>
        </section>
      </section>

      <!-- ========== DEPARTMENTS ========== -->
      <section class="view" id="view-departments" hidden>
        <div class="page-head">
          <div>
            <h1>Departments</h1>
            <span class="count-pill" id="departmentCount">Loading&hellip;</span>
          </div>
          <button type="button" class="btn btn-primary" id="addDeptBtn">+ Add Department</button>
        </div>

        <section class="table-card">
          <div class="table-scroll">
            <table class="table table-dept">
              <thead>
                <tr>
                  <th>Department</th>
                  <th>Employees</th>
                  <th>Active</th>
                  <th>On leave</th>
                  <th>Terminated</th>
                  <th class="col-actions">Actions</th>
                </tr>
              </thead>
              <tbody id="departmentRows">
                <tr><td colspan="6" class="empty">Loading departments&hellip;</td></tr>
              </tbody>
            </table>
          </div>
        </section>
      </section>

    </main>
  </div>

  <!-- Add / Edit modal -->
  <div class="modal" id="formModal" hidden>
    <div class="modal-backdrop" data-close></div>
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="formTitle">
      <div class="modal-head">
        <h2 id="formTitle">Add Employee</h2>
        <button type="button" class="modal-x" data-close aria-label="Close">&times;</button>
      </div>

      <form id="employeeForm" novalidate>
        <input type="hidden" name="id" id="employeeId">

        <p class="alert alert-error" id="formAlert" hidden></p>

        <div class="grid-2">
          <div class="field">
            <label for="first_name">First name *</label>
            <input type="text" id="first_name" name="first_name" maxlength="60" required>
          </div>
          <div class="field">
            <label for="last_name">Last name *</label>
            <input type="text" id="last_name" name="last_name" maxlength="60" required>
          </div>
        </div>

        <div class="field">
          <label for="email">Email *</label>
          <input type="email" id="email" name="email" maxlength="150" required
                 placeholder="firstname.lastname@nsa.na">
          <small class="hint">Must be an <b>@nsa.na</b> address.</small>
        </div>

        <div class="grid-2">
          <div class="field">
            <label for="phone">Phone</label>
            <input type="text" id="phone" name="phone" maxlength="30"
                   placeholder="+264 81 000 0000">
            <small class="hint">Namibian numbers only &mdash; <b>+264</b> is filled in for you.</small>
          </div>
          <div class="field">
            <label for="job_title">Job title</label>
            <input type="text" id="job_title" name="job_title" maxlength="100">
          </div>
        </div>

        <div class="grid-2">
          <div class="field">
            <label for="department_id">Department</label>
            <select id="department_id" name="department_id">
              <option value="">&mdash; None &mdash;</option>
              <?php foreach ($departments as $d): ?>
                <option value="<?= (int) $d['id'] ?>"><?= htmlspecialchars((string) $d['name'], ENT_QUOTES, 'UTF-8') ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status">
              <option value="active">Active</option>
              <option value="on_leave">On leave</option>
              <option value="terminated">Terminated</option>
            </select>
          </div>
        </div>

        <div class="modal-foot">
          <button type="button" class="btn btn-ghost" data-close>Cancel</button>
          <button type="submit" class="btn btn-primary" id="saveBtn">Save</button>
        </div>
      </form>
    </div>
  </div>

  <!-- View modal -->
  <div class="modal" id="viewModal" hidden>
    <div class="modal-backdrop" data-close></div>
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="viewTitle">
      <div class="modal-head">
        <h2 id="viewTitle">Employee details</h2>
        <button type="button" class="modal-x" data-close aria-label="Close">&times;</button>
      </div>
      <dl class="details" id="viewBody"></dl>
      <div class="modal-foot">
        <button type="button" class="btn btn-ghost" data-close>Close</button>
      </div>
    </div>
  </div>

  <!-- Delete confirmation modal -->
  <div class="modal" id="deleteModal" hidden>
    <div class="modal-backdrop" data-close></div>
    <div class="modal-box modal-sm" role="dialog" aria-modal="true" aria-labelledby="deleteTitle">
      <div class="modal-head">
        <h2 id="deleteTitle">Remove employee</h2>
        <button type="button" class="modal-x" data-close aria-label="Close">&times;</button>
      </div>

      <p class="alert alert-error" id="deleteAlert" hidden></p>
      <p id="deleteText">Are you sure?</p>

      <div class="choices" id="deleteChoices" hidden>
        <label class="choice">
          <input type="radio" name="removeMode" value="terminate" checked>
          <span class="choice-body">
            <strong>Mark as terminated</strong>
            <small>Keeps the record and its history &mdash; the employee simply stops being active.</small>
          </span>
        </label>

        <label class="choice">
          <input type="radio" name="removeMode" value="delete">
          <span class="choice-body">
            <strong>Delete the record permanently</strong>
            <small>Removes them from the system entirely. <em>This cannot be undone.</em></small>
          </span>
        </label>
      </div>

      <div class="modal-foot">
        <button type="button" class="btn btn-ghost" data-close>Cancel</button>
        <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Terminate</button>
      </div>
    </div>
  </div>

  <!-- Add / Edit department modal -->
  <div class="modal" id="deptFormModal" hidden>
    <div class="modal-backdrop" data-close></div>
    <div class="modal-box modal-sm" role="dialog" aria-modal="true" aria-labelledby="deptFormTitle">
      <div class="modal-head">
        <h2 id="deptFormTitle">Add Department</h2>
        <button type="button" class="modal-x" data-close aria-label="Close">&times;</button>
      </div>

      <form id="departmentForm" novalidate>
        <input type="hidden" name="id" id="departmentId">

        <p class="alert alert-error" id="deptFormAlert" hidden></p>

        <div class="field">
          <label for="dept_name">Department name *</label>
          <input type="text" id="dept_name" name="name" maxlength="100" required>
        </div>

        <div class="modal-foot">
          <button type="button" class="btn btn-ghost" data-close>Cancel</button>
          <button type="submit" class="btn btn-primary" id="deptSaveBtn">Save</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Delete department modal - asks what happens to its employees -->
  <div class="modal" id="deptDeleteModal" hidden>
    <div class="modal-backdrop" data-close></div>
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="deptDeleteTitle">
      <div class="modal-head">
        <h2 id="deptDeleteTitle">Delete department</h2>
        <button type="button" class="modal-x" data-close aria-label="Close">&times;</button>
      </div>

      <p class="alert alert-error" id="deptDeleteAlert" hidden></p>
      <p id="deptDeleteText">Are you sure?</p>

      <div class="choices" id="deptDeleteChoices" hidden>
        <label class="choice">
          <input type="radio" name="deptMode" value="reassign" checked>
          <span class="choice-body">
            <strong>Move them to another department</strong>
            <small>The employees keep their current status; only their department changes.</small>
            <select id="deptTarget" aria-label="Destination department"></select>
          </span>
        </label>

        <label class="choice">
          <input type="radio" name="deptMode" value="terminate">
          <span class="choice-body">
            <strong>Terminate all of them</strong>
            <small>Their status becomes <em>Terminated</em> and their department is cleared.</small>
          </span>
        </label>
      </div>

      <div class="modal-foot">
        <button type="button" class="btn btn-ghost" data-close>Cancel</button>
        <button type="button" class="btn btn-danger" id="confirmDeptDeleteBtn">Delete department</button>
      </div>
    </div>
  </div>

  <script src="assets/app.js?v=<?= filemtime(__DIR__ . '/assets/app.js') ?>"></script>
</body>
</html>
