# Phase 2 – Testing Group 1 Report

**Project:** Foundrio (Laravel 13, PHP 8.4, Pest 5)  
**Date of the recorded run:** 2026-11-12  
**Scope:** Group 1 only, the first third of the testable methods. Groups 2 and 3 and Phase 3 have not been started.

Every result in this report comes from a real run of `php artisan test` on 2026-11-12, recorded in a JUnit log. No result was typed in by hand, and nothing is marked PASS unless it ran and passed.

## Contents

1. [Results at a glance](#1-results-at-a-glance)
2. [How to run the tests](#2-how-to-run-the-tests)
3. [Demonstrating the tests in VS Code](#3-demonstrating-the-tests-in-vs-code)
4. [How to read a test](#4-how-to-read-a-test)
5. [Test files and commands](#5-test-files-and-commands)
6. [Test case evidence](#6-test-case-evidence)
7. [Methods covered by tests written before Phase 2](#7-methods-covered-by-tests-written-before-phase-2)
8. [Summary per application method](#8-summary-per-application-method)
9. [Notes from development](#9-notes-from-development)
10. [Files](#10-files)

## 1. Results at a glance

### How Group 1 was chosen

| Figure | Value |
|---|---|
| Methods in the Phase 1 inventory (`docs/testing/METHOD_INVENTORY.md`) | 534 |
| Testable methods (Phase 1) | **496** |
| Split into three groups (496 ÷ 3 = 165.3) | 166 / 165 / 165 |
| **Methods in Group 1** | **166** |

Group 1 takes the highest-priority categories first: all **85** *Authentication / security* methods and **81** *Business logic* methods (policies, validation and workflow rules, services, enums with business rules, models, and the controllers behind sign-in, password reset and tasks). The other 20 *Business logic* methods (16 Blade view-component methods and 4 service-provider methods) are presentation or setup code and were left for Group 2.

### Recorded results

| Measure | Result |
|---|---|
| Group 1 methods with at least two passing tests | **166 / 166** |
| Group 1 methods with a failing test | 0 |
| Group 1 methods not tested | 0 |
| Test cases written in Phase 2 | 298 (518 runs, counting each data set) |
| Phase 2 test cases that failed | 0 |
| Methods covered only by tests written before Phase 2 | 32 (section 7) |
| Test files containing Phase 2 tests | 52 (38 new, 14 existing files extended) |
| **Whole suite: `php artisan test`** | **1201 passed, 0 failed, 0 skipped** (4719 assertions, 72 s) |

## 2. How to run the tests

Open a terminal in the project folder (`C:\CSE 412(project)\Foundrio`) and use one of these commands.

| What to run | Command |
|---|---|
| Every test in the project | `php artisan test` |
| Every test, with a shorter display | `php artisan test --compact` |
| Only the unit tests | `php artisan test tests/Unit` |
| One test file | `php artisan test tests/Feature/Policies/UserPolicyTest.php` |
| All tests for one application method | `php artisan test --filter="UserPolicy::viewEmployee"` |
| One test, by part of its name | `php artisan test --filter="blocks the sixth attempt"` |

The exact command for each test file is listed in section 5 and above each file's table in section 6.

The tests never touch your real MySQL database. `phpunit.xml` makes them use a temporary in-memory SQLite database that is created fresh for each test and thrown away afterwards, and mail is captured instead of sent.

## 3. Demonstrating the tests in VS Code

### Before the demonstration

1. Open the project in VS Code: **File → Open Folder…** → `C:\CSE 412(project)\Foundrio`.
2. Open the terminal: **View → Terminal** (or press <kbd>Ctrl</kbd>+<kbd>`</kbd>). Check that the prompt shows the project folder.
3. Run `php artisan test --compact` once to make sure everything passes on your machine. The whole suite takes about two minutes.
4. Commit your work with Git first, so nothing is lost if you experiment during the demonstration.

### A five-minute demonstration

**Step 1 – Show where the tests live.** In the Explorer panel, open `tests/`:
- `tests/Unit`: small tests of plain logic that need nothing else (for example the task-status rules in `TaskStatusTest.php`).
- `tests/Feature`: tests that need Laravel itself, such as the database, sessions or HTTP requests (policies, services, middleware, controllers).

**Step 2 – Explain one test.** Open `tests/Unit/Enums/TaskStatusTest.php`. Right-click the tab and choose **Split Right**, then open `app/Enums/TaskStatus.php` on the right, so the test and the code it checks are side by side. Point out:
- `describe('TaskStatus::canTransitionTo', …)`: the application method being tested.
- `it('allows an employee to complete a task in progress', …)`: one test case, named after the behaviour it checks.
- the `// Expected:` comment above it: the result the test expects.
- `expect(...)->toBeTrue()`: the check itself (an *assertion*). If it is not true, the test fails.

**Step 3 – Run that file.** In the terminal:

```bash
php artisan test tests/Unit/Enums/TaskStatusTest.php
```

Each test appears with a green ✓, followed by a line like `Tests: 31 passed (31 assertions)`.

**Step 4 – Show a security test (Proxy design pattern).** Open `tests/Feature/Services/Auth/AuthenticationProxyTest.php` and show the test *"blocks the sixth attempt after five wrong passwords, even with the right password, and audits it"*. Run only that test:

```bash
php artisan test --filter="blocks the sixth attempt"
```

**Step 5 – Show an authorization test.** Run the Phase 2 tests of the user policy, which decides who may manage staff accounts:

```bash
php artisan test tests/Feature/Policies/UserPolicyTest.php --filter="UserPolicy::"
```

This is the real output of that command, recorded on 2026-11-12 (colours removed):

```text
   PASS  Tests\Feature\Policies\UserPolicyTest
  ✓ UserPolicy::viewAnyEmployees → it lets both administrator roles open the employee list with ('superAdmin')   0.57s
  ✓ UserPolicy::viewAnyEmployees → it lets both administrator roles open the employee list with ('admin')        0.03s
  ✓ UserPolicy::viewAnyEmployees → it keeps employees out of the employee list                                   0.04s
  ✓ UserPolicy::viewEmployee → it lets the managing administrator and the super administrator view the employee  0.07s
  ✓ UserPolicy::viewEmployee → it answers "not found" for another administrator's employee, or for a non-employ… 0.03s
  ✓ UserPolicy::createEmployee → it lets both administrator roles add employees with ('superAdmin')              0.03s
  ✓ UserPolicy::createEmployee → it lets both administrator roles add employees with ('admin')                   0.03s
  ✓ UserPolicy::createEmployee → it stops employees adding employees                                             0.02s
  ✓ UserPolicy::updateEmployee → it lets an administrator edit an employee they manage                           0.03s
  ✓ UserPolicy::updateEmployee → it answers "not found" when an administrator tries to edit an employee they do… 0.03s
  ✓ UserPolicy::deleteEmployee → it lets the super administrator delete an employee                              0.03s
  ✓ UserPolicy::deleteEmployee → it stops the managing administrator deleting, and never deletes an administrat… 0.03s
  ✓ UserPolicy::viewAnyAdministrators → it lets the super administrator list administrators                      0.03s
  ✓ UserPolicy::viewAnyAdministrators → it hides the administrator list from administrators and employees with…  0.02s
  ✓ UserPolicy::viewAnyAdministrators → it hides the administrator list from administrators and employees with…  0.03s
  ✓ UserPolicy::viewAdministrator → it lets the super administrator view an administrator account                0.03s
  ✓ UserPolicy::viewAdministrator → it is false for a viewer who is not the super administrator, or a target wh… 0.03s
  ✓ UserPolicy::createAdministrator → it lets the super administrator add administrators                         0.03s
  ✓ UserPolicy::createAdministrator → it stops administrators and employees creating administrators with ('admi… 0.04s
  ✓ UserPolicy::createAdministrator → it stops administrators and employees creating administrators with ('empl… 0.03s
  ✓ UserPolicy::updateAdministrator → it lets the super administrator edit an administrator                      0.03s
  ✓ UserPolicy::updateAdministrator → it stops an administrator editing themselves or another administrator      0.03s
  ✓ UserPolicy::manages (private, via viewEmployee) → it reads the manager from an already-loaded profile witho… 0.04s
  ✓ UserPolicy::manages (private, via viewEmployee) → it treats an employee without a staff profile as unmanage… 0.03s

  Tests:    24 passed (31 assertions)
  Duration: 2.06s
```

**Step 6 – Show the Adapter design pattern.** The reset-code email goes through an adapter. Run:

```bash
php artisan test tests/Feature/Services/Email/EmailAdapterTest.php
php artisan test tests/Feature/Services/Auth/VerificationServiceTest.php
```

**Step 7 (optional) – Show that a test really can fail.** Change only the *test*, never the application code. In `tests/Unit/Enums/UserRoleTest.php`, change `'Administrator'` in the first data set to `'Admin'` and save. Run `php artisan test tests/Unit/Enums/UserRoleTest.php`: that test turns red, reports **FAILED**, and shows the expected and actual values. Press <kbd>Ctrl</kbd>+<kbd>Z</kbd> to undo, save, and run it again to see it pass. Undo with <kbd>Ctrl</kbd>+<kbd>Z</kbd>, not `git checkout`: the Phase 2 test files are not committed yet, so `git checkout` would throw away more than this one change.

**Step 8 – Run everything.** Run `php artisan test` (about two minutes). The last line reads `Tests: 1201 passed (4719 assertions)` when everything passes.

**Step 9 – Show this report.** Open `docs/testing/PHASE_2_GROUP_1_REPORT.md` and press <kbd>Ctrl</kbd>+<kbd>Shift</kbd>+<kbd>V</kbd> for the formatted preview.

## 4. How to read a test

The project uses **Pest**, a testing tool for Laravel that runs on top of PHPUnit. A Pest test file looks like this (from `tests/Feature/Policies/UserPolicyTest.php`):

```php
describe('UserPolicy::deleteEmployee', function () {        // the application method being tested
    // Expected: returns true.
    it('lets the super administrator delete an employee', function () {   // one test case
        $superAdmin = User::factory()->superAdmin()->make();   // Arrange: create test data
        $employee = User::factory()->employee()->make();

        $allowed = (new UserPolicy)->deleteEmployee($superAdmin, $employee);   // Act: call the method

        expect($allowed)->toBeTrue();                            // Assert: check the result
    });
});
```

*(This example is spread over several lines to show the three steps. In the real file the same test is written more compactly.)*

| Term | Meaning |
|---|---|
| **Test class** | Pest tests are written as functions, not classes. When Pest runs, it turns each file into a class named after the file, for example `Tests\Feature\Policies\UserPolicyTest`. That is the name shown after **PASS** in the output and used in this report. |
| **Test method** | Each `it('…')` becomes one test method. Pest prints its full name as `UserPolicy::deleteEmployee → it lets the super administrator delete an employee`. |
| **Factory** | `User::factory()->admin()->create()` builds a realistic test record. `make()` keeps it in memory only; `create()` also saves it to the test database. |
| **Data set** | `->with([...])` runs the same test once for each value, for example once for an administrator and once for an employee. Each run is counted separately. |
| **Assertion** | One check, such as `expect($value)->toBe(5)` or `$response->assertForbidden()`. A test passes only if every assertion in it passes. |
| **(private, via …)** | Private methods cannot be called from outside their class, so they are tested through the public method that uses them. The describe name says which one. |

## 5. Test files and commands

Each file was also run on its own with the command shown. *Individual run* is the real result of that command; for an existing file it includes the tests that were already in it.

| # | Test file | Test class | Application class tested | Phase 2 tests | Command | Individual run | Result |
|---:|---|---|---|---:|---|---|---|
| 1 | `tests/Unit/Enums/AuditEventTest.php` | `Tests\Unit\Enums\AuditEventTest` | `Enums\AuditEvent` | 8 | `php artisan test tests/Unit/Enums/AuditEventTest.php` | 105 passed (234 assertions) | ✅ PASS |
| 2 | `tests/Unit/Enums/HasOptionsTest.php` | `Tests\Unit\Enums\HasOptionsTest` | `Enums\Concerns\HasOptions` | 2 | `php artisan test tests/Unit/Enums/HasOptionsTest.php` | 4 passed (20 assertions) | ✅ PASS |
| 3 | `tests/Unit/Enums/ProjectStatusTest.php` | `Tests\Unit\Enums\ProjectStatusTest` | `Enums\ProjectStatus` | 3 | `php artisan test tests/Unit/Enums/ProjectStatusTest.php` | 8 passed (8 assertions) | ✅ PASS |
| 4 | `tests/Unit/Enums/TaskStatusTest.php` | `Tests\Unit\Enums\TaskStatusTest` | `Enums\TaskStatus` | 13 | `php artisan test tests/Unit/Enums/TaskStatusTest.php` | 31 passed (31 assertions) | ✅ PASS |
| 5 | `tests/Unit/Enums/TransactionCategoryTest.php` | `Tests\Unit\Enums\TransactionCategoryTest` | `Enums\TransactionCategory` | 2 | `php artisan test tests/Unit/Enums/TransactionCategoryTest.php` | 2 passed (31 assertions) | ✅ PASS |
| 6 | `tests/Unit/Enums/UserRoleTest.php` | `Tests\Unit\Enums\UserRoleTest` | `Enums\UserRole` | 15 | `php artisan test tests/Unit/Enums/UserRoleTest.php` | 28 passed (29 assertions) | ✅ PASS |
| 7 | `tests/Feature/Actions/Fortify/ResetUserPasswordTest.php` | `Tests\Feature\Actions\Fortify\ResetUserPasswordTest` | `Actions\Fortify\ResetUserPassword` | 3 | `php artisan test tests/Feature/Actions/Fortify/ResetUserPasswordTest.php` | 6 passed (21 assertions) | ✅ PASS |
| 8 | `tests/Feature/Actions/Fortify/UpdateUserPasswordTest.php` | `Tests\Feature\Actions\Fortify\UpdateUserPasswordTest` | `Actions\Fortify\UpdateUserPassword` | 3 | `php artisan test tests/Feature/Actions/Fortify/UpdateUserPasswordTest.php` | 3 passed (7 assertions) | ✅ PASS |
| 9 | `tests/Feature/Http/Controllers/Admin/AdministratorControllerTest.php` *(extended)* | `Tests\Feature\Http\Controllers\Admin\AdministratorControllerTest` | `Http\Controllers\Admin\AdministratorController` | 4 | `php artisan test tests/Feature/Http/Controllers/Admin/AdministratorControllerTest.php` | 9 passed (30 assertions) | ✅ PASS |
| 10 | `tests/Feature/Http/Controllers/Admin/EmployeeControllerTest.php` *(extended)* | `Tests\Feature\Http\Controllers\Admin\EmployeeControllerTest` | `Http\Controllers\Admin\EmployeeController` | 3 | `php artisan test tests/Feature/Http/Controllers/Admin/EmployeeControllerTest.php` | 31 passed (118 assertions) | ✅ PASS |
| 11 | `tests/Feature/Http/Controllers/Admin/ProjectControllerTest.php` *(extended)* | `Tests\Feature\Http\Controllers\Admin\ProjectControllerTest` | `Http\Controllers\Admin\ProjectController` | 6 | `php artisan test tests/Feature/Http/Controllers/Admin/ProjectControllerTest.php` | 17 passed (54 assertions) | ✅ PASS |
| 12 | `tests/Feature/Http/Controllers/Admin/TaskControllerTest.php` *(extended)* | `Tests\Feature\Http\Controllers\Admin\TaskControllerTest` | `Http\Controllers\Admin\TaskController` | 4 | `php artisan test tests/Feature/Http/Controllers/Admin/TaskControllerTest.php` | 31 passed (131 assertions) | ✅ PASS |
| 13 | `tests/Feature/Http/Controllers/Concerns/RendersTaskPageTest.php` | `Tests\Feature\Http\Controllers\Concerns\RendersTaskPageTest` | `Http\Controllers\Concerns\RendersTaskPage` | 2 | `php artisan test tests/Feature/Http/Controllers/Concerns/RendersTaskPageTest.php` | 2 passed (8 assertions) | ✅ PASS |
| 14 | `tests/Feature/Http/Controllers/ProjectInquiryControllerTest.php` *(extended)* | `Tests\Feature\Http\Controllers\ProjectInquiryControllerTest` | `Http\Controllers\ProjectInquiryController` | 3 | `php artisan test tests/Feature/Http/Controllers/ProjectInquiryControllerTest.php` | 39 passed (174 assertions) | ✅ PASS |
| 15 | `tests/Feature/Http/Controllers/Workspace/NotificationControllerTest.php` *(extended)* | `Tests\Feature\Http\Controllers\Workspace\NotificationControllerTest` | `Http\Controllers\Workspace\NotificationController` | 3 | `php artisan test tests/Feature/Http/Controllers/Workspace/NotificationControllerTest.php` | 9 passed (26 assertions) | ✅ PASS |
| 16 | `tests/Feature/Http/Controllers/Workspace/ProfileControllerTest.php` *(extended)* | `Tests\Feature\Http\Controllers\Workspace\ProfileControllerTest` | `Http\Controllers\Workspace\ProfileController` | 2 | `php artisan test tests/Feature/Http/Controllers/Workspace/ProfileControllerTest.php` | 6 passed (24 assertions) | ✅ PASS |
| 17 | `tests/Feature/Http/Middleware/EndCurrentSessionTest.php` | `Tests\Feature\Http\Middleware\EndCurrentSessionTest` | `Http\Middleware\EndCurrentSession` | 2 | `php artisan test tests/Feature/Http/Middleware/EndCurrentSessionTest.php` | 2 passed (7 assertions) | ✅ PASS |
| 18 | `tests/Feature/Http/Middleware/EnsureAccountIsActiveTest.php` | `Tests\Feature\Http\Middleware\EnsureAccountIsActiveTest` | `Http\Middleware\EnsureAccountIsActive` | 4 | `php artisan test tests/Feature/Http/Middleware/EnsureAccountIsActiveTest.php` | 7 passed (17 assertions) | ✅ PASS |
| 19 | `tests/Feature/Http/Middleware/EnsurePasswordIsChangedTest.php` | `Tests\Feature\Http\Middleware\EnsurePasswordIsChangedTest` | `Http\Middleware\EnsurePasswordIsChanged` | 3 | `php artisan test tests/Feature/Http/Middleware/EnsurePasswordIsChangedTest.php` | 5 passed (7 assertions) | ✅ PASS |
| 20 | `tests/Feature/Http/Middleware/EnsureUserHasRoleTest.php` | `Tests\Feature\Http\Middleware\EnsureUserHasRoleTest` | `Http\Middleware\EnsureUserHasRole` | 4 | `php artisan test tests/Feature/Http/Middleware/EnsureUserHasRoleTest.php` | 5 passed (9 assertions) | ✅ PASS |
| 21 | `tests/Feature/Http/Middleware/ForceJsonResponseTest.php` | `Tests\Feature\Http\Middleware\ForceJsonResponseTest` | `Http\Middleware\ForceJsonResponse` | 2 | `php artisan test tests/Feature/Http/Middleware/ForceJsonResponseTest.php` | 2 passed (6 assertions) | ✅ PASS |
| 22 | `tests/Feature/Http/Middleware/SecurityHeadersTest.php` | `Tests\Feature\Http\Middleware\SecurityHeadersTest` | `Http\Middleware\SecurityHeaders` | 4 | `php artisan test tests/Feature/Http/Middleware/SecurityHeadersTest.php` | 4 passed (15 assertions) | ✅ PASS |
| 23 | `tests/Feature/Http/Middleware/ThrottleSensitiveAuthRequestsTest.php` *(extended)* | `Tests\Feature\Http\Middleware\ThrottleSensitiveAuthRequestsTest` | `Http\Middleware\ThrottleSensitiveAuthRequests` | 4 | `php artisan test tests/Feature/Http/Middleware/ThrottleSensitiveAuthRequestsTest.php` | 7 passed (10 assertions) | ✅ PASS |
| 24 | `tests/Feature/Http/Resources/EmployeeResourceTest.php` | `Tests\Feature\Http\Resources\EmployeeResourceTest` | `Http\Resources\EmployeeResource` | 2 | `php artisan test tests/Feature/Http/Resources/EmployeeResourceTest.php` | 2 passed (21 assertions) | ✅ PASS |
| 25 | `tests/Feature/Http/Resources/TaskResourceTest.php` | `Tests\Feature\Http\Resources\TaskResourceTest` | `Http\Resources\TaskResource` | 2 | `php artisan test tests/Feature/Http/Resources/TaskResourceTest.php` | 2 passed (10 assertions) | ✅ PASS |
| 26 | `tests/Feature/Http/Responses/LoginResponseTest.php` | `Tests\Feature\Http\Responses\LoginResponseTest` | `Http\Responses\LoginResponse` | 4 | `php artisan test tests/Feature/Http/Responses/LoginResponseTest.php` | 6 passed (7 assertions) | ✅ PASS |
| 27 | `tests/Feature/Http/Responses/LogoutResponseTest.php` | `Tests\Feature\Http\Responses\LogoutResponseTest` | `Http\Responses\LogoutResponse` | 2 | `php artisan test tests/Feature/Http/Responses/LogoutResponseTest.php` | 3 passed (6 assertions) | ✅ PASS |
| 28 | `tests/Feature/Listeners/RecordAuthenticationActivityTest.php` | `Tests\Feature\Listeners\RecordAuthenticationActivityTest` | `Listeners\RecordAuthenticationActivity` | 15 | `php artisan test tests/Feature/Listeners/RecordAuthenticationActivityTest.php` | 15 passed (33 assertions) | ✅ PASS |
| 29 | `tests/Feature/Models/EmployeeProfileTest.php` | `Tests\Feature\Models\EmployeeProfileTest` | `Models\EmployeeProfile` | 2 | `php artisan test tests/Feature/Models/EmployeeProfileTest.php` | 4 passed (4 assertions) | ✅ PASS |
| 30 | `tests/Feature/Models/FinancialTransactionTest.php` | `Tests\Feature\Models\FinancialTransactionTest` | `Models\FinancialTransaction` | 2 | `php artisan test tests/Feature/Models/FinancialTransactionTest.php` | 3 passed (3 assertions) | ✅ PASS |
| 31 | `tests/Feature/Models/InquiryTest.php` | `Tests\Feature\Models\InquiryTest` | `Models\Inquiry` | 2 | `php artisan test tests/Feature/Models/InquiryTest.php` | 3 passed (3 assertions) | ✅ PASS |
| 32 | `tests/Feature/Models/ProjectTest.php` | `Tests\Feature\Models\ProjectTest` | `Models\Project` | 7 | `php artisan test tests/Feature/Models/ProjectTest.php` | 9 passed (10 assertions) | ✅ PASS |
| 33 | `tests/Feature/Models/TaskAttachmentTest.php` | `Tests\Feature\Models\TaskAttachmentTest` | `Models\TaskAttachment` | 6 | `php artisan test tests/Feature/Models/TaskAttachmentTest.php` | 14 passed (14 assertions) | ✅ PASS |
| 34 | `tests/Feature/Models/TaskTest.php` | `Tests\Feature\Models\TaskTest` | `Models\Task` | 5 | `php artisan test tests/Feature/Models/TaskTest.php` | 10 passed (10 assertions) | ✅ PASS |
| 35 | `tests/Feature/Models/UserTest.php` | `Tests\Feature\Models\UserTest` | `Models\User` | 23 | `php artisan test tests/Feature/Models/UserTest.php` | 39 passed (40 assertions) | ✅ PASS |
| 36 | `tests/Feature/Models/VerificationCodeTest.php` | `Tests\Feature\Models\VerificationCodeTest` | `Models\VerificationCode` | 2 | `php artisan test tests/Feature/Models/VerificationCodeTest.php` | 2 passed (2 assertions) | ✅ PASS |
| 37 | `tests/Feature/Notifications/Concerns/LinksToTaskTest.php` | `Tests\Feature\Notifications\Concerns\LinksToTaskTest` | `Notifications\Concerns\LinksToTask` | 2 | `php artisan test tests/Feature/Notifications/Concerns/LinksToTaskTest.php` | 3 passed (3 assertions) | ✅ PASS |
| 38 | `tests/Feature/Notifications/TaskActivityPostedTest.php` | `Tests\Feature\Notifications\TaskActivityPostedTest` | `Notifications\TaskActivityPosted` | 4 | `php artisan test tests/Feature/Notifications/TaskActivityPostedTest.php` | 4 passed (6 assertions) | ✅ PASS |
| 39 | `tests/Feature/Notifications/TaskAssignedTest.php` | `Tests\Feature\Notifications\TaskAssignedTest` | `Notifications\TaskAssigned` | 4 | `php artisan test tests/Feature/Notifications/TaskAssignedTest.php` | 4 passed (5 assertions) | ✅ PASS |
| 40 | `tests/Feature/Notifications/TaskStatusChangedTest.php` | `Tests\Feature\Notifications\TaskStatusChangedTest` | `Notifications\TaskStatusChanged` | 4 | `php artisan test tests/Feature/Notifications/TaskStatusChangedTest.php` | 4 passed (6 assertions) | ✅ PASS |
| 41 | `tests/Feature/Policies/ActivityLogPolicyTest.php` | `Tests\Feature\Policies\ActivityLogPolicyTest` | `Policies\ActivityLogPolicy` | 3 | `php artisan test tests/Feature/Policies/ActivityLogPolicyTest.php` | 4 passed (5 assertions) | ✅ PASS |
| 42 | `tests/Feature/Policies/FinancialTransactionPolicyTest.php` | `Tests\Feature\Policies\FinancialTransactionPolicyTest` | `Policies\FinancialTransactionPolicy` | 6 | `php artisan test tests/Feature/Policies/FinancialTransactionPolicyTest.php` | 9 passed (9 assertions) | ✅ PASS |
| 43 | `tests/Feature/Policies/InquiryPolicyTest.php` *(extended)* | `Tests\Feature\Policies\InquiryPolicyTest` | `Policies\InquiryPolicy` | 8 | `php artisan test tests/Feature/Policies/InquiryPolicyTest.php` | 15 passed (25 assertions) | ✅ PASS |
| 44 | `tests/Feature/Policies/ProjectPolicyTest.php` *(extended)* | `Tests\Feature\Policies\ProjectPolicyTest` | `Policies\ProjectPolicy` | 12 | `php artisan test tests/Feature/Policies/ProjectPolicyTest.php` | 22 passed (43 assertions) | ✅ PASS |
| 45 | `tests/Feature/Policies/TaskPolicyTest.php` *(extended)* | `Tests\Feature\Policies\TaskPolicyTest` | `Policies\TaskPolicy` | 15 | `php artisan test tests/Feature/Policies/TaskPolicyTest.php` | 31 passed (56 assertions) | ✅ PASS |
| 46 | `tests/Feature/Policies/UserPolicyTest.php` *(extended)* | `Tests\Feature\Policies\UserPolicyTest` | `Policies\UserPolicy` | 20 | `php artisan test tests/Feature/Policies/UserPolicyTest.php` | 33 passed (42 assertions) | ✅ PASS |
| 47 | `tests/Feature/Services/ActivityLoggerTest.php` | `Tests\Feature\Services\ActivityLoggerTest` | `Services\ActivityLogger` | 7 | `php artisan test tests/Feature/Services/ActivityLoggerTest.php` | 22 passed (31 assertions) | ✅ PASS |
| 48 | `tests/Feature/Services/Auth/AuthenticationProxyTest.php` *(extended)* | `Tests\Feature\Services\Auth\AuthenticationProxyTest` | `Services\Auth\AuthenticationProxy` | 8 | `php artisan test tests/Feature/Services/Auth/AuthenticationProxyTest.php` | 27 passed (91 assertions) | ✅ PASS |
| 49 | `tests/Feature/Services/Auth/RealAuthenticationServiceTest.php` | `Tests\Feature\Services\Auth\RealAuthenticationServiceTest` | `Services\Auth\RealAuthenticationService` | 4 | `php artisan test tests/Feature/Services/Auth/RealAuthenticationServiceTest.php` | 4 passed (7 assertions) | ✅ PASS |
| 50 | `tests/Feature/Services/Auth/VerificationServiceTest.php` *(extended)* | `Tests\Feature\Services\Auth\VerificationServiceTest` | `Services\Auth\VerificationService` | 14 | `php artisan test tests/Feature/Services/Auth/VerificationServiceTest.php` | 19 passed (1086 assertions) | ✅ PASS |
| 51 | `tests/Feature/Services/CompanyMetricsTest.php` | `Tests\Feature\Services\CompanyMetricsTest` | `Services\CompanyMetrics` | 9 | `php artisan test tests/Feature/Services/CompanyMetricsTest.php` | 9 passed (11 assertions) | ✅ PASS |
| 52 | `tests/Feature/Services/TaskWorkflowTest.php` | `Tests\Feature\Services\TaskWorkflowTest` | `Services\TaskWorkflow` | 5 | `php artisan test tests/Feature/Services/TaskWorkflowTest.php` | 6 passed (16 assertions) | ✅ PASS |

For an *extended* file, add `--filter="Class::"` to run only its Phase 2 tests. Section 6 gives the exact command for each file.

## 6. Test case evidence

One table per test file. **Expected result** is taken from the `// Expected:` comment written above each test in the source code. **Actual result** and **Result** come from the recorded run.

### `tests/Unit/Enums/AuditEventTest.php`

- **Test class:** `Tests\Unit\Enums\AuditEventTest`
- **Application class:** `App\Enums\AuditEvent`
- **Run this file:** `php artisan test tests/Unit/Enums/AuditEventTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | AuditEvent::label → it turns the stored event code into readable words | `Enums\AuditEvent::label()` | "auth.login" reads "Auth — login", "task.status_changed" reads "Task — status changed", and so on. | Passed in all 4 data sets (4 assertions) | ✅ PASS |
| 2 | AuditEvent::label → it starts every label with a capital letter and contains no raw separators | `Enums\AuditEvent::label()` | every event label starts with a capital letter and contains no "." or "_". | Passed in all 43 data sets (129 assertions) | ✅ PASS |
| 3 | AuditEvent::group → it returns the area before the dot | `Enums\AuditEvent::group()` | Lockout → "auth", EmployeeCreated → "employee", ProjectTeamChanged → "project", InquiryDeleted → "inquiry". | Passed in all 4 data sets (4 assertions) | ✅ PASS |
| 4 | AuditEvent::group → it never includes the dot or the action part | `Enums\AuditEvent::group()` | for every event, the group is the part of the code before the dot, without the dot. | Passed in all 43 data sets (86 assertions) | ✅ PASS |
| 5 | AuditEvent::groupOptions → it offers every filterable area with a readable label | `Enums\AuditEvent::groupOptions()` | exactly the seven filter groups, from "Sign-in & security" to "Inquiries", in that order. | Passed (1 assertion) | ✅ PASS |
| 6 | AuditEvent::groupOptions → it only offers groups that real events belong to | `Enums\AuditEvent::groupOptions()` | no filter group exists that no event belongs to. | Passed (1 assertion) | ✅ PASS |
| 7 | AuditEvent::isSecurityEvent → it flags every sign-in and account security event | `Enums\AuditEvent::isSecurityEvent()` | true for login, failed login, lockout, password reset and two-factor disabled. | Passed in all 5 data sets (5 assertions) | ✅ PASS |
| 8 | AuditEvent::isSecurityEvent → it does not flag business events | `Enums\AuditEvent::isSecurityEvent()` | false for task, project, finance and inquiry events. | Passed in all 4 data sets (4 assertions) | ✅ PASS |

### `tests/Unit/Enums/HasOptionsTest.php`

- **Test class:** `Tests\Unit\Enums\HasOptionsTest`
- **Application class:** `App\Enums\Concerns\HasOptions`
- **Run this file:** `php artisan test tests/Unit/Enums/HasOptionsTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | HasOptions::options → it maps each case value to its label, in declaration order | `Enums\Concerns\HasOptions::options()` | ProjectStatus gives pending, in_design, under_construction, completed, with readable labels, in that order. | Passed (1 assertion) | ✅ PASS |
| 2 | HasOptions::options → it offers one option per case for every enum that uses it | `Enums\Concerns\HasOptions::options()` | Department, TaskPriority and ProjectStatus each give exactly one option per case, labelled with that case's label. | Passed in all 3 data sets (19 assertions) | ✅ PASS |

### `tests/Unit/Enums/ProjectStatusTest.php`

- **Test class:** `Tests\Unit\Enums\ProjectStatusTest`
- **Application class:** `App\Enums\ProjectStatus`
- **Run this file:** `php artisan test tests/Unit/Enums/ProjectStatusTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | ProjectStatus::isOngoing → it treats projects in design or under construction as ongoing | `Enums\ProjectStatus::isOngoing()` | true for In Design and Under Construction. | Passed in both data sets (2 assertions) | ✅ PASS |
| 2 | ProjectStatus::isOngoing → it does not treat pending or completed projects as ongoing | `Enums\ProjectStatus::isOngoing()` | false for Pending and Completed. | Passed in both data sets (2 assertions) | ✅ PASS |
| 3 | ProjectStatus::isOngoing → it agrees with the list of ongoing statuses used by queries | `Enums\ProjectStatus::isOngoing()` | for every status, isOngoing() matches ProjectStatus::ongoingStatuses(). | Passed in all 4 data sets (4 assertions) | ✅ PASS |

### `tests/Unit/Enums/TaskStatusTest.php`

- **Test class:** `Tests\Unit\Enums\TaskStatusTest`
- **Application class:** `App\Enums\TaskStatus`
- **Run this file:** `php artisan test tests/Unit/Enums/TaskStatusTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | TaskStatus::allowedTransitionsFor → it lets administrators move a task to any other status | `Enums\TaskStatus::allowedTransitionsFor()` | from Pending, super admins and admins may choose In Progress, Completed, Revision Required or Approved. | Passed in both data sets (2 assertions) | ✅ PASS |
| 2 | TaskStatus::allowedTransitionsFor → it limits employees to pending, in progress and completed, never the current status | `Enums\TaskStatus::allowedTransitionsFor()` | from In Progress, an employee may choose only Pending or Completed. | Passed (1 assertion) | ✅ PASS |
| 3 | TaskStatus::allowedTransitionsFor → it locks an approved task for employees | `Enums\TaskStatus::allowedTransitionsFor()` | an employee has no choices at all on an Approved task. | Passed (1 assertion) | ✅ PASS |
| 4 | TaskStatus::allowedTransitionsFor → it gives the retired User role no transitions at all | `Enums\TaskStatus::allowedTransitionsFor()` | the retired User role has no choices for any status. | Passed in all 5 data sets (5 assertions) | ✅ PASS |
| 5 | TaskStatus::canTransitionTo → it allows an employee to complete a task in progress | `Enums\TaskStatus::canTransitionTo()` | true: In Progress → Completed is allowed for an employee. | Passed (1 assertion) | ✅ PASS |
| 6 | TaskStatus::canTransitionTo → it stops an employee from approving work or requesting a revision | `Enums\TaskStatus::canTransitionTo()` | false: an employee cannot move Completed work to Approved or Revision Required. | Passed in both data sets (2 assertions) | ✅ PASS |
| 7 | TaskStatus::canTransitionTo → it allows an administrator to approve completed work | `Enums\TaskStatus::canTransitionTo()` | true: Completed → Approved is allowed for an admin. | Passed (1 assertion) | ✅ PASS |
| 8 | TaskStatus::canTransitionTo → it never treats staying on the same status as a transition | `Enums\TaskStatus::canTransitionTo()` | false for Pending → Pending, whatever the role. | Passed in all 3 data sets (3 assertions) | ✅ PASS |
| 9 | TaskStatus::isOpen → it counts pending, in progress and revision required as open work | `Enums\TaskStatus::isOpen()` | true for Pending, In Progress and Revision Required. | Passed in all 3 data sets (3 assertions) | ✅ PASS |
| 10 | TaskStatus::isOpen → it does not count finished work as open | `Enums\TaskStatus::isOpen()` | false for Completed and Approved. | Passed in both data sets (2 assertions) | ✅ PASS |
| 11 | TaskStatus::isDone → it counts completed and approved tasks as done | `Enums\TaskStatus::isDone()` | true for Completed and Approved. | Passed in both data sets (2 assertions) | ✅ PASS |
| 12 | TaskStatus::isDone → it does not count open work as done | `Enums\TaskStatus::isDone()` | false for Pending, In Progress and Revision Required. | Passed in all 3 data sets (3 assertions) | ✅ PASS |
| 13 | TaskStatus::isDone → it classifies every status as exactly one of open or done | `Enums\TaskStatus::isDone()` | every status is either open or done, never both and never neither. | Passed in all 5 data sets (5 assertions) | ✅ PASS |

### `tests/Unit/Enums/TransactionCategoryTest.php`

- **Test class:** `Tests\Unit\Enums\TransactionCategoryTest`
- **Application class:** `App\Enums\TransactionCategory`
- **Run this file:** `php artisan test tests/Unit/Enums/TransactionCategoryTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | TransactionCategory::groupedOptions → it groups revenue and expense categories under their type label | `Enums\TransactionCategory::groupedOptions()` | two groups, Revenue then Expense; Revenue holds project payment, design fee, consultancy fee and other income. | Passed (2 assertions) | ✅ PASS |
| 2 | TransactionCategory::groupedOptions → it lists every category exactly once, in the group of its own type | `Enums\TransactionCategory::groupedOptions()` | every category appears once, under the group of its own type. | Passed (29 assertions) | ✅ PASS |

### `tests/Unit/Enums/UserRoleTest.php`

- **Test class:** `Tests\Unit\Enums\UserRoleTest`
- **Application class:** `App\Enums\UserRole`
- **Run this file:** `php artisan test tests/Unit/Enums/UserRoleTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | UserRole::label → it names every staff role for display | `Enums\UserRole::label()` | "Super Admin", "Administrator" and "Employee". | Passed in all 3 data sets (3 assertions) | ✅ PASS |
| 2 | UserRole::label → it still names the retired User role, so old records display | `Enums\UserRole::label()` | the retired role is still labelled "User". | Passed (1 assertion) | ✅ PASS |
| 3 | UserRole::homeRoute → it sends both administrator roles to the admin dashboard | `Enums\UserRole::homeRoute()` | the home route is "admin.dashboard" for super admins and admins. | Passed in both data sets (2 assertions) | ✅ PASS |
| 4 | UserRole::homeRoute → it sends employees to their own dashboard | `Enums\UserRole::homeRoute()` | the home route is "employee.dashboard". | Passed (1 assertion) | ✅ PASS |
| 5 | UserRole::homeRoute → it sends the retired User role only to the sign-in page | `Enums\UserRole::homeRoute()` | the home route is "admin.login". | Passed (1 assertion) | ✅ PASS |
| 6 | UserRole::areaPath → it gives administrators and employees their URL prefix | `Enums\UserRole::areaPath()` | "admin" for both administrator roles, "employee" for employees. | Passed in all 3 data sets (3 assertions) | ✅ PASS |
| 7 | UserRole::areaPath → it refuses the retired User role, which has no area | `Enums\UserRole::areaPath()` | a LogicException "The retired User role has no area." | Passed (2 assertions) | ✅ PASS |
| 8 | UserRole::taskRoute → it opens tasks in the employee area for employees | `Enums\UserRole::taskRoute()` | returns the route name "employee.tasks.show". | Passed (1 assertion) | ✅ PASS |
| 9 | UserRole::taskRoute → it opens tasks in the admin area for every other role | `Enums\UserRole::taskRoute()` | "admin.tasks.show" for super admin, admin and the retired User role. | Passed in all 3 data sets (3 assertions) | ✅ PASS |
| 10 | UserRole::workspacePaths → it lets staff return to their own area and the shared workspace | `Enums\UserRole::workspacePaths()` | [own area, "workspace"] for every staff role. | Passed in all 3 data sets (3 assertions) | ✅ PASS |
| 11 | UserRole::workspacePaths → it gives the retired User role nowhere to return to | `Enums\UserRole::workspacePaths()` | an empty list. | Passed (1 assertion) | ✅ PASS |
| 12 | UserRole::isStaff → it treats administrators and employees as staff | `Enums\UserRole::isStaff()` | true for super admin, admin and employee. | Passed in all 3 data sets (3 assertions) | ✅ PASS |
| 13 | UserRole::isStaff → it does not treat the retired User role as staff | `Enums\UserRole::isStaff()` | returns false. | Passed (1 assertion) | ✅ PASS |
| 14 | UserRole::isAdministrative → it is true for super administrators and administrators | `Enums\UserRole::isAdministrative()` | true for both administrator roles. | Passed in both data sets (2 assertions) | ✅ PASS |
| 15 | UserRole::isAdministrative → it is false for employees and the retired User role | `Enums\UserRole::isAdministrative()` | false for employee and User. | Passed in both data sets (2 assertions) | ✅ PASS |

### `tests/Feature/Actions/Fortify/ResetUserPasswordTest.php`

- **Test class:** `Tests\Feature\Actions\Fortify\ResetUserPasswordTest`
- **Application class:** `App\Actions\Fortify\ResetUserPassword`
- **Run this file:** `php artisan test tests/Feature/Actions/Fortify/ResetUserPasswordTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | ResetUserPassword::reset → it refuses a password that breaks the password rules and keeps every credential as it was | `Actions\Fortify\ResetUserPassword::reset()` | a password that breaks the policy is refused, and the old password, remember token and "must change" flag stay as they were. | Passed in all 4 data sets (16 assertions) | ✅ PASS |
| 2 | ResetUserPassword::reset → it refuses a password whose confirmation does not match | `Actions\Fortify\ResetUserPassword::reset()` | the error "The password field confirmation does not match." and the old password still works. | Passed (2 assertions) | ✅ PASS |
| 3 | ResetUserPassword::reset → it makes the old password stop working once the reset succeeds | `Actions\Fortify\ResetUserPassword::reset()` | after a successful reset only the new password works and the temporary-password requirement is lifted. | Passed (3 assertions) | ✅ PASS |

### `tests/Feature/Actions/Fortify/UpdateUserPasswordTest.php`

- **Test class:** `Tests\Feature\Actions\Fortify\UpdateUserPasswordTest`
- **Application class:** `App\Actions\Fortify\UpdateUserPassword`
- **Run this file:** `php artisan test tests/Feature/Actions/Fortify/UpdateUserPasswordTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | UpdateUserPassword::update → it refuses a new password identical to the current one | `Actions\Fortify\UpdateUserPassword::update()` | the error "Your new password must be different from your current password." | Passed (1 assertion) | ✅ PASS |
| 2 | UpdateUserPassword::update → it refuses a weak new password even with the correct current password, and writes no audit entry | `Actions\Fortify\UpdateUserPassword::update()` | a weak new password is refused, the old password still works and no "password changed" audit entry is written. | Passed (3 assertions) | ✅ PASS |
| 3 | UpdateUserPassword::update → it reports its errors in the updatePassword error bag | `Actions\Fortify\UpdateUserPassword::update()` | the errors are reported in the "updatePassword" error bag, for both fields. | Passed (3 assertions) | ✅ PASS |

### `tests/Feature/Http/Controllers/Admin/AdministratorControllerTest.php`

- **Test class:** `Tests\Feature\Http\Controllers\Admin\AdministratorControllerTest`
- **Application class:** `App\Http\Controllers\Admin\AdministratorController`
- **Run this file:** `php artisan test tests/Feature/Http/Controllers/Admin/AdministratorControllerTest.php`
- **Run only its Phase 2 tests:** `php artisan test tests/Feature/Http/Controllers/Admin/AdministratorControllerTest.php --filter="AdministratorController::"`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | AdministratorController::create → it shows the super administrator the new administrator form | `Http\Controllers\Admin\AdministratorController::create()` | 200 OK with the admins.create view and a form posting to admin.admins.store. | Passed (3 assertions) | ✅ PASS |
| 2 | AdministratorController::create → it refuses administrators and employees | `Http\Controllers\Admin\AdministratorController::create()` | the request is refused with HTTP 403 Forbidden. | Passed in both data sets (2 assertions) | ✅ PASS |
| 3 | AdministratorController::edit → it shows the super administrator the edit form filled with the administrator's details | `Http\Controllers\Admin\AdministratorController::edit()` | 200 OK with the name and email already filled in. | Passed (4 assertions) | ✅ PASS |
| 4 | AdministratorController::edit → it reports an account that is not an administrator as not found, and refuses other administrators | `Http\Controllers\Admin\AdministratorController::edit()` | 404 for an employee or super admin account; 403 when an admin tries. | Passed (3 assertions) | ✅ PASS |

### `tests/Feature/Http/Controllers/Admin/EmployeeControllerTest.php`

- **Test class:** `Tests\Feature\Http\Controllers\Admin\EmployeeControllerTest`
- **Application class:** `App\Http\Controllers\Admin\EmployeeController`
- **Run this file:** `php artisan test tests/Feature/Http/Controllers/Admin/EmployeeControllerTest.php`
- **Run only its Phase 2 tests:** `php artisan test tests/Feature/Http/Controllers/Admin/EmployeeControllerTest.php --filter="EmployeeController::"`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | EmployeeController::create → it shows an administrator the new employee form without a manager choice, since they become the manager | `Http\Controllers\Admin\EmployeeController::create()` | 200 OK, an empty manager list and a non-empty department list. | Passed (4 assertions) | ✅ PASS |
| 2 | EmployeeController::create → it lets the super administrator choose among the active administrators only | `Http\Controllers\Admin\EmployeeController::create()` | the manager list holds only the active admin, not the deactivated one. | Passed (2 assertions) | ✅ PASS |
| 3 | EmployeeController::create → it refuses employees | `Http\Controllers\Admin\EmployeeController::create()` | the request is refused with HTTP 403 Forbidden. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Controllers/Admin/ProjectControllerTest.php`

- **Test class:** `Tests\Feature\Http\Controllers\Admin\ProjectControllerTest`
- **Application class:** `App\Http\Controllers\Admin\ProjectController`
- **Run this file:** `php artisan test tests/Feature/Http/Controllers/Admin/ProjectControllerTest.php`
- **Run only its Phase 2 tests:** `php artisan test tests/Feature/Http/Controllers/Admin/ProjectControllerTest.php --filter="ProjectController::"`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | ProjectController::create → it offers an administrator only their own active employees and no manager choice | `Http\Controllers\Admin\ProjectController::create()` | the team list holds only the admin's own active employee; no manager list. | Passed (3 assertions) | ✅ PASS |
| 2 | ProjectController::create → it lets the super administrator choose the responsible administrator, and refuses employees | `Http\Controllers\Admin\ProjectController::create()` | the super admin sees the manager list; an employee gets 403. | Passed (3 assertions) | ✅ PASS |
| 3 | ProjectController::edit → it keeps current team members on the form even after they stop being selectable | `Http\Controllers\Admin\ProjectController::edit()` | a deactivated member is still listed on the edit form. | Passed (3 assertions) | ✅ PASS |
| 4 | ProjectController::edit → it hides the edit form of another administrator's project as not found | `Http\Controllers\Admin\ProjectController::edit()` | 404 Not Found. | Passed (1 assertion) | ✅ PASS |
| 5 | ProjectController::recordCompletion (private, via store and update) → it keeps the original completion date when a completed project is saved again | `Http\Controllers\Admin\ProjectController::recordCompletion()` *(private, via store and update)* | the completion date stays 2026-01-15. | Passed (3 assertions) | ✅ PASS |
| 6 | ProjectController::recordCompletion (private, via store and update) → it sets a completion date when a project is created as completed, and none for an ongoing one | `Http\Controllers\Admin\ProjectController::recordCompletion()` *(private, via store and update)* | today's date for the completed project; null for the ongoing one. | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Http/Controllers/Admin/TaskControllerTest.php`

- **Test class:** `Tests\Feature\Http\Controllers\Admin\TaskControllerTest`
- **Application class:** `App\Http\Controllers\Admin\TaskController`
- **Run this file:** `php artisan test tests/Feature/Http/Controllers/Admin/TaskControllerTest.php`
- **Run only its Phase 2 tests:** `php artisan test tests/Feature/Http/Controllers/Admin/TaskControllerTest.php --filter="TaskController::"`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | TaskController::create → it preselects the project and employee given in the address | `Http\Controllers\Admin\TaskController::create()` | the form preselects the project and employee from ?project=…&employee=…. | Passed (3 assertions) | ✅ PASS |
| 2 | TaskController::create → it ignores a preselection that is not a number, and refuses employees | `Http\Controllers\Admin\TaskController::create()` | "?project=abc" preselects nothing; an employee gets 403. | Passed (4 assertions) | ✅ PASS |
| 3 | TaskController::edit → it shows the managing administrator the edit form with the current assignees | `Http\Controllers\Admin\TaskController::edit()` | 200 OK with the task title filled in and its assignees loaded. | Passed (4 assertions) | ✅ PASS |
| 4 | TaskController::edit → it lets the super administrator edit any task, and refuses the assignee | `Http\Controllers\Admin\TaskController::edit()` | 200 for the super admin; 403 for the employee. | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Http/Controllers/Concerns/RendersTaskPageTest.php`

- **Test class:** `Tests\Feature\Http\Controllers\Concerns\RendersTaskPageTest`
- **Application class:** `App\Http\Controllers\Concerns\RendersTaskPage`
- **Run this file:** `php artisan test tests/Feature/Http/Controllers/Concerns/RendersTaskPageTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | RendersTaskPage::taskPage (protected, via the task pages) → it offers the administrator and the assignee only the status moves their own role allows | `Http\Controllers\Concerns\RendersTaskPage::taskPage()` *(protected, via the task pages)* | the admin and the employee each see the status options their role allows, and the two lists differ. | Passed (6 assertions) | ✅ PASS |
| 2 | RendersTaskPage::taskPage (protected, via the task pages) → it shows only the 25 most recent task history entries, newest first | `Http\Controllers\Concerns\RendersTaskPage::taskPage()` *(protected, via the task pages)* | 25 of 30 history entries are shown, starting with "Update 30". | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Http/Controllers/ProjectInquiryControllerTest.php`

- **Test class:** `Tests\Feature\Http\Controllers\ProjectInquiryControllerTest`
- **Application class:** `App\Http\Controllers\ProjectInquiryController`
- **Run this file:** `php artisan test tests/Feature/Http/Controllers/ProjectInquiryControllerTest.php`
- **Run only its Phase 2 tests:** `php artisan test tests/Feature/Http/Controllers/ProjectInquiryControllerTest.php --filter="ProjectInquiryController::"`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | ProjectInquiryController::submitted (private, via store) → it tells a JSON client when the inquiry was stored but the confirmation email could not be sent | `Http\Controllers\ProjectInquiryController::submitted()` *(private, via store)* | 201 Created with confirmation_sent false and the "confirmation failed" text; the inquiry is saved. | Passed (3 assertions) | ✅ PASS |
| 2 | ProjectInquiryController::submitted (private, via store) → it returns a browser to the form section with the outcome in the session | `Http\Controllers\ProjectInquiryController::submitted()` *(private, via store)* | redirect to /project-inquiry#inquiry-form with status "project-inquiry-submitted". | Passed (3 assertions) | ✅ PASS |
| 3 | ProjectInquiryController::notStored (private, via store) → it answers a JSON client with 500 and a general message when the inquiry cannot be saved | `Http\Controllers\ProjectInquiryController::notStored()` *(private, via store)* | 500 with the general failure message; nothing is saved and no email is sent. | Passed (4 assertions) | ✅ PASS |

### `tests/Feature/Http/Controllers/Workspace/NotificationControllerTest.php`

- **Test class:** `Tests\Feature\Http\Controllers\Workspace\NotificationControllerTest`
- **Application class:** `App\Http\Controllers\Workspace\NotificationController`
- **Run this file:** `php artisan test tests/Feature/Http/Controllers/Workspace/NotificationControllerTest.php`
- **Run only its Phase 2 tests:** `php artisan test tests/Feature/Http/Controllers/Workspace/NotificationControllerTest.php --filter="NotificationController::"`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | NotificationController::index → it shows only the signed-in user's notifications and counts only their unread ones | `Http\Controllers\Workspace\NotificationController::index()` | 2 notifications listed, 1 unread, and the colleague's notification is not shown. | Passed (4 assertions) | ✅ PASS |
| 2 | NotificationController::index → it lists twenty notifications per page | `Http\Controllers\Workspace\NotificationController::index()` | 25 notifications → page 1 shows 20, page 2 shows 5. | Passed (2 assertions) | ✅ PASS |
| 3 | NotificationController::show (link safety) → it never follows a link that leads outside the application, even one that starts like it | `Http\Controllers\Workspace\NotificationController::show()` *(link safety)* | redirect to the notification list (not the outside link), and the notification is marked read. | Passed in all 3 data sets (9 assertions) | ✅ PASS |

### `tests/Feature/Http/Controllers/Workspace/ProfileControllerTest.php`

- **Test class:** `Tests\Feature\Http\Controllers\Workspace\ProfileControllerTest`
- **Application class:** `App\Http\Controllers\Workspace\ProfileController`
- **Run this file:** `php artisan test tests/Feature/Http/Controllers/Workspace/ProfileControllerTest.php`
- **Run only its Phase 2 tests:** `php artisan test tests/Feature/Http/Controllers/Workspace/ProfileControllerTest.php --filter="ProfileController::"`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | ProfileController::show → it shows an employee their staff code and the administrator who manages them | `Http\Controllers\Workspace\ProfileController::show()` | 200 OK showing the staff code and "Rajin Ahmed". | Passed (4 assertions) | ✅ PASS |
| 2 | ProfileController::show → it sends a guest to the staff sign-in page | `Http\Controllers\Workspace\ProfileController::show()` | redirect to /admin/login. | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Http/Middleware/EndCurrentSessionTest.php`

- **Test class:** `Tests\Feature\Http\Middleware\EndCurrentSessionTest`
- **Application class:** `App\Http\Middleware\EndCurrentSession`
- **Run this file:** `php artisan test tests/Feature/Http/Middleware/EndCurrentSessionTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | EndCurrentSession::handle → it signs out whoever is signed in and starts a fresh session before the request continues | `Http\Middleware\EndCurrentSession::handle()` | nobody is signed in when the request continues, the old session data is gone and the CSRF token is new. | Passed (4 assertions) | ✅ PASS |
| 2 | EndCurrentSession::handle → it lets a guest request straight through and leaves the session untouched | `Http\Middleware\EndCurrentSession::handle()` | the request continues and the session data and CSRF token are unchanged. | Passed (3 assertions) | ✅ PASS |

### `tests/Feature/Http/Middleware/EnsureAccountIsActiveTest.php`

- **Test class:** `Tests\Feature\Http\Middleware\EnsureAccountIsActiveTest`
- **Application class:** `App\Http\Middleware\EnsureAccountIsActive`
- **Run this file:** `php artisan test tests/Feature/Http/Middleware/EnsureAccountIsActiveTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | EnsureAccountIsActive::handle → it lets an active staff member, or a guest, continue | `Http\Middleware\EnsureAccountIsActive::handle()` | the request continues for super admin, admin, employee and guest. | Passed in all 4 data sets (8 assertions) | ✅ PASS |
| 2 | EnsureAccountIsActive::handle → it throws away the session data and CSRF token of a deactivated account | `Http\Middleware\EnsureAccountIsActive::handle()` | redirect to the sign-in page; the session data is gone and the CSRF token is new. | Passed (4 assertions) | ✅ PASS |
| 3 | EnsureAccountIsActive::handle → it reports a deactivated account as not active even when it also lacks a staff role | `Http\Middleware\EnsureAccountIsActive::handle()` | the message "Your account is not active. Please contact an administrator." | Passed (2 assertions) | ✅ PASS |
| 4 | EnsureAccountIsActive::handle → it answers a JSON client without a staff role with 403 and the role reason, and signs it out | `Http\Middleware\EnsureAccountIsActive::handle()` | 403 with "This account cannot sign in. Please contact an administrator.", and the user is signed out. | Passed (3 assertions) | ✅ PASS |

### `tests/Feature/Http/Middleware/EnsurePasswordIsChangedTest.php`

- **Test class:** `Tests\Feature\Http\Middleware\EnsurePasswordIsChangedTest`
- **Application class:** `App\Http\Middleware\EnsurePasswordIsChanged`
- **Run this file:** `php artisan test tests/Feature/Http/Middleware/EnsurePasswordIsChangedTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | EnsurePasswordIsChanged::handle → it lets a user who has replaced the temporary password, or a guest, continue | `Http\Middleware\EnsurePasswordIsChanged::handle()` | the request continues. | Passed in all 3 data sets (3 assertions) | ✅ PASS |
| 2 | EnsurePasswordIsChanged::handle → it stops a form submission from a user on a temporary password before it reaches the controller | `Http\Middleware\EnsurePasswordIsChanged::handle()` | the controller never runs and the user is redirected to the change-password page. | Passed (2 assertions) | ✅ PASS |
| 3 | EnsurePasswordIsChanged::handle → it answers an AJAX request with 403 rather than a redirect it cannot follow | `Http\Middleware\EnsurePasswordIsChanged::handle()` | 403 with "You must change your temporary password before continuing." | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Http/Middleware/EnsureUserHasRoleTest.php`

- **Test class:** `Tests\Feature\Http\Middleware\EnsureUserHasRoleTest`
- **Application class:** `App\Http\Middleware\EnsureUserHasRole`
- **Run this file:** `php artisan test tests/Feature/Http/Middleware/EnsureUserHasRoleTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | EnsureUserHasRole::handle → it lets a user through when their role is one of those listed | `Http\Middleware\EnsureUserHasRole::handle()` | status 200 for super admin and admin on a "super_admin,admin" route. | Passed in both data sets (2 assertions) | ✅ PASS |
| 2 | EnsureUserHasRole::handle → it refuses with 403 when the role is not listed | `Http\Middleware\EnsureUserHasRole::handle()` | the request is refused with HTTP 403 Forbidden. | Passed (3 assertions) | ✅ PASS |
| 3 | EnsureUserHasRole::handle → it refuses a guest with 403 | `Http\Middleware\EnsureUserHasRole::handle()` | the request is refused with HTTP 403 Forbidden. | Passed (1 assertion) | ✅ PASS |
| 4 | EnsureUserHasRole::handle → it matches the role value exactly, not by prefix or case | `Http\Middleware\EnsureUserHasRole::handle()` | "Admin" and "super_admin" are refused (403) for an admin; only "admin" is allowed (200). | Passed (3 assertions) | ✅ PASS |

### `tests/Feature/Http/Middleware/ForceJsonResponseTest.php`

- **Test class:** `Tests\Feature\Http\Middleware\ForceJsonResponseTest`
- **Application class:** `App\Http\Middleware\ForceJsonResponse`
- **Run this file:** `php artisan test tests/Feature/Http/Middleware/ForceJsonResponseTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | ForceJsonResponse::handle → it makes the request ask for JSON, replacing a browser Accept header | `Http\Middleware\ForceJsonResponse::handle()` | the Accept header becomes "application/json" and the request expects JSON. | Passed (2 assertions) | ✅ PASS |
| 2 | ForceJsonResponse::handle → it makes a guest API call get a JSON 401 instead of a redirect to the sign-in page | `Http\Middleware\ForceJsonResponse::handle()` | 401 Unauthorized with a JSON body containing "message". | Passed (4 assertions) | ✅ PASS |

### `tests/Feature/Http/Middleware/SecurityHeadersTest.php`

- **Test class:** `Tests\Feature\Http\Middleware\SecurityHeadersTest`
- **Application class:** `App\Http\Middleware\SecurityHeaders`
- **Run this file:** `php artisan test tests/Feature/Http/Middleware/SecurityHeadersTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | SecurityHeaders::handle → it adds HSTS and upgrade-insecure-requests only to HTTPS requests | `Http\Middleware\SecurityHeaders::handle()` | HTTPS responses get Strict-Transport-Security and "upgrade-insecure-requests"; HTTP responses get neither. | Passed (4 assertions) | ✅ PASS |
| 2 | SecurityHeaders::handle → it removes X-Powered-By and sends the isolation headers on every response | `Http\Middleware\SecurityHeaders::handle()` | no X-Powered-By header; Cross-Origin-Opener-Policy is "same-origin"; camera and location are disabled. | Passed (4 assertions) | ✅ PASS |
| 3 | SecurityHeaders::handle → it keeps pages for a signed-in user out of shared caches, but not downloads or guest pages | `Http\Middleware\SecurityHeaders::handle()` | "Cache-Control: no-store, private" for signed-in pages only, not for downloads or guest pages. | Passed (3 assertions) | ✅ PASS |
| 4 | SecurityHeaders::handle → it skips the content security policy only for server errors while debug mode is on | `Http\Middleware\SecurityHeaders::handle()` | no Content-Security-Policy only on a 500 page in debug mode; every other case has one. | Passed (4 assertions) | ✅ PASS |

### `tests/Feature/Http/Middleware/ThrottleSensitiveAuthRequestsTest.php`

- **Test class:** `Tests\Feature\Http\Middleware\ThrottleSensitiveAuthRequestsTest`
- **Application class:** `App\Http\Middleware\ThrottleSensitiveAuthRequests`
- **Run this file:** `php artisan test tests/Feature/Http/Middleware/ThrottleSensitiveAuthRequestsTest.php`
- **Run only its Phase 2 tests:** `php artisan test tests/Feature/Http/Middleware/ThrottleSensitiveAuthRequestsTest.php --filter="ThrottleSensitiveAuthRequests::"`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | ThrottleSensitiveAuthRequests::handle → it allows five reset-code requests a minute from one IP and refuses the sixth | `Http\Middleware\ThrottleSensitiveAuthRequests::handle()` | requests 1–5 get 200, request 6 gets 429 Too Many Requests. | Passed (2 assertions) | ✅ PASS |
| 2 | ThrottleSensitiveAuthRequests::handle → it counts each IP address separately | `Http\Middleware\ThrottleSensitiveAuthRequests::handle()` | the blocked IP gets 429 while a different IP still gets 200. | Passed (2 assertions) | ✅ PASS |
| 3 | ThrottleSensitiveAuthRequests::handle → it never counts safe GET requests, such as opening the form | `Http\Middleware\ThrottleSensitiveAuthRequests::handle()` | 20 GET requests all get 200. | Passed (1 assertion) | ✅ PASS |
| 4 | ThrottleSensitiveAuthRequests::handle → it leaves routes outside its list alone | `Http\Middleware\ThrottleSensitiveAuthRequests::handle()` | 20 POST requests to another route all get 200. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Resources/EmployeeResourceTest.php`

- **Test class:** `Tests\Feature\Http\Resources\EmployeeResourceTest`
- **Application class:** `App\Http\Resources\EmployeeResource`
- **Run this file:** `php artisan test tests/Feature/Http/Resources/EmployeeResourceTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | EmployeeResource::toArray → it shows an employee without a staff profile with empty profile fields instead of failing | `Http\Resources\EmployeeResource::toArray()` | an employee with no staff profile is returned with null profile fields, not an error. | Passed (16 assertions) | ✅ PASS |
| 2 | EmployeeResource::toArray → it exposes only the documented fields, with dates and enums flattened and the manager reduced to id and name | `Http\Resources\EmployeeResource::toArray()` | exactly the 14 documented keys, the date as "2024-03-15", and the manager as {id, name} only. | Passed (5 assertions) | ✅ PASS |

### `tests/Feature/Http/Resources/TaskResourceTest.php`

- **Test class:** `Tests\Feature\Http\Resources\TaskResourceTest`
- **Application class:** `App\Http\Resources\TaskResource`
- **Run this file:** `php artisan test tests/Feature/Http/Resources/TaskResourceTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | TaskResource::toArray → it shows a task without a project or assignees with null and empty values | `Http\Resources\TaskResource::toArray()` | project is null, assignees is an empty list, and reference, status and deadline are filled in. | Passed (5 assertions) | ✅ PASS |
| 2 | TaskResource::toArray → it reduces the project, assignees and creator to id and name, never their e-mail or role | `Http\Resources\TaskResource::toArray()` | project, assignees and creator appear as {id, name} only, and no e-mail address appears anywhere. | Passed (5 assertions) | ✅ PASS |

### `tests/Feature/Http/Responses/LoginResponseTest.php`

- **Test class:** `Tests\Feature\Http\Responses\LoginResponseTest`
- **Application class:** `App\Http\Responses\LoginResponse`
- **Run this file:** `php artisan test tests/Feature/Http/Responses/LoginResponseTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | LoginResponse::toResponse → it tells a JSON client that no two-factor step is needed instead of redirecting | `Http\Responses\LoginResponse::toResponse()` | a JSON client receives {"two_factor": false} instead of a redirect. | Passed (2 assertions) | ✅ PASS |
| 2 | LoginResponse::toResponse → it returns an employee to a page they requested in the shared workspace | `Http\Responses\LoginResponse::toResponse()` | an employee who asked for a /workspace page is sent back to that page. | Passed (1 assertion) | ✅ PASS |
| 3 | LoginResponse::toResponse → it uses the requested page only once, then forgets it | `Http\Responses\LoginResponse::toResponse()` | the remembered page is removed from the session after it is used. | Passed (1 assertion) | ✅ PASS |
| 4 | LoginResponse::toResponse → it sends each role to its own dashboard when nothing was requested | `Http\Responses\LoginResponse::toResponse()` | super admin and admin go to the admin dashboard, an employee to the employee dashboard. | Passed in all 3 data sets (3 assertions) | ✅ PASS |

### `tests/Feature/Http/Responses/LogoutResponseTest.php`

- **Test class:** `Tests\Feature\Http\Responses\LogoutResponseTest`
- **Application class:** `App\Http\Responses\LogoutResponse`
- **Run this file:** `php artisan test tests/Feature/Http/Responses/LogoutResponseTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | LogoutResponse::toResponse → it answers a JSON client with an empty 204, whichever sign-out route it used | `Http\Responses\LogoutResponse::toResponse()` | a JSON client gets HTTP 204 No Content with an empty body, from either sign-out route. | Passed in both data sets (4 assertions) | ✅ PASS |
| 2 | LogoutResponse::toResponse → it sends a browser that signed out elsewhere to the configured logout destination | `Http\Responses\LogoutResponse::toResponse()` | a browser is redirected to the configured logout page, without the admin "signed out" message. | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Listeners/RecordAuthenticationActivityTest.php`

- **Test class:** `Tests\Feature\Listeners\RecordAuthenticationActivityTest`
- **Application class:** `App\Listeners\RecordAuthenticationActivity`
- **Run this file:** `php artisan test tests/Feature/Listeners/RecordAuthenticationActivityTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | RecordAuthenticationActivity::handleLogin → it stamps the sign-in time and IP address and records the sign-in against the user | `Listeners\RecordAuthenticationActivity::handleLogin()` | last_login_at and last_login_ip are saved and one "Login" audit entry names the user. | Passed (6 assertions) | ✅ PASS |
| 2 | RecordAuthenticationActivity::handleLogin → it ignores a signed-in identity that is not a Foundrio user | `Listeners\RecordAuthenticationActivity::handleLogin()` | no audit entry is written. | Passed (1 assertion) | ✅ PASS |
| 3 | RecordAuthenticationActivity::handleFailed → it keeps only the lower-cased email address, never the submitted password | `Listeners\RecordAuthenticationActivity::handleFailed()` | the entry stores {"email": "someone@example.com"} and the password appears nowhere. | Passed (4 assertions) | ✅ PASS |
| 4 | RecordAuthenticationActivity::handleFailed → it trims an oversized email address to 190 characters | `Listeners\RecordAuthenticationActivity::handleFailed()` | the stored email is exactly 190 characters long. | Passed (1 assertion) | ✅ PASS |
| 5 | RecordAuthenticationActivity::handleFailed → it links the attempt to the account when the email matched a user | `Listeners\RecordAuthenticationActivity::handleFailed()` | the entry's user_id is that user's id. | Passed (1 assertion) | ✅ PASS |
| 6 | RecordAuthenticationActivity::handleLockout → it records the lower-cased email address from the locked-out request, without an actor | `Listeners\RecordAuthenticationActivity::handleLockout()` | a "Lockout" entry with {"email": "locked@example.com"} and no user. | Passed (3 assertions) | ✅ PASS |
| 7 | RecordAuthenticationActivity::handleLockout → it records an empty email when the request did not send one | `Listeners\RecordAuthenticationActivity::handleLockout()` | the audit entry stores {"email": ""}. | Passed (1 assertion) | ✅ PASS |
| 8 | RecordAuthenticationActivity::handleLogout → it records the sign-out against the user | `Listeners\RecordAuthenticationActivity::handleLogout()` | one "Logout" entry, "Signed out", for the user. | Passed (3 assertions) | ✅ PASS |
| 9 | RecordAuthenticationActivity::handleLogout → it ignores a signed-out identity that is not a Foundrio user | `Listeners\RecordAuthenticationActivity::handleLogout()` | no audit entry is written. | Passed (1 assertion) | ✅ PASS |
| 10 | RecordAuthenticationActivity::handlePasswordReset → it records that the password was reset with an emailed code | `Listeners\RecordAuthenticationActivity::handlePasswordReset()` | one "PasswordReset" entry for the user. | Passed (3 assertions) | ✅ PASS |
| 11 | RecordAuthenticationActivity::handlePasswordReset → it ignores a reset for an identity that is not a Foundrio user | `Listeners\RecordAuthenticationActivity::handlePasswordReset()` | no audit entry is written. | Passed (1 assertion) | ✅ PASS |
| 12 | RecordAuthenticationActivity::handleTwoFactorConfirmed → it records that two-factor authentication was switched on, by and for the user | `Listeners\RecordAuthenticationActivity::handleTwoFactorConfirmed()` | one "TwoFactorEnabled" entry whose actor and subject are the user. | Passed (3 assertions) | ✅ PASS |
| 13 | RecordAuthenticationActivity::handleTwoFactorConfirmed → it runs when Fortify announces the confirmation | `Listeners\RecordAuthenticationActivity::handleTwoFactorConfirmed()` | firing Fortify's event writes the "TwoFactorEnabled" entry (the listener is registered). | Passed (1 assertion) | ✅ PASS |
| 14 | RecordAuthenticationActivity::handleTwoFactorDisabled → it records that two-factor authentication was switched off, by and for the user | `Listeners\RecordAuthenticationActivity::handleTwoFactorDisabled()` | one "TwoFactorDisabled" entry for the user. | Passed (3 assertions) | ✅ PASS |
| 15 | RecordAuthenticationActivity::handleTwoFactorDisabled → it runs when Fortify announces that two-factor authentication was disabled | `Listeners\RecordAuthenticationActivity::handleTwoFactorDisabled()` | firing Fortify's event writes the "TwoFactorDisabled" entry. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Models/EmployeeProfileTest.php`

- **Test class:** `Tests\Feature\Models\EmployeeProfileTest`
- **Application class:** `App\Models\EmployeeProfile`
- **Run this file:** `php artisan test tests/Feature/Models/EmployeeProfileTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | EmployeeProfile::codeFor → it builds the staff code from the user id, padded to four digits | `Models\EmployeeProfile::codeFor()` | user 6 → "FDR-0006", user 10 → "FDR-0010", user 2024 → "FDR-2024". | Passed in all 3 data sets (3 assertions) | ✅ PASS |
| 2 | EmployeeProfile::codeFor → it gives different users different codes | `Models\EmployeeProfile::codeFor()` | two different users never get the same staff code. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Models/FinancialTransactionTest.php`

- **Test class:** `Tests\Feature\Models\FinancialTransactionTest`
- **Application class:** `App\Models\FinancialTransaction`
- **Run this file:** `php artisan test tests/Feature/Models/FinancialTransactionTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | FinancialTransaction::reference → it pads the id to four digits after the TX- prefix | `Models\FinancialTransaction::reference()` | id 84 → "TX-0084" and id 1 → "TX-0001". | Passed in both data sets (2 assertions) | ✅ PASS |
| 2 | FinancialTransaction::reference → it keeps every digit of a long id | `Models\FinancialTransaction::reference()` | id 54321 → "TX-54321" (no digits are cut off). | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Models/InquiryTest.php`

- **Test class:** `Tests\Feature\Models\InquiryTest`
- **Application class:** `App\Models\Inquiry`
- **Run this file:** `php artisan test tests/Feature/Models/InquiryTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | Inquiry::reference → it pads the id to four digits after a hash | `Models\Inquiry::reference()` | id 12 → "#0012" and id 42 → "#0042". | Passed in both data sets (2 assertions) | ✅ PASS |
| 2 | Inquiry::reference → it keeps every digit of a long id | `Models\Inquiry::reference()` | id 12345 → "#12345" (no digits are cut off). | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Models/ProjectTest.php`

- **Test class:** `Tests\Feature\Models\ProjectTest`
- **Application class:** `App\Models\Project`
- **Run this file:** `php artisan test tests/Feature/Models/ProjectTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | Project::reference → it pads the id to four digits after the P- prefix | `Models\Project::reference()` | id 7 → "P-0007", 42 → "P-0042", 1234 → "P-1234". | Passed in all 3 data sets (3 assertions) | ✅ PASS |
| 2 | Project::reference → it keeps every digit of an id longer than four digits | `Models\Project::reference()` | id 123456 → "P-123456". | Passed (1 assertion) | ✅ PASS |
| 3 | Project::progress → it is the share of the project's tasks that are done, rounded down | `Models\Project::progress()` | 2 of 3 tasks done → 66 (rounded down, not 67). | Passed (1 assertion) | ✅ PASS |
| 4 | Project::progress → it is 0 for a project without tasks | `Models\Project::progress()` | returns 0. | Passed (1 assertion) | ✅ PASS |
| 5 | Project::progress → it is always 100 for a completed project, even with open tasks | `Models\Project::progress()` | returns 100. | Passed (1 assertion) | ✅ PASS |
| 6 | Project::isManagedBy → it is true for the administrator responsible for the project | `Models\Project::isManagedBy()` | returns true. | Passed (1 assertion) | ✅ PASS |
| 7 | Project::isManagedBy → it is false for another administrator, and for a project with no manager | `Models\Project::isManagedBy()` | false in both cases. | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Models/TaskAttachmentTest.php`

- **Test class:** `Tests\Feature\Models\TaskAttachmentTest`
- **Application class:** `App\Models\TaskAttachment`
- **Run this file:** `php artisan test tests/Feature/Models/TaskAttachmentTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | TaskAttachment::isProofOfWork → it is true for a file attached to a work update | `Models\TaskAttachment::isProofOfWork()` | true when the file belongs to a work update. | Passed (1 assertion) | ✅ PASS |
| 2 | TaskAttachment::isProofOfWork → it is false for a reference file attached to the task brief | `Models\TaskAttachment::isProofOfWork()` | false when the file belongs to the task brief. | Passed (1 assertion) | ✅ PASS |
| 3 | TaskAttachment::isImage → it is true for any image MIME type | `Models\TaskAttachment::isImage()` | true for image/png, image/jpeg and image/webp. | Passed in all 3 data sets (3 assertions) | ✅ PASS |
| 4 | TaskAttachment::isImage → it is false for documents and archives, even with "image" elsewhere in the type | `Models\TaskAttachment::isImage()` | false for PDF, ZIP, plain text and "application/x-image". | Passed in all 4 data sets (4 assertions) | ✅ PASS |
| 5 | TaskAttachment::humanSize → it formats the size with one decimal and the right unit | `Models\TaskAttachment::humanSize()` | 1536 → "1.5 KB", 2048 → "2.0 KB", 10485760 → "10.0 MB". | Passed in all 3 data sets (3 assertions) | ✅ PASS |
| 6 | TaskAttachment::humanSize → it shows small and empty files in bytes | `Models\TaskAttachment::humanSize()` | 0 → "0.0 B", 512 → "512.0 B". | Passed in both data sets (2 assertions) | ✅ PASS |

### `tests/Feature/Models/TaskTest.php`

- **Test class:** `Tests\Feature\Models\TaskTest`
- **Application class:** `App\Models\Task`
- **Run this file:** `php artisan test tests/Feature/Models/TaskTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | Task::reference → it pads the id to four digits after the T- prefix | `Models\Task::reference()` | id 5 → "T-0005", 35 → "T-0035", 9999 → "T-9999". | Passed in all 3 data sets (3 assertions) | ✅ PASS |
| 2 | Task::reference → it keeps every digit of an id longer than four digits | `Models\Task::reference()` | id 10001 → "T-10001". | Passed (1 assertion) | ✅ PASS |
| 3 | Task::isOverdue → it is true for open work whose deadline has passed | `Models\Task::isOverdue()` | true for Pending, In Progress and Revision Required tasks past their deadline. | Passed in all 3 data sets (3 assertions) | ✅ PASS |
| 4 | Task::isOverdue → it is false for finished work, however late | `Models\Task::isOverdue()` | false for Completed and Approved tasks, even a week late. | Passed in both data sets (2 assertions) | ✅ PASS |
| 5 | Task::isOverdue → it is false for open work that is still before its deadline | `Models\Task::isOverdue()` | returns false. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Models/UserTest.php`

- **Test class:** `Tests\Feature\Models\UserTest`
- **Application class:** `App\Models\User`
- **Run this file:** `php artisan test tests/Feature/Models/UserTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | User::isSuperAdmin → it is true only for a super administrator | `Models\User::isSuperAdmin()` | true for a super admin. | Passed (1 assertion) | ✅ PASS |
| 2 | User::isSuperAdmin → it is false for every other role | `Models\User::isSuperAdmin()` | false for admin, employee and the retired User role. | Passed in all 3 data sets (3 assertions) | ✅ PASS |
| 3 | User::isAdmin → it is true for the Administrator role | `Models\User::isAdmin()` | true for an admin. | Passed (1 assertion) | ✅ PASS |
| 4 | User::isAdmin → it is strictly the Administrator role, not a super administrator | `Models\User::isAdmin()` | false for super admin, employee and User. | Passed in all 3 data sets (3 assertions) | ✅ PASS |
| 5 | User::hasAdministrativeRole → it covers super administrators and administrators | `Models\User::hasAdministrativeRole()` | true for both administrator roles. | Passed in both data sets (2 assertions) | ✅ PASS |
| 6 | User::hasAdministrativeRole → it excludes employees and the retired User role | `Models\User::hasAdministrativeRole()` | false for employee and User. | Passed in both data sets (2 assertions) | ✅ PASS |
| 7 | User::isStaff → it is true for every staff role | `Models\User::isStaff()` | true for super admin, admin and employee. | Passed in all 3 data sets (3 assertions) | ✅ PASS |
| 8 | User::isStaff → it is false for an account with the retired User role | `Models\User::isStaff()` | returns false. | Passed (1 assertion) | ✅ PASS |
| 9 | User::isEmployee → it is true for an employee | `Models\User::isEmployee()` | returns true. | Passed (1 assertion) | ✅ PASS |
| 10 | User::isEmployee → it is false for administrators | `Models\User::isEmployee()` | false for super admin and admin. | Passed in both data sets (2 assertions) | ✅ PASS |
| 11 | User::hasRole → it matches the account's own role | `Models\User::hasRole()` | true when asked about the user's own role. | Passed (1 assertion) | ✅ PASS |
| 12 | User::hasRole → it does not match any other role | `Models\User::hasRole()` | false for every other role. | Passed in all 3 data sets (3 assertions) | ✅ PASS |
| 13 | User::mustChangePassword → it is true for an account still using its temporary password | `Models\User::mustChangePassword()` | returns true. | Passed (1 assertion) | ✅ PASS |
| 14 | User::mustChangePassword → it is false once the user has chosen their own password | `Models\User::mustChangePassword()` | returns false. | Passed (1 assertion) | ✅ PASS |
| 15 | User::hasTwoFactorEnabled → it is true once a secret exists and has been confirmed | `Models\User::hasTwoFactorEnabled()` | returns true. | Passed (1 assertion) | ✅ PASS |
| 16 | User::hasTwoFactorEnabled → it is false without a secret, or with a secret that was never confirmed | `Models\User::hasTwoFactorEnabled()` | false in all three incomplete set-ups. | Passed in all 3 data sets (3 assertions) | ✅ PASS |
| 17 | User::completionRate → it is the rounded share of assigned tasks that are done | `Models\User::completionRate()` | 2 of 3 tasks done → 67. | Passed (1 assertion) | ✅ PASS |
| 18 | User::completionRate → it is 0 when nothing is done and null when nothing is assigned | `Models\User::completionRate()` | 0 for a busy employee with nothing done; null for an employee with no tasks. | Passed (2 assertions) | ✅ PASS |
| 19 | User::completionRate → it is 100 when every assigned task is done | `Models\User::completionRate()` | returns 100. | Passed (1 assertion) | ✅ PASS |
| 20 | User::onTimeRate → it is the share of done tasks completed by their deadline | `Models\User::onTimeRate()` | 1 of 2 finished tasks on time → 50. | Passed (1 assertion) | ✅ PASS |
| 21 | User::onTimeRate → it is null until at least one task is done, ignoring open work | `Models\User::onTimeRate()` | returns null (no figure yet). | Passed (1 assertion) | ✅ PASS |
| 22 | User::initials → it takes the first letter of the first two words, in capitals | `Models\User::initials()` | "Arif Hossain" → "AH", "farhana kabir rahman" → "FK", extra spaces ignored, accents kept. | Passed in all 4 data sets (4 assertions) | ✅ PASS |
| 23 | User::initials → it uses a single letter for a one-word name | `Models\User::initials()` | "Rajin" → "R". | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Models/VerificationCodeTest.php`

- **Test class:** `Tests\Feature\Models\VerificationCodeTest`
- **Application class:** `App\Models\VerificationCode`
- **Run this file:** `php artisan test tests/Feature/Models/VerificationCodeTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | VerificationCode::isExpired → it is true once the expiry time has passed | `Models\VerificationCode::isExpired()` | true for a code whose expiry time was one second ago. | Passed (1 assertion) | ✅ PASS |
| 2 | VerificationCode::isExpired → it is false while the code is still valid | `Models\VerificationCode::isExpired()` | false for a code that is valid for another 10 minutes. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Notifications/Concerns/LinksToTaskTest.php`

- **Test class:** `Tests\Feature\Notifications\Concerns\LinksToTaskTest`
- **Application class:** `App\Notifications\Concerns\LinksToTask`
- **Run this file:** `php artisan test tests/Feature/Notifications/Concerns/LinksToTaskTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | LinksToTask::taskUrl (protected, via toArray) → it links an employee to the task page in the employee panel | `Notifications\Concerns\LinksToTask::taskUrl()` *(protected, via toArray)* | an employee's link points to the task page in the employee panel. | Passed (1 assertion) | ✅ PASS |
| 2 | LinksToTask::taskUrl (protected, via toArray) → it links both administrator roles to the task page in the admin panel | `Notifications\Concerns\LinksToTask::taskUrl()` *(protected, via toArray)* | a super admin's or admin's link points to the task page in the admin panel. | Passed in both data sets (2 assertions) | ✅ PASS |

### `tests/Feature/Notifications/TaskActivityPostedTest.php`

- **Test class:** `Tests\Feature\Notifications\TaskActivityPostedTest`
- **Application class:** `App\Notifications\TaskActivityPosted`
- **Run this file:** `php artisan test tests/Feature/Notifications/TaskActivityPostedTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | TaskActivityPosted::via → it delivers only to the in-app notification list | `Notifications\TaskActivityPosted::via()` | the only delivery channel is ['database']. | Passed (1 assertion) | ✅ PASS |
| 2 | TaskActivityPosted::via → it stores the notification when sent | `Notifications\TaskActivityPosted::via()` | after sending, the employee has one stored notification titled "New work update". | Passed (1 assertion) | ✅ PASS |
| 3 | TaskActivityPosted::toArray → it announces a comment by its author | `Notifications\TaskActivityPosted::toArray()` | the title "New comment" and the message "Rajin Ahmed commented on “Survey the north wing”." | Passed (2 assertions) | ✅ PASS |
| 4 | TaskActivityPosted::toArray → it announces a work update by its author | `Notifications\TaskActivityPosted::toArray()` | the title "New work update" and the message "Arif Hossain posted a work update on “Survey the north wing”." | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Notifications/TaskAssignedTest.php`

- **Test class:** `Tests\Feature\Notifications\TaskAssignedTest`
- **Application class:** `App\Notifications\TaskAssigned`
- **Run this file:** `php artisan test tests/Feature/Notifications/TaskAssignedTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | TaskAssigned::via → it delivers only to the in-app notification list, never by e-mail | `Notifications\TaskAssigned::via()` | the only delivery channel is ['database'] (the in-app list), never e-mail. | Passed (1 assertion) | ✅ PASS |
| 2 | TaskAssigned::via → it stores the notification for the assignee when sent | `Notifications\TaskAssigned::via()` | after sending, the employee has one stored notification titled "New task assigned". | Passed (1 assertion) | ✅ PASS |
| 3 | TaskAssigned::toArray → it names who assigned the task, the task and its due date | `Notifications\TaskAssigned::toArray()` | the message "Rajin Ahmed assigned you “Survey the north wing”, due 5 Dec 2026." | Passed (2 assertions) | ✅ PASS |
| 4 | TaskAssigned::toArray → it returns exactly a title, a message and a link | `Notifications\TaskAssigned::toArray()` | the stored data has exactly the keys title, message and url. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Notifications/TaskStatusChangedTest.php`

- **Test class:** `Tests\Feature\Notifications\TaskStatusChangedTest`
- **Application class:** `App\Notifications\TaskStatusChanged`
- **Run this file:** `php artisan test tests/Feature/Notifications/TaskStatusChangedTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | TaskStatusChanged::via → it delivers only to the in-app notification list | `Notifications\TaskStatusChanged::via()` | the only delivery channel is ['database']. | Passed (1 assertion) | ✅ PASS |
| 2 | TaskStatusChanged::via → it stores the notification for the administrator when sent | `Notifications\TaskStatusChanged::via()` | after sending, the administrator has one stored notification titled "Task marked Completed". | Passed (1 assertion) | ✅ PASS |
| 3 | TaskStatusChanged::toArray → it describes the move from the previous status to the current one | `Notifications\TaskStatusChanged::toArray()` | the message "Arif Hossain moved “Pour the slab” from In Progress to Completed." | Passed (2 assertions) | ✅ PASS |
| 4 | TaskStatusChanged::toArray → it tells the assignee about a revision request with a link to their own task page | `Notifications\TaskStatusChanged::toArray()` | the title "Task marked Revision Required" and a link to the employee's own task page. | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Policies/ActivityLogPolicyTest.php`

- **Test class:** `Tests\Feature\Policies\ActivityLogPolicyTest`
- **Application class:** `App\Policies\ActivityLogPolicy`
- **Run this file:** `php artisan test tests/Feature/Policies/ActivityLogPolicyTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | ActivityLogPolicy::viewAny → it lets a super administrator read the activity log | `Policies\ActivityLogPolicy::viewAny()` | true for a super admin. | Passed (1 assertion) | ✅ PASS |
| 2 | ActivityLogPolicy::viewAny → it keeps the activity log from administrators and employees | `Policies\ActivityLogPolicy::viewAny()` | false for admins and employees. | Passed in both data sets (2 assertions) | ✅ PASS |
| 3 | ActivityLogPolicy::viewAny → it is the rule the activity log page enforces | `Policies\ActivityLogPolicy::viewAny()` | the activity log page answers 403 Forbidden to an admin and 200 OK to a super admin. | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Policies/FinancialTransactionPolicyTest.php`

- **Test class:** `Tests\Feature\Policies\FinancialTransactionPolicyTest`
- **Application class:** `App\Policies\FinancialTransactionPolicy`
- **Run this file:** `php artisan test tests/Feature/Policies/FinancialTransactionPolicyTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | FinancialTransactionPolicy::viewAny → it lets a super administrator see company finances | `Policies\FinancialTransactionPolicy::viewAny()` | returns true. | Passed (1 assertion) | ✅ PASS |
| 2 | FinancialTransactionPolicy::viewAny → it hides finances from administrators and employees | `Policies\FinancialTransactionPolicy::viewAny()` | returns false. | Passed in both data sets (2 assertions) | ✅ PASS |
| 3 | FinancialTransactionPolicy::create → it lets a super administrator record a transaction | `Policies\FinancialTransactionPolicy::create()` | returns true. | Passed (1 assertion) | ✅ PASS |
| 4 | FinancialTransactionPolicy::create → it stops administrators and employees from recording transactions | `Policies\FinancialTransactionPolicy::create()` | returns false. | Passed in both data sets (2 assertions) | ✅ PASS |
| 5 | FinancialTransactionPolicy::delete → it lets a super administrator void a transaction | `Policies\FinancialTransactionPolicy::delete()` | returns true. | Passed (1 assertion) | ✅ PASS |
| 6 | FinancialTransactionPolicy::delete → it stops anyone else from voiding a transaction, even its creator | `Policies\FinancialTransactionPolicy::delete()` | false for an admin or employee, even when they created the transaction. | Passed in both data sets (2 assertions) | ✅ PASS |

### `tests/Feature/Policies/InquiryPolicyTest.php`

- **Test class:** `Tests\Feature\Policies\InquiryPolicyTest`
- **Application class:** `App\Policies\InquiryPolicy`
- **Run this file:** `php artisan test tests/Feature/Policies/InquiryPolicyTest.php`
- **Run only its Phase 2 tests:** `php artisan test tests/Feature/Policies/InquiryPolicyTest.php --filter="InquiryPolicy::"`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | InquiryPolicy::viewAny → it lets both administrator roles open the inquiry list | `Policies\InquiryPolicy::viewAny()` | true for super admin and admin. | Passed in both data sets (2 assertions) | ✅ PASS |
| 2 | InquiryPolicy::viewAny → it keeps employees out of the inquiry list | `Policies\InquiryPolicy::viewAny()` | false for an employee. | Passed (1 assertion) | ✅ PASS |
| 3 | InquiryPolicy::view → it lets an administrator read any inquiry | `Policies\InquiryPolicy::view()` | true for super admin and admin. | Passed in both data sets (2 assertions) | ✅ PASS |
| 4 | InquiryPolicy::view → it stops an employee reading an inquiry | `Policies\InquiryPolicy::view()` | returns false. | Passed (1 assertion) | ✅ PASS |
| 5 | InquiryPolicy::update → it lets an administrator change the status of an inquiry | `Policies\InquiryPolicy::update()` | true for super admin and admin. | Passed in both data sets (2 assertions) | ✅ PASS |
| 6 | InquiryPolicy::update → it stops an employee, or an account with the retired User role, changing an inquiry | `Policies\InquiryPolicy::update()` | false for both. | Passed (2 assertions) | ✅ PASS |
| 7 | InquiryPolicy::delete → it lets an administrator delete an inquiry | `Policies\InquiryPolicy::delete()` | true for super admin and admin. | Passed in both data sets (2 assertions) | ✅ PASS |
| 8 | InquiryPolicy::delete → it stops an employee deleting an inquiry | `Policies\InquiryPolicy::delete()` | returns false. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Policies/ProjectPolicyTest.php`

- **Test class:** `Tests\Feature\Policies\ProjectPolicyTest`
- **Application class:** `App\Policies\ProjectPolicy`
- **Run this file:** `php artisan test tests/Feature/Policies/ProjectPolicyTest.php`
- **Run only its Phase 2 tests:** `php artisan test tests/Feature/Policies/ProjectPolicyTest.php --filter="ProjectPolicy::"`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | ProjectPolicy::viewAny → it lets both administrator roles open the project list | `Policies\ProjectPolicy::viewAny()` | true for super admin and admin. | Passed in both data sets (2 assertions) | ✅ PASS |
| 2 | ProjectPolicy::viewAny → it keeps employees out of project management | `Policies\ProjectPolicy::viewAny()` | false for an employee. | Passed (1 assertion) | ✅ PASS |
| 3 | ProjectPolicy::view → it allows the super administrator and the responsible administrator | `Policies\ProjectPolicy::view()` | allowed for both. | Passed (2 assertions) | ✅ PASS |
| 4 | ProjectPolicy::view → it answers "not found" to another administrator or an employee, revealing nothing | `Policies\ProjectPolicy::view()` | denied with status 404, so the project's existence is not revealed. | Passed in both data sets (4 assertions) | ✅ PASS |
| 5 | ProjectPolicy::create → it lets both administrator roles create projects | `Policies\ProjectPolicy::create()` | returns true. | Passed in both data sets (2 assertions) | ✅ PASS |
| 6 | ProjectPolicy::create → it stops an employee creating a project | `Policies\ProjectPolicy::create()` | returns false. | Passed (1 assertion) | ✅ PASS |
| 7 | ProjectPolicy::update → it lets the responsible administrator edit the project | `Policies\ProjectPolicy::update()` | the policy allows it. | Passed (1 assertion) | ✅ PASS |
| 8 | ProjectPolicy::update → it answers "not found" when another administrator tries to edit it | `Policies\ProjectPolicy::update()` | denied with status 404. | Passed (2 assertions) | ✅ PASS |
| 9 | ProjectPolicy::delete → it lets only a super administrator delete a project | `Policies\ProjectPolicy::delete()` | true for a super admin. | Passed (1 assertion) | ✅ PASS |
| 10 | ProjectPolicy::delete → it stops even the responsible administrator deleting it | `Policies\ProjectPolicy::delete()` | false for the project's own manager. | Passed (1 assertion) | ✅ PASS |
| 11 | ProjectPolicy::manages (private, via view) → it treats a project without a manager as off-limits to every administrator | `Policies\ProjectPolicy::manages()` *(private, via view)* | an admin is denied a project that has no manager. | Passed (1 assertion) | ✅ PASS |
| 12 | ProjectPolicy::manages (private, via view) → it still lets the super administrator manage a project without a manager | `Policies\ProjectPolicy::manages()` *(private, via view)* | the super admin is allowed. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Policies/TaskPolicyTest.php`

- **Test class:** `Tests\Feature\Policies\TaskPolicyTest`
- **Application class:** `App\Policies\TaskPolicy`
- **Run this file:** `php artisan test tests/Feature/Policies/TaskPolicyTest.php`
- **Run only its Phase 2 tests:** `php artisan test tests/Feature/Policies/TaskPolicyTest.php --filter="TaskPolicy::"`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | TaskPolicy::viewAny → it lets every staff role open task lists | `Policies\TaskPolicy::viewAny()` | true for super admin, admin and employee. | Passed in all 3 data sets (3 assertions) | ✅ PASS |
| 2 | TaskPolicy::viewAny → it refuses an account with the retired User role | `Policies\TaskPolicy::viewAny()` | returns false. | Passed (1 assertion) | ✅ PASS |
| 3 | TaskPolicy::view → it lets the assignee, the managing administrator and the super administrator see a task | `Policies\TaskPolicy::view()` | allowed for all three. | Passed (3 assertions) | ✅ PASS |
| 4 | TaskPolicy::view → it answers "not found" to a colleague who is not assigned | `Policies\TaskPolicy::view()` | denied with status 404. | Passed (2 assertions) | ✅ PASS |
| 5 | TaskPolicy::create → it lets administrators assign tasks | `Policies\TaskPolicy::create()` | true for super admin and admin. | Passed in both data sets (2 assertions) | ✅ PASS |
| 6 | TaskPolicy::create → it stops employees creating tasks | `Policies\TaskPolicy::create()` | returns false. | Passed (1 assertion) | ✅ PASS |
| 7 | TaskPolicy::update → it lets the administrator who manages the task edit it | `Policies\TaskPolicy::update()` | the policy allows it. | Passed (1 assertion) | ✅ PASS |
| 8 | TaskPolicy::update → it answers "not found" to the assignee, who may see the task but not edit it | `Policies\TaskPolicy::update()` | denied with status 404. | Passed (2 assertions) | ✅ PASS |
| 9 | TaskPolicy::delete → it lets the super administrator delete any task | `Policies\TaskPolicy::delete()` | the policy allows it. | Passed (1 assertion) | ✅ PASS |
| 10 | TaskPolicy::delete → it stops an administrator deleting a task they do not manage | `Policies\TaskPolicy::delete()` | denied with status 404. | Passed (2 assertions) | ✅ PASS |
| 11 | TaskPolicy::changeStatus → it lets the assignee move an open task forward | `Policies\TaskPolicy::changeStatus()` | the policy allows it. | Passed (1 assertion) | ✅ PASS |
| 12 | TaskPolicy::changeStatus → it refuses the assignee once the task is approved, with an explanation | `Policies\TaskPolicy::changeStatus()` | denied with "This task has been approved and can no longer be changed." | Passed (2 assertions) | ✅ PASS |
| 13 | TaskPolicy::changeStatus → it answers "not found" to someone who cannot see the task | `Policies\TaskPolicy::changeStatus()` | denied with status 404. | Passed (2 assertions) | ✅ PASS |
| 14 | TaskPolicy::canSee (private, via view) → it lets an administrator see a task in a project they manage, even if someone else created it | `Policies\TaskPolicy::canSee()` *(private, via view)* | the policy allows it. | Passed (1 assertion) | ✅ PASS |
| 15 | TaskPolicy::canSee (private, via view) → it lets nobody without a staff role see a task, even one attached to them | `Policies\TaskPolicy::canSee()` *(private, via view)* | denied for the retired User role. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Policies/UserPolicyTest.php`

- **Test class:** `Tests\Feature\Policies\UserPolicyTest`
- **Application class:** `App\Policies\UserPolicy`
- **Run this file:** `php artisan test tests/Feature/Policies/UserPolicyTest.php`
- **Run only its Phase 2 tests:** `php artisan test tests/Feature/Policies/UserPolicyTest.php --filter="UserPolicy::"`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | UserPolicy::viewAnyEmployees → it lets both administrator roles open the employee list | `Policies\UserPolicy::viewAnyEmployees()` | true for super admin and admin. | Passed in both data sets (2 assertions) | ✅ PASS |
| 2 | UserPolicy::viewAnyEmployees → it keeps employees out of the employee list | `Policies\UserPolicy::viewAnyEmployees()` | returns false. | Passed (1 assertion) | ✅ PASS |
| 3 | UserPolicy::viewEmployee → it lets the managing administrator and the super administrator view the employee | `Policies\UserPolicy::viewEmployee()` | allowed for both. | Passed (2 assertions) | ✅ PASS |
| 4 | UserPolicy::viewEmployee → it answers "not found" for another administrator's employee, or for a non-employee account | `Policies\UserPolicy::viewEmployee()` | status 404 in both cases. | Passed (2 assertions) | ✅ PASS |
| 5 | UserPolicy::createEmployee → it lets both administrator roles add employees | `Policies\UserPolicy::createEmployee()` | returns true. | Passed in both data sets (2 assertions) | ✅ PASS |
| 6 | UserPolicy::createEmployee → it stops employees adding employees | `Policies\UserPolicy::createEmployee()` | returns false. | Passed (1 assertion) | ✅ PASS |
| 7 | UserPolicy::updateEmployee → it lets an administrator edit an employee they manage | `Policies\UserPolicy::updateEmployee()` | the policy allows it. | Passed (1 assertion) | ✅ PASS |
| 8 | UserPolicy::updateEmployee → it answers "not found" when an administrator tries to edit an employee they do not manage | `Policies\UserPolicy::updateEmployee()` | denied with status 404. | Passed (2 assertions) | ✅ PASS |
| 9 | UserPolicy::deleteEmployee → it lets the super administrator delete an employee | `Policies\UserPolicy::deleteEmployee()` | returns true. | Passed (1 assertion) | ✅ PASS |
| 10 | UserPolicy::deleteEmployee → it stops the managing administrator deleting, and never deletes an administrator this way | `Policies\UserPolicy::deleteEmployee()` | false in both cases. | Passed (2 assertions) | ✅ PASS |
| 11 | UserPolicy::viewAnyAdministrators → it lets the super administrator list administrators | `Policies\UserPolicy::viewAnyAdministrators()` | returns true. | Passed (1 assertion) | ✅ PASS |
| 12 | UserPolicy::viewAnyAdministrators → it hides the administrator list from administrators and employees | `Policies\UserPolicy::viewAnyAdministrators()` | returns false. | Passed in both data sets (2 assertions) | ✅ PASS |
| 13 | UserPolicy::viewAdministrator → it lets the super administrator view an administrator account | `Policies\UserPolicy::viewAdministrator()` | returns true. | Passed (1 assertion) | ✅ PASS |
| 14 | UserPolicy::viewAdministrator → it is false for a viewer who is not the super administrator, or a target who is not an administrator | `Policies\UserPolicy::viewAdministrator()` | false in both cases. | Passed (2 assertions) | ✅ PASS |
| 15 | UserPolicy::createAdministrator → it lets the super administrator add administrators | `Policies\UserPolicy::createAdministrator()` | returns true. | Passed (1 assertion) | ✅ PASS |
| 16 | UserPolicy::createAdministrator → it stops administrators and employees creating administrators | `Policies\UserPolicy::createAdministrator()` | returns false. | Passed in both data sets (2 assertions) | ✅ PASS |
| 17 | UserPolicy::updateAdministrator → it lets the super administrator edit an administrator | `Policies\UserPolicy::updateAdministrator()` | returns true. | Passed (1 assertion) | ✅ PASS |
| 18 | UserPolicy::updateAdministrator → it stops an administrator editing themselves or another administrator | `Policies\UserPolicy::updateAdministrator()` | false in both cases. | Passed (2 assertions) | ✅ PASS |
| 19 | UserPolicy::manages (private, via viewEmployee) → it reads the manager from an already-loaded profile without another query | `Policies\UserPolicy::manages()` *(private, via viewEmployee)* | allowed, with zero database queries. | Passed (2 assertions) | ✅ PASS |
| 20 | UserPolicy::manages (private, via viewEmployee) → it treats an employee without a staff profile as unmanaged | `Policies\UserPolicy::manages()` *(private, via viewEmployee)* | an admin is denied. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Services/ActivityLoggerTest.php`

- **Test class:** `Tests\Feature\Services\ActivityLoggerTest`
- **Application class:** `App\Services\ActivityLogger`
- **Run this file:** `php artisan test tests/Feature/Services/ActivityLoggerTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | ActivityLogger::log → it records the event, its subject, the request IP and user agent, and the signed-in user as actor | `Services\ActivityLogger::log()` | the entry holds the event, the task as subject, IP 198.51.100.20, user agent "FoundrioTest/1.0" and the signed-in admin. | Passed (8 assertions) | ✅ PASS |
| 2 | ActivityLogger::log → it prefers an explicit actor and records no actor at all when nobody is signed in | `Services\ActivityLogger::log()` | the given actor is used; with nobody signed in, user_id is null. | Passed (3 assertions) | ✅ PASS |
| 3 | ActivityLogger::log → it shortens a description longer than 250 characters | `Services\ActivityLogger::log()` | a 400-character description is stored as its first 250 characters followed by "...". | Passed (1 assertion) | ✅ PASS |
| 4 | ActivityLogger::redact (private, via log) → it replaces sensitive values with [redacted], however deeply they are nested | `Services\ActivityLogger::redact()` *(private, via log)* | password, api_key and session_id become "[redacted]", even when nested; other values are kept. | Passed (1 assertion) | ✅ PASS |
| 5 | ActivityLogger::redact (private, via log) → it judges by the key, keeping list values and ordinary values that merely mention a secret | `Services\ActivityLogger::redact()` *(private, via log)* | lists and harmless values are kept, even if the text mentions "password". | Passed (1 assertion) | ✅ PASS |
| 6 | ActivityLogger::isSensitiveKey (private, via log) → it treats any key containing a sensitive fragment as sensitive, whatever its case | `Services\ActivityLogger::isSensitiveKey()` *(private, via log)* | keys such as Password, remember_token, API_KEY and Authorization are redacted. | Passed in all 10 data sets (10 assertions) | ✅ PASS |
| 7 | ActivityLogger::isSensitiveKey (private, via log) → it leaves the keys the application really logs untouched | `Services\ActivityLogger::isSensitiveKey()` *(private, via log)* | email, from, to, previous_deadline and similar keys keep their values. | Passed in all 7 data sets (7 assertions) | ✅ PASS |

### `tests/Feature/Services/Auth/AuthenticationProxyTest.php`

- **Test class:** `Tests\Feature\Services\Auth\AuthenticationProxyTest`
- **Application class:** `App\Services\Auth\AuthenticationProxy`
- **Run this file:** `php artisan test tests/Feature/Services/Auth/AuthenticationProxyTest.php`
- **Run only its Phase 2 tests:** `php artisan test tests/Feature/Services/Auth/AuthenticationProxyTest.php --filter="AuthenticationProxy::"`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | AuthenticationProxy::authenticate → it hands an allowed attempt to the real service and returns its answer unchanged | `Services\Auth\AuthenticationProxy::authenticate()` | the real service is called once and the proxy returns the same user. | Passed (2 assertions) | ✅ PASS |
| 2 | AuthenticationProxy::authenticate → it returns nothing, without signing anyone in, when the real service rejects the password | `Services\Auth\AuthenticationProxy::authenticate()` | null, and nobody is signed in. | Passed (3 assertions) | ✅ PASS |
| 3 | AuthenticationProxy::throttleKeyFor (private) → it stores the counter under a hash, so the cache never holds the email address | `Services\Auth\AuthenticationProxy::throttleKeyFor()` *(private)* | the cache key holds the SHA-256 hash, never the email address itself. | Passed (2 assertions) | ✅ PASS |
| 4 | AuthenticationProxy::throttleKeyFor (private) → it counts accented look-alikes of an address against the same address | `Services\Auth\AuthenticationProxy::throttleKeyFor()` *(private)* | 5 failures as "JÄNE@example.com" lock out "jane@example.com" for 15 minutes. | Passed (3 assertions) | ✅ PASS |
| 5 | AuthenticationProxy::throttleKey (private) → it counts attempts that leave out the email address, so they cannot dodge the limit | `Services\Auth\AuthenticationProxy::throttleKey()` *(private)* | the 6th attempt without an email is refused. | Passed (1 assertion) | ✅ PASS |
| 6 | AuthenticationProxy::throttleKey (private) → it reads the address from the request, so a cleared address can try again at once | `Services\Auth\AuthenticationProxy::throttleKey()` *(private)* | after clearing, the next attempt is checked normally (returns null) instead of being refused. | Passed (1 assertion) | ✅ PASS |
| 7 | AuthenticationProxy::refuse (private) → it answers with status 429 and a redirect to the staff sign-in page | `Services\Auth\AuthenticationProxy::refuse()` *(private)* | a ValidationException with status 429, a redirect to /admin/login and an error on "email" only. | Passed (3 assertions) | ✅ PASS |
| 8 | AuthenticationProxy::refuse (private) → it audits every refused attempt, not only the first | `Services\Auth\AuthenticationProxy::refuse()` *(private)* | 7 failures produce 2 "Lockout" audit entries (attempts 6 and 7). | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Services/Auth/RealAuthenticationServiceTest.php`

- **Test class:** `Tests\Feature\Services\Auth\RealAuthenticationServiceTest`
- **Application class:** `App\Services\Auth\RealAuthenticationService`
- **Run this file:** `php artisan test tests/Feature/Services/Auth/RealAuthenticationServiceTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | RealAuthenticationService::authenticate → it returns the staff account for the right password, however the email is capitalised | `Services\Auth\RealAuthenticationService::authenticate()` | "Jane@Example.COM" with the right password returns the account. | Passed (1 assertion) | ✅ PASS |
| 2 | RealAuthenticationService::authenticate → it returns nothing for a wrong password or an unknown email | `Services\Auth\RealAuthenticationService::authenticate()` | null in both cases. | Passed (2 assertions) | ✅ PASS |
| 3 | RealAuthenticationService::authenticate → it returns nothing for a deactivated account or one without a staff role, even with the right password | `Services\Auth\RealAuthenticationService::authenticate()` | null in both cases. | Passed (2 assertions) | ✅ PASS |
| 4 | RealAuthenticationService::authenticate → it upgrades a password hash made with outdated settings once the password is proven | `Services\Auth\RealAuthenticationService::authenticate()` | the stored hash is rebuilt with the current cost (4 in tests) and the password still works. | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Services/Auth/VerificationServiceTest.php`

- **Test class:** `Tests\Feature\Services\Auth\VerificationServiceTest`
- **Application class:** `App\Services\Auth\VerificationService`
- **Run this file:** `php artisan test tests/Feature/Services/Auth/VerificationServiceTest.php`
- **Run only its Phase 2 tests:** `php artisan test tests/Feature/Services/Auth/VerificationServiceTest.php --filter="VerificationService::"`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | VerificationService::send → it replaces an earlier code for the same address, so only the newest one works | `Services\Auth\VerificationService::send()` | only one code is stored, the first code is refused and the newest code is accepted. | Passed (5 assertions) | ✅ PASS |
| 2 | VerificationService::send → it makes the code expire ten minutes after it is sent | `Services\Auth\VerificationService::send()` | expires_at is exactly 10 minutes after sending. | Passed (1 assertion) | ✅ PASS |
| 3 | VerificationService::verify → it counts down the remaining attempts, using the singular for the last one | `Services\Auth\VerificationService::verify()` | "4 attempts left", "3 attempts left", "2 attempts left", then "1 attempt left". | Passed (2 assertions) | ✅ PASS |
| 4 | VerificationService::verify → it answers the fifth wrong guess with the out-of-attempts message | `Services\Auth\VerificationService::verify()` | "Too many incorrect attempts. Please request a new code." and the attempt counter is 5. | Passed (3 assertions) | ✅ PASS |
| 5 | VerificationService::reserveSending (private, via send) → it allows five codes an hour per address and refuses the sixth, saying how long to wait | `Services\Auth\VerificationService::reserveSending()` *(private, via send)* | the 6th code within the hour is refused: "Please try again in 55 minutes." | Passed (1 assertion) | ✅ PASS |
| 6 | VerificationService::reserveSending (private, via send) → it applies the one-minute wait per address, on the form field it is given | `Services\Auth\VerificationService::reserveSending()` *(private, via send)* | the same address must wait 60 seconds (error on "resend"); a different address is not delayed. | Passed (2 assertions) | ✅ PASS |
| 7 | VerificationService::generateCode (private) → it emails every address its own six-digit code | `Services\Auth\VerificationService::generateCode()` *(private)* | 20 addresses each receive a 6-digit code, and the codes are not all the same. | Passed (41 assertions) | ✅ PASS |
| 8 | VerificationService::generateCode (private) → it pads small numbers with leading zeros, so every code has exactly six digits (checked by reflection) | `Services\Auth\VerificationService::generateCode()` *(private)* | 1000 generated codes all have exactly 6 digits, and some start with 0. | Passed (1001 assertions) | ✅ PASS |
| 9 | VerificationService::hash (private, via send and verify) → it stores an HMAC-SHA256 of the code keyed with the application key | `Services\Auth\VerificationService::hash()` *(private, via send and verify)* | the stored hash equals hash_hmac("sha256", code, APP_KEY). | Passed (2 assertions) | ✅ PASS |
| 10 | VerificationService::hash (private, via send and verify) → it stops accepting a stored code once the application key changes | `Services\Auth\VerificationService::hash()` *(private, via send and verify)* | the correct code is refused as incorrect after APP_KEY changes. | Passed (2 assertions) | ✅ PASS |
| 11 | VerificationService::message (private, via send) → it writes the password reset email to the requested address, with the code, its lifetime and a warning | `Services\Auth\VerificationService::message()` *(private, via send)* | the email goes to the address, with subject "Your … password reset code", a 6-digit code, the 10-minute lifetime and a never-share warning. | Passed (7 assertions) | ✅ PASS |
| 12 | VerificationService::message (private, via send) → it never puts the code in the subject line, where mail previews would show it | `Services\Auth\VerificationService::message()` *(private, via send)* | the subject does not contain the code. | Passed (2 assertions) | ✅ PASS |
| 13 | VerificationService::reject (private, via verify) → it reports a missing code on the code field only | `Services\Auth\VerificationService::reject()` *(private, via verify)* | the error {"code": "This code is no longer valid. Please request a new code."}. | Passed (1 assertion) | ✅ PASS |
| 14 | VerificationService::reject (private, via verify) → it reports an expired code on the code field without counting an attempt | `Services\Auth\VerificationService::reject()` *(private, via verify)* | the error "This code has expired…" and the attempt counter stays at 0. | Passed (3 assertions) | ✅ PASS |

### `tests/Feature/Services/CompanyMetricsTest.php`

- **Test class:** `Tests\Feature\Services\CompanyMetricsTest`
- **Application class:** `App\Services\CompanyMetrics`
- **Run this file:** `php artisan test tests/Feature/Services/CompanyMetricsTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | CompanyMetrics::taskSummary → it counts open, in-progress, finished and overdue tasks in one pass | `Services\CompanyMetrics::taskSummary()` | total 5, open 3, in progress 1, done 2, overdue 2. | Passed (1 assertion) | ✅ PASS |
| 2 | CompanyMetrics::taskSummary → it counts only the tasks in the query it is given, and zeros when there are none | `Services\CompanyMetrics::taskSummary()` | 2 for one admin's tasks; all zeros for an empty query. | Passed (2 assertions) | ✅ PASS |
| 3 | CompanyMetrics::taskSummary → it leaves the query it was given unchanged | `Services\CompanyMetrics::taskSummary()` | the original query still counts 2 tasks afterwards. | Passed (1 assertion) | ✅ PASS |
| 4 | CompanyMetrics::tasksByStatus → it lists every status in order, including those with no tasks | `Services\CompanyMetrics::tasksByStatus()` | pending 0, in_progress 2, completed 0, revision_required 0, approved 1. | Passed (1 assertion) | ✅ PASS |
| 5 | CompanyMetrics::tasksByStatus → it counts only the tasks in the query it is given | `Services\CompanyMetrics::tasksByStatus()` | pending 1 for the chosen project (not 5). | Passed (1 assertion) | ✅ PASS |
| 6 | CompanyMetrics::projectSummary → it groups design and construction together as ongoing | `Services\CompanyMetrics::projectSummary()` | total 7, pending 1, ongoing 3, completed 3. | Passed (1 assertion) | ✅ PASS |
| 7 | CompanyMetrics::projectSummary → it answers zeros when the query has no projects | `Services\CompanyMetrics::projectSummary()` | every count is 0. | Passed (1 assertion) | ✅ PASS |
| 8 | CompanyMetrics::decimal (private, via financialSummary) → it adds money exactly to two decimal places, without floating-point drift | `Services\CompanyMetrics::decimal()` *(private, via financialSummary)* | 0.10 + 0.20 revenue minus 0.30 expenses gives exactly "0.30", "0.30" and "0.00". | Passed (1 assertion) | ✅ PASS |
| 9 | CompanyMetrics::decimal (private, via financialSummary) → it shows 0.00 with no transactions and a negative balance when spending exceeds income | `Services\CompanyMetrics::decimal()` *(private, via financialSummary)* | "0.00" everywhere with no data; later revenue "1000.00", expenses "1150.50", balance "-150.50". | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Services/TaskWorkflowTest.php`

- **Test class:** `Tests\Feature\Services\TaskWorkflowTest`
- **Application class:** `App\Services\TaskWorkflow`
- **Run this file:** `php artisan test tests/Feature/Services/TaskWorkflowTest.php`

| # | Test method | Application method | Expected result | Actual result | Result |
|---:|---|---|---|---|---|
| 1 | TaskWorkflow::syncAssignees (private, via create and update) → it keeps the original assignment of employees who stay, adds the new ones and removes the rest | `Services\TaskWorkflow::syncAssignees()` *(private, via create and update)* | the employee who stays keeps the first admin as "assigned by"; the newcomer gets the second admin; the leaver is removed. | Passed (1 assertion) | ✅ PASS |
| 2 | TaskWorkflow::syncAssignees (private, via create and update) → it refuses to assign a deactivated employee or a non-employee, and saves nothing | `Services\TaskWorkflow::syncAssignees()` *(private, via create and update)* | an InvalidArgumentException "Only active employees can be assigned a task." and no task is saved. | Passed in both data sets (6 assertions) | ✅ PASS |
| 3 | TaskWorkflow::recordAssignmentChanges (private, via create, update and unassign) → it audits who joined and who left, and notifies only the employees who joined | `Services\TaskWorkflow::recordAssignmentChanges()` *(private, via create, update and unassign)* | "Assigned task T-… to Samiul Islam" and an unassign entry are logged; only Samiul is notified. | Passed (5 assertions) | ✅ PASS |
| 4 | TaskWorkflow::recordAssignmentChanges (private, via create, update and unassign) → it names several new assignees in one entry and records nothing when the team is unchanged | `Services\TaskWorkflow::recordAssignmentChanges()` *(private, via create, update and unassign)* | one entry "… to Arif Hossain, Tanvir Rahman and Fahim Ahmed"; no new entries when the team stays the same. | Passed (2 assertions) | ✅ PASS |
| 5 | TaskWorkflow::recordAssignmentChanges (private, via create, update and unassign) → it audits an employee taken off the task without notifying anyone | `Services\TaskWorkflow::recordAssignmentChanges()` *(private, via create, update and unassign)* | one "TaskUnassigned" entry and no notifications. | Passed (2 assertions) | ✅ PASS |

## 7. Methods covered by tests written before Phase 2

For 32 Group 1 methods, the project already had at least two meaningful tests, so no new ones were added. Duplicates would test the same thing twice. These tests were written before Phase 2 and have no `// Expected:` comment; their name states the expected behaviour. They ran in the same recorded run.

| Application method | Test file | Test class | Test method | Expected result | Actual result | Result |
|---|---|---|---|---|---|---|
| `Admin\EmployeeController::edit()` | `tests/Feature/Http/Controllers/Admin/EmployeeControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\EmployeeControllerTest` | it lets an administrator edit an employee they manage, keeping the password and the manager | As stated in the test name | Passed (12 assertions) | ✅ PASS |
| `Admin\EmployeeController::edit()` | `tests/Feature/Http/Controllers/Admin/EmployeeControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\EmployeeControllerTest` | it reports another administrator's employee as not found to the edit, update and status actions | As stated in the test name | Passed (5 assertions) | ✅ PASS |
| `Admin\EmployeeStatusController::__invoke()` | `tests/Feature/Http/Controllers/Admin/EmployeeControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\EmployeeControllerTest` | it reports another administrator's employee as not found to the edit, update and status actions | As stated in the test name | Passed (5 assertions) | ✅ PASS |
| `Admin\EmployeeStatusController::__invoke()` | `tests/Feature/Http/Controllers/Admin/EmployeeControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\EmployeeControllerTest` | it deactivates an employee, who is then signed out on their next request | As stated in the test name | Passed (7 assertions) | ✅ PASS |
| `Admin\EmployeeStatusController::__invoke()` | `tests/Feature/Http/Controllers/Admin/EmployeeControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\EmployeeControllerTest` | it lets an administrator deactivate and reactivate their employee from the list, keeping its filters | As stated in the test name | Passed (12 assertions) | ✅ PASS |
| `Admin\EmployeeStatusController::__invoke()` | `tests/Feature/Http/Controllers/Admin/EmployeeControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\EmployeeControllerTest` | it returns to the profile, not to an outside address, after a status change | As stated in the test name | Passed (2 assertions) | ✅ PASS |
| `Admin\TaskController::show()` | `tests/Feature/Http/Controllers/Admin/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\TaskControllerTest` | it reports another administrator's task as not found | As stated in the test name | Passed (2 assertions) | ✅ PASS |
| `Admin\TaskController::show()` | `tests/Feature/Http/Controllers/Workspace/TaskStatusControllerTest.php` | `Tests\Feature\Http\Controllers\Workspace\TaskStatusControllerTest` | it lets the employee complete their task, and the administrator and super administrator see it | As stated in the test name | Passed (9 assertions) | ✅ PASS |
| `Admin\TaskController::show()` | `tests/Feature/Http/Controllers/Workspace/TaskUpdateControllerTest.php` | `Tests\Feature\Http\Controllers\Workspace\TaskUpdateControllerTest` | it stores a work update with its files privately under generated names | As stated in the test name | Passed (12 assertions) | ✅ PASS |
| `Api\V1\EmployeeController::show()` | `tests/Feature/Http/Controllers/Api/V1/EmployeeControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\EmployeeControllerTest` | it returns an employee the administrator manages | As stated in the test name | Passed (3 assertions) | ✅ PASS |
| `Api\V1\EmployeeController::show()` | `tests/Feature/Http/Controllers/Api/V1/EmployeeControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\EmployeeControllerTest` | it reports missing employees and other accounts as not found, without naming the model | As stated in the test name | Passed in all 3 data sets (6 assertions) | ✅ PASS |
| `Api\V1\EmployeeStatusController::__invoke()` | `tests/Feature/Http/Controllers/Api/V1/EmployeeStatusControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\EmployeeStatusControllerTest` | it deactivates an employee without deleting them, blocks their sign-in, and reactivates them | As stated in the test name | Passed (12 assertions) | ✅ PASS |
| `Api\V1\EmployeeStatusController::__invoke()` | `tests/Feature/Http/Controllers/Api/V1/EmployeeStatusControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\EmployeeStatusControllerTest` | it requires a true or false status | As stated in the test name | Passed in both data sets (8 assertions) | ✅ PASS |
| `Api\V1\EmployeeStatusController::__invoke()` | `tests/Feature/Http/Controllers/Api/V1/EmployeeStatusControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\EmployeeStatusControllerTest` | it reports another administrator's employee as not found and leaves them active | As stated in the test name | Passed (3 assertions) | ✅ PASS |
| `Api\V1\TaskAssignmentController::update()` | `tests/Feature/Http/Controllers/Api/V1/TaskAssignmentControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\TaskAssignmentControllerTest` | it assigns the task to one employee | As stated in the test name | Passed (4 assertions) | ✅ PASS |
| `Api\V1\TaskAssignmentController::update()` | `tests/Feature/Http/Controllers/Api/V1/TaskAssignmentControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\TaskAssignmentControllerTest` | it assigns the task to several employees and notifies only the ones added | As stated in the test name | Passed (6 assertions) | ✅ PASS |
| `Api\V1\TaskAssignmentController::update()` | `tests/Feature/Http/Controllers/Api/V1/TaskAssignmentControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\TaskAssignmentControllerTest` | it removes the employees left out and keeps the rest as they were | As stated in the test name | Passed (4 assertions) | ✅ PASS |
| `Api\V1\TaskAssignmentController::update()` | `tests/Feature/Http/Controllers/Api/V1/TaskAssignmentControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\TaskAssignmentControllerTest` | it moves the deadline and records it | As stated in the test name | Passed (5 assertions) | ✅ PASS |
| `Api\V1\TaskAssignmentController::update()` | | | *… and 3 more pre-existing tests* | | | ✅ PASS |
| `Api\V1\TaskAssignmentController::destroy()` | `tests/Feature/Http/Controllers/Api/V1/TaskAssignmentControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\TaskAssignmentControllerTest` | it takes the employee off the task, who then no longer sees it | As stated in the test name | Passed (6 assertions) | ✅ PASS |
| `Api\V1\TaskAssignmentController::destroy()` | `tests/Feature/Http/Controllers/Api/V1/TaskAssignmentControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\TaskAssignmentControllerTest` | it refuses to remove the only assigned employee | As stated in the test name | Passed (4 assertions) | ✅ PASS |
| `Api\V1\TaskAssignmentController::destroy()` | `tests/Feature/Http/Controllers/Api/V1/TaskAssignmentControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\TaskAssignmentControllerTest` | it reports an employee who is not on the task as not found | As stated in the test name | Passed (2 assertions) | ✅ PASS |
| `Api\V1\TaskAssignmentController::destroy()` | `tests/Feature/Http/Controllers/Api/V1/TaskAssignmentControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\TaskAssignmentControllerTest` | it reports another administrator's task as not found | As stated in the test name | Passed (2 assertions) | ✅ PASS |
| `Api\V1\TaskController::show()` | `tests/Feature/Http/Controllers/Api/V1/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\TaskControllerTest` | it returns a task | As stated in the test name | Passed (3 assertions) | ✅ PASS |
| `Api\V1\TaskController::show()` | `tests/Feature/Http/Controllers/Api/V1/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\TaskControllerTest` | it deletes a task, keeping it on record, and then reports it as not found | As stated in the test name | Passed (5 assertions) | ✅ PASS |
| `Api\V1\TaskController::show()` | `tests/Feature/Http/Controllers/Api/V1/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\TaskControllerTest` | it reports another administrator's task as not found to every action and leaves it unchanged | As stated in the test name | Passed (6 assertions) | ✅ PASS |
| `Auth\ChangePasswordController::__invoke()` | `tests/Feature/Http/Controllers/Auth/ChangePasswordControllerTest.php` | `Tests\Feature\Http\Controllers\Auth\ChangePasswordControllerTest` | it asks an account with a temporary password to choose its own | As stated in the test name | Passed (3 assertions) | ✅ PASS |
| `Auth\ChangePasswordController::__invoke()` | `tests/Feature/Http/Controllers/Auth/ChangePasswordControllerTest.php` | `Tests\Feature\Http\Controllers\Auth\ChangePasswordControllerTest` | it lets any signed-in user change their password voluntarily | As stated in the test name | Passed (2 assertions) | ✅ PASS |
| `Auth\ChangePasswordController::__invoke()` | `tests/Feature/Http/Controllers/Auth/ChangePasswordControllerTest.php` | `Tests\Feature\Http\Controllers\Auth\ChangePasswordControllerTest` | it keeps the session that changed the password signed in | As stated in the test name | Passed (5 assertions) | ✅ PASS |
| `Auth\PasswordResetController::create()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it renders the forgot password form | As stated in the test name | Passed (3 assertions) | ✅ PASS |
| `Auth\PasswordResetController::create()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it is not available to someone who is already signed in | As stated in the test name | Passed (4 assertions) | ✅ PASS |
| `Auth\PasswordResetController::store()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it emails a 6-digit code to a registered address and asks for it | As stated in the test name | Passed (6 assertions) | ✅ PASS |
| `Auth\PasswordResetController::store()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it gives the same answer for an unknown address without sending anything | As stated in the test name | Passed (4 assertions) | ✅ PASS |
| `Auth\PasswordResetController::store()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it renders the same code page whether or not the address has an account | As stated in the test name | Passed (4 assertions) | ✅ PASS |
| `Auth\PasswordResetController::store()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it answers a code for an unknown address exactly like a wrong code for a real one | As stated in the test name | Passed (4 assertions) | ✅ PASS |
| `Auth\PasswordResetController::store()` | | | *… and 12 more pre-existing tests* | | | ✅ PASS |
| `Auth\PasswordResetController::showVerificationForm()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it renders the same code page whether or not the address has an account | As stated in the test name | Passed (4 assertions) | ✅ PASS |
| `Auth\PasswordResetController::showVerificationForm()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it sends the visitor back to the start when no code was requested | As stated in the test name | Passed in all 3 data sets (6 assertions) | ✅ PASS |
| `Auth\PasswordResetController::showVerificationForm()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it emails a 6-digit code to a registered address and asks for it | As stated in the test name | Passed (6 assertions) | ✅ PASS |
| `Auth\PasswordResetController::verify()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it answers a code for an unknown address exactly like a wrong code for a real one | As stated in the test name | Passed (4 assertions) | ✅ PASS |
| `Auth\PasswordResetController::verify()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it requires the code to be exactly six digits | As stated in the test name | Passed in all 4 data sets (8 assertions) | ✅ PASS |
| `Auth\PasswordResetController::verify()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it rejects a wrong code and keeps the new password form locked | As stated in the test name | Passed (5 assertions) | ✅ PASS |
| `Auth\PasswordResetController::verify()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it rejects an expired code | As stated in the test name | Passed (5 assertions) | ✅ PASS |
| `Auth\PasswordResetController::verify()` | | | *… and 5 more pre-existing tests* | | | ✅ PASS |
| `Auth\PasswordResetController::resend()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it does not send another code during the one-minute cooldown | As stated in the test name | Passed (3 assertions) | ✅ PASS |
| `Auth\PasswordResetController::resend()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it sends a new code after the cooldown that replaces the earlier one | As stated in the test name | Passed (6 assertions) | ✅ PASS |
| `Auth\PasswordResetController::resend()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it applies the cooldown to unknown addresses too, so it reveals nothing | As stated in the test name | Passed (2 assertions) | ✅ PASS |
| `Auth\PasswordResetController::edit()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it rejects a wrong code and keeps the new password form locked | As stated in the test name | Passed (5 assertions) | ✅ PASS |
| `Auth\PasswordResetController::edit()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it rejects an expired code | As stated in the test name | Passed (5 assertions) | ✅ PASS |
| `Auth\PasswordResetController::edit()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it opens the new password form for the verified account once the right code is entered | As stated in the test name | Passed (8 assertions) | ✅ PASS |
| `Auth\PasswordResetController::update()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it does not accept the same code a second time | As stated in the test name | Passed (3 assertions) | ✅ PASS |
| `Auth\PasswordResetController::update()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it resets the password, invalidates remembered sessions and returns to sign-in | As stated in the test name | Passed (9 assertions) | ✅ PASS |
| `Auth\PasswordResetController::update()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it lets the user sign in with the new password but not the old one | As stated in the test name | Passed (9 assertions) | ✅ PASS |
| `Auth\PasswordResetController::update()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it lets staff reset their password and sends them to the staff sign-in form | As stated in the test name | Passed in all 3 data sets (12 assertions) | ✅ PASS |
| `Auth\PasswordResetController::update()` | | | *… and 10 more pre-existing tests* | | | ✅ PASS |
| `Auth\PasswordResetController::codeSentMessage()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it emails a 6-digit code to a registered address and asks for it | As stated in the test name | Passed (6 assertions) | ✅ PASS |
| `Auth\PasswordResetController::codeSentMessage()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it gives the same answer for an unknown address without sending anything | As stated in the test name | Passed (4 assertions) | ✅ PASS |
| `Auth\PasswordResetController::codeSentMessage()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it never emails a code for an account with the retired User role, and answers as for any address | As stated in the test name | Passed (4 assertions) | ✅ PASS |
| `Auth\PasswordResetController::resettableUser()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it never emails a code for a deactivated account | As stated in the test name | Passed (2 assertions) | ✅ PASS |
| `Auth\PasswordResetController::resettableUser()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it never emails a code for an account with the retired User role, and answers as for any address | As stated in the test name | Passed (4 assertions) | ✅ PASS |
| `Auth\PasswordResetController::resettableUser()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it gives the same answer for an unknown address without sending anything | As stated in the test name | Passed (4 assertions) | ✅ PASS |
| `Auth\PasswordResetController::verifiedUser()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it opens the new password form for the verified account once the right code is entered | As stated in the test name | Passed (8 assertions) | ✅ PASS |
| `Auth\PasswordResetController::verifiedUser()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it locks the new password form again once the verified time has run out | As stated in the test name | Passed (4 assertions) | ✅ PASS |
| `Auth\PasswordResetController::verifiedUser()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it refuses to reset an account that was deactivated after its code was verified | As stated in the test name | Passed (4 assertions) | ✅ PASS |
| `Auth\PasswordResetController::redirectToStart()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it sends the visitor back to the start when no code was requested | As stated in the test name | Passed in all 3 data sets (6 assertions) | ✅ PASS |
| `Auth\PasswordResetController::redirectToStart()` | `tests/Feature/Auth/PasswordResetTest.php` | `Tests\Feature\Auth\PasswordResetTest` | it does not let anyone choose a new password without a verified code | As stated in the test name | Passed in both data sets (10 assertions) | ✅ PASS |
| `ContactController::__invoke()` | `tests/Feature/Http/Controllers/ContactControllerTest.php` | `Tests\Feature\Http\Controllers\ContactControllerTest` | it renders the published address, phone, email addresses, map and facebook page | As stated in the test name | Passed (6 assertions) | ✅ PASS |
| `ContactController::__invoke()` | `tests/Feature/Http/Controllers/ContactControllerTest.php` | `Tests\Feature\Http\Controllers\ContactControllerTest` | it links the start a project button to the project inquiry form | As stated in the test name | Passed (1 assertion) | ✅ PASS |
| `ContactController::__invoke()` | `tests/Feature/Http/Controllers/ContactControllerTest.php` | `Tests\Feature\Http\Controllers\ContactControllerTest` | it shows the plus code and office hours when they are configured | As stated in the test name | Passed (2 assertions) | ✅ PASS |
| `ContactController::__invoke()` | `tests/Feature/Http/Controllers/ContactControllerTest.php` | `Tests\Feature\Http\Controllers\ContactControllerTest` | it hides the plus code and office hours when they are not configured | As stated in the test name | Passed (2 assertions) | ✅ PASS |
| `DashboardController::__invoke()` | `tests/Feature/Auth/RoleAccessTest.php` | `Tests\Feature\Auth\RoleAccessTest` | it sends each role from the role-neutral dashboard link to its own dashboard | As stated in the test name | Passed in all 3 data sets (6 assertions) | ✅ PASS |
| `DashboardController::__invoke()` | `tests/Feature/Http/Controllers/DashboardControllerTest.php` | `Tests\Feature\Http\Controllers\DashboardControllerTest` | it redirects the signed-in user to the area of their role | As stated in the test name | Passed in all 3 data sets (6 assertions) | ✅ PASS |
| `Employee\TaskController::show()` | `tests/Feature/Http/Controllers/Admin/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\TaskControllerTest` | it adds and removes employees when editing, leaving the others assigned as they were | As stated in the test name | Passed (9 assertions) | ✅ PASS |
| `Employee\TaskController::show()` | `tests/Feature/Http/Controllers/Admin/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\TaskControllerTest` | it deletes a task only once the deletion is confirmed, keeping its assignment history | As stated in the test name | Passed (8 assertions) | ✅ PASS |
| `Employee\TaskController::show()` | `tests/Feature/Http/Controllers/Api/V1/TaskAssignmentControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\TaskAssignmentControllerTest` | it takes the employee off the task, who then no longer sees it | As stated in the test name | Passed (6 assertions) | ✅ PASS |
| `Employee\TaskController::show()` | `tests/Feature/Http/Controllers/Employee/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Employee\TaskControllerTest` | it shows the employee their own task with its project, priority, deadline and status | As stated in the test name | Passed (6 assertions) | ✅ PASS |
| `Employee\TaskController::show()` | | | *… and 5 more pre-existing tests* | | | ✅ PASS |
| `HomeController::__invoke()` | `tests/Feature/Http/Controllers/HomeControllerTest.php` | `Tests\Feature\Http\Controllers\HomeControllerTest` | it renders every homepage section | As stated in the test name | Passed (11 assertions) | ✅ PASS |
| `HomeController::__invoke()` | `tests/Feature/Http/Controllers/HomeControllerTest.php` | `Tests\Feature\Http\Controllers\HomeControllerTest` | it renders the primary navigation with every section link and the project call to action | As stated in the test name | Passed (20 assertions) | ✅ PASS |
| `HomeController::__invoke()` | `tests/Feature/Http/Controllers/HomeControllerTest.php` | `Tests\Feature\Http\Controllers\HomeControllerTest` | it renders search and social metadata | As stated in the test name | Passed (8 assertions) | ✅ PASS |
| `HomeController::__invoke()` | `tests/Feature/Http/Controllers/HomeControllerTest.php` | `Tests\Feature\Http\Controllers\HomeControllerTest` | it serves responsive webp images with a jpeg fallback and preloads the first hero image | As stated in the test name | Passed (4 assertions) | ✅ PASS |
| `HomeController::__invoke()` | | | *… and 7 more pre-existing tests* | | | ✅ PASS |
| `ProjectController::index()` | `tests/Feature/Http/Controllers/ProjectControllerTest.php` | `Tests\Feature\Http\Controllers\ProjectControllerTest` | it lists every completed project with a count for each category filter | As stated in the test name | Passed (4 assertions) | ✅ PASS |
| `ProjectController::index()` | `tests/Feature/Http/Controllers/ProjectControllerTest.php` | `Tests\Feature\Http\Controllers\ProjectControllerTest` | it shows only the projects in the requested category | As stated in the test name | Passed (5 assertions) | ✅ PASS |
| `ProjectController::index()` | `tests/Feature/Http/Controllers/ProjectControllerTest.php` | `Tests\Feature\Http\Controllers\ProjectControllerTest` | it shows every project when the requested category does not exist | As stated in the test name | Passed (2 assertions) | ✅ PASS |
| `ProjectController::index()` | `tests/Feature/Http/Controllers/ProjectControllerTest.php` | `Tests\Feature\Http\Controllers\ProjectControllerTest` | it does not offer a category filter for categories without completed projects | As stated in the test name | Passed (2 assertions) | ✅ PASS |
| `ProjectController::index()` | | | *… and 6 more pre-existing tests* | | | ✅ PASS |
| `ProjectController::show()` | `tests/Feature/Http/Controllers/ProjectControllerTest.php` | `Tests\Feature\Http\Controllers\ProjectControllerTest` | it renders the published details and gallery of a project | As stated in the test name | Passed (5 assertions) | ✅ PASS |
| `ProjectController::show()` | `tests/Feature/Http/Controllers/ProjectControllerTest.php` | `Tests\Feature\Http\Controllers\ProjectControllerTest` | it says the details are unpublished and omits the gallery for a project without them | As stated in the test name | Passed (3 assertions) | ✅ PASS |
| `ProjectController::show()` | `tests/Feature/Http/Controllers/ProjectControllerTest.php` | `Tests\Feature\Http\Controllers\ProjectControllerTest` | it renders the published description of a project | As stated in the test name | Passed (1 assertion) | ✅ PASS |
| `ProjectController::show()` | `tests/Feature/Http/Controllers/ProjectControllerTest.php` | `Tests\Feature\Http\Controllers\ProjectControllerTest` | it links to the neighbouring projects in portfolio order | As stated in the test name | Passed (1 assertion) | ✅ PASS |
| `ProjectController::show()` | | | *… and 2 more pre-existing tests* | | | ✅ PASS |
| `ProjectInquiryController::create()` | `tests/Feature/Http/Controllers/ProjectInquiryControllerTest.php` | `Tests\Feature\Http\Controllers\ProjectInquiryControllerTest` | it renders the project inquiry form with a CSRF token, all 11 fields and the project types | As stated in the test name | Passed (18 assertions) | ✅ PASS |
| `ProjectInquiryController::create()` | `tests/Feature/Http/Controllers/ProjectInquiryControllerTest.php` | `Tests\Feature\Http\Controllers\ProjectInquiryControllerTest` | it offers the office phone number and email address beside the form | As stated in the test name | Passed (2 assertions) | ✅ PASS |
| `ProjectInquiryController::create()` | `tests/Feature/Http/Controllers/ProjectInquiryControllerTest.php` | `Tests\Feature\Http\Controllers\ProjectInquiryControllerTest` | it stores a valid inquiry as a new quote request and confirms it on a cleared form | As stated in the test name | Passed (8 assertions) | ✅ PASS |
| `ProjectInquiryController::create()` | `tests/Feature/Http/Controllers/ProjectInquiryControllerTest.php` | `Tests\Feature\Http\Controllers\ProjectInquiryControllerTest` | it emails the visitor a confirmation and notifies the office as soon as the inquiry is stored | As stated in the test name | Passed (7 assertions) | ✅ PASS |
| `ProjectInquiryController::create()` | | | *… and 2 more pre-existing tests* | | | ✅ PASS |
| `TeamController::__invoke()` | `tests/Feature/Http/Controllers/TeamControllerTest.php` | `Tests\Feature\Http\Controllers\TeamControllerTest` | it lists every team member with their role and photo | As stated in the test name | Passed (3 assertions) | ✅ PASS |
| `TeamController::__invoke()` | `tests/Feature/Http/Controllers/TeamControllerTest.php` | `Tests\Feature\Http\Controllers\TeamControllerTest` | it offers the office inbox for team members without published contact details | As stated in the test name | Passed (2 assertions) | ✅ PASS |
| `TeamController::__invoke()` | `tests/Feature/Http/Controllers/TeamControllerTest.php` | `Tests\Feature\Http\Controllers\TeamControllerTest` | it shows the office address, phone number and every email address from the company data file | As stated in the test name | Passed (4 assertions) | ✅ PASS |
| `TeamController::__invoke()` | `tests/Feature/Http/Controllers/TeamControllerTest.php` | `Tests\Feature\Http\Controllers\TeamControllerTest` | it shows published personal contact details instead of the office fallback | As stated in the test name | Passed (3 assertions) | ✅ PASS |
| `TeamController::__invoke()` | | | *… and 2 more pre-existing tests* | | | ✅ PASS |
| `Workspace\TaskCommentController::__invoke()` | `tests/Feature/Http/Controllers/Workspace/TaskUpdateControllerTest.php` | `Tests\Feature\Http\Controllers\Workspace\TaskUpdateControllerTest` | it lets either side comment on the task and escapes the comment | As stated in the test name | Passed (6 assertions) | ✅ PASS |
| `Workspace\TaskCommentController::__invoke()` | `tests/Feature/Http/Controllers/Workspace/TaskUpdateControllerTest.php` | `Tests\Feature\Http\Controllers\Workspace\TaskUpdateControllerTest` | it does not let another employee post on the task | As stated in the test name | Passed (4 assertions) | ✅ PASS |
| `Workspace\TaskStatusController::__invoke()` | `tests/Feature/Http/Controllers/Workspace/TaskStatusControllerTest.php` | `Tests\Feature\Http\Controllers\Workspace\TaskStatusControllerTest` | it lets the employee complete their task, and the administrator and super administrator see it | As stated in the test name | Passed (9 assertions) | ✅ PASS |
| `Workspace\TaskStatusController::__invoke()` | `tests/Feature/Http/Controllers/Workspace/TaskStatusControllerTest.php` | `Tests\Feature\Http\Controllers\Workspace\TaskStatusControllerTest` | it only offers an employee the pending, in progress and completed statuses | As stated in the test name | Passed in all 3 data sets (9 assertions) | ✅ PASS |
| `Workspace\TaskStatusController::__invoke()` | `tests/Feature/Http/Controllers/Workspace/TaskStatusControllerTest.php` | `Tests\Feature\Http\Controllers\Workspace\TaskStatusControllerTest` | it lets the administrator approve completed work, which then locks it for the employee | As stated in the test name | Passed (5 assertions) | ✅ PASS |
| `Workspace\TaskStatusController::__invoke()` | `tests/Feature/Http/Controllers/Workspace/TaskStatusControllerTest.php` | `Tests\Feature\Http\Controllers\Workspace\TaskStatusControllerTest` | it clears the completion date when a finished task is reopened | As stated in the test name | Passed (2 assertions) | ✅ PASS |
| `Workspace\TaskStatusController::__invoke()` | | | *… and 1 more pre-existing tests* | | | ✅ PASS |
| `Workspace\TaskUpdateController::__invoke()` | `tests/Feature/Http/Controllers/Workspace/TaskUpdateControllerTest.php` | `Tests\Feature\Http\Controllers\Workspace\TaskUpdateControllerTest` | it stores a work update with its files privately under generated names | As stated in the test name | Passed (12 assertions) | ✅ PASS |
| `Workspace\TaskUpdateController::__invoke()` | `tests/Feature/Http/Controllers/Workspace/TaskUpdateControllerTest.php` | `Tests\Feature\Http\Controllers\Workspace\TaskUpdateControllerTest` | it refuses files that are not an allowed type, too large or too many | As stated in the test name | Passed in all 4 data sets (12 assertions) | ✅ PASS |
| `Workspace\TaskUpdateController::__invoke()` | `tests/Feature/Http/Controllers/Workspace/TaskUpdateControllerTest.php` | `Tests\Feature\Http\Controllers\Workspace\TaskUpdateControllerTest` | it needs a note or a file | As stated in the test name | Passed (2 assertions) | ✅ PASS |
| `Workspace\TaskUpdateController::__invoke()` | `tests/Feature/Http/Controllers/Workspace/TaskUpdateControllerTest.php` | `Tests\Feature\Http\Controllers\Workspace\TaskUpdateControllerTest` | it downloads a task file as an attachment for people who can see the task | As stated in the test name | Passed in all 3 data sets (12 assertions) | ✅ PASS |
| `Workspace\TaskUpdateController::__invoke()` | | | *… and 2 more pre-existing tests* | | | ✅ PASS |
| `AuthenticationProxy::clearFailedAttempts()` | `tests/Feature/Services/Auth/AuthenticationProxyTest.php` | `Tests\Feature\Services\Auth\AuthenticationProxyTest` | it ends the lockout of an email address however it was capitalised when its failed attempts are cleared | As stated in the test name | Passed (5 assertions) | ✅ PASS |
| `AuthenticationProxy::clearFailedAttempts()` | `tests/Feature/Services/Auth/AuthenticationProxyTest.php` | `Tests\Feature\Services\Auth\AuthenticationProxyTest` | it keeps the lockout of every other email address when one is cleared | As stated in the test name | Passed (3 assertions) | ✅ PASS |
| `AuthenticationProxy::clearFailedAttempts()` | `tests/Feature/Services/Auth/AuthenticationProxyTest.php` | `Tests\Feature\Services\Auth\AuthenticationProxyTest` | it removes the failed attempts from the database cache store the application uses | As stated in the test name | Passed (2 assertions) | ✅ PASS |

## 8. Summary per application method

| # | Application method | Phase 2 tests | Pre-existing tests | Result |
|---:|---|---:|---:|---|
| 1 | `ResetUserPassword::reset()` | 3 | 0 | ✅ PASS |
| 2 | `UpdateUserPassword::update()` | 3 | 0 | ✅ PASS |
| 3 | `AuditEvent::label()` | 2 | 0 | ✅ PASS |
| 4 | `AuditEvent::group()` | 2 | 0 | ✅ PASS |
| 5 | `AuditEvent::groupOptions()` | 2 | 0 | ✅ PASS |
| 6 | `AuditEvent::isSecurityEvent()` | 2 | 0 | ✅ PASS |
| 7 | `HasOptions::options()` | 2 | 0 | ✅ PASS |
| 8 | `ProjectStatus::isOngoing()` | 3 | 0 | ✅ PASS |
| 9 | `TaskStatus::allowedTransitionsFor()` | 4 | 0 | ✅ PASS |
| 10 | `TaskStatus::canTransitionTo()` | 4 | 0 | ✅ PASS |
| 11 | `TaskStatus::isOpen()` | 2 | 0 | ✅ PASS |
| 12 | `TaskStatus::isDone()` | 3 | 0 | ✅ PASS |
| 13 | `TransactionCategory::groupedOptions()` | 2 | 0 | ✅ PASS |
| 14 | `UserRole::label()` | 2 | 0 | ✅ PASS |
| 15 | `UserRole::homeRoute()` | 3 | 0 | ✅ PASS |
| 16 | `UserRole::areaPath()` | 2 | 0 | ✅ PASS |
| 17 | `UserRole::taskRoute()` | 2 | 0 | ✅ PASS |
| 18 | `UserRole::workspacePaths()` | 2 | 0 | ✅ PASS |
| 19 | `UserRole::isStaff()` | 2 | 0 | ✅ PASS |
| 20 | `UserRole::isAdministrative()` | 2 | 0 | ✅ PASS |
| 21 | `Admin\AdministratorController::create()` | 2 | 0 | ✅ PASS |
| 22 | `Admin\AdministratorController::edit()` | 2 | 0 | ✅ PASS |
| 23 | `Admin\EmployeeController::create()` | 3 | 0 | ✅ PASS |
| 24 | `Admin\EmployeeController::edit()` | 0 | 2 | ✅ PASS |
| 25 | `Admin\EmployeeStatusController::__invoke()` | 0 | 4 | ✅ PASS |
| 26 | `Admin\ProjectController::create()` | 2 | 0 | ✅ PASS |
| 27 | `Admin\ProjectController::edit()` | 2 | 0 | ✅ PASS |
| 28 | `Admin\ProjectController::recordCompletion()` *(private)* | 2 | 1 | ✅ PASS |
| 29 | `Admin\TaskController::create()` | 2 | 1 | ✅ PASS |
| 30 | `Admin\TaskController::show()` | 0 | 3 | ✅ PASS |
| 31 | `Admin\TaskController::edit()` | 2 | 1 | ✅ PASS |
| 32 | `Api\V1\EmployeeController::show()` | 0 | 2 | ✅ PASS |
| 33 | `Api\V1\EmployeeStatusController::__invoke()` | 0 | 3 | ✅ PASS |
| 34 | `Api\V1\TaskAssignmentController::update()` | 0 | 7 | ✅ PASS |
| 35 | `Api\V1\TaskAssignmentController::destroy()` | 0 | 4 | ✅ PASS |
| 36 | `Api\V1\TaskController::show()` | 0 | 3 | ✅ PASS |
| 37 | `Auth\ChangePasswordController::__invoke()` | 0 | 3 | ✅ PASS |
| 38 | `Auth\PasswordResetController::create()` | 0 | 2 | ✅ PASS |
| 39 | `Auth\PasswordResetController::store()` | 0 | 16 | ✅ PASS |
| 40 | `Auth\PasswordResetController::showVerificationForm()` | 0 | 3 | ✅ PASS |
| 41 | `Auth\PasswordResetController::verify()` | 0 | 9 | ✅ PASS |
| 42 | `Auth\PasswordResetController::resend()` | 0 | 3 | ✅ PASS |
| 43 | `Auth\PasswordResetController::edit()` | 0 | 3 | ✅ PASS |
| 44 | `Auth\PasswordResetController::update()` | 0 | 14 | ✅ PASS |
| 45 | `Auth\PasswordResetController::codeSentMessage()` *(private)* | 0 | 3 | ✅ PASS |
| 46 | `Auth\PasswordResetController::resettableUser()` *(private)* | 0 | 3 | ✅ PASS |
| 47 | `Auth\PasswordResetController::verifiedUser()` *(private)* | 0 | 3 | ✅ PASS |
| 48 | `Auth\PasswordResetController::redirectToStart()` *(private)* | 0 | 2 | ✅ PASS |
| 49 | `Concerns\RendersTaskPage::taskPage()` *(protected)* | 2 | 0 | ✅ PASS |
| 50 | `ContactController::__invoke()` | 0 | 4 | ✅ PASS |
| 51 | `DashboardController::__invoke()` | 0 | 2 | ✅ PASS |
| 52 | `Employee\TaskController::show()` | 0 | 9 | ✅ PASS |
| 53 | `HomeController::__invoke()` | 0 | 11 | ✅ PASS |
| 54 | `ProjectController::index()` | 0 | 10 | ✅ PASS |
| 55 | `ProjectController::show()` | 0 | 6 | ✅ PASS |
| 56 | `ProjectInquiryController::create()` | 0 | 6 | ✅ PASS |
| 57 | `ProjectInquiryController::submitted()` *(private)* | 2 | 2 | ✅ PASS |
| 58 | `ProjectInquiryController::notStored()` *(private)* | 1 | 2 | ✅ PASS |
| 59 | `TeamController::__invoke()` | 0 | 6 | ✅ PASS |
| 60 | `Workspace\NotificationController::index()` | 2 | 1 | ✅ PASS |
| 61 | `Workspace\NotificationController::show()` | 1 | 2 | ✅ PASS |
| 62 | `Workspace\ProfileController::show()` | 2 | 1 | ✅ PASS |
| 63 | `Workspace\TaskCommentController::__invoke()` | 0 | 2 | ✅ PASS |
| 64 | `Workspace\TaskStatusController::__invoke()` | 0 | 5 | ✅ PASS |
| 65 | `Workspace\TaskUpdateController::__invoke()` | 0 | 6 | ✅ PASS |
| 66 | `EndCurrentSession::handle()` | 2 | 0 | ✅ PASS |
| 67 | `EnsureAccountIsActive::handle()` | 4 | 0 | ✅ PASS |
| 68 | `EnsurePasswordIsChanged::handle()` | 3 | 0 | ✅ PASS |
| 69 | `EnsureUserHasRole::handle()` | 4 | 0 | ✅ PASS |
| 70 | `ForceJsonResponse::handle()` | 2 | 0 | ✅ PASS |
| 71 | `SecurityHeaders::handle()` | 4 | 0 | ✅ PASS |
| 72 | `ThrottleSensitiveAuthRequests::handle()` | 4 | 0 | ✅ PASS |
| 73 | `EmployeeResource::toArray()` | 2 | 0 | ✅ PASS |
| 74 | `TaskResource::toArray()` | 2 | 0 | ✅ PASS |
| 75 | `LoginResponse::toResponse()` | 4 | 0 | ✅ PASS |
| 76 | `LogoutResponse::toResponse()` | 2 | 0 | ✅ PASS |
| 77 | `RecordAuthenticationActivity::handleLogin()` | 2 | 0 | ✅ PASS |
| 78 | `RecordAuthenticationActivity::handleFailed()` | 3 | 0 | ✅ PASS |
| 79 | `RecordAuthenticationActivity::handleLockout()` | 2 | 0 | ✅ PASS |
| 80 | `RecordAuthenticationActivity::handleLogout()` | 2 | 0 | ✅ PASS |
| 81 | `RecordAuthenticationActivity::handlePasswordReset()` | 2 | 0 | ✅ PASS |
| 82 | `RecordAuthenticationActivity::handleTwoFactorConfirmed()` | 2 | 0 | ✅ PASS |
| 83 | `RecordAuthenticationActivity::handleTwoFactorDisabled()` | 2 | 0 | ✅ PASS |
| 84 | `EmployeeProfile::codeFor()` | 2 | 0 | ✅ PASS |
| 85 | `FinancialTransaction::reference()` | 2 | 0 | ✅ PASS |
| 86 | `Inquiry::reference()` | 2 | 0 | ✅ PASS |
| 87 | `Project::reference()` | 2 | 0 | ✅ PASS |
| 88 | `Project::progress()` | 3 | 0 | ✅ PASS |
| 89 | `Project::isManagedBy()` | 2 | 0 | ✅ PASS |
| 90 | `Task::reference()` | 2 | 0 | ✅ PASS |
| 91 | `Task::isOverdue()` | 3 | 0 | ✅ PASS |
| 92 | `TaskAttachment::isProofOfWork()` | 2 | 0 | ✅ PASS |
| 93 | `TaskAttachment::isImage()` | 2 | 0 | ✅ PASS |
| 94 | `TaskAttachment::humanSize()` | 2 | 0 | ✅ PASS |
| 95 | `User::isSuperAdmin()` | 2 | 0 | ✅ PASS |
| 96 | `User::isAdmin()` | 2 | 0 | ✅ PASS |
| 97 | `User::hasAdministrativeRole()` | 2 | 0 | ✅ PASS |
| 98 | `User::isStaff()` | 2 | 0 | ✅ PASS |
| 99 | `User::isEmployee()` | 2 | 0 | ✅ PASS |
| 100 | `User::hasRole()` | 2 | 0 | ✅ PASS |
| 101 | `User::mustChangePassword()` | 2 | 0 | ✅ PASS |
| 102 | `User::hasTwoFactorEnabled()` | 2 | 0 | ✅ PASS |
| 103 | `User::completionRate()` | 3 | 0 | ✅ PASS |
| 104 | `User::onTimeRate()` | 2 | 0 | ✅ PASS |
| 105 | `User::initials()` | 2 | 0 | ✅ PASS |
| 106 | `VerificationCode::isExpired()` | 2 | 0 | ✅ PASS |
| 107 | `LinksToTask::taskUrl()` *(protected)* | 2 | 0 | ✅ PASS |
| 108 | `TaskActivityPosted::via()` | 2 | 0 | ✅ PASS |
| 109 | `TaskActivityPosted::toArray()` | 2 | 0 | ✅ PASS |
| 110 | `TaskAssigned::via()` | 2 | 0 | ✅ PASS |
| 111 | `TaskAssigned::toArray()` | 2 | 0 | ✅ PASS |
| 112 | `TaskStatusChanged::via()` | 2 | 0 | ✅ PASS |
| 113 | `TaskStatusChanged::toArray()` | 2 | 0 | ✅ PASS |
| 114 | `ActivityLogPolicy::viewAny()` | 3 | 0 | ✅ PASS |
| 115 | `FinancialTransactionPolicy::viewAny()` | 2 | 0 | ✅ PASS |
| 116 | `FinancialTransactionPolicy::create()` | 2 | 0 | ✅ PASS |
| 117 | `FinancialTransactionPolicy::delete()` | 2 | 0 | ✅ PASS |
| 118 | `InquiryPolicy::viewAny()` | 2 | 0 | ✅ PASS |
| 119 | `InquiryPolicy::view()` | 2 | 0 | ✅ PASS |
| 120 | `InquiryPolicy::update()` | 2 | 0 | ✅ PASS |
| 121 | `InquiryPolicy::delete()` | 2 | 0 | ✅ PASS |
| 122 | `ProjectPolicy::viewAny()` | 2 | 0 | ✅ PASS |
| 123 | `ProjectPolicy::view()` | 2 | 0 | ✅ PASS |
| 124 | `ProjectPolicy::create()` | 2 | 0 | ✅ PASS |
| 125 | `ProjectPolicy::update()` | 2 | 0 | ✅ PASS |
| 126 | `ProjectPolicy::delete()` | 2 | 0 | ✅ PASS |
| 127 | `ProjectPolicy::manages()` *(private)* | 2 | 0 | ✅ PASS |
| 128 | `TaskPolicy::viewAny()` | 2 | 0 | ✅ PASS |
| 129 | `TaskPolicy::view()` | 2 | 0 | ✅ PASS |
| 130 | `TaskPolicy::create()` | 2 | 0 | ✅ PASS |
| 131 | `TaskPolicy::update()` | 2 | 0 | ✅ PASS |
| 132 | `TaskPolicy::delete()` | 2 | 0 | ✅ PASS |
| 133 | `TaskPolicy::changeStatus()` | 3 | 0 | ✅ PASS |
| 134 | `TaskPolicy::canSee()` *(private)* | 2 | 0 | ✅ PASS |
| 135 | `UserPolicy::viewAnyEmployees()` | 2 | 0 | ✅ PASS |
| 136 | `UserPolicy::viewEmployee()` | 2 | 0 | ✅ PASS |
| 137 | `UserPolicy::createEmployee()` | 2 | 0 | ✅ PASS |
| 138 | `UserPolicy::updateEmployee()` | 2 | 0 | ✅ PASS |
| 139 | `UserPolicy::deleteEmployee()` | 2 | 0 | ✅ PASS |
| 140 | `UserPolicy::viewAnyAdministrators()` | 2 | 0 | ✅ PASS |
| 141 | `UserPolicy::viewAdministrator()` | 2 | 0 | ✅ PASS |
| 142 | `UserPolicy::createAdministrator()` | 2 | 0 | ✅ PASS |
| 143 | `UserPolicy::updateAdministrator()` | 2 | 0 | ✅ PASS |
| 144 | `UserPolicy::manages()` *(private)* | 2 | 0 | ✅ PASS |
| 145 | `ActivityLogger::log()` | 3 | 0 | ✅ PASS |
| 146 | `ActivityLogger::redact()` *(private)* | 2 | 0 | ✅ PASS |
| 147 | `ActivityLogger::isSensitiveKey()` *(private)* | 2 | 0 | ✅ PASS |
| 148 | `AuthenticationProxy::authenticate()` | 2 | 3 | ✅ PASS |
| 149 | `AuthenticationProxy::clearFailedAttempts()` | 0 | 3 | ✅ PASS |
| 150 | `AuthenticationProxy::throttleKey()` *(private)* | 2 | 2 | ✅ PASS |
| 151 | `AuthenticationProxy::throttleKeyFor()` *(private)* | 2 | 0 | ✅ PASS |
| 152 | `AuthenticationProxy::refuse()` *(private)* | 2 | 2 | ✅ PASS |
| 153 | `RealAuthenticationService::authenticate()` | 4 | 0 | ✅ PASS |
| 154 | `VerificationService::send()` | 2 | 2 | ✅ PASS |
| 155 | `VerificationService::verify()` | 2 | 2 | ✅ PASS |
| 156 | `VerificationService::reserveSending()` *(private)* | 2 | 0 | ✅ PASS |
| 157 | `VerificationService::generateCode()` *(private)* | 2 | 0 | ✅ PASS |
| 158 | `VerificationService::hash()` *(private)* | 2 | 0 | ✅ PASS |
| 159 | `VerificationService::message()` *(private)* | 2 | 0 | ✅ PASS |
| 160 | `VerificationService::reject()` *(private)* | 2 | 0 | ✅ PASS |
| 161 | `CompanyMetrics::taskSummary()` | 3 | 0 | ✅ PASS |
| 162 | `CompanyMetrics::tasksByStatus()` | 2 | 0 | ✅ PASS |
| 163 | `CompanyMetrics::projectSummary()` | 2 | 0 | ✅ PASS |
| 164 | `CompanyMetrics::decimal()` *(private)* | 2 | 0 | ✅ PASS |
| 165 | `TaskWorkflow::syncAssignees()` *(private)* | 2 | 0 | ✅ PASS |
| 166 | `TaskWorkflow::recordAssignmentChanges()` *(private)* | 3 | 0 | ✅ PASS |

## 9. Notes from development

### Tests that failed while they were being written

No Group 1 test fails against the application code. Five new tests failed on their first run while they were being written. All five were mistakes in the tests, not defects in the application, and the tests were corrected. **No application code was changed to make a test pass.**

| Test | Cause (in the test) | Fix |
|---|---|---|
| `RealAuthenticationService::authenticate`, rehash test | Used `DB::table()->whereKey()`, which the query builder reads as `where('key', …)`, so no row was updated | Used `where('id', …)` |
| `VerificationService::message`, both tests | The mock was set up in an arrow function, which copies variables instead of sharing them | Used a closure with `use (&$sent)` |
| `VerificationService::send`, expiry test | Compared a time with microseconds against a value stored to the second | Compared to the second |
| `ActivityLogger::log`, actor test | Outside a real web request, Laravel's request object does not know the signed-in user (the web kernel adds that) | Gave the request the signed-in user in the test, as the kernel does |

### Observations for review (no code was changed)

1. **Audit-log redaction and hyphenated keys.** `ActivityLogger` hides a value when its key contains `api_key` or `apikey`. A key written with hyphens, such as `x-api-key`, contains neither, so it would be stored in plain text. The application does not log such a key today.
2. **Login attempt limit.** `AuthenticationProxy::MAX_FAILED_ATTEMPTS` is **5** (followed by a 15-minute lockout), and the tests are written for 5. An earlier request mentioned 10. The value was left unchanged.

## 10. Files

**Test files created in Phase 2 (38):**

- `tests/Unit/Enums/AuditEventTest.php`
- `tests/Unit/Enums/HasOptionsTest.php`
- `tests/Unit/Enums/ProjectStatusTest.php`
- `tests/Unit/Enums/TaskStatusTest.php`
- `tests/Unit/Enums/TransactionCategoryTest.php`
- `tests/Unit/Enums/UserRoleTest.php`
- `tests/Feature/Actions/Fortify/ResetUserPasswordTest.php`
- `tests/Feature/Actions/Fortify/UpdateUserPasswordTest.php`
- `tests/Feature/Http/Controllers/Concerns/RendersTaskPageTest.php`
- `tests/Feature/Http/Middleware/EndCurrentSessionTest.php`
- `tests/Feature/Http/Middleware/EnsureAccountIsActiveTest.php`
- `tests/Feature/Http/Middleware/EnsurePasswordIsChangedTest.php`
- `tests/Feature/Http/Middleware/EnsureUserHasRoleTest.php`
- `tests/Feature/Http/Middleware/ForceJsonResponseTest.php`
- `tests/Feature/Http/Middleware/SecurityHeadersTest.php`
- `tests/Feature/Http/Resources/EmployeeResourceTest.php`
- `tests/Feature/Http/Resources/TaskResourceTest.php`
- `tests/Feature/Http/Responses/LoginResponseTest.php`
- `tests/Feature/Http/Responses/LogoutResponseTest.php`
- `tests/Feature/Listeners/RecordAuthenticationActivityTest.php`
- `tests/Feature/Models/EmployeeProfileTest.php`
- `tests/Feature/Models/FinancialTransactionTest.php`
- `tests/Feature/Models/InquiryTest.php`
- `tests/Feature/Models/ProjectTest.php`
- `tests/Feature/Models/TaskAttachmentTest.php`
- `tests/Feature/Models/TaskTest.php`
- `tests/Feature/Models/UserTest.php`
- `tests/Feature/Models/VerificationCodeTest.php`
- `tests/Feature/Notifications/Concerns/LinksToTaskTest.php`
- `tests/Feature/Notifications/TaskActivityPostedTest.php`
- `tests/Feature/Notifications/TaskAssignedTest.php`
- `tests/Feature/Notifications/TaskStatusChangedTest.php`
- `tests/Feature/Policies/ActivityLogPolicyTest.php`
- `tests/Feature/Policies/FinancialTransactionPolicyTest.php`
- `tests/Feature/Services/ActivityLoggerTest.php`
- `tests/Feature/Services/Auth/RealAuthenticationServiceTest.php`
- `tests/Feature/Services/CompanyMetricsTest.php`
- `tests/Feature/Services/TaskWorkflowTest.php`

**Existing test files extended with Phase 2 tests (14):**

- `tests/Feature/Http/Controllers/Admin/AdministratorControllerTest.php`
- `tests/Feature/Http/Controllers/Admin/EmployeeControllerTest.php`
- `tests/Feature/Http/Controllers/Admin/ProjectControllerTest.php`
- `tests/Feature/Http/Controllers/Admin/TaskControllerTest.php`
- `tests/Feature/Http/Controllers/ProjectInquiryControllerTest.php`
- `tests/Feature/Http/Controllers/Workspace/NotificationControllerTest.php`
- `tests/Feature/Http/Controllers/Workspace/ProfileControllerTest.php`
- `tests/Feature/Http/Middleware/ThrottleSensitiveAuthRequestsTest.php`
- `tests/Feature/Policies/InquiryPolicyTest.php`
- `tests/Feature/Policies/ProjectPolicyTest.php`
- `tests/Feature/Policies/TaskPolicyTest.php`
- `tests/Feature/Policies/UserPolicyTest.php`
- `tests/Feature/Services/Auth/AuthenticationProxyTest.php`
- `tests/Feature/Services/Auth/VerificationServiceTest.php`

To give every application class its own test file, five earlier combined files were split into one file per class. No test was removed: the same 49 test runs moved to the new files.

| Earlier combined file | Now |
|---|---|
| `tests/Feature/Http/Responses/AuthResponsesTest.php` | `LoginResponseTest.php`, `LogoutResponseTest.php` |
| `tests/Feature/Actions/Fortify/PasswordActionsTest.php` | `ResetUserPasswordTest.php`, `UpdateUserPasswordTest.php` |
| `tests/Feature/Http/Resources/ApiResourcesTest.php` | `EmployeeResourceTest.php`, `TaskResourceTest.php` |
| `tests/Feature/Models/ModelReferenceCodesTest.php` | `EmployeeProfileTest.php`, `FinancialTransactionTest.php`, `InquiryTest.php`, `VerificationCodeTest.php` |
| `tests/Feature/Notifications/TaskNotificationsTest.php` | `TaskAssignedTest.php`, `TaskStatusChangedTest.php`, `TaskActivityPostedTest.php`, `Concerns/LinksToTaskTest.php` |

**Application code:** not modified. No packages were installed, `php.ini` was not changed, and no migrations or database commands were run.

---

*Group 1 is complete. Group 2 and Phase 3 will not be started until you approve.*
