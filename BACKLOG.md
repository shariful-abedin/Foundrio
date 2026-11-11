# Foundrio — Product Backlog

Last updated: 4 November 2026 (Sprint 3, Part 3)

## Status key

| Status | Meaning |
|---|---|
| **Done** | Built, and verified by the automated test suite. |
| **In Progress** | Work has started but is not finished. |
| **Pending** | Not started. |
| **Pending Client Confirmation** | The client has not yet confirmed this requirement or one of its details. |

Every Sprint 2 and Sprint 3 requirement below is a **proposed** requirement. The client has not yet confirmed any of them. Each one therefore shows two things: whether it is built (implementation status), and whether the client has agreed to it (client confirmation).

---

## Sprint 3 — Proposed scope, prepared for client confirmation

Sprint 3 covers online project inquiries, the admin inquiry management panel, the Projects pages, the Team page, the Start a Project inquiry form and the continuation of the employee dashboard. It is delivered in three parts: **Part 1** is tasks 1–4, **Part 2** is tasks 5–8, and **Part 3** is tasks 9–11.

Some later tasks were already built in earlier work. A task is marked Done only when it belongs to a delivered part and the automated test suite confirms it.

### Task board

| # | Task | Part | Depends on | Status | Client confirmation |
|---|---|---|---|---|---|
| 1 | Confirm Sprint 3 scope and update the backlog | 1 | — | In Progress: scope, criteria and dependencies recorded; client confirmation outstanding | Pending Client Confirmation |
| 2 | Projects pages | 1 | 1 | Done | Pending Client Confirmation |
| 3 | Team page and company details | 1 | 1 | Done | Pending Client Confirmation |
| 4 | Start a Project inquiry page | 1 | 1 | Done: 11 fields since Part 2; the 11th field (project location) was chosen by the project team (Q6) | Pending Client Confirmation |
| 5 | Inquiry database and saving API | 2 | 4, Q6 | Done | Pending Client Confirmation |
| 6 | Start a Project buttons across the website | 2 | 4 | Done | Pending Client Confirmation |
| 7 | Admin login | 2 | — | Done: staff sign-in kept by the project team's decision (Q12) | Pending Client Confirmation |
| 8 | Admin dashboard | 2 | 5, 7 | Done | Pending Client Confirmation |
| 9 | Inquiry management panel | 3 | 5, 7 | Done | Pending Client Confirmation |
| 10 | Automated tests for Sprint 3 | 3 | 2–9, 11 | Done: 648 tests pass | Pending Client Confirmation |
| 11 | Employee dashboard continuation (My Tasks list) | 3 | Sprint 2 tasks 4 and 6 | Done | Pending Client Confirmation |

### S3-1 · Confirm Sprint 3 scope and update the backlog

- [x] All 11 Sprint 3 tasks are recorded with acceptance criteria, dependencies and a status.
- [x] A task is marked Done only when the automated test suite confirms it.
- [ ] The client has confirmed the Sprint 3 scope and these acceptance criteria.
- [ ] The client has answered questions Q6–Q12.

### S3-2 · Projects pages

All content comes from the company data file (`resources/data/foundrio.json`, copied from foundrio-bd.com) and the hand-maintained upcoming projects file (`resources/data/future-projects.json`). No project or project detail is invented.

**Completed projects** (`/projects`)

- [x] Lists every completed project (29), each with its image, title, category and location. A location the website does not publish is left out rather than guessed.
- [x] A category filter (All, Commercial, Interior, Mixed use, Residential) shows only the matching projects, with a count for each. Categories without projects are not offered, and an unknown category shows every project.
- [x] The layout is one column on phones and two from tablet width upwards.

**Project detail** (`/projects/{project}`)

- [x] Each completed project has its own page with its name, main image, gallery, category, location and published details.
- [x] The page links back to all projects and to the previous and next projects. An unknown project answers "not found".

**Upcoming projects** (`/projects#upcoming`)

- [x] Upcoming projects appear in their own section, styled differently from the completed projects: a different background, no photographs, and the location shown first.
- [x] A location filter shows only the upcoming projects at the chosen location, and keeps any category filter in place.
- [x] While no upcoming projects have been entered, the section says "No upcoming projects announced yet".

**Content still needed from the client:** the list of upcoming projects (Q7), the project descriptions, and the location of Enamul Residence (Q8).

### S3-3 · Team page and company details

