# NSA Employee Management System
## Grace Shuuya - 010723 0105 9
NSA Practical Test — a login page and an employee dashboard with full CRUD for
employees and departments, built in plain HTML, CSS, JavaScript and PHP on top
of a MySQL/MariaDB database.

---

## 1. Tools and tech stack

| Layer | What I used | Why |
|---|---|---|
| Server | **PHP 8.3** (no framework) | The brief is a small CRUD app; a framework would add more setup than it saves. |
| Database | **MariaDB 10 / MySQL 8** via **PDO** | PDO gives prepared statements everywhere, so no query is built by string concatenation. |
| Front end | **Vanilla HTML5, CSS3, JavaScript (ES6)** | No React/Bootstrap/jQuery — the whole UI is hand-written CSS custom properties, flexbox and grid, plus `fetch()` for the API calls. |
| Web server | **Apache**, via **XAMPP** | Matches the local environment the project runs in. |
| Fonts | **Plus Jakarta Sans** (Google Fonts) | Falls back to Segoe UI, so the app still looks right offline. |
| Icons | Inline **SVG** | No icon-font dependency, and they inherit the current text colour. |

**No build step, no Composer, no npm.** Copy the folder into `htdocs`, import
the SQL, and it runs.



---

## 2. Project setup and running it

The project lives in `C:\xampp\htdocs\NSA-Employee-Management-System`.

1. Open the **XAMPP Control Panel** and **Start** both *Apache* and *MySQL*.

2. Create the database once — either through
   <http://localhost/phpmyadmin> or the XAMPP shell:

   ```sql
   CREATE DATABASE nsa_employee_management
     CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

3. Load the tables and sample data. In phpMyAdmin pick the database, open the
   **Import** tab and choose `database/schema.sql`. Or from a terminal:

   ```
   C:\xampp\mysql\bin\mysql -u root nsa_employee_management < database\schema.sql
   ```

4. Open <http://localhost/NSA-Employee-Management-System/> and sign in.

XAMPP ships MariaDB with user `root` and an empty password, which is exactly
what `config/config.php` already expects. If you set a MySQL password, change it
there.

### Login details

| Username | Password |
|----------|----------|
| `admin`  | `admin123` |

The account is hard-coded in `config/auth.php` — there is no user table. Signing
in starts a PHP session; **Log out** destroys it and every page and endpoint
sends you back to the login screen.

### Project structure

```
index.php                 login page (redirects to the dashboard when signed in)
dashboard.php             side panel + the three views + all dialogs
logout.php                ends the session
assets/style.css          all styling, including the dark theme
assets/app.js             view switching, search/filter, CRUD, theme toggle
assets/img/               NSA logo (full lockup + cropped icon)
config/auth.php           the hard-coded account + session helpers
config/config.php         YOUR database credentials (git-ignored)
config/config.sample.php  template to copy
config/db.php             shared PDO connection -> db(), db_query()
api/employees.php         employee JSON API
api/departments.php       department JSON API
api/stats.php             overview figures JSON API
database/schema.sql       tables + sample data
```

---

## 3. What the system does

A side panel switches between three views. The current view is kept in the URL
hash (`dashboard.php#employees`), so refreshing keeps you where you were.

**Overview** — explains what the register is for, then the headline numbers:
total employees, how many are active / on leave / terminated (each with its
share of the workforce), and how many departments exist.

**Employees** — the full register in a scrollable table with a sticky header.
*+ Add Employee* opens a modal form; every row has *View*, *Edit* and *Delete*.

**Departments** — one row per department with its headcount broken down by
status, plus *+ Add Department* and per-row *Edit* / *Delete*. Employees with no
department show up as an *Unassigned* row, which has no buttons because it is a
bucket rather than a real department.

Saving anything refreshes all three views, so the figures never go stale.

### Validation applied when saving an employee

- **Email must be on `@nsa.na`.** Anything else is refused with a message asking
  you to have IT configure an `@nsa.na` address for that person first.
- **Phone must start with `+264`.** The field is pre-filled with the prefix, and
  spaces are ignored when checking, so `+264 81 000 0000` is accepted. Leaving
  just the prefix saves no number rather than a stray `+264`.
- First and last name are required, the email must be unique, and the status
  must be one of active / on leave / terminated.

---

## 4. Bonus features

These were not required by the brief. I added them because they are the things
that make the register usable once it holds more than a screenful of people.

### API

The front end talks to three JSON endpoints; the pages themselves are rendered
by PHP:

| Endpoint | Purpose |
|---|---|
| `api/employees.php` | List / read / create / update / remove employees |
| `api/departments.php` | List (with headcount) / create / rename / delete departments |
| `api/stats.php` | Headline figures for the Overview page |