- [x] `/team` lists every team member (28) with their name, designation and photograph, from the company data file.
- [x] The Team page shows the company address, phone number and both email addresses, all read from the `company` entry of the data file and not typed into the page.
- [x] Team members without published personal contact details offer a "Contact via office" link to the office email.
- [x] The footer reads the same details from the same file, so each detail is stored in one place only.

**Content still needed from the client:** personal contact details are not published for any team member (Q9).

### S3-4 · Start a Project inquiry page

- [x] `/start-a-project` has a dark theme in the Foundrio design, with a clear heading and introduction, and works on desktop, tablet and phone.
- [x] The fields are grouped into "About you", "Your project" and "Preferred contact method".
- [x] Required fields are identified: the form says "All fields are required unless marked optional", and optional fields are labelled as such.
- [x] Each field uses a suitable input: email, telephone, date, drop-down lists, text fields, a text area and a choice of contact method.
- [x] Errors appear beside their fields, with a summary above the form, and the entered values are kept when a submission fails.
- [x] A clear message confirms a successful submission, another says when the confirmation email could not be sent, and a third says when the inquiry could not be saved.
- [x] The form has 11 fields: full name, email address, phone number (optional), company or organization (optional), project type, project title, project location, project description, estimated budget, expected start date (optional) and preferred contact method. The project team chose project location as the 11th field on 4 November 2026 (Q6).

### S3-5 · Inquiry database and saving API

- [x] The existing `inquiries` table stores all 11 fields. Part 2 added a `project_location` column; existing records were kept, and their location is empty.
- [x] Each inquiry has a status (New, Reviewed, In progress or Completed; a new inquiry starts as New) and `created_at` and `updated_at` timestamps.
- [x] The form posts to `POST /start-a-project`. The server validates all 11 fields, whatever the browser checks.
- [x] A valid submission is saved to MySQL as a new quote request. Only the form's fields are accepted, so mass assignment is not possible.
- [x] The form is protected against cross-site request forgery: a submission without a valid CSRF token is refused.
- [x] Spam protection: each visitor can submit at most 3 inquiries a minute and 10 an hour, and an identical repeat within ten minutes is saved only once.
- [x] If the inquiry cannot be saved, the visitor sees a general message and keeps what they typed. The cause is only written to the error log.
- [x] The same address answers in JSON when asked: 201 when stored, 200 for a repeat, 422 for invalid fields, 429 when the rate limit is reached, and 500 with a general message when the inquiry could not be stored.
- [x] The visitor receives a confirmation email and the office receives a notification that includes the project location.

### S3-6 · Start a Project buttons across the website

- [x] The navigation bar on every public page has a "Start a Project" button that opens `/start-a-project`: in the bar from tablet width upwards, and in the menu on phones. Since Part 2 it also appears on small laptops, 1024 to 1279 pixels wide.
- [x] The homepage hero and the homepage call-to-action section link to the form. The homepage has four links to it in total.
- [x] The Contact page has its own "Start a project" button.
- [x] The admin dashboard links to the form when no inquiries have arrived yet.
- [x] Every button opens the same page through the same Laravel route (`project-inquiry.create`).

### S3-7 · Admin login

- [x] `/admin/login` opens for guests and matches the Foundrio design. `/admin` always opens the sign-in page.
- [x] It uses the existing Laravel Fortify sign-in. Passwords are checked against their stored hashes, and the role always comes from the account, never from the form.
- [x] Super administrators, administrators and employees sign in there, and each is taken to the dashboard for their role. Employees and other users cannot open any admin page: the server answers 403 Forbidden. Keeping employees on this sign-in page was the project team's decision (Q12).
- [x] Wrong details get a generic message. After five wrong passwords, that email address is blocked for 15 minutes.
- [x] Deactivated accounts and accounts that are not staff cannot sign in there.
- [x] Signing out ends the session, renews the CSRF token and returns to `/admin/login`.
- [x] Forgot password works with a 6-digit code sent by email.

### S3-8 · Admin dashboard

- [x] `/admin/dashboard` uses the workspace layout: a sidebar on desktop and a top bar on phones, with the signed-in administrator's name and role and a sign-out button.
- [x] Summary cards show the total number of inquiries and the number that are New, In progress and Completed. All four are counted from the database in one query, so they change as soon as a status changes.
- [x] It lists the six most recent inquiries, newest first, with client name, email, project type, submission date and status, and a link to each inquiry's details.
- [x] When there are no inquiries yet, it says so and links to the form.
- [x] Only super administrators and administrators can open it.

### S3-9 · Inquiry management panel

- [x] `/admin/inquiries` lists the inquiries from the database, newest first, with ID, client name and email, phone, company, project title and type, budget, submission date and status.
- [x] The search runs in the database and matches client name, email, project title or inquiry ID (`42`, `#42` or `#0042`).
- [x] Filters by status and by project type use the existing values. The search and both filters can be combined.
- [x] The list is paged 15 at a time, and the page links keep the search and filters.
- [x] An inquiry's details page shows all 11 form fields, the submission date and time, and the current status. It is marked as read the first time it is opened.
- [x] The status can be changed to New, Reviewed, In progress or Completed. The server rejects any other value, records who made the change and writes it to the audit log. The dashboard totals change straight away.
- [x] Deleting an inquiry requires an explicit confirmation and shows a success message. Without the confirmation, the inquiry is kept. An inquiry that no longer exists answers "not found". Deleted inquiries are kept on record (soft delete) and every deletion is audited.
- [x] Only super administrators and administrators can open the pages or perform the actions. Employees and other users get 403 Forbidden, whatever ID they put in the address. Every change needs a CSRF token.

### S3-10 · Automated tests for Sprint 3

- [x] **Inquiry form:** a valid submission is stored with all 11 fields; missing and invalid fields are rejected with a message beside each; JSON clients get 422; CSRF protection is active; the rate limit applies (`ProjectInquiryControllerTest`).
- [x] **Admin sign-in:**
  - valid staff credentials sign in, and wrong ones are rejected;
  - normal users are refused on the staff page;
  - an employee who signs in there cannot open the admin panel;
  - guests are sent to the sign-in page;
  - five wrong passwords lock the email address;
  - signing out ends the session.

  These are covered by `AdminAuthenticationTest`, `AuthenticationProxyTest` and `WorkspaceAccessTest`.
- [x] **Admin panel:**
  - the dashboard and its totals, including after a status change;
  - the inquiry list, search (including by ID), the status and project type filters, combined filters and pagination;
  - the details page, status changes, and deletion, including a missing record;
  - non-admins are refused.

  These are covered by `Admin/DashboardControllerTest`, `Admin/ProjectInquiryControllerTest` and `Admin/ProjectInquiryStatusControllerTest`.
- [x] **Employee My Tasks:** an employee sees only their own tasks, with description, priority, deadline, status and assignment details; the list shows an empty state, filters by status and pages through results; another employee's task answers "not found" (`Employee/TaskControllerTest`).
- [x] The whole suite was run on 4 November 2026: 648 tests passed and none failed. There are no duplicate routes, the routes can be cached, and no migrations are pending.

**Issues found and fixed during Sprint 3:**

- The inquiry search could not find an inquiry by ID. It now can (Part 3).
- The My Tasks list did not show task descriptions or when and by whom each task was assigned. It now does (Part 3).
- The navigation bar hid its "Start a Project" button on screens 1024 to 1279 pixels wide. The button now shows at those widths (Part 2).
- A database failure while saving an inquiry showed an error page and lost what the visitor had typed. It now shows a general message and keeps the form filled in (Part 2).

### S3-11 · Employee dashboard continuation (My Tasks list)

- [x] Employees sign in as before. The employee dashboard and its layout are unchanged.
- [x] `/employee/tasks` lists the tasks assigned to the signed-in employee. For each it shows the title, description, project, priority, deadline (flagged when overdue) and status, plus when and by whom the employee was assigned.
- [x] The list is built only from the signed-in account on the server. An employee ID in the address is ignored, and another employee's task answers "not found". Administrators keep their existing access to tasks.
- [x] The list shows an empty state, can be searched and filtered by status, priority, project and overdue work, and is paged 15 at a time.
- [x] The list reuses the existing task assignments; no tables were added.

### Questions for the client — Sprint 3