Every endpoint re-checks the session and returns `401` if it has expired, so the
API cannot be called by simply knowing its URL.

### Search and filtering

Above the employee table there is a search box and a department drop-down.

- **Search** matches on first name, last name, email, job title *and*
  department, case-insensitively, and updates as you type.
- **Filter** narrows the table to a single department, and includes a
  *No department* option for people who have not been assigned to one.
- The two combine: search inside a filtered department.
- The count pill changes to *"Showing 4 of 10 employees"* while a filter is
  active, so it is always obvious that you are not looking at everyone.
- If nothing matches, the table offers a **Clear filters** button.

Filtering is done in the browser against the already-loaded list, so it is
instant and costs no extra database queries.

### Light and dark mode

A toggle sits next to **Log out** in the side panel, and in the top bar on
mobile. The choice is saved to `localStorage`, so it survives refreshes and
logging out. If nothing has been chosen yet, the system follows the operating
system's own light/dark setting.

The whole theme is driven by CSS custom properties: dark mode redefines about
twenty tokens on `:root[data-theme="dark"]` and every rule follows
automatically. A tiny inline script in the `<head>` applies the saved theme
before the first paint, so there is no white flash on load.

### Prompts before anything is destroyed

Neither *Delete* button destroys data straight away.

**Deleting an employee** asks what you actually meant:

- **Mark as terminated** *(the default)* — keeps the record and its history, the
  person simply stops being active.
- **Delete the record permanently** — removes them from the system entirely.

If the employee is already terminated, only deletion is offered, since
terminating them again would do nothing. The confirm button relabels itself
(*Terminate* / *Delete record*) and turns navy or red to match the option
selected, so the button never lies about what it is about to do.

**Deleting a department** asks what happens to the people in it:

- **If it is empty** — no questions; it is just deleted.
- **Move them to another department** — pick the destination; the employees keep
  their current status and only change department.
- **Terminate all of them** — every employee in it becomes *Terminated* and has
  their department cleared, then the department is deleted.

The employee updates and the department deletion run inside a single
transaction, so either everything happens or nothing does — the database can
never end up with employees pointing at a department that is half-deleted.

---

## 5. Assumptions

- **One administrator, hard-coded.** The brief asked for a hard-coded user, so
  there is no user table, no registration and no password hashing. That is the
  first thing to replace before this ever faces real staff.
- **The Agency issues every email address**, so only `@nsa.na` addresses can be
  registered; anything else is a data-entry mistake or an account IT has not
  created yet.
- **All staff numbers are Namibian**, hence the enforced `+264`.
- **Departments are a flat list** — no sub-departments or reporting lines.
- **An employee can exist without a department** (they show as *Unassigned*),
  because that is the state someone is left in after their department is
  dissolved.
- **Deleting a department must never silently delete people**, which is why the
  reassign / terminate prompt exists.
- **Employment status is limited to** active, on leave and terminated, matching
  the `ENUM` in the schema.
- **The register is small enough to load in one request**, so there is no
  pagination and search/filtering happens client-side. A few thousand rows would
  need server-side paging instead.
- **No photo uploads** — the round avatars are generated from each person's
  initials.
- **The app runs on one machine** (XAMPP), so there is no CSRF token or rate
  limiting; those would be needed before deploying it publicly.
- `created_at` / `updated_at` exist in the schema but are not surfaced in the UI
  yet.

---

## 6. Responsive layout

The same pages serve phone, tablet and desktop — there is no separate mobile
build, just one stylesheet that reorganises itself.

| Width | What changes |
|---|---|
| **1281px and up** | Side panel fixed open; the employee register shows all eight columns. |
| **1025 – 1280px** | Side panel still open, but the table drops to three columns — identity (name, job title, email), posting (department, status) and actions — rather than scrolling sideways. |
| **601 – 1024px** | The side panel becomes a drawer opened from the top bar; overview cards go two-up. |
| **600px and below** | Rows narrow to two columns: name, job title, email, department and status stack on the left with the buttons on the right. Dialogs slide up from the bottom as full-width sheets and the overview cards go one-up. |

It stays a real table at every size — a header row, aligned columns and a
sticky heading — rather than turning into detached cards.

Other details that make it usable on a phone: inputs are 16px so mobile
browsers do not zoom when you focus them, tap targets are at least 40px, the
whole layout is checked for horizontal overflow at every breakpoint, and
`prefers-reduced-motion` disables the animations.

The palette is defined once as CSS variables at the top of `assets/style.css` —
navy `#2A3985`, light grey `#C5C5C7`, red `#801111` and white — so dark mode
only has to redefine those tokens rather than restyle anything.