| # | Question | Current state |
|---|---|---|
| Q6 | Is project location the right 11th field for the Start a Project form? | No project document lists the 11 fields. The form had 10. On 4 November 2026 the project team added a required project location field as the 11th. |
| Q7 | Which upcoming projects should be shown, and where is each one? | The upcoming projects file is empty, so the website shows "No upcoming projects announced yet". |
| Q8 | Can you supply descriptions for the completed projects, and the location of Enamul Residence? | foundrio-bd.com publishes no project descriptions, so none of the 29 projects has one. Enamul Residence has no published location. |
| Q9 | Should any team member's personal email or phone number be published? | None are published. Visitors are directed to the office instead. |
| Q10 | Is the My Tasks list what the employee dashboard continuation should add? | The Sprint 3 Part 3 brief defined it as the My Tasks list, which is now built (S3-11). |
| Q11 | Are the inquiry statuses (New, Reviewed, In progress, Completed) and the admin inquiry features above what you need? | They are built as listed under S3-8 and S3-9. |
| Q12 | Should `/admin/login` sign in administrators only? | The Sprint 3 brief describes an administrators-only sign-in page. The project team decided to keep `/admin/login` as the sign-in page for all staff: employees who sign in there go to their own dashboard and cannot open any admin page. Normal users are refused. |

---

## Sprint 2 — Proposed requirements

### S2-R1 · Admin can see all tasks

- **Implementation status:** Pending Client Confirmation. The Super Admin part is done; the scope for the Admin role is not yet confirmed (see Q1 below).
- **Client confirmation:** Pending Client Confirmation

**Acceptance criteria**

- [x] The Super Admin's task list shows every task, whoever manages it.
- [x] Each task in the list shows its title, a short description, the assigned employees, priority, deadline and status.
- [x] The list can be searched by title or task ID.
- [x] The list can be filtered by status, priority, project, employee and overdue work.
- [x] Each task in the list has View, Edit and Delete actions.
- [ ] Every Admin sees all tasks. *Current behaviour:* an Admin sees only their own team's tasks, meaning tasks they created, tasks in projects they manage, and tasks assigned to their employees. This needs client confirmation.

### S2-R2 · Employees can see only their own assigned tasks

- **Implementation status:** Done
- **Client confirmation:** Pending Client Confirmation

**Acceptance criteria**

- [x] An employee's task list and dashboard show only the tasks assigned to their own account.
- [x] Opening another employee's task, for example by changing the task number in the address, shows "not found".
- [x] A task assigned to several employees is visible to each of them, and to no other employee.
- [x] An employee number added to the address is ignored. The list always comes from the signed-in account.
- [x] An employee who is removed from a task can no longer open it.
- [x] Employees cannot open admin task pages or use the admin API (both answer 403 Forbidden).

### S2-R3 · Admin can create, edit and delete tasks

- **Implementation status:** Done. Admins act on their own team's tasks and the Super Admin on all tasks; see Q1.
- **Client confirmation:** Pending Client Confirmation

**Acceptance criteria**

- [x] A task is created with a title, description, priority, deadline and at least one assigned employee. Title, description and priority are required.
- [x] Invalid input is refused, with a message beside each field. A success message is shown after saving.
- [x] Editing a task keeps every value that was not changed. The edit form opens with the current values filled in.
- [x] Deleting a task requires an explicit confirmation (a tick box).
- [x] A deleted task disappears from all lists, but stays on record together with its assignment history and audit log.
- [x] The same actions are available through the JSON API: `POST /api/v1/tasks`, `GET`, `PUT` and `DELETE` on `/api/v1/tasks/{id}`.
- [x] Another Admin's task cannot be viewed, edited or deleted (it shows "not found").

### S2-R4 · Admin can assign a task to one or more employees

- **Implementation status:** Done
- **Client confirmation:** Pending Client Confirmation

**Acceptance criteria**

- [x] A task can be assigned to one employee or to several (up to 20).
- [x] Only active employees whom the Admin manages can be assigned. The Super Admin can assign any active employee.
- [x] Each employee can be assigned to a task only once. Duplicates are refused, and the database also prevents them.
- [x] Employee numbers that do not exist, deactivated employees and non-employee accounts are refused.
- [x] Employees can be added or removed when editing a task, or through `PUT /api/v1/tasks/{id}/assignment`.
- [x] One employee can be removed through `DELETE /api/v1/tasks/{id}/assignees/{employee}`.
- [x] A task always keeps at least one assigned employee, so the last one cannot be removed.
- [x] Employees who are already assigned keep their original assignment record when others are added or removed.
- [x] Newly added employees are notified. Every addition and removal is recorded in the task's activity log.
- [x] An employee deactivated after being assigned can stay on the task, but a deactivated employee cannot be newly assigned.
- [x] Only the Super Admin and Admins can create or change assignments.

### S2-R5 · Every assigned task can have a deadline

- **Implementation status:** Done. The deadline belongs to the task and is shared by all its assigned employees; see Q2.
- **Client confirmation:** Pending Client Confirmation

**Acceptance criteria**

- [x] Every task has a deadline, which is required when the task is created. The task is due by the end of that day.
- [x] The deadline must be a valid date. It cannot be set in the past, or before the task's start date.
- [x] A deadline that has already passed can be kept while other details are edited, but a deadline cannot be moved into the past.
- [x] The deadline can be changed from the edit page or through `PUT /api/v1/tasks/{id}/assignment`. Each change is recorded.
- [x] Tasks past their deadline are flagged as overdue in the task lists.

### S2-R6 · Employee account management must remain functional

- **Implementation status:** Done
- **Client confirmation:** Pending Client Confirmation

**Acceptance criteria**

- [x] An Admin can create an employee with a temporary password. The employee must change it at first sign-in.
- [x] An employee's details can be edited without changing their password.
- [x] An employee can be deactivated and reactivated. A deactivated employee cannot sign in, and their account is not deleted.
- [x] Employees can be searched by name, email or staff code, and filtered by department and account status.
- [x] The employee pages and the employee API (`/api/v1/employees`) still pass all of their tests.

---

## Sprint 2 — Task board

| # | Task | Status |
|---|---|---|
| 1 | Employee Account API | Done |
| 2 | Employee Management Pages | Done |
| 3 | Basic Task Management API | Done |
| 4 | Admin Task Management Pages | Done |
| 5 | Confirm Sprint 2 requirements and update the backlog | In Progress: requirements and acceptance criteria are documented here; client confirmation is outstanding |
| 6 | Assign tasks to one or more employees with a deadline | Done |

---

## Questions for the client — Pending Client Confirmation

| # | Question | Current behaviour |
|---|---|---|
| Q1 | Should every Admin see and manage **all** tasks, or only their own team's? | The Super Admin sees and manages all tasks. Each Admin sees and manages only their own team's tasks. |
| Q2 | Should a deadline apply to the whole task, or can each assigned employee have their own deadline? | One deadline per task, shared by all its assigned employees. |
| Q3 | Must every task always have at least one assigned employee? | Yes. The last assigned employee cannot be removed. |
| Q4 | Is 20 employees per task a suitable upper limit? | Up to 20 employees per task. |
| Q5 | Should a deleted task be removed permanently? | No. It is hidden from every list but kept on record, with its assignment history and audit log. |

---

## How this backlog was verified

The status of every requirement above was checked against the automated test suite on 4 November 2026. All 648 tests pass. To run them:

```
php artisan test --compact
```

The main test files for Sprint 2 are:

- Admin task pages: `tests/Feature/Http/Controllers/Admin/TaskControllerTest.php`
- Employee task visibility: `tests/Feature/Http/Controllers/Employee/TaskControllerTest.php`
- Task and assignment API: `tests/Feature/Http/Controllers/Api/V1/TaskControllerTest.php` and `tests/Feature/Http/Controllers/Api/V1/TaskAssignmentControllerTest.php`
- API access rules: `tests/Feature/Auth/ApiAccessTest.php`
- Page access rules: `tests/Feature/Auth/WorkspaceAccessTest.php`
- Employee management: `tests/Feature/Http/Controllers/Admin/EmployeeControllerTest.php` and the `Api/V1/Employee*` tests

The main test files for Sprint 3 are:

- Projects pages: `tests/Feature/Http/Controllers/ProjectControllerTest.php`
- Team page and company details: `tests/Feature/Http/Controllers/TeamControllerTest.php`
- Start a Project form, saving and emails: `tests/Feature/Http/Controllers/ProjectInquiryControllerTest.php`
- Start a Project buttons: `tests/Feature/Http/Controllers/HomeControllerTest.php` and `tests/Feature/Http/Controllers/ContactControllerTest.php`
- Admin login: `tests/Feature/Auth/AdminAuthenticationTest.php` and `tests/Feature/Services/Auth/AuthenticationProxyTest.php`
- Admin dashboard: `tests/Feature/Http/Controllers/Admin/DashboardControllerTest.php`
- Inquiry management panel: `tests/Feature/Http/Controllers/Admin/ProjectInquiryControllerTest.php` and `tests/Feature/Http/Controllers/Admin/ProjectInquiryStatusControllerTest.php`
- Employee My Tasks: `tests/Feature/Http/Controllers/Employee/TaskControllerTest.php`
