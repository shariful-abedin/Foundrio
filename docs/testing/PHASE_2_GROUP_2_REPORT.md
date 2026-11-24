# Phase 2 – Testing Group 2 Report

**Project:** Foundrio (Laravel 13, PHP 8.4, Pest 5)  
**Date of the recorded run:** 2026-11-17  
**Scope:** Group 2 only, the second third of the testable methods. Group 3, Phase 3 (black-box testing) and Phase 4 have not been started.

Every result in this report comes from a real run of `php artisan test` on 2026-11-17, recorded in a JUnit log. No result was typed in by hand.

## Contents

1. [Results at a glance](#1-results-at-a-glance)
2. [How Group 2 was chosen](#2-how-group-2-was-chosen)
3. [How to run the tests](#3-how-to-run-the-tests)
4. [The application defect found by Group 2, and its approved fix](#4-the-application-defect-found-by-group-2-and-its-approved-fix)
5. [Group 1 regression check](#5-group-1-regression-check)
6. [Test files and commands](#6-test-files-and-commands)
7. [Test case evidence](#7-test-case-evidence)
8. [Methods covered by tests written before Phase 2](#8-methods-covered-by-tests-written-before-phase-2)
9. [Summary per application method](#9-summary-per-application-method)
10. [Notes from development](#10-notes-from-development)
11. [Files](#11-files)

## 1. Results at a glance

| Measure | Result |
|---|---|
| Testable methods (Phase 1) | 496 |
| Split into three groups | 166 / 165 / 165 |
| **Methods in Group 2** | **165** |
| Group 2 methods where every test passed | **165 / 165** |
| Group 2 methods with a failing test (FAIL) | 0 |
| Group 2 methods with a test that stopped on an error (ERROR) | 0 (see section 4) |
| Group 2 methods not tested | 0 |
| Test cases written in Group 2 | 289 (314 runs, counting each data set) |
| Group 2 test cases that passed / failed / errored | 289 / 0 / 0 |
| Methods covered only by tests written before Phase 2 | 22 (section 8) |
| New test files | 47, plus 2 shared helper files in `tests/Concerns/` |
| **Whole suite: `php artisan test`** | **1515 passed (5268 assertions)**, 59 s |
| Application change | One approved line in `app/View/Components/Chart/Columns.php` (section 4.3) |
| **Group 1 regression check** | **52 / 52 Group 1 files pass, with the same test and assertion counts as when Group 1 was completed** (section 5) |

One Group 2 test found a real defect in the chart component (section 4). The investigation confirmed that the test was correct and the defect was in the application. With your approval, the defect was fixed with a one-line change on 2026-11-17, without changing the test. All tests now pass.

## 2. How Group 2 was chosen

Group 1 took the 166 *Authentication / security* and *Business logic* methods (keeping the 20 presentation/set-up business-logic methods aside). That left 330 testable methods. Group 2 takes the next 165, in the requested priority order:

| Priority | What | Methods |
|---|---|---:|
| 1 | The 20 remaining *Business logic* methods: 16 view-component methods (chart, picture, SEO, sidebar, top bar) and 4 service-provider methods (route bindings, permission gates, rate limits, login lock-out response) | 20 |
| 2 | Every *Validation* method: 94 form-request methods (who may submit each form and what it must contain) and the shared password rules | 95 |
| 3 | *Application workflows*: all 15 service methods that change data (employee accounts, the task lifecycle, finance figures), the 30 controller actions that create, change or delete records, and 5 listings whose content depends on who is signed in | 50 |
| | **Total** | **165** |

**Left for Group 3 (165):** 79 model methods (relationships, query scopes, casts), 12 read-only controller pages (dashboards, reports, detail pages), 1 console command method, 47 methods that depend on external services (mail, image processing, scraped data) and 26 simple enum getters.

Group 1 assignments were not changed, and no Group 1 test file was edited (section 5).

### Selected classes and methods

**View component** (16)

- `View\Components\Chart\Columns`: `__construct`, `format`, `layout` *(private)*, `barPath` *(private)*, `niceMaximum` *(private)*
- `View\Components\Picture`: `__construct`, `shouldRender`
- `View\Components\Site\Seo`: `__construct`, `structuredData`
- `View\Components\Workspace\Sidebar`: `__construct`, `sectionsFor` *(private)*, `unreadInquiries` *(private)*, `homeRoute`
- `View\Components\Workspace\Topbar`: `__construct`, `homeRoute`, `panelName`

**Provider** (4)

- `Providers\AppServiceProvider`: `configureRouteBindings` *(private)*, `configureGates` *(private)*, `configureRateLimiting` *(private)*
- `Providers\FortifyServiceProvider`: `lockedOutResponse` *(private)*

**Fortify action** (1)

- `Actions\Fortify\PasswordValidationRules`: `passwordRules` *(protected)*

**Form request** (94)

- `Http\Requests\Admin\DestroyEmployeeRequest`: `authorize`, `rules`, `messages`
- `Http\Requests\Admin\DestroyFinancialTransactionRequest`: `authorize`, `rules`, `messages`
- `Http\Requests\Admin\DestroyProjectInquiryRequest`: `authorize`, `rules`, `messages`
- `Http\Requests\Admin\DestroyProjectRequest`: `authorize`, `rules`, `messages`
- `Http\Requests\Admin\DestroyTaskRequest`: `authorize`, `rules`, `messages`
- `Http\Requests\Admin\StoreAdministratorRequest`: `authorize`, `rules`, `messages`, `prepareForValidation` *(protected)*
- `Http\Requests\Admin\StoreEmployeeRequest`: `authorize`, `rules`, `profileRules` *(protected)*, `messages`, `accountDetails`, `profileDetails`, `prepareForValidation` *(protected)*
- `Http\Requests\Admin\StoreFinancialTransactionRequest`: `authorize`, `rules`, `after`, `messages`
- `Http\Requests\Admin\StoreProjectRequest`: `authorize`, `rules`, `messages`, `projectDetails`, `memberIds`, `assignableEmployeeIds` *(protected)*
- `Http\Requests\Admin\StoreProjectUpdateRequest`: `authorize`, `rules`, `messages`
- `Http\Requests\Admin\StoreTaskRequest`: `authorize`, `rules`, `assigneeRules` *(protected)*, `deadlineRules` *(protected)*, `messages`, `taskDetails`, `deadline`, `assignees`, `project`, `visibleProjectIds` *(protected)*, `assignableEmployeeIds` *(protected)*
- `Http\Requests\Admin\UpdateAdministratorRequest`: `authorize`, `rules`
- `Http\Requests\Admin\UpdateAdministratorStatusRequest`: `authorize`, `rules`
- `Http\Requests\Admin\UpdateEmployeeRequest`: `authorize`, `rules`, `accountDetails`
- `Http\Requests\Admin\UpdateEmployeeStatusRequest`: `authorize`, `rules`
- `Http\Requests\Admin\UpdateProjectInquiryStatusRequest`: `authorize`, `rules`, `messages`
- `Http\Requests\Admin\UpdateProjectRequest`: `authorize`, `assignableEmployeeIds` *(protected)*
- `Http\Requests\Admin\UpdateTaskAssignmentRequest`: `rules`, `deadlineRules` *(protected)*
- `Http\Requests\Admin\UpdateTaskRequest`: `authorize`, `deadlineRules` *(protected)*, `deadlineChanged` *(protected)*, `visibleProjectIds` *(protected)*, `assignableEmployeeIds` *(protected)*, `task` *(protected)*
- `Http\Requests\Auth\LoginRequest`: `prepareForValidation` *(protected)*, `rules`, `messages`
- `Http\Requests\StoreProjectInquiryRequest`: `authorize`, `rules`, `attributes`, `messages`, `getRedirectUrl` *(protected)*
- `Http\Requests\Workspace\StoreTaskCommentRequest`: `authorize`, `rules`, `messages`
- `Http\Requests\Workspace\StoreTaskUpdateRequest`: `authorize`, `rules`, `messages`, `uploads`
- `Http\Requests\Workspace\UpdateProfileRequest`: `authorize`, `rules`, `messages`
- `Http\Requests\Workspace\UpdateTaskStatusRequest`: `authorize`, `rules`, `after`, `messages`

**Service** (15)

- `Services\CompanyMetrics`: `financialSummary`, `monthlyFinancials`, `totalsByCategory`
- `Services\EmployeeAccounts`: `create`, `update`, `setActive`
- `Services\TaskWorkflow`: `create`, `update`, `assign`, `unassign`, `delete`, `changeStatus`, `postUpdate`, `comment`, `peopleInvolved` *(private)*

**Controller** (35)

- `Http\Controllers\Admin\ActivityLogController`: `__invoke`
- `Http\Controllers\Admin\AdministratorController`: `store`, `update`
- `Http\Controllers\Admin\AdministratorStatusController`: `__invoke`
- `Http\Controllers\Admin\EmployeeController`: `index`, `store`, `update`, `destroy`, `managerOptions` *(private)*
- `Http\Controllers\Admin\FinancialTransactionController`: `index`, `create`, `store`, `destroy`
- `Http\Controllers\Admin\ProjectController`: `store`, `update`, `destroy`, `formOptions` *(private)*
- `Http\Controllers\Admin\ProjectInquiryController`: `show`, `destroy`
- `Http\Controllers\Admin\ProjectInquiryStatusController`: `__invoke`
- `Http\Controllers\Admin\ProjectUpdateController`: `__invoke`
- `Http\Controllers\Admin\TaskController`: `index`, `store`, `update`, `destroy`, `formOptions` *(private)*
- `Http\Controllers\Api\V1\EmployeeController`: `store`, `update`
- `Http\Controllers\Api\V1\TaskController`: `store`, `update`, `destroy`
- `Http\Controllers\Employee\TaskController`: `index`
- `Http\Controllers\ProjectInquiryController`: `store`
- `Http\Controllers\Workspace\MarkNotificationsReadController`: `__invoke`
- `Http\Controllers\Workspace\ProfileController`: `update`

## 3. How to run the tests

Open a terminal in the project folder and use:

| What to run | Command |
|---|---|
| Every test in the project | `php artisan test` |
| All form-request (validation) tests | `php artisan test tests/Feature/Http/Requests` |
| All view-component tests | `php artisan test tests/Feature/View tests/Unit/View` |
| One test file | `php artisan test tests/Feature/Http/Requests/Admin/StoreTaskRequestTest.php` |
| All tests for one method | `php artisan test --filter="StoreTaskRequest::rules"` |

The exact command for every file is in section 6 and above each table in section 7. As in Group 1, the tests use a temporary in-memory SQLite database and never touch the real MySQL database.

### How the form-request tests work

A *form request* is the class Laravel runs before a controller action: it decides whether the user may make the request (`authorize()`) and checks the submitted fields (`rules()`, `messages()`, `after()`). The Group 2 tests submit each form request exactly the way Laravel does, using a small helper added for these tests:

- `tests/Concerns/SubmitsFormRequests.php` provides `$this->submitFormRequest(RequestClass::class, $formFields, $user, $routeValues)`. It runs `prepareForValidation()`, then `authorize()`, then the rules.
- `tests/Concerns/FormRequestResult.php` holds the outcome: `->authorized`, `->status` (403/404 when refused), `->errors`, `->error('field')` and `->passed()`.

Example from `StoreTaskRequestTest.php`:

```php
// Expected: no assignee gets "Choose at least one employee to assign the task to."
it('requires at least one assignee', function () {
    $result = $this->submitFormRequest(StoreTaskRequest::class, newTaskForm([]), User::factory()->admin()->create());

    expect($result->error('assignee_ids'))->toBe('Choose at least one employee to assign the task to.');
});
```

## 4. The application defect found by Group 2, and its approved fix

### 4.1 What the test found

| | |
|---|---|
| **Test file** | `tests/Unit/View/Components/Chart/ColumnsTest.php` |
| **Test** | Columns::__construct → it still draws an axis when there is no data |
| **Method** | `View\Components\Chart\Columns::__construct()` |
| **Expected** | no rows gives no bars, but the axis still shows five ticks from 0 to 4. |
| **Result when first run** | ⚠️ ERROR: `TypeError: max(): Argument #1 ($value) must be of type array, int given` at `app/View/Components/Chart/Columns.php:80` |

**Cause.** `Columns::layout()` found the largest value with `max(0, ...$values)`. With no rows the list is empty, so the call became `max(0)`. PHP 8 only accepts a single argument to `max()` if it is an array, so it threw a `TypeError` before the chart was drawn. The rest of the component clearly expects to handle an empty chart: it uses `max(1, count($rows))` for the column width, and the axis has a minimum of 4.

**Impact before the fix.** Low. Every page that uses `<x-chart.columns>` passes a fixed number of months: `monthlyFinancials(6)` on the super-admin dashboard and finance page, and `taskTrend(…, 6)` and `monthlyFinancials(12)` on the reports page. The one place that can produce an empty list (the reports page for an administrator who may not see finances, `ReportController` line 42) does not draw the chart, because it is wrapped in `@if ($canViewFinances)`. The defect would only have appeared if a page passed an empty data set.

### 4.2 Follow-up investigation: test or application?

The error was investigated again before anything was changed. **The test was correct, and the error came from the application.** The test was never modified.

| Check | Finding |
|---|---|
| Is the test's input allowed? | Yes. The constructor documents `$rows` as `list<array<string, mixed>>`, and an empty list is a valid list. A non-empty requirement would be written `non-empty-list`. |
| Where did the error happen? | Inside the application, at `Columns.php` line 80 (`layout()`, called by the constructor on line 68), before the test's first assertion ran ("0 assertions"). |
| Is it caused by PHP itself? | It was caused by how the code called PHP. Run on its own outside the application, `max(0, ...[])` throws the same `TypeError`, while `max(0, ...[3.0, 5.0])` returns `5`. |
| Is the expected result right? | Yes. It follows the component's own design for empty data: `max(1, count($this->rows))` on line 92 avoids dividing by zero, and the axis minimum is 4 (`max(4, …)` on line 82, and `niceMaximum()` returns 4 for 0 or less). That gives no bars and the ticks 0 to 4, which is what the test expects. |
| Could the test be changed to pass? | Only by weakening it. Giving it rows would remove the empty-data case, expecting a `TypeError` would record the bug as correct, and skipping it would hide the result. None of these was done. |

Real output of the test before the fix (2026-11-17, colours removed). Command: `php artisan test tests/Unit/View/Components/Chart/ColumnsTest.php --filter="still draws an axis"`

```text
   FAIL  Tests\Unit\View\Components\Chart\ColumnsTest
  ⨯ Columns::__construct → it still draws an axis when there is no data                                          0.08s
  ────────────────────────────────────────────────────────────────────────────────────────────────────────────────────
   FAILED  Tests\Unit\View\Components\Chart\ColumnsTest > `Columns::__construct` → it still draws an axis…  TypeError
  max(): Argument #1 ($value) must be of type array, int given

  at app\View\Components\Chart\Columns.php:80
     76▕     private function layout(): void
     77▕     {
     78▕         $plotHeight = $this->baseline - self::TOP;
     79▕         $plotWidth = self::WIDTH - self::LEFT - self::RIGHT;
  ➜  80▕         $largest = max(0, ...collect($this->rows)->flatMap(fn (array $row) => collect($this->series)->map(fn (array $series) => (float) $row[$series['key']]))->all());
     81▕         // Counts step in whole numbers: four ticks of at least 1 each.
     82▕         $max = $this->currency ? $this->niceMaximum($largest) : max(4, (int) ceil($largest / 4) * 4);
     83▕
     84▕         foreach (range(0, 4) as $step) {

  1   app\View\Components\Chart\Columns.php:80
  2   app\View\Components\Chart\Columns.php:68


  Tests:    1 failed (0 assertions)
  Duration: 0.97s
```

### 4.3 The approved fix

On 2026-11-17 you approved a one-line change in the application. Before it was applied, the surrounding code was checked and the old and new forms were compared in plain PHP:

| Values passed to `max` | Old form `max(0, ...$values)` | New form `max([0, ...$values])` |
|---|---|---|
| none (empty chart) | `TypeError` | `0` |
| all zero | `0` | `0` |
| 3.0, 5.0, 1.5 | `5.0` | `5.0` |
| 7300.0, 120.0 | `7300.0` | `7300.0` |

The new form returns exactly the same value (and type) whenever there is data, so every chart that worked before draws exactly as before. With no data it returns 0, and the next line already turns a largest value of 0 into an axis of 0 to 4.

**The exact change** (the only application change in Group 2: one file, 1 line changed):

```diff
diff --git a/app/View/Components/Chart/Columns.php b/app/View/Components/Chart/Columns.php
index 105a90f..1a5dce2 100644
--- a/app/View/Components/Chart/Columns.php
+++ b/app/View/Components/Chart/Columns.php
@@ -77,7 +77,7 @@ private function layout(): void
     {
         $plotHeight = $this->baseline - self::TOP;
         $plotWidth = self::WIDTH - self::LEFT - self::RIGHT;
-        $largest = max(0, ...collect($this->rows)->flatMap(fn (array $row) => collect($this->series)->map(fn (array $series) => (float) $row[$series['key']]))->all());
+        $largest = max([0, ...collect($this->rows)->flatMap(fn (array $row) => collect($this->series)->map(fn (array $series) => (float) $row[$series['key']]))->all()]);
         // Counts step in whole numbers: four ticks of at least 1 each.
         $max = $this->currency ? $this->niceMaximum($largest) : max(4, (int) ceil($largest / 4) * 4);
```

Laravel Pint (the project's code formatter) reported nothing to reformat in the changed file. Nothing else in `app/`, `routes/`, `resources/`, `config/` or the database was changed, and the test was not changed.

### 4.4 Results after the fix

**The previously failing test** (`php artisan test tests/Unit/View/Components/Chart/ColumnsTest.php --filter="still draws an axis"`):

```text
   PASS  Tests\Unit\View\Components\Chart\ColumnsTest
  ✓ Columns::__construct → it still draws an axis when there is no data                                          0.03s

  Tests:    1 passed (2 assertions)
  Duration: 0.31s
```

**The whole chart test file** (`php artisan test tests/Unit/View/Components/Chart/ColumnsTest.php`). The other nine chart tests, which check charts with data, still pass, so existing charts are unaffected:

```text
   PASS  Tests\Unit\View\Components\Chart\ColumnsTest
  ✓ Columns::__construct → it lays out one group of bars per row, in order                                       0.03s
  ✓ Columns::__construct → it still draws an axis when there is no data
  ✓ Columns::format → it formats counts with thousands separators
  ✓ Columns::format → it formats money in taka                                                                   0.01s
  ✓ Columns::layout (private, via the constructor) → it rounds the count axis up to a multiple of four
  ✓ Columns::layout (private, via the constructor) → it skips empty bars but lists every series in the tooltip
  ✓ Columns::barPath (private, via the constructor) → it draws the tallest bar from the baseline to the top of the chart
  ✓ Columns::barPath (private, via the constructor) → it limits the rounded corner to the height of a very short bar
  ✓ Columns::niceMaximum (private, via a money chart) → it rounds the money axis up to a readable maximum
  ✓ Columns::niceMaximum (private, via a money chart) → it uses the 2.5 step and falls back to 4 when everything is zero

  Tests:    10 passed (20 assertions)
  Duration: 0.36s
```

**The complete suite** (`php artisan test`): **1515 passed, 0 failed, 0 errors, 0 skipped** (5268 assertions). Before the fix it was 1514 passed and 1 failed (5266 assertions). The two extra assertions are the two checks in the previously failing test, which can now run to the end.

## 5. Group 1 regression check

After the Group 2 tests were added, each of the 52 Group 1 test files was run again with its own command. The table compares the result with the result recorded when Group 1 was completed (2026-11-12).

| # | Group 1 test file | Result on 2026-11-12 | Result now | Same? |
|---:|---|---|---|---|
| 1 | `tests/Feature/Actions/Fortify/ResetUserPasswordTest.php` | 6 passed (21 assertions) | 6 passed (21 assertions) | ✅ |
| 2 | `tests/Feature/Actions/Fortify/UpdateUserPasswordTest.php` | 3 passed (7 assertions) | 3 passed (7 assertions) | ✅ |
| 3 | `tests/Feature/Http/Controllers/Admin/AdministratorControllerTest.php` | 9 passed (30 assertions) | 9 passed (30 assertions) | ✅ |
| 4 | `tests/Feature/Http/Controllers/Admin/EmployeeControllerTest.php` | 31 passed (118 assertions) | 31 passed (118 assertions) | ✅ |
| 5 | `tests/Feature/Http/Controllers/Admin/ProjectControllerTest.php` | 17 passed (54 assertions) | 17 passed (54 assertions) | ✅ |
| 6 | `tests/Feature/Http/Controllers/Admin/TaskControllerTest.php` | 31 passed (131 assertions) | 31 passed (131 assertions) | ✅ |
| 7 | `tests/Feature/Http/Controllers/Concerns/RendersTaskPageTest.php` | 2 passed (8 assertions) | 2 passed (8 assertions) | ✅ |
| 8 | `tests/Feature/Http/Controllers/ProjectInquiryControllerTest.php` | 39 passed (174 assertions) | 39 passed (174 assertions) | ✅ |
| 9 | `tests/Feature/Http/Controllers/Workspace/NotificationControllerTest.php` | 9 passed (26 assertions) | 9 passed (26 assertions) | ✅ |
| 10 | `tests/Feature/Http/Controllers/Workspace/ProfileControllerTest.php` | 6 passed (24 assertions) | 6 passed (24 assertions) | ✅ |
| 11 | `tests/Feature/Http/Middleware/EndCurrentSessionTest.php` | 2 passed (7 assertions) | 2 passed (7 assertions) | ✅ |
| 12 | `tests/Feature/Http/Middleware/EnsureAccountIsActiveTest.php` | 7 passed (17 assertions) | 7 passed (17 assertions) | ✅ |
| 13 | `tests/Feature/Http/Middleware/EnsurePasswordIsChangedTest.php` | 5 passed (7 assertions) | 5 passed (7 assertions) | ✅ |
| 14 | `tests/Feature/Http/Middleware/EnsureUserHasRoleTest.php` | 5 passed (9 assertions) | 5 passed (9 assertions) | ✅ |
| 15 | `tests/Feature/Http/Middleware/ForceJsonResponseTest.php` | 2 passed (6 assertions) | 2 passed (6 assertions) | ✅ |
| 16 | `tests/Feature/Http/Middleware/SecurityHeadersTest.php` | 4 passed (15 assertions) | 4 passed (15 assertions) | ✅ |
| 17 | `tests/Feature/Http/Middleware/ThrottleSensitiveAuthRequestsTest.php` | 7 passed (10 assertions) | 7 passed (10 assertions) | ✅ |
| 18 | `tests/Feature/Http/Resources/EmployeeResourceTest.php` | 2 passed (21 assertions) | 2 passed (21 assertions) | ✅ |
| 19 | `tests/Feature/Http/Resources/TaskResourceTest.php` | 2 passed (10 assertions) | 2 passed (10 assertions) | ✅ |
| 20 | `tests/Feature/Http/Responses/LoginResponseTest.php` | 6 passed (7 assertions) | 6 passed (7 assertions) | ✅ |
| 21 | `tests/Feature/Http/Responses/LogoutResponseTest.php` | 3 passed (6 assertions) | 3 passed (6 assertions) | ✅ |
| 22 | `tests/Feature/Listeners/RecordAuthenticationActivityTest.php` | 15 passed (33 assertions) | 15 passed (33 assertions) | ✅ |
| 23 | `tests/Feature/Models/EmployeeProfileTest.php` | 4 passed (4 assertions) | 4 passed (4 assertions) | ✅ |
| 24 | `tests/Feature/Models/FinancialTransactionTest.php` | 3 passed (3 assertions) | 3 passed (3 assertions) | ✅ |
| 25 | `tests/Feature/Models/InquiryTest.php` | 3 passed (3 assertions) | 3 passed (3 assertions) | ✅ |
| 26 | `tests/Feature/Models/ProjectTest.php` | 9 passed (10 assertions) | 9 passed (10 assertions) | ✅ |
| 27 | `tests/Feature/Models/TaskAttachmentTest.php` | 14 passed (14 assertions) | 14 passed (14 assertions) | ✅ |
| 28 | `tests/Feature/Models/TaskTest.php` | 10 passed (10 assertions) | 10 passed (10 assertions) | ✅ |
| 29 | `tests/Feature/Models/UserTest.php` | 39 passed (40 assertions) | 39 passed (40 assertions) | ✅ |
| 30 | `tests/Feature/Models/VerificationCodeTest.php` | 2 passed (2 assertions) | 2 passed (2 assertions) | ✅ |
| 31 | `tests/Feature/Notifications/Concerns/LinksToTaskTest.php` | 3 passed (3 assertions) | 3 passed (3 assertions) | ✅ |
| 32 | `tests/Feature/Notifications/TaskActivityPostedTest.php` | 4 passed (6 assertions) | 4 passed (6 assertions) | ✅ |
| 33 | `tests/Feature/Notifications/TaskAssignedTest.php` | 4 passed (5 assertions) | 4 passed (5 assertions) | ✅ |
| 34 | `tests/Feature/Notifications/TaskStatusChangedTest.php` | 4 passed (6 assertions) | 4 passed (6 assertions) | ✅ |
| 35 | `tests/Feature/Policies/ActivityLogPolicyTest.php` | 4 passed (5 assertions) | 4 passed (5 assertions) | ✅ |
| 36 | `tests/Feature/Policies/FinancialTransactionPolicyTest.php` | 9 passed (9 assertions) | 9 passed (9 assertions) | ✅ |
| 37 | `tests/Feature/Policies/InquiryPolicyTest.php` | 15 passed (25 assertions) | 15 passed (25 assertions) | ✅ |
| 38 | `tests/Feature/Policies/ProjectPolicyTest.php` | 22 passed (43 assertions) | 22 passed (43 assertions) | ✅ |
| 39 | `tests/Feature/Policies/TaskPolicyTest.php` | 31 passed (56 assertions) | 31 passed (56 assertions) | ✅ |
| 40 | `tests/Feature/Policies/UserPolicyTest.php` | 33 passed (42 assertions) | 33 passed (42 assertions) | ✅ |
| 41 | `tests/Feature/Services/ActivityLoggerTest.php` | 22 passed (31 assertions) | 22 passed (31 assertions) | ✅ |
| 42 | `tests/Feature/Services/Auth/AuthenticationProxyTest.php` | 27 passed (91 assertions) | 27 passed (91 assertions) | ✅ |
| 43 | `tests/Feature/Services/Auth/RealAuthenticationServiceTest.php` | 4 passed (7 assertions) | 4 passed (7 assertions) | ✅ |
| 44 | `tests/Feature/Services/Auth/VerificationServiceTest.php` | 19 passed (1086 assertions) | 19 passed (1086 assertions) | ✅ |
| 45 | `tests/Feature/Services/CompanyMetricsTest.php` | 9 passed (11 assertions) | 9 passed (11 assertions) | ✅ |
| 46 | `tests/Feature/Services/TaskWorkflowTest.php` | 6 passed (16 assertions) | 6 passed (16 assertions) | ✅ |
| 47 | `tests/Unit/Enums/AuditEventTest.php` | 105 passed (234 assertions) | 105 passed (234 assertions) | ✅ |
| 48 | `tests/Unit/Enums/HasOptionsTest.php` | 4 passed (20 assertions) | 4 passed (20 assertions) | ✅ |
| 49 | `tests/Unit/Enums/ProjectStatusTest.php` | 8 passed (8 assertions) | 8 passed (8 assertions) | ✅ |
| 50 | `tests/Unit/Enums/TaskStatusTest.php` | 31 passed (31 assertions) | 31 passed (31 assertions) | ✅ |
| 51 | `tests/Unit/Enums/TransactionCategoryTest.php` | 2 passed (31 assertions) | 2 passed (31 assertions) | ✅ |
| 52 | `tests/Unit/Enums/UserRoleTest.php` | 28 passed (29 assertions) | 28 passed (29 assertions) | ✅ |

In the latest full-suite run, the Group 1 files contributed **691 test runs, of which 691 passed** and 0 failed.

**52 of 52 Group 1 files** give the same result as before, with no failures. File dates confirm that no Group 1 test file, no other existing test file and nothing in `app/`, `routes/`, `resources/`, `config/`, `bootstrap/` or `database/` was modified during Group 2, apart from the approved one-line fix in `app/View/Components/Chart/Columns.php` (section 4.3). The per-file runs in this table were made after that fix.

## 6. Test files and commands

Each file was run on its own with the command shown; *Individual run* is the real result of that command.

| # | Test file | Test class | Application class tested | Tests | Command | Individual run | Result |
|---:|---|---|---|---:|---|---|---|
| 1 | `tests/Unit/View/Components/Chart/ColumnsTest.php` | `Tests\Unit\View\Components\Chart\ColumnsTest` | `View\Components\Chart\Columns` | 10 | `php artisan test tests/Unit/View/Components/Chart/ColumnsTest.php` | 10 passed (20 assertions) | ✅ PASS |
| 2 | `tests/Feature/Actions/Fortify/PasswordValidationRulesTest.php` | `Tests\Feature\Actions\Fortify\PasswordValidationRulesTest` | `Actions\Fortify\PasswordValidationRules` | 3 | `php artisan test tests/Feature/Actions/Fortify/PasswordValidationRulesTest.php` | 3 passed (5 assertions) | ✅ PASS |
| 3 | `tests/Feature/Http/Controllers/Admin/AdministratorControllerStoreUpdateTest.php` | `Tests\Feature\Http\Controllers\Admin\AdministratorControllerStoreUpdateTest` | `Http\Controllers\Admin\AdministratorController` | 4 | `php artisan test tests/Feature/Http/Controllers/Admin/AdministratorControllerStoreUpdateTest.php` | 4 passed (15 assertions) | ✅ PASS |
| 4 | `tests/Feature/Http/Controllers/Admin/AdministratorStatusControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\AdministratorStatusControllerTest` | `Http\Controllers\Admin\AdministratorStatusController` | 3 | `php artisan test tests/Feature/Http/Controllers/Admin/AdministratorStatusControllerTest.php` | 3 passed (9 assertions) | ✅ PASS |
| 5 | `tests/Feature/Http/Controllers/Admin/EmployeeControllerDestroyTest.php` | `Tests\Feature\Http\Controllers\Admin\EmployeeControllerDestroyTest` | `Http\Controllers\Admin\EmployeeController` | 2 | `php artisan test tests/Feature/Http/Controllers/Admin/EmployeeControllerDestroyTest.php` | 2 passed (7 assertions) | ✅ PASS |
| 6 | `tests/Feature/Http/Controllers/Admin/EmployeeControllerManagerOptionsTest.php` | `Tests\Feature\Http\Controllers\Admin\EmployeeControllerManagerOptionsTest` | `Http\Controllers\Admin\EmployeeController` | 2 | `php artisan test tests/Feature/Http/Controllers/Admin/EmployeeControllerManagerOptionsTest.php` | 2 passed (4 assertions) | ✅ PASS |
| 7 | `tests/Feature/Http/Controllers/Admin/FinancialTransactionControllerCreateDestroyTest.php` | `Tests\Feature\Http\Controllers\Admin\FinancialTransactionControllerCreateDestroyTest` | `Http\Controllers\Admin\FinancialTransactionController` | 4 | `php artisan test tests/Feature/Http/Controllers/Admin/FinancialTransactionControllerCreateDestroyTest.php` | 4 passed (13 assertions) | ✅ PASS |
| 8 | `tests/Feature/Http/Controllers/Admin/ProjectControllerDestroyTest.php` | `Tests\Feature\Http\Controllers\Admin\ProjectControllerDestroyTest` | `Http\Controllers\Admin\ProjectController` | 2 | `php artisan test tests/Feature/Http/Controllers/Admin/ProjectControllerDestroyTest.php` | 2 passed (6 assertions) | ✅ PASS |
| 9 | `tests/Feature/Http/Controllers/Admin/ProjectControllerFormOptionsTest.php` | `Tests\Feature\Http\Controllers\Admin\ProjectControllerFormOptionsTest` | `Http\Controllers\Admin\ProjectController` | 2 | `php artisan test tests/Feature/Http/Controllers/Admin/ProjectControllerFormOptionsTest.php` | 2 passed (4 assertions) | ✅ PASS |
| 10 | `tests/Feature/Http/Controllers/Admin/ProjectUpdateControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\ProjectUpdateControllerTest` | `Http\Controllers\Admin\ProjectUpdateController` | 2 | `php artisan test tests/Feature/Http/Controllers/Admin/ProjectUpdateControllerTest.php` | 2 passed (7 assertions) | ✅ PASS |
| 11 | `tests/Feature/Http/Controllers/Admin/TaskControllerFormOptionsTest.php` | `Tests\Feature\Http\Controllers\Admin\TaskControllerFormOptionsTest` | `Http\Controllers\Admin\TaskController` | 2 | `php artisan test tests/Feature/Http/Controllers/Admin/TaskControllerFormOptionsTest.php` | 2 passed (5 assertions) | ✅ PASS |
| 12 | `tests/Feature/Http/Controllers/Workspace/MarkNotificationsReadControllerTest.php` | `Tests\Feature\Http\Controllers\Workspace\MarkNotificationsReadControllerTest` | `Http\Controllers\Workspace\MarkNotificationsReadController` | 2 | `php artisan test tests/Feature/Http/Controllers/Workspace/MarkNotificationsReadControllerTest.php` | 2 passed (5 assertions) | ✅ PASS |
| 13 | `tests/Feature/Http/Controllers/Workspace/ProfileControllerUpdateTest.php` | `Tests\Feature\Http\Controllers\Workspace\ProfileControllerUpdateTest` | `Http\Controllers\Workspace\ProfileController` | 2 | `php artisan test tests/Feature/Http/Controllers/Workspace/ProfileControllerUpdateTest.php` | 2 passed (8 assertions) | ✅ PASS |
| 14 | `tests/Feature/Http/Requests/Admin/DestroyEmployeeRequestTest.php` | `Tests\Feature\Http\Requests\Admin\DestroyEmployeeRequestTest` | `Http\Requests\Admin\DestroyEmployeeRequest` | 6 | `php artisan test tests/Feature/Http/Requests/Admin/DestroyEmployeeRequestTest.php` | 6 passed (7 assertions) | ✅ PASS |
| 15 | `tests/Feature/Http/Requests/Admin/DestroyFinancialTransactionRequestTest.php` | `Tests\Feature\Http\Requests\Admin\DestroyFinancialTransactionRequestTest` | `Http\Requests\Admin\DestroyFinancialTransactionRequest` | 6 | `php artisan test tests/Feature/Http/Requests/Admin/DestroyFinancialTransactionRequestTest.php` | 6 passed (7 assertions) | ✅ PASS |
| 16 | `tests/Feature/Http/Requests/Admin/DestroyProjectInquiryRequestTest.php` | `Tests\Feature\Http\Requests\Admin\DestroyProjectInquiryRequestTest` | `Http\Requests\Admin\DestroyProjectInquiryRequest` | 6 | `php artisan test tests/Feature/Http/Requests/Admin/DestroyProjectInquiryRequestTest.php` | 7 passed (8 assertions) | ✅ PASS |
| 17 | `tests/Feature/Http/Requests/Admin/DestroyProjectRequestTest.php` | `Tests\Feature\Http\Requests\Admin\DestroyProjectRequestTest` | `Http\Requests\Admin\DestroyProjectRequest` | 6 | `php artisan test tests/Feature/Http/Requests/Admin/DestroyProjectRequestTest.php` | 6 passed (7 assertions) | ✅ PASS |
| 18 | `tests/Feature/Http/Requests/Admin/DestroyTaskRequestTest.php` | `Tests\Feature\Http\Requests\Admin\DestroyTaskRequestTest` | `Http\Requests\Admin\DestroyTaskRequest` | 6 | `php artisan test tests/Feature/Http/Requests/Admin/DestroyTaskRequestTest.php` | 9 passed (10 assertions) | ✅ PASS |
| 19 | `tests/Feature/Http/Requests/Admin/StoreAdministratorRequestTest.php` | `Tests\Feature\Http\Requests\Admin\StoreAdministratorRequestTest` | `Http\Requests\Admin\StoreAdministratorRequest` | 8 | `php artisan test tests/Feature/Http/Requests/Admin/StoreAdministratorRequestTest.php` | 9 passed (13 assertions) | ✅ PASS |
| 20 | `tests/Feature/Http/Requests/Admin/StoreEmployeeRequestTest.php` | `Tests\Feature\Http\Requests\Admin\StoreEmployeeRequestTest` | `Http\Requests\Admin\StoreEmployeeRequest` | 14 | `php artisan test tests/Feature/Http/Requests/Admin/StoreEmployeeRequestTest.php` | 15 passed (24 assertions) | ✅ PASS |
| 21 | `tests/Feature/Http/Requests/Admin/StoreFinancialTransactionRequestTest.php` | `Tests\Feature\Http\Requests\Admin\StoreFinancialTransactionRequestTest` | `Http\Requests\Admin\StoreFinancialTransactionRequest` | 8 | `php artisan test tests/Feature/Http/Requests/Admin/StoreFinancialTransactionRequestTest.php` | 9 passed (12 assertions) | ✅ PASS |
| 22 | `tests/Feature/Http/Requests/Admin/StoreProjectRequestTest.php` | `Tests\Feature\Http\Requests\Admin\StoreProjectRequestTest` | `Http\Requests\Admin\StoreProjectRequest` | 12 | `php artisan test tests/Feature/Http/Requests/Admin/StoreProjectRequestTest.php` | 13 passed (19 assertions) | ✅ PASS |
| 23 | `tests/Feature/Http/Requests/Admin/StoreProjectUpdateRequestTest.php` | `Tests\Feature\Http\Requests\Admin\StoreProjectUpdateRequestTest` | `Http\Requests\Admin\StoreProjectUpdateRequest` | 6 | `php artisan test tests/Feature/Http/Requests/Admin/StoreProjectUpdateRequestTest.php` | 6 passed (7 assertions) | ✅ PASS |
| 24 | `tests/Feature/Http/Requests/Admin/StoreTaskRequestTest.php` | `Tests\Feature\Http\Requests\Admin\StoreTaskRequestTest` | `Http\Requests\Admin\StoreTaskRequest` | 22 | `php artisan test tests/Feature/Http/Requests/Admin/StoreTaskRequestTest.php` | 23 passed (36 assertions) | ✅ PASS |
| 25 | `tests/Feature/Http/Requests/Admin/UpdateAdministratorRequestTest.php` | `Tests\Feature\Http\Requests\Admin\UpdateAdministratorRequestTest` | `Http\Requests\Admin\UpdateAdministratorRequest` | 4 | `php artisan test tests/Feature/Http/Requests/Admin/UpdateAdministratorRequestTest.php` | 4 passed (5 assertions) | ✅ PASS |
| 26 | `tests/Feature/Http/Requests/Admin/UpdateAdministratorStatusRequestTest.php` | `Tests\Feature\Http\Requests\Admin\UpdateAdministratorStatusRequestTest` | `Http\Requests\Admin\UpdateAdministratorStatusRequest` | 4 | `php artisan test tests/Feature/Http/Requests/Admin/UpdateAdministratorStatusRequestTest.php` | 8 passed (9 assertions) | ✅ PASS |
| 27 | `tests/Feature/Http/Requests/Admin/UpdateEmployeeRequestTest.php` | `Tests\Feature\Http\Requests\Admin\UpdateEmployeeRequestTest` | `Http\Requests\Admin\UpdateEmployeeRequest` | 6 | `php artisan test tests/Feature/Http/Requests/Admin/UpdateEmployeeRequestTest.php` | 6 passed (7 assertions) | ✅ PASS |
| 28 | `tests/Feature/Http/Requests/Admin/UpdateEmployeeStatusRequestTest.php` | `Tests\Feature\Http\Requests\Admin\UpdateEmployeeStatusRequestTest` | `Http\Requests\Admin\UpdateEmployeeStatusRequest` | 4 | `php artisan test tests/Feature/Http/Requests/Admin/UpdateEmployeeStatusRequestTest.php` | 8 passed (9 assertions) | ✅ PASS |
| 29 | `tests/Feature/Http/Requests/Admin/UpdateProjectInquiryStatusRequestTest.php` | `Tests\Feature\Http\Requests\Admin\UpdateProjectInquiryStatusRequestTest` | `Http\Requests\Admin\UpdateProjectInquiryStatusRequest` | 6 | `php artisan test tests/Feature/Http/Requests/Admin/UpdateProjectInquiryStatusRequestTest.php` | 10 passed (11 assertions) | ✅ PASS |
| 30 | `tests/Feature/Http/Requests/Admin/UpdateProjectRequestTest.php` | `Tests\Feature\Http\Requests\Admin\UpdateProjectRequestTest` | `Http\Requests\Admin\UpdateProjectRequest` | 4 | `php artisan test tests/Feature/Http/Requests/Admin/UpdateProjectRequestTest.php` | 4 passed (5 assertions) | ✅ PASS |
| 31 | `tests/Feature/Http/Requests/Admin/UpdateTaskAssignmentRequestTest.php` | `Tests\Feature\Http\Requests\Admin\UpdateTaskAssignmentRequestTest` | `Http\Requests\Admin\UpdateTaskAssignmentRequest` | 4 | `php artisan test tests/Feature/Http/Requests/Admin/UpdateTaskAssignmentRequestTest.php` | 4 passed (5 assertions) | ✅ PASS |
| 32 | `tests/Feature/Http/Requests/Admin/UpdateTaskRequestTest.php` | `Tests\Feature\Http\Requests\Admin\UpdateTaskRequestTest` | `Http\Requests\Admin\UpdateTaskRequest` | 12 | `php artisan test tests/Feature/Http/Requests/Admin/UpdateTaskRequestTest.php` | 12 passed (13 assertions) | ✅ PASS |
| 33 | `tests/Feature/Http/Requests/Auth/LoginRequestTest.php` | `Tests\Feature\Http\Requests\Auth\LoginRequestTest` | `Http\Requests\Auth\LoginRequest` | 6 | `php artisan test tests/Feature/Http/Requests/Auth/LoginRequestTest.php` | 6 passed (8 assertions) | ✅ PASS |
| 34 | `tests/Feature/Http/Requests/StoreProjectInquiryRequestTest.php` | `Tests\Feature\Http\Requests\StoreProjectInquiryRequestTest` | `Http\Requests\StoreProjectInquiryRequest` | 10 | `php artisan test tests/Feature/Http/Requests/StoreProjectInquiryRequestTest.php` | 10 passed (13 assertions) | ✅ PASS |
| 35 | `tests/Feature/Http/Requests/Workspace/StoreTaskCommentRequestTest.php` | `Tests\Feature\Http\Requests\Workspace\StoreTaskCommentRequestTest` | `Http\Requests\Workspace\StoreTaskCommentRequest` | 6 | `php artisan test tests/Feature/Http/Requests/Workspace/StoreTaskCommentRequestTest.php` | 6 passed (7 assertions) | ✅ PASS |
| 36 | `tests/Feature/Http/Requests/Workspace/StoreTaskUpdateRequestTest.php` | `Tests\Feature\Http\Requests\Workspace\StoreTaskUpdateRequestTest` | `Http\Requests\Workspace\StoreTaskUpdateRequest` | 8 | `php artisan test tests/Feature/Http/Requests/Workspace/StoreTaskUpdateRequestTest.php` | 8 passed (10 assertions) | ✅ PASS |
| 37 | `tests/Feature/Http/Requests/Workspace/UpdateProfileRequestTest.php` | `Tests\Feature\Http\Requests\Workspace\UpdateProfileRequestTest` | `Http\Requests\Workspace\UpdateProfileRequest` | 6 | `php artisan test tests/Feature/Http/Requests/Workspace/UpdateProfileRequestTest.php` | 8 passed (10 assertions) | ✅ PASS |
| 38 | `tests/Feature/Http/Requests/Workspace/UpdateTaskStatusRequestTest.php` | `Tests\Feature\Http\Requests\Workspace\UpdateTaskStatusRequestTest` | `Http\Requests\Workspace\UpdateTaskStatusRequest` | 8 | `php artisan test tests/Feature/Http/Requests/Workspace/UpdateTaskStatusRequestTest.php` | 8 passed (9 assertions) | ✅ PASS |
| 39 | `tests/Feature/Providers/AppServiceProviderTest.php` | `Tests\Feature\Providers\AppServiceProviderTest` | `Providers\AppServiceProvider` | 6 | `php artisan test tests/Feature/Providers/AppServiceProviderTest.php` | 6 passed (23 assertions) | ✅ PASS |
| 40 | `tests/Feature/Providers/FortifyServiceProviderTest.php` | `Tests\Feature\Providers\FortifyServiceProviderTest` | `Providers\FortifyServiceProvider` | 2 | `php artisan test tests/Feature/Providers/FortifyServiceProviderTest.php` | 2 passed (8 assertions) | ✅ PASS |
| 41 | `tests/Feature/Services/CompanyMetricsFinanceTest.php` | `Tests\Feature\Services\CompanyMetricsFinanceTest` | `Services\CompanyMetrics` | 6 | `php artisan test tests/Feature/Services/CompanyMetricsFinanceTest.php` | 6 passed (14 assertions) | ✅ PASS |
| 42 | `tests/Feature/Services/EmployeeAccountsTest.php` | `Tests\Feature\Services\EmployeeAccountsTest` | `Services\EmployeeAccounts` | 6 | `php artisan test tests/Feature/Services/EmployeeAccountsTest.php` | 6 passed (20 assertions) | ✅ PASS |
| 43 | `tests/Feature/Services/TaskWorkflowActionsTest.php` | `Tests\Feature\Services\TaskWorkflowActionsTest` | `Services\TaskWorkflow` | 19 | `php artisan test tests/Feature/Services/TaskWorkflowActionsTest.php` | 19 passed (51 assertions) | ✅ PASS |
| 44 | `tests/Feature/View/Components/PictureTest.php` | `Tests\Feature\View\Components\PictureTest` | `View\Components\Picture` | 4 | `php artisan test tests/Feature/View/Components/PictureTest.php` | 4 passed (8 assertions) | ✅ PASS |
| 45 | `tests/Feature/View/Components/Site/SeoTest.php` | `Tests\Feature\View\Components\Site\SeoTest` | `View\Components\Site\Seo` | 4 | `php artisan test tests/Feature/View/Components/Site/SeoTest.php` | 4 passed (21 assertions) | ✅ PASS |
| 46 | `tests/Feature/View/Components/Workspace/SidebarTest.php` | `Tests\Feature\View\Components\Workspace\SidebarTest` | `View\Components\Workspace\Sidebar` | 8 | `php artisan test tests/Feature/View/Components/Workspace/SidebarTest.php` | 9 passed (17 assertions) | ✅ PASS |
| 47 | `tests/Feature/View/Components/Workspace/TopbarTest.php` | `Tests\Feature\View\Components\Workspace\TopbarTest` | `View\Components\Workspace\Topbar` | 6 | `php artisan test tests/Feature/View/Components/Workspace/TopbarTest.php` | 7 passed (8 assertions) | ✅ PASS |

## 7. Test case evidence

One table per test file. **Expected result** is the `// Expected:` comment written above each test in the source code. **Actual result** and **Status** come from the recorded run.

### `tests/Unit/View/Components/Chart/ColumnsTest.php`

- **Test class:** `Tests\Unit\View\Components\Chart\ColumnsTest`
- **Application class:** `App\View\Components\Chart\Columns`
- **Run this file:** `php artisan test tests/Unit/View/Components/Chart/ColumnsTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | Columns::__construct → it lays out one group of bars per row, in order | `View\Components\Chart\Columns::__construct()` | the baseline sits at 212 (240 high minus a 28-pixel bottom margin) and there is one group per row, in order. | Passed (2 assertions) | ✅ PASS |
| 2 | Columns::__construct → it still draws an axis when there is no data | `View\Components\Chart\Columns::__construct()` | no rows gives no bars, but the axis still shows five ticks from 0 to 4. | Passed (2 assertions) | ✅ PASS |
| 3 | Columns::format → it formats counts with thousands separators | `View\Components\Chart\Columns::format()` | counts use thousands separators: 1234567 → "1,234,567". | Passed (1 assertion) | ✅ PASS |
| 4 | Columns::format → it formats money in taka | `View\Components\Chart\Columns::format()` | a money chart shows the amount in Bangladeshi taka with two decimals ("BDT" and "1,500.00"). | Passed (2 assertions) | ✅ PASS |
| 5 | Columns::layout (private, via the constructor) → it rounds the count axis up to a multiple of four | `View\Components\Chart\Columns::layout()` *(private, via the constructor)* | a largest count of 10 is rounded up to 12, so the ticks read 0, 3, 6, 9, 12 from bottom to top. | Passed (3 assertions) | ✅ PASS |
| 6 | Columns::layout (private, via the constructor) → it skips empty bars but lists every series in the tooltip | `View\Components\Chart\Columns::layout()` *(private, via the constructor)* | a zero value gets no bar, but the tooltip still lists every series: "Jan — Done: 3 · Open: 0". | Passed (2 assertions) | ✅ PASS |
| 7 | Columns::barPath (private, via the constructor) → it draws the tallest bar from the baseline to the top of the chart | `View\Components\Chart\Columns::barPath()` *(private, via the constructor)* | the tallest bar starts on the baseline (y = 212) and reaches the top of the plot (y = 12). | Passed (4 assertions) | ✅ PASS |
| 8 | Columns::barPath (private, via the constructor) → it limits the rounded corner to the height of a very short bar | `View\Components\Chart\Columns::barPath()` *(private, via the constructor)* | a very short bar is rounded only as much as its own height, so it does not poke below the baseline. | Passed (1 assertion) | ✅ PASS |
| 9 | Columns::niceMaximum (private, via a money chart) → it rounds the money axis up to a readable maximum | `View\Components\Chart\Columns::niceMaximum()` *(private, via a money chart)* | 7,300 taka rounds up to 10,000, so the ticks read 0, 2.5K, 5K, 7.5K, 10K. | Passed (1 assertion) | ✅ PASS |
| 10 | Columns::niceMaximum (private, via a money chart) → it uses the 2.5 step and falls back to 4 when everything is zero | `View\Components\Chart\Columns::niceMaximum()` *(private, via a money chart)* | 230 rounds to 250 (2.5 × 100), and an empty money chart falls back to a maximum of 4. | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Actions/Fortify/PasswordValidationRulesTest.php`

- **Test class:** `Tests\Feature\Actions\Fortify\PasswordValidationRulesTest`
- **Application class:** `App\Actions\Fortify\PasswordValidationRules`
- **Run this file:** `php artisan test tests/Feature/Actions/Fortify/PasswordValidationRulesTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | PasswordValidationRules::passwordRules (protected) → it needs at least twelve characters | `Actions\Fortify\PasswordValidationRules::passwordRules()` *(protected)* | exactly 12 characters passes, 11 characters is refused. | Passed (2 assertions) | ✅ PASS |
| 2 | PasswordValidationRules::passwordRules (protected) → it allows at most 128 characters | `Actions\Fortify\PasswordValidationRules::passwordRules()` *(protected)* | 128 characters passes, 129 is refused. | Passed (2 assertions) | ✅ PASS |
| 3 | PasswordValidationRules::passwordRules (protected) → it needs the password to be typed the same way twice | `Actions\Fortify\PasswordValidationRules::passwordRules()` *(protected)* | a strong password typed differently the second time is refused. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Controllers/Admin/AdministratorControllerStoreUpdateTest.php`

- **Test class:** `Tests\Feature\Http\Controllers\Admin\AdministratorControllerStoreUpdateTest`
- **Application class:** `App\Http\Controllers\Admin\AdministratorController`
- **Run this file:** `php artisan test tests/Feature/Http/Controllers/Admin/AdministratorControllerStoreUpdateTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | AdministratorController::store → it saves the account with a tidied email address and explains the next step | `Http\Controllers\Admin\AdministratorController::store()` | the new account is saved with a lower-case email, the audit entry records that email, and the page says to share the temporary password privately. | Passed (3 assertions) | ✅ PASS |
| 2 | AdministratorController::store → it refuses an administrator and creates nothing | `Http\Controllers\Admin\AdministratorController::store()` | an administrator trying to create another administrator gets 403 and no account is created. | Passed (2 assertions) | ✅ PASS |
| 3 | AdministratorController::update → it changes only the name and email, whatever else is sent | `Http\Controllers\Admin\AdministratorController::update()` | only the name and email change; a role, password or status sent with the form is ignored. | Passed (7 assertions) | ✅ PASS |
| 4 | AdministratorController::update → it audits the change and confirms it | `Http\Controllers\Admin\AdministratorController::update()` | the change is audited as AdminUpdated by the super administrator, and the page says "Administrator details saved." | Passed (3 assertions) | ✅ PASS |

### `tests/Feature/Http/Controllers/Admin/AdministratorStatusControllerTest.php`

- **Test class:** `Tests\Feature\Http\Controllers\Admin\AdministratorStatusControllerTest`
- **Application class:** `App\Http\Controllers\Admin\AdministratorStatusController`
- **Run this file:** `php artisan test tests/Feature/Http/Controllers/Admin/AdministratorStatusControllerTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | AdministratorStatusController::__invoke → it reactivates a deactivated administrator | `Http\Controllers\Admin\AdministratorStatusController::__invoke()` | reactivating a deactivated administrator saves is_active = true, logs AdminActivated and says "The account is active." | Passed (5 assertions) | ✅ PASS |
| 2 | AdministratorStatusController::__invoke → it writes no audit entry when the status does not change | `Http\Controllers\Admin\AdministratorStatusController::__invoke()` | deactivating an already deactivated account writes no second audit entry. | Passed (2 assertions) | ✅ PASS |
| 3 | AdministratorStatusController::__invoke → it refuses another administrator | `Http\Controllers\Admin\AdministratorStatusController::__invoke()` | another administrator gets 403 and the account stays active. | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Http/Controllers/Admin/EmployeeControllerDestroyTest.php`

- **Test class:** `Tests\Feature\Http\Controllers\Admin\EmployeeControllerDestroyTest`
- **Application class:** `App\Http\Controllers\Admin\EmployeeController`
- **Run this file:** `php artisan test tests/Feature/Http/Controllers/Admin/EmployeeControllerDestroyTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | EmployeeController::destroy → it deletes the account but keeps the employee's work and history | `Http\Controllers\Admin\EmployeeController::destroy()` | the employee is soft-deleted, their task stays, the deletion is audited with their email, and they can no longer sign in. | Passed (5 assertions) | ✅ PASS |
| 2 | EmployeeController::destroy → it refuses the managing administrator | `Http\Controllers\Admin\EmployeeController::destroy()` | the employee's own manager gets 403 and the account stays. | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Http/Controllers/Admin/EmployeeControllerManagerOptionsTest.php`

- **Test class:** `Tests\Feature\Http\Controllers\Admin\EmployeeControllerManagerOptionsTest`
- **Application class:** `App\Http\Controllers\Admin\EmployeeController`
- **Run this file:** `php artisan test tests/Feature/Http/Controllers/Admin/EmployeeControllerManagerOptionsTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | EmployeeController::managerOptions (private, via the edit form) → it offers the super administrator the active administrators in alphabetical order | `Http\Controllers\Admin\EmployeeController::managerOptions()` *(private, via the edit form)* | the super administrator sees the active administrators sorted by name, without deactivated administrators or super administrators. | Passed (2 assertions) | ✅ PASS |
| 2 | EmployeeController::managerOptions (private, via the edit form) → it offers an administrator no manager choice | `Http\Controllers\Admin\EmployeeController::managerOptions()` *(private, via the edit form)* | an administrator editing their own employee gets no manager list at all. | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Http/Controllers/Admin/FinancialTransactionControllerCreateDestroyTest.php`

- **Test class:** `Tests\Feature\Http\Controllers\Admin\FinancialTransactionControllerCreateDestroyTest`
- **Application class:** `App\Http\Controllers\Admin\FinancialTransactionController`
- **Run this file:** `php artisan test tests/Feature/Http/Controllers/Admin/FinancialTransactionControllerCreateDestroyTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | FinancialTransactionController::create → it shows the super administrator the form, preselecting the type from the address | `Http\Controllers\Admin\FinancialTransactionController::create()` | the form offers both types, the categories grouped by type and the projects sorted by name, and ?type=expense preselects "expense". | Passed (5 assertions) | ✅ PASS |
| 2 | FinancialTransactionController::create → it ignores an unknown type and refuses administrators | `Http\Controllers\Admin\FinancialTransactionController::create()` | an unknown ?type=gift preselects nothing, and an administrator gets 403. | Passed (2 assertions) | ✅ PASS |
| 3 | FinancialTransactionController::destroy → it audits the voided entry with its type and amount | `Http\Controllers\Admin\FinancialTransactionController::destroy()` | voiding audits the type and amount and says "Entry TX-… was voided." | Passed (4 assertions) | ✅ PASS |
| 4 | FinancialTransactionController::destroy → it refuses an administrator | `Http\Controllers\Admin\FinancialTransactionController::destroy()` | an administrator gets 403 and the entry is not voided. | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Http/Controllers/Admin/ProjectControllerDestroyTest.php`

- **Test class:** `Tests\Feature\Http\Controllers\Admin\ProjectControllerDestroyTest`
- **Application class:** `App\Http\Controllers\Admin\ProjectController`
- **Run this file:** `php artisan test tests/Feature/Http/Controllers/Admin/ProjectControllerDestroyTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | ProjectController::destroy → it audits the deletion and confirms it | `Http\Controllers\Admin\ProjectController::destroy()` | the deletion is audited as "Deleted project P-… “Banani Tower”" and the page says "Project “Banani Tower” was deleted." | Passed (2 assertions) | ✅ PASS |
| 2 | ProjectController::destroy → it refuses the responsible administrator and needs the box to be ticked | `Http\Controllers\Admin\ProjectController::destroy()` | the administrator responsible for the project gets 403, and an unticked confirmation keeps the project. | Passed (4 assertions) | ✅ PASS |

### `tests/Feature/Http/Controllers/Admin/ProjectControllerFormOptionsTest.php`

- **Test class:** `Tests\Feature\Http\Controllers\Admin\ProjectControllerFormOptionsTest`
- **Application class:** `App\Http\Controllers\Admin\ProjectController`
- **Run this file:** `php artisan test tests/Feature/Http/Controllers/Admin/ProjectControllerFormOptionsTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | ProjectController::formOptions (private, via the new project form) → it offers every category and status | `Http\Controllers\Admin\ProjectController::formOptions()` *(private, via the new project form)* | every project category and every project status is offered, with its readable label. | Passed (3 assertions) | ✅ PASS |
| 2 | ProjectController::formOptions (private, via the new project form) → it lists the possible team members alphabetically with their profiles | `Http\Controllers\Admin\ProjectController::formOptions()` *(private, via the new project form)* | the team list is sorted by name and each employee's profile is already loaded for the designation column. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Controllers/Admin/ProjectUpdateControllerTest.php`

- **Test class:** `Tests\Feature\Http\Controllers\Admin\ProjectUpdateControllerTest`
- **Application class:** `App\Http\Controllers\Admin\ProjectUpdateController`
- **Run this file:** `php artisan test tests/Feature/Http/Controllers/Admin/ProjectUpdateControllerTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | ProjectUpdateController::__invoke → it saves the note with its author and links it in the audit log | `Http\Controllers\Admin\ProjectUpdateController::__invoke()` | the note is saved with its author, and the audit entry points to the new note's id. | Passed (5 assertions) | ✅ PASS |
| 2 | ProjectUpdateController::__invoke → it reports another administrator's project as not found and saves nothing | `Http\Controllers\Admin\ProjectUpdateController::__invoke()` | another administrator gets 404 and no note is saved. | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Http/Controllers/Admin/TaskControllerFormOptionsTest.php`

- **Test class:** `Tests\Feature\Http\Controllers\Admin\TaskControllerFormOptionsTest`
- **Application class:** `App\Http\Controllers\Admin\TaskController`
- **Run this file:** `php artisan test tests/Feature/Http/Controllers/Admin/TaskControllerFormOptionsTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | TaskController::formOptions (private, via the task forms) → it offers an administrator only their own projects and active employees | `Http\Controllers\Admin\TaskController::formOptions()` *(private, via the task forms)* | an administrator is offered only their own projects and their own active employees, sorted by name. | Passed (2 assertions) | ✅ PASS |
| 2 | TaskController::formOptions (private, via the task forms) → it keeps the task's current project and assignees on the edit form | `Http\Controllers\Admin\TaskController::formOptions()` *(private, via the task forms)* | when editing, the task's current project (now someone else's) and its deactivated assignee are still offered. | Passed (3 assertions) | ✅ PASS |

### `tests/Feature/Http/Controllers/Workspace/MarkNotificationsReadControllerTest.php`

- **Test class:** `Tests\Feature\Http\Controllers\Workspace\MarkNotificationsReadControllerTest`
- **Application class:** `App\Http\Controllers\Workspace\MarkNotificationsReadController`
- **Run this file:** `php artisan test tests/Feature/Http/Controllers/Workspace/MarkNotificationsReadControllerTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | MarkNotificationsReadController::__invoke → it marks only the signed-in user's notifications as read | `Http\Controllers\Workspace\MarkNotificationsReadController::__invoke()` | only the signed-in user's notifications are marked read; a colleague's stay unread. The page says "All notifications marked as read." | Passed (3 assertions) | ✅ PASS |
| 2 | MarkNotificationsReadController::__invoke → it sends a guest to the sign-in page | `Http\Controllers\Workspace\MarkNotificationsReadController::__invoke()` | a visitor who is not signed in is sent to the staff sign-in page. | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Http/Controllers/Workspace/ProfileControllerUpdateTest.php`

- **Test class:** `Tests\Feature\Http\Controllers\Workspace\ProfileControllerUpdateTest`
- **Application class:** `App\Http\Controllers\Workspace\ProfileController`
- **Run this file:** `php artisan test tests/Feature/Http/Controllers/Workspace/ProfileControllerUpdateTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | ProfileController::update → it lets an administrator without a staff profile change their name | `Http\Controllers\Workspace\ProfileController::update()` | an administrator, who has no staff profile, can still change their name; the page says "Your profile has been saved." | Passed (5 assertions) | ✅ PASS |
| 2 | ProfileController::update → it saves nothing when part of the form is invalid | `Http\Controllers\Workspace\ProfileController::update()` | an invalid phone number stops the whole save, so the name is not changed either. | Passed (3 assertions) | ✅ PASS |

### `tests/Feature/Http/Requests/Admin/DestroyEmployeeRequestTest.php`

- **Test class:** `Tests\Feature\Http\Requests\Admin\DestroyEmployeeRequestTest`
- **Application class:** `App\Http\Requests\Admin\DestroyEmployeeRequest`
- **Run this file:** `php artisan test tests/Feature/Http/Requests/Admin/DestroyEmployeeRequestTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | DestroyEmployeeRequest::authorize → it lets the super administrator delete an employee | `Http\Requests\Admin\DestroyEmployeeRequest::authorize()` | the super administrator is allowed to delete an employee. | Passed (1 assertion) | ✅ PASS |
| 2 | DestroyEmployeeRequest::authorize → it refuses the administrator who manages the employee | `Http\Requests\Admin\DestroyEmployeeRequest::authorize()` | even the employee's own manager is refused (403); only the super administrator deletes accounts. | Passed (2 assertions) | ✅ PASS |
| 3 | DestroyEmployeeRequest::rules → it requires the confirmation box to be ticked | `Http\Requests\Admin\DestroyEmployeeRequest::rules()` | without the ticked box the request fails on "confirm_deletion". | Passed (1 assertion) | ✅ PASS |
| 4 | DestroyEmployeeRequest::rules → it passes once the box is ticked | `Http\Requests\Admin\DestroyEmployeeRequest::rules()` | with the box ticked the request passes. | Passed (1 assertion) | ✅ PASS |
| 5 | DestroyEmployeeRequest::messages → it explains what to do when the box is not ticked | `Http\Requests\Admin\DestroyEmployeeRequest::messages()` | the message "Tick the box to confirm that you want to delete this employee." | Passed (1 assertion) | ✅ PASS |
| 6 | DestroyEmployeeRequest::messages → it only has messages for fields that are validated | `Http\Requests\Admin\DestroyEmployeeRequest::messages()` | every custom message belongs to a field that has a rule. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Requests/Admin/DestroyFinancialTransactionRequestTest.php`

- **Test class:** `Tests\Feature\Http\Requests\Admin\DestroyFinancialTransactionRequestTest`
- **Application class:** `App\Http\Requests\Admin\DestroyFinancialTransactionRequest`
- **Run this file:** `php artisan test tests/Feature/Http/Requests/Admin/DestroyFinancialTransactionRequestTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | DestroyFinancialTransactionRequest::authorize → it lets the super administrator void an entry | `Http\Requests\Admin\DestroyFinancialTransactionRequest::authorize()` | the super administrator may void an entry. | Passed (1 assertion) | ✅ PASS |
| 2 | DestroyFinancialTransactionRequest::authorize → it refuses an administrator | `Http\Requests\Admin\DestroyFinancialTransactionRequest::authorize()` | an administrator is refused with 403. | Passed (2 assertions) | ✅ PASS |
| 3 | DestroyFinancialTransactionRequest::rules → it requires the confirmation box to be ticked | `Http\Requests\Admin\DestroyFinancialTransactionRequest::rules()` | a missing confirmation fails on "confirm_deletion". | Passed (1 assertion) | ✅ PASS |
| 4 | DestroyFinancialTransactionRequest::rules → it passes once the box is ticked | `Http\Requests\Admin\DestroyFinancialTransactionRequest::rules()` | a ticked box passes. | Passed (1 assertion) | ✅ PASS |
| 5 | DestroyFinancialTransactionRequest::messages → it explains what to do when the box is not ticked | `Http\Requests\Admin\DestroyFinancialTransactionRequest::messages()` | the message "Tick the box to confirm that you want to void this entry." | Passed (1 assertion) | ✅ PASS |
| 6 | DestroyFinancialTransactionRequest::messages → it only has messages for fields that are validated | `Http\Requests\Admin\DestroyFinancialTransactionRequest::messages()` | every custom message belongs to a field that has a rule. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Requests/Admin/DestroyProjectInquiryRequestTest.php`

- **Test class:** `Tests\Feature\Http\Requests\Admin\DestroyProjectInquiryRequestTest`
- **Application class:** `App\Http\Requests\Admin\DestroyProjectInquiryRequest`
- **Run this file:** `php artisan test tests/Feature/Http/Requests/Admin/DestroyProjectInquiryRequestTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | DestroyProjectInquiryRequest::authorize → it lets both administrator roles delete an inquiry | `Http\Requests\Admin\DestroyProjectInquiryRequest::authorize()` | both administrator roles may delete an inquiry. | Passed in both data sets (2 assertions) | ✅ PASS |
| 2 | DestroyProjectInquiryRequest::authorize → it refuses an employee | `Http\Requests\Admin\DestroyProjectInquiryRequest::authorize()` | an employee is refused with 403. | Passed (2 assertions) | ✅ PASS |
| 3 | DestroyProjectInquiryRequest::rules → it requires the confirmation box to be ticked | `Http\Requests\Admin\DestroyProjectInquiryRequest::rules()` | an unticked box fails on "confirm_deletion". | Passed (1 assertion) | ✅ PASS |
| 4 | DestroyProjectInquiryRequest::rules → it passes once the box is ticked | `Http\Requests\Admin\DestroyProjectInquiryRequest::rules()` | a ticked box passes. | Passed (1 assertion) | ✅ PASS |
| 5 | DestroyProjectInquiryRequest::messages → it explains what to do when the box is not ticked | `Http\Requests\Admin\DestroyProjectInquiryRequest::messages()` | the message "Tick the box to confirm that you want to delete this inquiry." | Passed (1 assertion) | ✅ PASS |
| 6 | DestroyProjectInquiryRequest::messages → it only has messages for fields that are validated | `Http\Requests\Admin\DestroyProjectInquiryRequest::messages()` | every custom message belongs to a field that has a rule. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Requests/Admin/DestroyProjectRequestTest.php`

- **Test class:** `Tests\Feature\Http\Requests\Admin\DestroyProjectRequestTest`
- **Application class:** `App\Http\Requests\Admin\DestroyProjectRequest`
- **Run this file:** `php artisan test tests/Feature/Http/Requests/Admin/DestroyProjectRequestTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | DestroyProjectRequest::authorize → it lets the super administrator delete a project | `Http\Requests\Admin\DestroyProjectRequest::authorize()` | the super administrator may delete a project. | Passed (1 assertion) | ✅ PASS |
| 2 | DestroyProjectRequest::authorize → it refuses the administrator responsible for the project | `Http\Requests\Admin\DestroyProjectRequest::authorize()` | the project's own manager is refused with 403. | Passed (2 assertions) | ✅ PASS |
| 3 | DestroyProjectRequest::rules → it requires the confirmation box to be ticked | `Http\Requests\Admin\DestroyProjectRequest::rules()` | a missing confirmation fails on "confirm_deletion". | Passed (1 assertion) | ✅ PASS |
| 4 | DestroyProjectRequest::rules → it passes once the box is ticked | `Http\Requests\Admin\DestroyProjectRequest::rules()` | a ticked box passes. | Passed (1 assertion) | ✅ PASS |
| 5 | DestroyProjectRequest::messages → it explains what to do when the box is not ticked | `Http\Requests\Admin\DestroyProjectRequest::messages()` | the message "Tick the box to confirm that you want to delete this project." | Passed (1 assertion) | ✅ PASS |
| 6 | DestroyProjectRequest::messages → it only has messages for fields that are validated | `Http\Requests\Admin\DestroyProjectRequest::messages()` | every custom message belongs to a field that has a rule. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Requests/Admin/DestroyTaskRequestTest.php`

- **Test class:** `Tests\Feature\Http\Requests\Admin\DestroyTaskRequestTest`
- **Application class:** `App\Http\Requests\Admin\DestroyTaskRequest`
- **Run this file:** `php artisan test tests/Feature/Http/Requests/Admin/DestroyTaskRequestTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | DestroyTaskRequest::authorize → it lets the administrator who manages the task delete it | `Http\Requests\Admin\DestroyTaskRequest::authorize()` | the administrator who manages the task is allowed to delete it. | Passed (1 assertion) | ✅ PASS |
| 2 | DestroyTaskRequest::authorize → it answers "not found" to an administrator who does not manage the task | `Http\Requests\Admin\DestroyTaskRequest::authorize()` | another administrator is refused with 404, so the task's existence is not revealed. | Passed (2 assertions) | ✅ PASS |
| 3 | DestroyTaskRequest::rules → it requires the confirmation box to be ticked | `Http\Requests\Admin\DestroyTaskRequest::rules()` | the request is refused with an error on "confirm_deletion" when the box is not ticked. | Passed in both data sets (2 assertions) | ✅ PASS |
| 4 | DestroyTaskRequest::rules → it accepts the values a ticked checkbox sends | `Http\Requests\Admin\DestroyTaskRequest::rules()` | a ticked box ("1", "on" or "yes") passes validation. | Passed in all 3 data sets (3 assertions) | ✅ PASS |
| 5 | DestroyTaskRequest::messages → it explains what to do when the box is not ticked | `Http\Requests\Admin\DestroyTaskRequest::messages()` | the message "Tick the box to confirm that you want to delete this task." | Passed (1 assertion) | ✅ PASS |
| 6 | DestroyTaskRequest::messages → it only has messages for fields that are validated | `Http\Requests\Admin\DestroyTaskRequest::messages()` | every custom message belongs to a field that has a rule, so none is silently unused. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Requests/Admin/StoreAdministratorRequestTest.php`

- **Test class:** `Tests\Feature\Http\Requests\Admin\StoreAdministratorRequestTest`
- **Application class:** `App\Http\Requests\Admin\StoreAdministratorRequest`
- **Run this file:** `php artisan test tests/Feature/Http/Requests/Admin/StoreAdministratorRequestTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | StoreAdministratorRequest::authorize → it lets the super administrator create an administrator | `Http\Requests\Admin\StoreAdministratorRequest::authorize()` | the super administrator may create administrator accounts. | Passed (1 assertion) | ✅ PASS |
| 2 | StoreAdministratorRequest::authorize → it refuses administrators and employees | `Http\Requests\Admin\StoreAdministratorRequest::authorize()` | an administrator or employee is refused with 403. | Passed in both data sets (4 assertions) | ✅ PASS |
| 3 | StoreAdministratorRequest::rules → it accepts a complete form | `Http\Requests\Admin\StoreAdministratorRequest::rules()` | a complete form with a strong, confirmed password passes. | Passed (1 assertion) | ✅ PASS |
| 4 | StoreAdministratorRequest::rules → it rejects a missing name, an invalid email and a weak password | `Http\Requests\Admin\StoreAdministratorRequest::rules()` | errors on name, email and password when they are missing, invalid or too weak. | Passed (3 assertions) | ✅ PASS |
| 5 | StoreAdministratorRequest::messages → it explains that the email address is already taken | `Http\Requests\Admin\StoreAdministratorRequest::messages()` | the message "An account with this email address already exists." | Passed (1 assertion) | ✅ PASS |
| 6 | StoreAdministratorRequest::messages → it only has messages for fields that are validated | `Http\Requests\Admin\StoreAdministratorRequest::messages()` | every custom message belongs to a field that has a rule. | Passed (1 assertion) | ✅ PASS |
| 7 | StoreAdministratorRequest::prepareForValidation (protected) → it trims the email address and stores it in lower case | `Http\Requests\Admin\StoreAdministratorRequest::prepareForValidation()` *(protected)* | "  Nusrat@Example.COM " is saved as "nusrat@example.com". | Passed (1 assertion) | ✅ PASS |
| 8 | StoreAdministratorRequest::prepareForValidation (protected) → it spots an existing address even when it is typed in capitals | `Http\Requests\Admin\StoreAdministratorRequest::prepareForValidation()` *(protected)* | "NUSRAT@example.com" is recognised as the existing "nusrat@example.com" and refused. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Requests/Admin/StoreEmployeeRequestTest.php`

- **Test class:** `Tests\Feature\Http\Requests\Admin\StoreEmployeeRequestTest`
- **Application class:** `App\Http\Requests\Admin\StoreEmployeeRequest`
- **Run this file:** `php artisan test tests/Feature/Http/Requests/Admin/StoreEmployeeRequestTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | StoreEmployeeRequest::authorize → it lets both administrator roles create employees | `Http\Requests\Admin\StoreEmployeeRequest::authorize()` | both administrator roles may create employees. | Passed in both data sets (2 assertions) | ✅ PASS |
| 2 | StoreEmployeeRequest::authorize → it refuses employees | `Http\Requests\Admin\StoreEmployeeRequest::authorize()` | an employee is refused with 403. | Passed (2 assertions) | ✅ PASS |
| 3 | StoreEmployeeRequest::rules → it accepts a complete form | `Http\Requests\Admin\StoreEmployeeRequest::rules()` | a complete form passes for an administrator. | Passed (1 assertion) | ✅ PASS |
| 4 | StoreEmployeeRequest::rules → it requires the account and the main profile fields | `Http\Requests\Admin\StoreEmployeeRequest::rules()` | name, email, password, designation and department are all reported as missing. | Passed (5 assertions) | ✅ PASS |
| 5 | StoreEmployeeRequest::profileRules (protected, via rules) → it checks the phone number, joining date and department | `Http\Requests\Admin\StoreEmployeeRequest::profileRules()` *(protected, via rules)* | a phone number with letters, a joining date in the future and an unknown department are refused. | Passed (3 assertions) | ✅ PASS |
| 6 | StoreEmployeeRequest::profileRules (protected, via rules) → it lets the super administrator choose only an active administrator as manager | `Http\Requests\Admin\StoreEmployeeRequest::profileRules()` *(protected, via rules)* | a super admin may choose an active administrator as manager, but not a deactivated one. | Passed (2 assertions) | ✅ PASS |
| 7 | StoreEmployeeRequest::messages → it explains which characters a phone number may contain | `Http\Requests\Admin\StoreEmployeeRequest::messages()` | "Use only digits, spaces and the characters + ( ) -." for a phone number with letters. | Passed (1 assertion) | ✅ PASS |
| 8 | StoreEmployeeRequest::messages → it tells an administrator that they always manage the employees they create | `Http\Requests\Admin\StoreEmployeeRequest::messages()` | an administrator who sends a manager gets "Employees you create are always managed by you." | Passed (1 assertion) | ✅ PASS |
| 9 | StoreEmployeeRequest::accountDetails → it returns the name, email and temporary password | `Http\Requests\Admin\StoreEmployeeRequest::accountDetails()` | exactly name, email and password, ready to create the account. | Passed (1 assertion) | ✅ PASS |
| 10 | StoreEmployeeRequest::accountDetails → it never includes fields that are not part of the account form | `Http\Requests\Admin\StoreEmployeeRequest::accountDetails()` | an extra "role" or "is_active" field sent with the form is not included. | Passed (2 assertions) | ✅ PASS |
| 11 | StoreEmployeeRequest::profileDetails → it returns the staff profile fields | `Http\Requests\Admin\StoreEmployeeRequest::profileDetails()` | designation, department, phone, joined_on and address, with the submitted values. | Passed (1 assertion) | ✅ PASS |
| 12 | StoreEmployeeRequest::profileDetails → it leaves the manager out of the profile details | `Http\Requests\Admin\StoreEmployeeRequest::profileDetails()` | the chosen manager is not part of the profile details (the controller decides it separately). | Passed (1 assertion) | ✅ PASS |
| 13 | StoreEmployeeRequest::prepareForValidation (protected) → it trims the email address and stores it in lower case | `Http\Requests\Admin\StoreEmployeeRequest::prepareForValidation()` *(protected)* | " Arif@Foundrio.TEST " becomes "arif@foundrio.test". | Passed (1 assertion) | ✅ PASS |
| 14 | StoreEmployeeRequest::prepareForValidation (protected) → it spots an existing address even when it is typed in capitals | `Http\Requests\Admin\StoreEmployeeRequest::prepareForValidation()` *(protected)* | "ARIF@foundrio.test" is recognised as an existing account and refused. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Requests/Admin/StoreFinancialTransactionRequestTest.php`

- **Test class:** `Tests\Feature\Http\Requests\Admin\StoreFinancialTransactionRequestTest`
- **Application class:** `App\Http\Requests\Admin\StoreFinancialTransactionRequest`
- **Run this file:** `php artisan test tests/Feature/Http/Requests/Admin/StoreFinancialTransactionRequestTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | StoreFinancialTransactionRequest::authorize → it lets the super administrator record a transaction | `Http\Requests\Admin\StoreFinancialTransactionRequest::authorize()` | the super administrator may record transactions. | Passed (1 assertion) | ✅ PASS |
| 2 | StoreFinancialTransactionRequest::authorize → it refuses administrators | `Http\Requests\Admin\StoreFinancialTransactionRequest::authorize()` | an administrator is refused with 403. | Passed (2 assertions) | ✅ PASS |
| 3 | StoreFinancialTransactionRequest::rules → it accepts a complete entry linked to a project | `Http\Requests\Admin\StoreFinancialTransactionRequest::rules()` | a complete entry linked to an existing project passes. | Passed (1 assertion) | ✅ PASS |
| 4 | StoreFinancialTransactionRequest::rules → it refuses a deleted project and an amount above the maximum | `Http\Requests\Admin\StoreFinancialTransactionRequest::rules()` | a deleted project cannot be linked, and the amount must not exceed 9,999,999,999,999.99. | Passed (2 assertions) | ✅ PASS |
| 5 | StoreFinancialTransactionRequest::after → it refuses a category that belongs to the other type | `Http\Requests\Admin\StoreFinancialTransactionRequest::after()` | revenue with an expense category ("materials") gets "Choose a category listed under Revenue." | Passed (1 assertion) | ✅ PASS |
| 6 | StoreFinancialTransactionRequest::after → it skips the category check when the type is already invalid | `Http\Requests\Admin\StoreFinancialTransactionRequest::after()` | when the type itself is invalid, only the type is reported, without a second category error. | Passed (2 assertions) | ✅ PASS |
| 7 | StoreFinancialTransactionRequest::messages → it explains what is wrong with the amount | `Http\Requests\Admin\StoreFinancialTransactionRequest::messages()` | "The amount must be greater than zero." and "Enter the amount with at most two decimal places." | Passed in both data sets (2 assertions) | ✅ PASS |
| 8 | StoreFinancialTransactionRequest::messages → it refuses a date in the future with a clear message | `Http\Requests\Admin\StoreFinancialTransactionRequest::messages()` | "The date cannot be in the future." for tomorrow's date. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Requests/Admin/StoreProjectRequestTest.php`

- **Test class:** `Tests\Feature\Http\Requests\Admin\StoreProjectRequestTest`
- **Application class:** `App\Http\Requests\Admin\StoreProjectRequest`
- **Run this file:** `php artisan test tests/Feature/Http/Requests/Admin/StoreProjectRequestTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | StoreProjectRequest::authorize → it lets administrators create projects | `Http\Requests\Admin\StoreProjectRequest::authorize()` | both administrator roles may create projects. | Passed in both data sets (2 assertions) | ✅ PASS |
| 2 | StoreProjectRequest::authorize → it refuses employees | `Http\Requests\Admin\StoreProjectRequest::authorize()` | an employee is refused with 403. | Passed (2 assertions) | ✅ PASS |
| 3 | StoreProjectRequest::rules → it accepts a complete form | `Http\Requests\Admin\StoreProjectRequest::rules()` | a complete form passes. | Passed (1 assertion) | ✅ PASS |
| 4 | StoreProjectRequest::rules → it refuses an unknown category or status and a negative budget | `Http\Requests\Admin\StoreProjectRequest::rules()` | an unknown category or status and a negative budget are refused. | Passed (3 assertions) | ✅ PASS |
| 5 | StoreProjectRequest::messages → it explains that the due date cannot come before the start date | `Http\Requests\Admin\StoreProjectRequest::messages()` | "The due date cannot be before the start date." | Passed (1 assertion) | ✅ PASS |
| 6 | StoreProjectRequest::messages → it tells an administrator that they always manage the projects they create | `Http\Requests\Admin\StoreProjectRequest::messages()` | an administrator who sends a manager gets "Projects you create are always managed by you." | Passed (1 assertion) | ✅ PASS |
| 7 | StoreProjectRequest::projectDetails → it returns the project fields from the form | `Http\Requests\Admin\StoreProjectRequest::projectDetails()` | the ten project fields with their submitted values. | Passed (2 assertions) | ✅ PASS |
| 8 | StoreProjectRequest::projectDetails → it leaves the team and the manager out | `Http\Requests\Admin\StoreProjectRequest::projectDetails()` | the team and the manager are not part of the project details. | Passed (2 assertions) | ✅ PASS |
| 9 | StoreProjectRequest::memberIds → it returns the chosen team members as integers | `Http\Requests\Admin\StoreProjectRequest::memberIds()` | the chosen team member ids, as whole numbers. | Passed (1 assertion) | ✅ PASS |
| 10 | StoreProjectRequest::memberIds → it returns an empty list when nobody was chosen | `Http\Requests\Admin\StoreProjectRequest::memberIds()` | an empty list when no team members were chosen. | Passed (1 assertion) | ✅ PASS |
| 11 | StoreProjectRequest::assignableEmployeeIds (protected, via rules) → it lets an administrator choose their own active employee | `Http\Requests\Admin\StoreProjectRequest::assignableEmployeeIds()` *(protected, via rules)* | an administrator may put their own active employee on the team. | Passed (1 assertion) | ✅ PASS |
| 12 | StoreProjectRequest::assignableEmployeeIds (protected, via rules) → it refuses another administrator's employee and a deactivated employee | `Http\Requests\Admin\StoreProjectRequest::assignableEmployeeIds()` *(protected, via rules)* | another administrator's employee or a deactivated employee gets "Choose team members from your own active employees." | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Http/Requests/Admin/StoreProjectUpdateRequestTest.php`

- **Test class:** `Tests\Feature\Http\Requests\Admin\StoreProjectUpdateRequestTest`
- **Application class:** `App\Http\Requests\Admin\StoreProjectUpdateRequest`
- **Run this file:** `php artisan test tests/Feature/Http/Requests/Admin/StoreProjectUpdateRequestTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | StoreProjectUpdateRequest::authorize → it lets the responsible administrator post an update | `Http\Requests\Admin\StoreProjectUpdateRequest::authorize()` | the administrator responsible for the project may post an update. | Passed (1 assertion) | ✅ PASS |
| 2 | StoreProjectUpdateRequest::authorize → it answers "not found" to another administrator | `Http\Requests\Admin\StoreProjectUpdateRequest::authorize()` | another administrator gets 404. | Passed (2 assertions) | ✅ PASS |
| 3 | StoreProjectUpdateRequest::rules → it accepts a note of up to 5000 characters | `Http\Requests\Admin\StoreProjectUpdateRequest::rules()` | a note of exactly 5000 characters passes. | Passed (1 assertion) | ✅ PASS |
| 4 | StoreProjectUpdateRequest::rules → it refuses a note longer than 5000 characters | `Http\Requests\Admin\StoreProjectUpdateRequest::rules()` | a note of 5001 characters fails on "body". | Passed (1 assertion) | ✅ PASS |
| 5 | StoreProjectUpdateRequest::messages → it asks for the update text when the note is empty | `Http\Requests\Admin\StoreProjectUpdateRequest::messages()` | the message "Write the update before posting it." for an empty note. | Passed (1 assertion) | ✅ PASS |
| 6 | StoreProjectUpdateRequest::messages → it only has messages for fields that are validated | `Http\Requests\Admin\StoreProjectUpdateRequest::messages()` | every custom message belongs to a field that has a rule. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Requests/Admin/StoreTaskRequestTest.php`

- **Test class:** `Tests\Feature\Http\Requests\Admin\StoreTaskRequestTest`
- **Application class:** `App\Http\Requests\Admin\StoreTaskRequest`
- **Run this file:** `php artisan test tests/Feature/Http/Requests/Admin/StoreTaskRequestTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | StoreTaskRequest::authorize → it lets administrators assign tasks | `Http\Requests\Admin\StoreTaskRequest::authorize()` | both administrator roles may assign tasks. | Passed in both data sets (2 assertions) | ✅ PASS |
| 2 | StoreTaskRequest::authorize → it refuses employees | `Http\Requests\Admin\StoreTaskRequest::authorize()` | an employee is refused with 403. | Passed (2 assertions) | ✅ PASS |
| 3 | StoreTaskRequest::rules → it accepts a complete form | `Http\Requests\Admin\StoreTaskRequest::rules()` | a complete form for the administrator's own employee passes. | Passed (1 assertion) | ✅ PASS |
| 4 | StoreTaskRequest::rules → it requires a title, a description and a known priority | `Http\Requests\Admin\StoreTaskRequest::rules()` | title, description and priority are required, and the priority must be a known one. | Passed (3 assertions) | ✅ PASS |
| 5 | StoreTaskRequest::assigneeRules (protected, via rules) → it requires at least one assignee | `Http\Requests\Admin\StoreTaskRequest::assigneeRules()` *(protected, via rules)* | no assignee gets "Choose at least one employee to assign the task to." | Passed (1 assertion) | ✅ PASS |
| 6 | StoreTaskRequest::assigneeRules (protected, via rules) → it refuses duplicates and more than twenty assignees | `Http\Requests\Admin\StoreTaskRequest::assigneeRules()` *(protected, via rules)* | the same employee twice gets "Each employee can be assigned only once.", and 21 assignees "at most 20 employees". | Passed (2 assertions) | ✅ PASS |
| 7 | StoreTaskRequest::deadlineRules (protected, via rules) → it accepts today but not a day in the past | `Http\Requests\Admin\StoreTaskRequest::deadlineRules()` *(protected, via rules)* | a deadline of today passes, but yesterday gets "The deadline cannot be in the past or before the start date." | Passed (2 assertions) | ✅ PASS |
| 8 | StoreTaskRequest::deadlineRules (protected, via rules) → it refuses a deadline before the start date | `Http\Requests\Admin\StoreTaskRequest::deadlineRules()` *(protected, via rules)* | a deadline before the chosen start date is refused. | Passed (1 assertion) | ✅ PASS |
| 9 | StoreTaskRequest::messages → it asks for one of the administrator's own projects | `Http\Requests\Admin\StoreTaskRequest::messages()` | a project the administrator cannot see gets "Choose one of your projects." | Passed (1 assertion) | ✅ PASS |
| 10 | StoreTaskRequest::messages → it only has messages for fields that are validated | `Http\Requests\Admin\StoreTaskRequest::messages()` | every custom message belongs to a field that has a rule. | Passed (7 assertions) | ✅ PASS |
| 11 | StoreTaskRequest::taskDetails → it returns the task fields ready to save | `Http\Requests\Admin\StoreTaskRequest::taskDetails()` | title, description, priority, start date and the deadline (as a date object). | Passed (3 assertions) | ✅ PASS |
| 12 | StoreTaskRequest::taskDetails → it ignores a status sent with the form | `Http\Requests\Admin\StoreTaskRequest::taskDetails()` | an extra "status" field sent with the form is not part of the details, so a new task cannot start as approved. | Passed (1 assertion) | ✅ PASS |
| 13 | StoreTaskRequest::deadline → it moves the deadline to the end of the chosen day | `Http\Requests\Admin\StoreTaskRequest::deadline()` | the chosen day at 23:59:59, so the whole day counts. | Passed (1 assertion) | ✅ PASS |
| 14 | StoreTaskRequest::deadline → it is still in the future late on the chosen day | `Http\Requests\Admin\StoreTaskRequest::deadline()` | the deadline is not overdue until the chosen day has ended. | Passed (1 assertion) | ✅ PASS |
| 15 | StoreTaskRequest::assignees → it returns the chosen employees in alphabetical order | `Http\Requests\Admin\StoreTaskRequest::assignees()` | the chosen employees, sorted by name. | Passed (1 assertion) | ✅ PASS |
| 16 | StoreTaskRequest::assignees → it returns only the employees that were chosen | `Http\Requests\Admin\StoreTaskRequest::assignees()` | exactly the employees chosen, nobody else. | Passed (1 assertion) | ✅ PASS |
| 17 | StoreTaskRequest::project → it returns the chosen project | `Http\Requests\Admin\StoreTaskRequest::project()` | the chosen project. | Passed (1 assertion) | ✅ PASS |
| 18 | StoreTaskRequest::project → it returns null when no project was chosen | `Http\Requests\Admin\StoreTaskRequest::project()` | null when the task is not linked to a project. | Passed (1 assertion) | ✅ PASS |
| 19 | StoreTaskRequest::visibleProjectIds (protected, via rules) → it lets an administrator choose a project they manage | `Http\Requests\Admin\StoreTaskRequest::visibleProjectIds()` *(protected, via rules)* | an administrator may link the task to a project they manage. | Passed (1 assertion) | ✅ PASS |
| 20 | StoreTaskRequest::visibleProjectIds (protected, via rules) → it lets the super administrator choose any project | `Http\Requests\Admin\StoreTaskRequest::visibleProjectIds()` *(protected, via rules)* | the super administrator may choose any project, including one managed by someone else. | Passed (1 assertion) | ✅ PASS |
| 21 | StoreTaskRequest::assignableEmployeeIds (protected, via rules) → it refuses another administrator's employee | `Http\Requests\Admin\StoreTaskRequest::assignableEmployeeIds()` *(protected, via rules)* | another administrator's employee gets "Choose only your own active employees." | Passed (1 assertion) | ✅ PASS |
| 22 | StoreTaskRequest::assignableEmployeeIds (protected, via rules) → it refuses a deactivated employee | `Http\Requests\Admin\StoreTaskRequest::assignableEmployeeIds()` *(protected, via rules)* | a deactivated employee, even the administrator's own, cannot be assigned. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Requests/Admin/UpdateAdministratorRequestTest.php`

- **Test class:** `Tests\Feature\Http\Requests\Admin\UpdateAdministratorRequestTest`
- **Application class:** `App\Http\Requests\Admin\UpdateAdministratorRequest`
- **Run this file:** `php artisan test tests/Feature/Http/Requests/Admin/UpdateAdministratorRequestTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | UpdateAdministratorRequest::authorize → it lets the super administrator edit an administrator | `Http\Requests\Admin\UpdateAdministratorRequest::authorize()` | the super administrator may edit an administrator account. | Passed (1 assertion) | ✅ PASS |
| 2 | UpdateAdministratorRequest::authorize → it refuses administrators, even for their own account | `Http\Requests\Admin\UpdateAdministratorRequest::authorize()` | an administrator cannot edit their own or another administrator's account (403). | Passed (2 assertions) | ✅ PASS |
| 3 | UpdateAdministratorRequest::rules → it lets the administrator keep their own email address without a password | `Http\Requests\Admin\UpdateAdministratorRequest::rules()` | keeping the same email address passes, and no password is asked for. | Passed (1 assertion) | ✅ PASS |
| 4 | UpdateAdministratorRequest::rules → it refuses an email address that belongs to another account | `Http\Requests\Admin\UpdateAdministratorRequest::rules()` | taking an address that belongs to another account is refused with the "already exists" message. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Requests/Admin/UpdateAdministratorStatusRequestTest.php`

- **Test class:** `Tests\Feature\Http\Requests\Admin\UpdateAdministratorStatusRequestTest`
- **Application class:** `App\Http\Requests\Admin\UpdateAdministratorStatusRequest`
- **Run this file:** `php artisan test tests/Feature/Http/Requests/Admin/UpdateAdministratorStatusRequestTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | UpdateAdministratorStatusRequest::authorize → it lets the super administrator change an administrator's status | `Http\Requests\Admin\UpdateAdministratorStatusRequest::authorize()` | the super administrator may change an administrator's status. | Passed (1 assertion) | ✅ PASS |
| 2 | UpdateAdministratorStatusRequest::authorize → it refuses another administrator | `Http\Requests\Admin\UpdateAdministratorStatusRequest::authorize()` | another administrator is refused with 403. | Passed (2 assertions) | ✅ PASS |
| 3 | UpdateAdministratorStatusRequest::rules → it accepts the on and off values a form or API sends | `Http\Requests\Admin\UpdateAdministratorStatusRequest::rules()` | "1" and "0" (from a form) and true and false (from JSON) are accepted as an on/off value. | Passed in all 4 data sets (4 assertions) | ✅ PASS |
| 4 | UpdateAdministratorStatusRequest::rules → it refuses a missing or unclear status | `Http\Requests\Admin\UpdateAdministratorStatusRequest::rules()` | a missing value or a word like "maybe" fails on "is_active". | Passed in both data sets (2 assertions) | ✅ PASS |

### `tests/Feature/Http/Requests/Admin/UpdateEmployeeRequestTest.php`

- **Test class:** `Tests\Feature\Http\Requests\Admin\UpdateEmployeeRequestTest`
- **Application class:** `App\Http\Requests\Admin\UpdateEmployeeRequest`
- **Run this file:** `php artisan test tests/Feature/Http/Requests/Admin/UpdateEmployeeRequestTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | UpdateEmployeeRequest::authorize → it lets the administrator who manages the employee edit them | `Http\Requests\Admin\UpdateEmployeeRequest::authorize()` | the employee's own manager may edit them. | Passed (1 assertion) | ✅ PASS |
| 2 | UpdateEmployeeRequest::authorize → it answers "not found" to an administrator who does not manage the employee | `Http\Requests\Admin\UpdateEmployeeRequest::authorize()` | another administrator gets 404. | Passed (2 assertions) | ✅ PASS |
| 3 | UpdateEmployeeRequest::rules → it lets the employee keep their own email address and asks for no password | `Http\Requests\Admin\UpdateEmployeeRequest::rules()` | keeping the same email address passes, and no password is needed. | Passed (1 assertion) | ✅ PASS |
| 4 | UpdateEmployeeRequest::rules → it refuses an email address that belongs to another account | `Http\Requests\Admin\UpdateEmployeeRequest::rules()` | an address that belongs to another account is refused. | Passed (1 assertion) | ✅ PASS |
| 5 | UpdateEmployeeRequest::accountDetails → it returns the name and email address | `Http\Requests\Admin\UpdateEmployeeRequest::accountDetails()` | only name and email are returned. | Passed (1 assertion) | ✅ PASS |
| 6 | UpdateEmployeeRequest::accountDetails → it never passes on a password, even if one is sent | `Http\Requests\Admin\UpdateEmployeeRequest::accountDetails()` | a password sent with the edit form is ignored, so editing never changes the password. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Requests/Admin/UpdateEmployeeStatusRequestTest.php`

- **Test class:** `Tests\Feature\Http\Requests\Admin\UpdateEmployeeStatusRequestTest`
- **Application class:** `App\Http\Requests\Admin\UpdateEmployeeStatusRequest`
- **Run this file:** `php artisan test tests/Feature/Http/Requests/Admin/UpdateEmployeeStatusRequestTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | UpdateEmployeeStatusRequest::authorize → it lets the administrator who manages the employee change their status | `Http\Requests\Admin\UpdateEmployeeStatusRequest::authorize()` | the employee's own manager may change their status. | Passed (1 assertion) | ✅ PASS |
| 2 | UpdateEmployeeStatusRequest::authorize → it answers "not found" to an administrator who does not manage the employee | `Http\Requests\Admin\UpdateEmployeeStatusRequest::authorize()` | another administrator gets 404, so the employee's existence is not revealed. | Passed (2 assertions) | ✅ PASS |
| 3 | UpdateEmployeeStatusRequest::rules → it accepts an on or off value | `Http\Requests\Admin\UpdateEmployeeStatusRequest::rules()` | true and false values pass. | Passed in all 4 data sets (4 assertions) | ✅ PASS |
| 4 | UpdateEmployeeStatusRequest::rules → it refuses a missing or unclear status | `Http\Requests\Admin\UpdateEmployeeStatusRequest::rules()` | a missing value or "yes please" fails on "is_active". | Passed in both data sets (2 assertions) | ✅ PASS |

### `tests/Feature/Http/Requests/Admin/UpdateProjectInquiryStatusRequestTest.php`

- **Test class:** `Tests\Feature\Http\Requests\Admin\UpdateProjectInquiryStatusRequestTest`
- **Application class:** `App\Http\Requests\Admin\UpdateProjectInquiryStatusRequest`
- **Run this file:** `php artisan test tests/Feature/Http/Requests/Admin/UpdateProjectInquiryStatusRequestTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | UpdateProjectInquiryStatusRequest::authorize → it lets administrators change the status | `Http\Requests\Admin\UpdateProjectInquiryStatusRequest::authorize()` | both administrator roles may change an inquiry's status. | Passed in both data sets (2 assertions) | ✅ PASS |
| 2 | UpdateProjectInquiryStatusRequest::authorize → it refuses employees | `Http\Requests\Admin\UpdateProjectInquiryStatusRequest::authorize()` | an employee is refused with 403. | Passed (2 assertions) | ✅ PASS |
| 3 | UpdateProjectInquiryStatusRequest::rules → it accepts every inquiry status | `Http\Requests\Admin\UpdateProjectInquiryStatusRequest::rules()` | each of the four inquiry statuses passes. | Passed in all 4 data sets (4 assertions) | ✅ PASS |
| 4 | UpdateProjectInquiryStatusRequest::rules → it refuses a status that does not exist | `Http\Requests\Admin\UpdateProjectInquiryStatusRequest::rules()` | a status that does not exist ("archived") fails on "status". | Passed (1 assertion) | ✅ PASS |
| 5 | UpdateProjectInquiryStatusRequest::messages → it asks for a status when none is chosen | `Http\Requests\Admin\UpdateProjectInquiryStatusRequest::messages()` | "Choose a status." when nothing is chosen. | Passed (1 assertion) | ✅ PASS |
| 6 | UpdateProjectInquiryStatusRequest::messages → it asks for one of the listed statuses when an unknown one is sent | `Http\Requests\Admin\UpdateProjectInquiryStatusRequest::messages()` | "Choose one of the listed statuses." for an unknown status. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Requests/Admin/UpdateProjectRequestTest.php`

- **Test class:** `Tests\Feature\Http\Requests\Admin\UpdateProjectRequestTest`
- **Application class:** `App\Http\Requests\Admin\UpdateProjectRequest`
- **Run this file:** `php artisan test tests/Feature/Http/Requests/Admin/UpdateProjectRequestTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | UpdateProjectRequest::authorize → it lets the responsible administrator edit the project | `Http\Requests\Admin\UpdateProjectRequest::authorize()` | the administrator responsible for the project may edit it. | Passed (1 assertion) | ✅ PASS |
| 2 | UpdateProjectRequest::authorize → it answers "not found" to another administrator | `Http\Requests\Admin\UpdateProjectRequest::authorize()` | another administrator gets 404. | Passed (2 assertions) | ✅ PASS |
| 3 | UpdateProjectRequest::assignableEmployeeIds (protected, via rules) → it keeps current team members, even ones who are no longer selectable | `Http\Requests\Admin\UpdateProjectRequest::assignableEmployeeIds()` *(protected, via rules)* | a team member who has since been deactivated may stay on the team when the project is saved. | Passed (1 assertion) | ✅ PASS |
| 4 | UpdateProjectRequest::assignableEmployeeIds (protected, via rules) → it still refuses to add a new deactivated employee | `Http\Requests\Admin\UpdateProjectRequest::assignableEmployeeIds()` *(protected, via rules)* | a deactivated employee who is not on the team yet cannot be added. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Requests/Admin/UpdateTaskAssignmentRequestTest.php`

- **Test class:** `Tests\Feature\Http\Requests\Admin\UpdateTaskAssignmentRequestTest`
- **Application class:** `App\Http\Requests\Admin\UpdateTaskAssignmentRequest`
- **Run this file:** `php artisan test tests/Feature/Http/Requests/Admin/UpdateTaskAssignmentRequestTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | UpdateTaskAssignmentRequest::rules → it validates only the assignees and the deadline | `Http\Requests\Admin\UpdateTaskAssignmentRequest::rules()` | assignees and deadline alone are enough; title, description and priority are not asked for. | Passed (1 assertion) | ✅ PASS |
| 2 | UpdateTaskAssignmentRequest::rules → it requires the assignees and the deadline | `Http\Requests\Admin\UpdateTaskAssignmentRequest::rules()` | without assignees or a deadline the request fails on both fields. | Passed (2 assertions) | ✅ PASS |
| 3 | UpdateTaskAssignmentRequest::deadlineRules (protected, via rules) → it refuses a deadline before the task's start date | `Http\Requests\Admin\UpdateTaskAssignmentRequest::deadlineRules()` *(protected, via rules)* | a new deadline before the task's stored start date is refused. | Passed (1 assertion) | ✅ PASS |
| 4 | UpdateTaskAssignmentRequest::deadlineRules (protected, via rules) → it accepts the task's unchanged past deadline | `Http\Requests\Admin\UpdateTaskAssignmentRequest::deadlineRules()` *(protected, via rules)* | an overdue task can be re-assigned while keeping its past deadline. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Requests/Admin/UpdateTaskRequestTest.php`

- **Test class:** `Tests\Feature\Http\Requests\Admin\UpdateTaskRequestTest`
- **Application class:** `App\Http\Requests\Admin\UpdateTaskRequest`
- **Run this file:** `php artisan test tests/Feature/Http/Requests/Admin/UpdateTaskRequestTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | UpdateTaskRequest::authorize → it lets the administrator who manages the task edit it | `Http\Requests\Admin\UpdateTaskRequest::authorize()` | the administrator who manages the task may edit it. | Passed (1 assertion) | ✅ PASS |
| 2 | UpdateTaskRequest::authorize → it answers "not found" to another administrator | `Http\Requests\Admin\UpdateTaskRequest::authorize()` | another administrator gets 404. | Passed (2 assertions) | ✅ PASS |
| 3 | UpdateTaskRequest::deadlineRules (protected, via rules) → it accepts an unchanged deadline even though it has passed | `Http\Requests\Admin\UpdateTaskRequest::deadlineRules()` *(protected, via rules)* | an overdue task can be saved with its past deadline unchanged (e.g. to fix a typo in the title). | Passed (1 assertion) | ✅ PASS |
| 4 | UpdateTaskRequest::deadlineRules (protected, via rules) → it still refuses a deadline before the start date | `Http\Requests\Admin\UpdateTaskRequest::deadlineRules()` *(protected, via rules)* | a deadline before the submitted start date is refused, even if the deadline itself did not change. | Passed (1 assertion) | ✅ PASS |
| 5 | UpdateTaskRequest::deadlineChanged (protected, via rules) → it treats a new past date as a change and refuses it | `Http\Requests\Admin\UpdateTaskRequest::deadlineChanged()` *(protected, via rules)* | moving the deadline to another past day counts as a change and is refused. | Passed (1 assertion) | ✅ PASS |
| 6 | UpdateTaskRequest::deadlineChanged (protected, via rules) → it accepts a change to a future date | `Http\Requests\Admin\UpdateTaskRequest::deadlineChanged()` *(protected, via rules)* | moving the deadline to a future day is a change that passes. | Passed (1 assertion) | ✅ PASS |
| 7 | UpdateTaskRequest::visibleProjectIds (protected, via rules) → it lets the task keep its current project | `Http\Requests\Admin\UpdateTaskRequest::visibleProjectIds()` *(protected, via rules)* | the task may keep its project even after that project was handed to another administrator. | Passed (1 assertion) | ✅ PASS |
| 8 | UpdateTaskRequest::visibleProjectIds (protected, via rules) → it refuses to move the task to another administrator's project | `Http\Requests\Admin\UpdateTaskRequest::visibleProjectIds()` *(protected, via rules)* | moving the task to a different project the administrator cannot see is refused. | Passed (1 assertion) | ✅ PASS |
| 9 | UpdateTaskRequest::assignableEmployeeIds (protected, via rules) → it lets a current assignee stay on the task after being deactivated | `Http\Requests\Admin\UpdateTaskRequest::assignableEmployeeIds()` *(protected, via rules)* | an assignee who has since been deactivated may stay on the task. | Passed (1 assertion) | ✅ PASS |
| 10 | UpdateTaskRequest::assignableEmployeeIds (protected, via rules) → it refuses to add a new deactivated employee | `Http\Requests\Admin\UpdateTaskRequest::assignableEmployeeIds()` *(protected, via rules)* | a deactivated employee who is not on the task yet cannot be added. | Passed (1 assertion) | ✅ PASS |
| 11 | UpdateTaskRequest::task (protected, via rules) → it compares the deadline with the task being edited | `Http\Requests\Admin\UpdateTaskRequest::task()` *(protected, via rules)* | the deadline is compared with the task in the address, so its own past deadline is accepted. | Passed (1 assertion) | ✅ PASS |
| 12 | UpdateTaskRequest::task (protected, via rules) → it treats another task's past deadline as a change for this task | `Http\Requests\Admin\UpdateTaskRequest::task()` *(protected, via rules)* | the same past deadline is refused for a different task whose deadline is in the future. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Requests/Auth/LoginRequestTest.php`

- **Test class:** `Tests\Feature\Http\Requests\Auth\LoginRequestTest`
- **Application class:** `App\Http\Requests\Auth\LoginRequest`
- **Run this file:** `php artisan test tests/Feature/Http/Requests/Auth/LoginRequestTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | LoginRequest::prepareForValidation (protected) → it always switches "remember me" off | `Http\Requests\Auth\LoginRequest::prepareForValidation()` *(protected)* | "remember me" is switched off even when the form sends remember=1. | Passed (1 assertion) | ✅ PASS |
| 2 | LoginRequest::prepareForValidation (protected) → it adds remember=false when the form leaves it out | `Http\Requests\Auth\LoginRequest::prepareForValidation()` *(protected)* | remember is false when the form does not send it at all. | Passed (1 assertion) | ✅ PASS |
| 3 | LoginRequest::rules → it accepts an email address and a password | `Http\Requests\Auth\LoginRequest::rules()` | a valid email address and a password pass. | Passed (1 assertion) | ✅ PASS |
| 4 | LoginRequest::rules → it refuses an email address or password longer than 255 characters | `Http\Requests\Auth\LoginRequest::rules()` | an email over 255 characters and a password over 255 characters are refused. | Passed (2 assertions) | ✅ PASS |
| 5 | LoginRequest::messages → it asks for the email address and password when they are missing | `Http\Requests\Auth\LoginRequest::messages()` | "Enter your email address." and "Enter your password." for an empty form. | Passed (2 assertions) | ✅ PASS |
| 6 | LoginRequest::messages → it asks for a valid email address | `Http\Requests\Auth\LoginRequest::messages()` | "Enter a valid email address." when the email has no @. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Requests/StoreProjectInquiryRequestTest.php`

- **Test class:** `Tests\Feature\Http\Requests\StoreProjectInquiryRequestTest`
- **Application class:** `App\Http\Requests\StoreProjectInquiryRequest`
- **Run this file:** `php artisan test tests/Feature/Http/Requests/StoreProjectInquiryRequestTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | StoreProjectInquiryRequest::authorize → it lets a visitor who is not signed in send an inquiry | `Http\Requests\StoreProjectInquiryRequest::authorize()` | a visitor who is not signed in may send an inquiry. | Passed (1 assertion) | ✅ PASS |
| 2 | StoreProjectInquiryRequest::authorize → it also lets a signed-in user send an inquiry | `Http\Requests\StoreProjectInquiryRequest::authorize()` | a signed-in staff member may also send one. | Passed (1 assertion) | ✅ PASS |
| 3 | StoreProjectInquiryRequest::rules → it requires a phone number only when the visitor wants a call | `Http\Requests\StoreProjectInquiryRequest::rules()` | choosing "phone" as the contact method makes the phone number required. | Passed (2 assertions) | ✅ PASS |
| 4 | StoreProjectInquiryRequest::rules → it accepts a start date from today onwards only | `Http\Requests\StoreProjectInquiryRequest::rules()` | an expected start date of today passes, yesterday is refused. | Passed (2 assertions) | ✅ PASS |
| 5 | StoreProjectInquiryRequest::attributes → it uses friendly field names in the standard messages | `Http\Requests\StoreProjectInquiryRequest::attributes()` | Laravel's built-in messages use the friendly name, e.g. "The company or organization field must not be greater than 150 characters." | Passed (1 assertion) | ✅ PASS |
| 6 | StoreProjectInquiryRequest::attributes → it names every field the form validates | `Http\Requests\StoreProjectInquiryRequest::attributes()` | every field in the form has a friendly name. | Passed (1 assertion) | ✅ PASS |
| 7 | StoreProjectInquiryRequest::messages → it explains why a phone number is needed | `Http\Requests\StoreProjectInquiryRequest::messages()` | "Enter a phone number so we can call you, or choose email instead." | Passed (1 assertion) | ✅ PASS |
| 8 | StoreProjectInquiryRequest::messages → it explains what is wrong with the start date and phone number | `Http\Requests\StoreProjectInquiryRequest::messages()` | "The expected start date cannot be in the past." and "Enter a valid phone number using digits, spaces, dashes or brackets." | Passed (2 assertions) | ✅ PASS |
| 9 | StoreProjectInquiryRequest::getRedirectUrl (protected) → it sends the visitor back to the form section when something is wrong | `Http\Requests\StoreProjectInquiryRequest::getRedirectUrl()` *(protected)* | after a mistake the visitor is sent back to the form section: /start-a-project#inquiry-form. | Passed (1 assertion) | ✅ PASS |
| 10 | StoreProjectInquiryRequest::getRedirectUrl (protected) → it uses the form section for any validation error | `Http\Requests\StoreProjectInquiryRequest::getRedirectUrl()` *(protected)* | the same form-section address is used for every kind of mistake. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Requests/Workspace/StoreTaskCommentRequestTest.php`

- **Test class:** `Tests\Feature\Http\Requests\Workspace\StoreTaskCommentRequestTest`
- **Application class:** `App\Http\Requests\Workspace\StoreTaskCommentRequest`
- **Run this file:** `php artisan test tests/Feature/Http/Requests/Workspace/StoreTaskCommentRequestTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | StoreTaskCommentRequest::authorize → it lets the assigned employee comment | `Http\Requests\Workspace\StoreTaskCommentRequest::authorize()` | the assigned employee may comment. | Passed (1 assertion) | ✅ PASS |
| 2 | StoreTaskCommentRequest::authorize → it answers "not found" to a colleague who is not assigned | `Http\Requests\Workspace\StoreTaskCommentRequest::authorize()` | a colleague who is not assigned gets 404. | Passed (2 assertions) | ✅ PASS |
| 3 | StoreTaskCommentRequest::rules → it accepts a comment of up to 2000 characters | `Http\Requests\Workspace\StoreTaskCommentRequest::rules()` | a comment of 2000 characters passes. | Passed (1 assertion) | ✅ PASS |
| 4 | StoreTaskCommentRequest::rules → it refuses a comment longer than 2000 characters | `Http\Requests\Workspace\StoreTaskCommentRequest::rules()` | a comment of 2001 characters fails on "body". | Passed (1 assertion) | ✅ PASS |
| 5 | StoreTaskCommentRequest::messages → it asks for text when the comment is empty | `Http\Requests\Workspace\StoreTaskCommentRequest::messages()` | "Write a comment before posting it." for an empty comment. | Passed (1 assertion) | ✅ PASS |
| 6 | StoreTaskCommentRequest::messages → it only has messages for fields that are validated | `Http\Requests\Workspace\StoreTaskCommentRequest::messages()` | every custom message belongs to a field that has a rule. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Requests/Workspace/StoreTaskUpdateRequestTest.php`

- **Test class:** `Tests\Feature\Http\Requests\Workspace\StoreTaskUpdateRequestTest`
- **Application class:** `App\Http\Requests\Workspace\StoreTaskUpdateRequest`
- **Run this file:** `php artisan test tests/Feature/Http/Requests/Workspace/StoreTaskUpdateRequestTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | StoreTaskUpdateRequest::authorize → it lets the assigned employee post an update | `Http\Requests\Workspace\StoreTaskUpdateRequest::authorize()` | the assigned employee may post a work update. | Passed (1 assertion) | ✅ PASS |
| 2 | StoreTaskUpdateRequest::authorize → it answers "not found" to a colleague who is not assigned | `Http\Requests\Workspace\StoreTaskUpdateRequest::authorize()` | a colleague who is not assigned gets 404. | Passed (2 assertions) | ✅ PASS |
| 3 | StoreTaskUpdateRequest::rules → it accepts files without notes | `Http\Requests\Workspace\StoreTaskUpdateRequest::rules()` | files alone (without notes) are enough. | Passed (1 assertion) | ✅ PASS |
| 4 | StoreTaskUpdateRequest::rules → it refuses programs and files larger than 10 MB | `Http\Requests\Workspace\StoreTaskUpdateRequest::rules()` | an .exe file and a file over 10 MB are both refused. | Passed (2 assertions) | ✅ PASS |
| 5 | StoreTaskUpdateRequest::messages → it asks for notes or a file when the update is empty | `Http\Requests\Workspace\StoreTaskUpdateRequest::messages()` | "Describe your progress or attach at least one file." when both are missing. | Passed (1 assertion) | ✅ PASS |
| 6 | StoreTaskUpdateRequest::messages → it explains the five-file limit | `Http\Requests\Workspace\StoreTaskUpdateRequest::messages()` | six files get "Attach at most 5 files at a time." | Passed (1 assertion) | ✅ PASS |
| 7 | StoreTaskUpdateRequest::uploads → it returns the uploaded files as a list | `Http\Requests\Workspace\StoreTaskUpdateRequest::uploads()` | the uploaded files as a simple list, in the order they were attached. | Passed (1 assertion) | ✅ PASS |
| 8 | StoreTaskUpdateRequest::uploads → it returns an empty list when no files were attached | `Http\Requests\Workspace\StoreTaskUpdateRequest::uploads()` | an empty list when only notes were sent. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Requests/Workspace/UpdateProfileRequestTest.php`

- **Test class:** `Tests\Feature\Http\Requests\Workspace\UpdateProfileRequestTest`
- **Application class:** `App\Http\Requests\Workspace\UpdateProfileRequest`
- **Run this file:** `php artisan test tests/Feature/Http/Requests/Workspace/UpdateProfileRequestTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | UpdateProfileRequest::authorize → it lets every staff member edit their profile | `Http\Requests\Workspace\UpdateProfileRequest::authorize()` | every staff role may edit their own profile. | Passed in all 3 data sets (3 assertions) | ✅ PASS |
| 2 | UpdateProfileRequest::authorize → it refuses accounts without a staff role and guests | `Http\Requests\Workspace\UpdateProfileRequest::authorize()` | an account with the retired User role, or a guest, is refused with 403. | Passed (2 assertions) | ✅ PASS |
| 3 | UpdateProfileRequest::rules → it accepts a name and contact details | `Http\Requests\Workspace\UpdateProfileRequest::rules()` | a name with phone, address and a short bio passes. | Passed (1 assertion) | ✅ PASS |
| 4 | UpdateProfileRequest::rules → it requires a name and limits the bio to 1000 characters | `Http\Requests\Workspace\UpdateProfileRequest::rules()` | an empty name and a bio over 1000 characters are refused. | Passed (2 assertions) | ✅ PASS |
| 5 | UpdateProfileRequest::messages → it explains which characters a phone number may contain | `Http\Requests\Workspace\UpdateProfileRequest::messages()` | "Use only digits, spaces and the characters + ( ) -." for a phone number with letters. | Passed (1 assertion) | ✅ PASS |
| 6 | UpdateProfileRequest::messages → it only has messages for fields that are validated | `Http\Requests\Workspace\UpdateProfileRequest::messages()` | every custom message belongs to a field that has a rule. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Requests/Workspace/UpdateTaskStatusRequestTest.php`

- **Test class:** `Tests\Feature\Http\Requests\Workspace\UpdateTaskStatusRequestTest`
- **Application class:** `App\Http\Requests\Workspace\UpdateTaskStatusRequest`
- **Run this file:** `php artisan test tests/Feature/Http/Requests/Workspace/UpdateTaskStatusRequestTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | UpdateTaskStatusRequest::authorize → it lets the assignee change the status of an open task | `Http\Requests\Workspace\UpdateTaskStatusRequest::authorize()` | the assigned employee may change the status of an open task. | Passed (1 assertion) | ✅ PASS |
| 2 | UpdateTaskStatusRequest::authorize → it refuses the assignee once the task is approved | `Http\Requests\Workspace\UpdateTaskStatusRequest::authorize()` | the assignee is refused (403) once the task has been approved. | Passed (2 assertions) | ✅ PASS |
| 3 | UpdateTaskStatusRequest::rules → it accepts a known status | `Http\Requests\Workspace\UpdateTaskStatusRequest::rules()` | a known status the employee may choose passes. | Passed (1 assertion) | ✅ PASS |
| 4 | UpdateTaskStatusRequest::rules → it refuses a status that does not exist | `Http\Requests\Workspace\UpdateTaskStatusRequest::rules()` | a status that does not exist ("paused") fails on "status". | Passed (1 assertion) | ✅ PASS |
| 5 | UpdateTaskStatusRequest::after → it refuses a move the user's role does not allow | `Http\Requests\Workspace\UpdateTaskStatusRequest::after()` | an employee choosing Approved gets "You cannot move this task to Approved." | Passed (1 assertion) | ✅ PASS |
| 6 | UpdateTaskStatusRequest::after → it says so when the task already has that status | `Http\Requests\Workspace\UpdateTaskStatusRequest::after()` | choosing the status the task already has gets "The task is already In Progress." | Passed (1 assertion) | ✅ PASS |
| 7 | UpdateTaskStatusRequest::messages → it asks for a status when none is chosen | `Http\Requests\Workspace\UpdateTaskStatusRequest::messages()` | "Choose a status." when none is sent. | Passed (1 assertion) | ✅ PASS |
| 8 | UpdateTaskStatusRequest::messages → it asks for one of the listed statuses | `Http\Requests\Workspace\UpdateTaskStatusRequest::messages()` | "Choose one of the listed statuses." for an unknown status. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Providers/AppServiceProviderTest.php`

- **Test class:** `Tests\Feature\Providers\AppServiceProviderTest`
- **Application class:** `App\Providers\AppServiceProvider`
- **Run this file:** `php artisan test tests/Feature/Providers/AppServiceProviderTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | AppServiceProvider::configureRouteBindings (private) → it only accepts numeric ids in addresses | `Providers\AppServiceProvider::configureRouteBindings()` *(private)* | an address with letters instead of an id (/admin/tasks/abc) is "404 Not Found". | Passed (1 assertion) | ✅ PASS |
| 2 | AppServiceProvider::configureRouteBindings (private) → it only finds the kind of record each page is for | `Providers\AppServiceProvider::configureRouteBindings()` *(private)* | an administrator's id on an employee page, and a contact message on an inquiry page, are both "404 Not Found". | Passed (2 assertions) | ✅ PASS |
| 3 | AppServiceProvider::configureGates (private) → it opens each panel to active accounts of the right role | `Providers\AppServiceProvider::configureGates()` *(private)* | the admin panel opens for active administrators only; the employee panel for active employees only. | Passed (5 assertions) | ✅ PASS |
| 4 | AppServiceProvider::configureGates (private) → it keeps finances and the audit log for the super administrator | `Providers\AppServiceProvider::configureGates()` *(private)* | company finances and the audit log are for the super administrator only; reports and website content for both administrator roles. | Passed (7 assertions) | ✅ PASS |
| 5 | AppServiceProvider::configureRateLimiting (private) → it limits the public inquiry form per IP address | `Providers\AppServiceProvider::configureRateLimiting()` *(private)* | the public inquiry form allows 3 a minute and 10 an hour, counted per IP address. | Passed (3 assertions) | ✅ PASS |
| 6 | AppServiceProvider::configureRateLimiting (private) → it counts API calls, uploads and comments per signed-in user | `Providers\AppServiceProvider::configureRateLimiting()` *(private)* | API calls (60), uploads (20) and comments (15) per minute are counted per user when signed in, per IP otherwise. | Passed (5 assertions) | ✅ PASS |

### `tests/Feature/Providers/FortifyServiceProviderTest.php`

- **Test class:** `Tests\Feature\Providers\FortifyServiceProviderTest`
- **Application class:** `App\Providers\FortifyServiceProvider`
- **Run this file:** `php artisan test tests/Feature/Providers/FortifyServiceProviderTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | FortifyServiceProvider::lockedOutResponse (private, via the "login" rate limiter) → it sends a browser back to the sign-in form with the reason and audits it | `Providers\FortifyServiceProvider::lockedOutResponse()` *(private, via the "login" rate limiter)* | a browser is sent back to /admin/login with "Too many login attempts. Please try again in 90 seconds.", the email is kept in the form, the password is not, and the lockout is announced for the audit log. | Passed (5 assertions) | ✅ PASS |
| 2 | FortifyServiceProvider::lockedOutResponse (private, via the "login" rate limiter) → it answers a JSON client with 429 and how long to wait | `Providers\FortifyServiceProvider::lockedOutResponse()` *(private, via the "login" rate limiter)* | a JSON client gets 429 with the message on "email" and a Retry-After header of 90. | Passed (3 assertions) | ✅ PASS |

### `tests/Feature/Services/CompanyMetricsFinanceTest.php`

- **Test class:** `Tests\Feature\Services\CompanyMetricsFinanceTest`
- **Application class:** `App\Services\CompanyMetrics`
- **Run this file:** `php artisan test tests/Feature/Services/CompanyMetricsFinanceTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | CompanyMetrics::financialSummary → it adds up revenue and expenses separately | `Services\CompanyMetrics::financialSummary()` | three revenue entries and two expense entries add up to revenue "6000.00", expenses "1500.00", balance "4500.00". | Passed (1 assertion) | ✅ PASS |
| 2 | CompanyMetrics::financialSummary → it leaves voided entries out of the totals | `Services\CompanyMetrics::financialSummary()` | a voided (deleted) entry no longer counts in the totals. | Passed (1 assertion) | ✅ PASS |
| 3 | CompanyMetrics::monthlyFinancials → it lists every month in the period, oldest first, including empty ones | `Services\CompanyMetrics::monthlyFinancials()` | six months, oldest first, ending with the current month, labelled like "Nov ’26", with empty months at zero. | Passed (2 assertions) | ✅ PASS |
| 4 | CompanyMetrics::monthlyFinancials → it adds up each month and ignores entries before the period | `Services\CompanyMetrics::monthlyFinancials()` | October shows revenue 1000, expenses 300, net 700; an entry from before the period is ignored. | Passed (7 assertions) | ✅ PASS |
| 5 | CompanyMetrics::totalsByCategory → it totals each category of the type, largest first | `Services\CompanyMetrics::totalsByCategory()` | expense categories largest first: materials 800, then salaries 500. | Passed (1 assertion) | ✅ PASS |
| 6 | CompanyMetrics::totalsByCategory → it ignores the other type and is empty when there is nothing to show | `Services\CompanyMetrics::totalsByCategory()` | revenue entries do not appear in the expense totals; with no expenses the list is empty. | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Services/EmployeeAccountsTest.php`

- **Test class:** `Tests\Feature\Services\EmployeeAccountsTest`
- **Application class:** `App\Services\EmployeeAccounts`
- **Run this file:** `php artisan test tests/Feature/Services/EmployeeAccountsTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | EmployeeAccounts::create → it creates an active employee with a temporary password, a staff code and the administrator as manager | `Services\EmployeeAccounts::create()` | an active Employee who must change the temporary password, with staff code FDR-#### from their id, managed by the administrator; audited with their email. | Passed (6 assertions) | ✅ PASS |
| 2 | EmployeeAccounts::create → it uses the chosen manager only when the super administrator creates the account | `Services\EmployeeAccounts::create()` | the super administrator's chosen manager is used, but an administrator always becomes the manager, whatever id is passed. | Passed (2 assertions) | ✅ PASS |
| 3 | EmployeeAccounts::update → it never changes the password and ignores a new manager chosen by an administrator | `Services\EmployeeAccounts::update()` | the name changes, the password stays the same, and an administrator cannot move the employee to another manager. | Passed (4 assertions) | ✅ PASS |
| 4 | EmployeeAccounts::update → it creates a missing staff profile with a staff code | `Services\EmployeeAccounts::update()` | an employee who had no staff profile gets one, with a staff code, the first time they are edited; audited as EmployeeUpdated. | Passed (3 assertions) | ✅ PASS |
| 5 | EmployeeAccounts::setActive → it deactivates the account and audits it | `Services\EmployeeAccounts::setActive()` | deactivating returns true, saves is_active = false and logs "Deactivated employee account of …". | Passed (3 assertions) | ✅ PASS |
| 6 | EmployeeAccounts::setActive → it does nothing when the account already has that status | `Services\EmployeeAccounts::setActive()` | setting the status the account already has returns false and writes no audit entry. | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Services/TaskWorkflowActionsTest.php`

- **Test class:** `Tests\Feature\Services\TaskWorkflowActionsTest`
- **Application class:** `App\Services\TaskWorkflow`
- **Run this file:** `php artisan test tests/Feature/Services/TaskWorkflowActionsTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | TaskWorkflow::create → it creates a pending task for the project and audits it | `Services\TaskWorkflow::create()` | the new task is Pending, created by the administrator, linked to the project, and audited as "Created task T-… “Inspect the formwork”". | Passed (4 assertions) | ✅ PASS |
| 2 | TaskWorkflow::create → it refuses details that try to set the status of a new task | `Services\TaskWorkflow::create()` | details that try to set the status ("approved") are refused outright (status is not a fillable field and the app runs models in strict mode outside production), and no task is created. | Passed (2 assertions) | ✅ PASS |
| 3 | TaskWorkflow::update → it saves the new details and audits who changed them | `Services\TaskWorkflow::update()` | the new title is saved and the audit entry reads "Updated task T-… “Inspect the scaffolding”" by the acting administrator. | Passed (3 assertions) | ✅ PASS |
| 4 | TaskWorkflow::update → it can take a task out of its project | `Services\TaskWorkflow::update()` | passing no project takes the task out of its project. | Passed (1 assertion) | ✅ PASS |
| 5 | TaskWorkflow::assign → it records a moved deadline together with the previous one | `Services\TaskWorkflow::assign()` | a new deadline is saved and audited as "Moved the deadline of task T-… to 5 Dec 2030", keeping the previous deadline in the entry. | Passed (3 assertions) | ✅ PASS |
| 6 | TaskWorkflow::assign → it writes no deadline entry when the deadline stays the same | `Services\TaskWorkflow::assign()` | re-assigning with the same deadline writes no deadline entry. | Passed (2 assertions) | ✅ PASS |
| 7 | TaskWorkflow::unassign → it takes only that employee off the task | `Services\TaskWorkflow::unassign()` | taking one of two employees off the task leaves exactly the other one assigned. | Passed (1 assertion) | ✅ PASS |
| 8 | TaskWorkflow::unassign → it never leaves a task without an assignee | `Services\TaskWorkflow::unassign()` | removing the only assignee fails with "A task needs at least one assigned employee. Assign someone else first." and they stay assigned. | Passed (3 assertions) | ✅ PASS |
| 9 | TaskWorkflow::delete → it hides the task but keeps it on record | `Services\TaskWorkflow::delete()` | the task is soft-deleted: hidden from normal lists but still stored, and audited as "Deleted task T-… “…”". | Passed (3 assertions) | ✅ PASS |
| 10 | TaskWorkflow::delete → it keeps the task's history in the audit log | `Services\TaskWorkflow::delete()` | the task's earlier history stays in the audit log after it is deleted. | Passed (2 assertions) | ✅ PASS |
| 11 | TaskWorkflow::changeStatus → it refuses a move the actor's role does not allow | `Services\TaskWorkflow::changeStatus()` | an employee approving their own work throws "A Employee cannot move a task from Completed to Approved." and nothing changes. | Passed (3 assertions) | ✅ PASS |
| 12 | TaskWorkflow::changeStatus → it audits the move and notifies the other people involved | `Services\TaskWorkflow::changeStatus()` | the audit entry stores from "pending" to "in_progress", and the administrator (not the employee who acted) is notified. | Passed (3 assertions) | ✅ PASS |
| 13 | TaskWorkflow::changeStatus → it keeps the first start time when work is started again | `Services\TaskWorkflow::changeStatus()` | starting work a second time keeps the time it was first started. | Passed (1 assertion) | ✅ PASS |
| 14 | TaskWorkflow::postUpdate → it saves the update with its files, audits it and notifies the administrator | `Services\TaskWorkflow::postUpdate()` | the work update and its 2 files are saved, audited as "Posted a work update on task T-… with 2 files", and the administrator is notified. | Passed (4 assertions) | ✅ PASS |
| 15 | TaskWorkflow::postUpdate → it removes already stored files when saving the update fails | `Services\TaskWorkflow::postUpdate()` | if storing the second file fails, the first stored file is removed and no update or attachment is saved. | Passed (5 assertions) | ✅ PASS |
| 16 | TaskWorkflow::comment → it saves the comment and audits it | `Services\TaskWorkflow::comment()` | the comment is saved for the task and author, and audited with its comment id. | Passed (4 assertions) | ✅ PASS |
| 17 | TaskWorkflow::comment → it notifies the people involved except the author | `Services\TaskWorkflow::comment()` | the administrator who created the task is notified, the author is not. | Passed (2 assertions) | ✅ PASS |
| 18 | TaskWorkflow::peopleInvolved (private, via comment) → it includes every assignee apart from the person acting | `Services\TaskWorkflow::peopleInvolved()` *(private, via comment)* | when the administrator comments, every other assignee is notified once. | Passed (3 assertions) | ✅ PASS |
| 19 | TaskWorkflow::peopleInvolved (private, via comment) → it leaves deactivated accounts out | `Services\TaskWorkflow::peopleInvolved()` *(private, via comment)* | a deactivated assignee is left out of the notifications. | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/View/Components/PictureTest.php`

- **Test class:** `Tests\Feature\View\Components\PictureTest`
- **Application class:** `App\View\Components\Picture`
- **Run this file:** `php artisan test tests/Feature/View/Components/PictureTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | Picture::__construct → it reads the sizes, fallback and dimensions of a known image | `View\Components\Picture::__construct()` | a known image gets a WebP srcset for every width, a JPEG fallback and its real width and height. | Passed (4 assertions) | ✅ PASS |
| 2 | Picture::__construct → it leaves everything empty for an image that is not in the manifest | `View\Components\Picture::__construct()` | an unknown image leaves every image property empty instead of failing. | Passed (1 assertion) | ✅ PASS |
| 3 | Picture::shouldRender → it renders a known image | `View\Components\Picture::shouldRender()` | true for an image in the manifest. | Passed (1 assertion) | ✅ PASS |
| 4 | Picture::shouldRender → it renders nothing at all for an unknown image | `View\Components\Picture::shouldRender()` | false for an unknown image, so the page shows nothing rather than a broken image. | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/View/Components/Site/SeoTest.php`

- **Test class:** `Tests\Feature\View\Components\Site\SeoTest`
- **Application class:** `App\View\Components\Site\Seo`
- **Run this file:** `php artisan test tests/Feature/View/Components/Site/SeoTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | Seo::__construct → it falls back to the current address and the default preview image | `View\Components\Site\Seo::__construct()` | without arguments the canonical link is the current address and the image is the default preview JPEG. | Passed (2 assertions) | ✅ PASS |
| 2 | Seo::__construct → it keeps a canonical link and image chosen by the page | `View\Components\Site\Seo::__construct()` | a canonical link and image given by the page are used as they are. | Passed (2 assertions) | ✅ PASS |
| 3 | Seo::structuredData → it describes the company for search engines | `View\Components\Site\Seo::structuredData()` | Organization JSON with the legal name, phone, first email, a Dhaka address and the Facebook page. | Passed (14 assertions) | ✅ PASS |
| 4 | Seo::structuredData → it cannot break out of its script tag and leaves out missing details | `View\Components\Site\Seo::structuredData()` | a company name containing "</script>" appears in the output only in escaped form (the raw tag is absent, yet decoding gives the name back), and a missing Facebook page leaves "sameAs" out. | Passed (3 assertions) | ✅ PASS |

### `tests/Feature/View/Components/Workspace/SidebarTest.php`

- **Test class:** `Tests\Feature\View\Components\Workspace\SidebarTest`
- **Application class:** `App\View\Components\Workspace\Sidebar`
- **Run this file:** `php artisan test tests/Feature/View/Components/Workspace/SidebarTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | Sidebar::__construct → it uses the unread count the layout already counted | `View\Components\Workspace\Sidebar::__construct()` | when the layout passes the unread count (5), the sidebar uses it instead of counting again. | Passed (2 assertions) | ✅ PASS |
| 2 | Sidebar::__construct → it counts the unread notifications itself when no count is given | `View\Components\Workspace\Sidebar::__construct()` | without a count, it counts the user's own unread notifications (2). | Passed (1 assertion) | ✅ PASS |
| 3 | Sidebar::sectionsFor (private, via the constructor) → it shows an employee only their own work and account | `View\Components\Workspace\Sidebar::sectionsFor()` *(private, via the constructor)* | an employee sees "My work" and "Account" only, and no admin page at all. | Passed (2 assertions) | ✅ PASS |
| 4 | Sidebar::sectionsFor (private, via the constructor) → it shows company-wide pages to the super administrator only | `View\Components\Workspace\Sidebar::sectionsFor()` *(private, via the constructor)* | only the super administrator sees Finance, the Activity log and the Administrators list; an administrator sees "My employees". | Passed (7 assertions) | ✅ PASS |
| 5 | Sidebar::unreadInquiries (private, via the constructor) → it counts only project inquiries nobody has opened yet | `View\Components\Workspace\Sidebar::unreadInquiries()` *(private, via the constructor)* | the badge counts only unread project inquiries (2), not read ones or contact messages. | Passed (1 assertion) | ✅ PASS |
| 6 | Sidebar::unreadInquiries (private, via the constructor) → it shows zero when every inquiry has been read | `View\Components\Workspace\Sidebar::unreadInquiries()` *(private, via the constructor)* | 0 when every inquiry has been opened. | Passed (1 assertion) | ✅ PASS |
| 7 | Sidebar::homeRoute → it links administrators to the admin dashboard | `View\Components\Workspace\Sidebar::homeRoute()` | the logo links an administrator to "admin.dashboard". | Passed in both data sets (2 assertions) | ✅ PASS |
| 8 | Sidebar::homeRoute → it links employees to their own dashboard | `View\Components\Workspace\Sidebar::homeRoute()` | the logo links an employee to "employee.dashboard". | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/View/Components/Workspace/TopbarTest.php`

- **Test class:** `Tests\Feature\View\Components\Workspace\TopbarTest`
- **Application class:** `App\View\Components\Workspace\Topbar`
- **Run this file:** `php artisan test tests/Feature/View/Components/Workspace/TopbarTest.php`

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | Topbar::__construct → it keeps the title and the unread count from the layout | `View\Components\Workspace\Topbar::__construct()` | the page title and the unread count passed in by the layout (3) are used as given. | Passed (2 assertions) | ✅ PASS |
| 2 | Topbar::__construct → it counts only the user's own unread notifications when no count is given | `View\Components\Workspace\Topbar::__construct()` | without a count, only the user's own unread notifications are counted (1, not the colleague's). | Passed (1 assertion) | ✅ PASS |
| 3 | Topbar::homeRoute → it links the super administrator to the admin dashboard | `View\Components\Workspace\Topbar::homeRoute()` | "admin.dashboard" for the super administrator. | Passed (1 assertion) | ✅ PASS |
| 4 | Topbar::homeRoute → it links an employee to the employee dashboard | `View\Components\Workspace\Topbar::homeRoute()` | "employee.dashboard" for an employee. | Passed (1 assertion) | ✅ PASS |
| 5 | Topbar::panelName → it names the admin panel for administrators | `View\Components\Workspace\Topbar::panelName()` | "Admin panel" for both administrator roles. | Passed in both data sets (2 assertions) | ✅ PASS |
| 6 | Topbar::panelName → it names the employee panel "My workspace" | `View\Components\Workspace\Topbar::panelName()` | "My workspace" for an employee. | Passed (1 assertion) | ✅ PASS |

## 8. Methods covered by tests written before Phase 2

For 22 controller actions in Group 2, the project already had at least two tests that send real requests to the action and check the result. No new tests were added for these, to avoid duplicating them. These tests have no `// Expected:` comment; their name states the expected behaviour. They ran in the same recorded run.

| Application method | Test file | Test class | Test method | Expected result | Actual result | Status |
|---|---|---|---|---|---|---|
| `Admin\ActivityLogController::__invoke()` | `tests/Feature/Http/Controllers/Admin/ReportControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\ReportControllerTest` | it opens the company-wide activity log to super administrators with filters | As stated in the test name | Passed (5 assertions) | ✅ PASS |
| `Admin\ActivityLogController::__invoke()` | `tests/Feature/Http/Controllers/Admin/ReportControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\ReportControllerTest` | it names each activity log event in plain words | As stated in the test name | Passed (3 assertions) | ✅ PASS |
| `Admin\EmployeeController::index()` | `tests/Feature/Auth/AdminAuthenticationTest.php` | `Tests\Feature\Auth\AdminAuthenticationTest` | it does not return an employee to an admin page they asked for before signing in | As stated in the test name | Passed (4 assertions) | ✅ PASS |
| `Admin\EmployeeController::index()` | `tests/Feature/Http/Controllers/Admin/EmployeeControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\EmployeeControllerTest` | it lists only the employees an administrator manages, with their task figures | As stated in the test name | Passed (4 assertions) | ✅ PASS |
| `Admin\EmployeeController::index()` | `tests/Feature/Http/Controllers/Admin/EmployeeControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\EmployeeControllerTest` | it lists every employee for a super administrator and filters by managing administrator | As stated in the test name | Passed (4 assertions) | ✅ PASS |
| `Admin\EmployeeController::index()` | | | *… and 3 more tests written before Phase 2* | | | ✅ PASS |
| `Admin\EmployeeController::store()` | `tests/Feature/Http/Controllers/Admin/EmployeeControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\EmployeeControllerTest` | it lets an administrator create an employee they manage, with a temporary password | As stated in the test name | Passed (10 assertions) | ✅ PASS |
| `Admin\EmployeeController::store()` | `tests/Feature/Http/Controllers/Admin/EmployeeControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\EmployeeControllerTest` | it lets a super administrator choose the managing administrator | As stated in the test name | Passed (2 assertions) | ✅ PASS |
| `Admin\EmployeeController::store()` | `tests/Feature/Http/Controllers/Admin/EmployeeControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\EmployeeControllerTest` | it refuses an administrator who tries to hand the employee to another administrator | As stated in the test name | Passed (3 assertions) | ✅ PASS |
| `Admin\EmployeeController::store()` | | | *… and 2 more tests written before Phase 2* | | | ✅ PASS |
| `Admin\EmployeeController::update()` | `tests/Feature/Http/Controllers/Admin/EmployeeControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\EmployeeControllerTest` | it lets a super administrator edit an employee and reassign them | As stated in the test name | Passed (5 assertions) | ✅ PASS |
| `Admin\EmployeeController::update()` | `tests/Feature/Http/Controllers/Admin/EmployeeControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\EmployeeControllerTest` | it lets an administrator edit an employee they manage, keeping the password and the manager | As stated in the test name | Passed (12 assertions) | ✅ PASS |
| `Admin\EmployeeController::update()` | `tests/Feature/Http/Controllers/Admin/EmployeeControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\EmployeeControllerTest` | it refuses an administrator who tries to hand the employee to another administrator when editing | As stated in the test name | Passed (3 assertions) | ✅ PASS |
| `Admin\EmployeeController::update()` | | | *… and 2 more tests written before Phase 2* | | | ✅ PASS |
| `Admin\FinancialTransactionController::index()` | `tests/Feature/Http/Controllers/Admin/FinancialTransactionControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\FinancialTransactionControllerTest` | it calculates the company balance as total revenue minus total expenses | As stated in the test name | Passed (2 assertions) | ✅ PASS |
| `Admin\FinancialTransactionController::index()` | `tests/Feature/Http/Controllers/Admin/FinancialTransactionControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\FinancialTransactionControllerTest` | it filters the transaction history by type | As stated in the test name | Passed (2 assertions) | ✅ PASS |
| `Admin\FinancialTransactionController::store()` | `tests/Feature/Http/Controllers/Admin/FinancialTransactionControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\FinancialTransactionControllerTest` | it records revenue against the signed-in super administrator | As stated in the test name | Passed (8 assertions) | ✅ PASS |
| `Admin\FinancialTransactionController::store()` | `tests/Feature/Http/Controllers/Admin/FinancialTransactionControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\FinancialTransactionControllerTest` | it validates financial records | As stated in the test name | Passed in all 6 data sets (18 assertions) | ✅ PASS |
| `Admin\ProjectController::store()` | `tests/Feature/Http/Controllers/Admin/ProjectControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\ProjectControllerTest` | it creates a project the administrator is responsible for, with a team of their employees | As stated in the test name | Passed (9 assertions) | ✅ PASS |
| `Admin\ProjectController::store()` | `tests/Feature/Http/Controllers/Admin/ProjectControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\ProjectControllerTest` | it refuses team members and responsible administrators an administrator may not choose | As stated in the test name | Passed in both data sets (6 assertions) | ✅ PASS |
| `Admin\ProjectController::store()` | `tests/Feature/Http/Controllers/Admin/ProjectControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\ProjectControllerTest` | it validates the schedule | As stated in the test name | Passed (2 assertions) | ✅ PASS |
| `Admin\ProjectController::update()` | `tests/Feature/Http/Controllers/Admin/ProjectControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\ProjectControllerTest` | it reports another administrator's project as not found | As stated in the test name | Passed (3 assertions) | ✅ PASS |
| `Admin\ProjectController::update()` | `tests/Feature/Http/Controllers/Admin/ProjectControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\ProjectControllerTest` | it records the completion date when a project is marked completed | As stated in the test name | Passed (4 assertions) | ✅ PASS |
| `Admin\ProjectInquiryController::show()` | `tests/Feature/Auth/AdminAuthenticationTest.php` | `Tests\Feature\Auth\AdminAuthenticationTest` | it keeps an employee who signs in on the staff page out of the admin panel | As stated in the test name | Passed (9 assertions) | ✅ PASS |
| `Admin\ProjectInquiryController::show()` | `tests/Feature/Http/Controllers/Admin/ProjectInquiryControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\ProjectInquiryControllerTest` | it shows the full inquiry, including the description, start date and preferred contact method | As stated in the test name | Passed (6 assertions) | ✅ PASS |
| `Admin\ProjectInquiryController::show()` | `tests/Feature/Http/Controllers/Admin/ProjectInquiryControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\ProjectInquiryControllerTest` | it marks an inquiry as read the first time it is opened without changing when it was last updated | As stated in the test name | Passed (3 assertions) | ✅ PASS |
| `Admin\ProjectInquiryController::show()` | | | *… and 1 more tests written before Phase 2* | | | ✅ PASS |
| `Admin\ProjectInquiryController::destroy()` | `tests/Feature/Auth/AdminAuthenticationTest.php` | `Tests\Feature\Auth\AdminAuthenticationTest` | it keeps an employee who signs in on the staff page out of the admin panel | As stated in the test name | Passed (9 assertions) | ✅ PASS |
| `Admin\ProjectInquiryController::destroy()` | `tests/Feature/Http/Controllers/Admin/ProjectInquiryControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\ProjectInquiryControllerTest` | it answers not found when deleting an inquiry that no longer exists | As stated in the test name | Passed (2 assertions) | ✅ PASS |
| `Admin\ProjectInquiryController::destroy()` | `tests/Feature/Http/Controllers/Admin/ProjectInquiryControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\ProjectInquiryControllerTest` | it deletes an inquiry once the deletion is confirmed and records it in the audit log | As stated in the test name | Passed (5 assertions) | ✅ PASS |
| `Admin\ProjectInquiryController::destroy()` | | | *… and 1 more tests written before Phase 2* | | | ✅ PASS |
| `Admin\ProjectInquiryStatusController::__invoke()` | `tests/Feature/Auth/AdminAuthenticationTest.php` | `Tests\Feature\Auth\AdminAuthenticationTest` | it keeps an employee who signs in on the staff page out of the admin panel | As stated in the test name | Passed (9 assertions) | ✅ PASS |
| `Admin\ProjectInquiryStatusController::__invoke()` | `tests/Feature/Http/Controllers/Admin/DashboardControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\DashboardControllerTest` | it updates the inquiry totals as soon as an inquiry changes status | As stated in the test name | Passed (2 assertions) | ✅ PASS |
| `Admin\ProjectInquiryStatusController::__invoke()` | `tests/Feature/Http/Controllers/Admin/ProjectInquiryStatusControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\ProjectInquiryStatusControllerTest` | it changes the status, records who handled it and audits the change | As stated in the test name | Passed in all 3 data sets (18 assertions) | ✅ PASS |
| `Admin\ProjectInquiryStatusController::__invoke()` | | | *… and 3 more tests written before Phase 2* | | | ✅ PASS |
| `Admin\TaskController::index()` | `tests/Feature/Http/Controllers/Admin/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\TaskControllerTest` | it lists tasks with filters for status, employee and overdue work | As stated in the test name | Passed (5 assertions) | ✅ PASS |
| `Admin\TaskController::index()` | `tests/Feature/Http/Controllers/Admin/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\TaskControllerTest` | it shows each task's description, employees, priority, deadline and status, with view, edit and delete actions | As stated in the test name | Passed (4 assertions) | ✅ PASS |
| `Admin\TaskController::index()` | `tests/Feature/Http/Controllers/Admin/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\TaskControllerTest` | it searches by title and filters by priority and status | As stated in the test name | Passed (6 assertions) | ✅ PASS |
| `Admin\TaskController::index()` | | | *… and 2 more tests written before Phase 2* | | | ✅ PASS |
| `Admin\TaskController::store()` | `tests/Feature/Http/Controllers/Admin/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\TaskControllerTest` | it assigns a task that the employee sees on their dashboard straight away | As stated in the test name | Passed (14 assertions) | ✅ PASS |
| `Admin\TaskController::store()` | `tests/Feature/Http/Controllers/Admin/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\TaskControllerTest` | it only lets an administrator assign their own employees and projects | As stated in the test name | Passed in all 4 data sets (12 assertions) | ✅ PASS |
| `Admin\TaskController::store()` | `tests/Feature/Http/Controllers/Admin/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\TaskControllerTest` | it refuses a deadline in the past or before the start date | As stated in the test name | Passed in both data sets (4 assertions) | ✅ PASS |
| `Admin\TaskController::store()` | | | *… and 3 more tests written before Phase 2* | | | ✅ PASS |
| `Admin\TaskController::update()` | `tests/Feature/Http/Controllers/Admin/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\TaskControllerTest` | it reassigns a task and notifies the new employee | As stated in the test name | Passed (7 assertions) | ✅ PASS |
| `Admin\TaskController::update()` | `tests/Feature/Http/Controllers/Admin/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\TaskControllerTest` | it adds and removes employees when editing, leaving the others assigned as they were | As stated in the test name | Passed (9 assertions) | ✅ PASS |
| `Admin\TaskController::update()` | `tests/Feature/Http/Controllers/Admin/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\TaskControllerTest` | it keeps an employee deactivated since on the task, but never adds a deactivated one | As stated in the test name | Passed (4 assertions) | ✅ PASS |
| `Admin\TaskController::update()` | | | *… and 3 more tests written before Phase 2* | | | ✅ PASS |
| `Admin\TaskController::destroy()` | `tests/Feature/Http/Controllers/Admin/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\TaskControllerTest` | it deletes a task once confirmed, removing it from the employee's list | As stated in the test name | Passed (4 assertions) | ✅ PASS |
| `Admin\TaskController::destroy()` | `tests/Feature/Http/Controllers/Admin/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\TaskControllerTest` | it deletes a task only once the deletion is confirmed, keeping its assignment history | As stated in the test name | Passed (8 assertions) | ✅ PASS |
| `Admin\TaskController::destroy()` | `tests/Feature/Http/Controllers/Admin/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\TaskControllerTest` | it forbids employees to create, edit, reassign or delete tasks | As stated in the test name | Passed (7 assertions) | ✅ PASS |
| `Api\V1\EmployeeController::store()` | `tests/Feature/Http/Controllers/Api/V1/EmployeeControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\EmployeeControllerTest` | it creates an employee with a temporary password and returns it without any secret | As stated in the test name | Passed (16 assertions) | ✅ PASS |
| `Api\V1\EmployeeController::store()` | `tests/Feature/Http/Controllers/Api/V1/EmployeeControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\EmployeeControllerTest` | it answers in JSON even when the client does not ask for it | As stated in the test name | Passed (9 assertions) | ✅ PASS |
| `Api\V1\EmployeeController::store()` | `tests/Feature/Http/Controllers/Api/V1/EmployeeControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\EmployeeControllerTest` | it validates the employee details | As stated in the test name | Passed in all 8 data sets (32 assertions) | ✅ PASS |
| `Api\V1\EmployeeController::update()` | `tests/Feature/Http/Controllers/Api/V1/EmployeeControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\EmployeeControllerTest` | it updates an employee without touching the password or the manager | As stated in the test name | Passed (6 assertions) | ✅ PASS |
| `Api\V1\EmployeeController::update()` | `tests/Feature/Http/Controllers/Api/V1/EmployeeControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\EmployeeControllerTest` | it rejects an email address another account already uses | As stated in the test name | Passed (3 assertions) | ✅ PASS |
| `Api\V1\EmployeeController::update()` | `tests/Feature/Http/Controllers/Api/V1/EmployeeControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\EmployeeControllerTest` | it reports another administrator's employee as not found and leaves it unchanged | As stated in the test name | Passed (2 assertions) | ✅ PASS |
| `Api\V1\TaskController::store()` | `tests/Feature/Http/Controllers/Api/V1/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\TaskControllerTest` | it creates a task | As stated in the test name | Passed (10 assertions) | ✅ PASS |
| `Api\V1\TaskController::store()` | `tests/Feature/Http/Controllers/Api/V1/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\TaskControllerTest` | it requires a title, a description and a priority | As stated in the test name | Passed (6 assertions) | ✅ PASS |
| `Api\V1\TaskController::store()` | `tests/Feature/Http/Controllers/Api/V1/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\TaskControllerTest` | it rejects invalid task details | As stated in the test name | Passed in all 3 data sets (12 assertions) | ✅ PASS |
| `Api\V1\TaskController::store()` | | | *… and 1 more tests written before Phase 2* | | | ✅ PASS |
| `Api\V1\TaskController::update()` | `tests/Feature/Http/Controllers/Api/V1/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\TaskControllerTest` | it updates a task | As stated in the test name | Passed (6 assertions) | ✅ PASS |
| `Api\V1\TaskController::update()` | `tests/Feature/Http/Controllers/Api/V1/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\TaskControllerTest` | it validates the details when updating | As stated in the test name | Passed (5 assertions) | ✅ PASS |
| `Api\V1\TaskController::update()` | `tests/Feature/Http/Controllers/Api/V1/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\TaskControllerTest` | it reports another administrator's task as not found to every action and leaves it unchanged | As stated in the test name | Passed (6 assertions) | ✅ PASS |
| `Api\V1\TaskController::destroy()` | `tests/Feature/Http/Controllers/Api/V1/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\TaskControllerTest` | it deletes a task, keeping it on record, and then reports it as not found | As stated in the test name | Passed (5 assertions) | ✅ PASS |
| `Api\V1\TaskController::destroy()` | `tests/Feature/Http/Controllers/Api/V1/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Api\V1\TaskControllerTest` | it reports another administrator's task as not found to every action and leaves it unchanged | As stated in the test name | Passed (6 assertions) | ✅ PASS |
| `Employee\TaskController::index()` | `tests/Feature/Http/Controllers/Admin/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\TaskControllerTest` | it deletes a task once confirmed, removing it from the employee's list | As stated in the test name | Passed (4 assertions) | ✅ PASS |
| `Employee\TaskController::index()` | `tests/Feature/Http/Controllers/Employee/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Employee\TaskControllerTest` | it lists only the employee's own tasks, including finished ones | As stated in the test name | Passed (3 assertions) | ✅ PASS |
| `Employee\TaskController::index()` | `tests/Feature/Http/Controllers/Employee/TaskControllerTest.php` | `Tests\Feature\Http\Controllers\Employee\TaskControllerTest` | it lists each task with its description, priority, deadline, status and who assigned it when | As stated in the test name | Passed (3 assertions) | ✅ PASS |
| `Employee\TaskController::index()` | | | *… and 5 more tests written before Phase 2* | | | ✅ PASS |
| `ProjectInquiryController::store()` | `tests/Feature/Http/Controllers/Admin/ProjectInquiryControllerTest.php` | `Tests\Feature\Http\Controllers\Admin\ProjectInquiryControllerTest` | it lists an inquiry as soon as it is submitted through the public start a project form | As stated in the test name | Passed (2 assertions) | ✅ PASS |
| `ProjectInquiryController::store()` | `tests/Feature/Http/Controllers/ProjectInquiryControllerTest.php` | `Tests\Feature\Http\Controllers\ProjectInquiryControllerTest` | it stores a valid inquiry as a new quote request and confirms it on a cleared form | As stated in the test name | Passed (8 assertions) | ✅ PASS |
| `ProjectInquiryController::store()` | `tests/Feature/Http/Controllers/ProjectInquiryControllerTest.php` | `Tests\Feature\Http\Controllers\ProjectInquiryControllerTest` | it accepts an inquiry without the optional phone number, company and start date | As stated in the test name | Passed (2 assertions) | ✅ PASS |
| `ProjectInquiryController::store()` | | | *… and 23 more tests written before Phase 2* | | | ✅ PASS |

## 9. Summary per application method

| # | Application method | Area | Group 2 tests | Tests written before Phase 2 | Status |
|---:|---|---|---:|---:|---|
| 1 | `PasswordValidationRules::passwordRules()` *(protected)* | Fortify action | 3 | 0 | ✅ PASS |
| 2 | `Admin\ActivityLogController::__invoke()` | Controller | 0 | 2 | ✅ PASS |
| 3 | `Admin\AdministratorController::store()` | Controller | 2 | 1 | ✅ PASS |
| 4 | `Admin\AdministratorController::update()` | Controller | 2 | 1 | ✅ PASS |
| 5 | `Admin\AdministratorStatusController::__invoke()` | Controller | 3 | 1 | ✅ PASS |
| 6 | `Admin\EmployeeController::index()` | Controller | 0 | 6 | ✅ PASS |
| 7 | `Admin\EmployeeController::store()` | Controller | 0 | 5 | ✅ PASS |
| 8 | `Admin\EmployeeController::update()` | Controller | 0 | 5 | ✅ PASS |
| 9 | `Admin\EmployeeController::destroy()` | Controller | 2 | 1 | ✅ PASS |
| 10 | `Admin\EmployeeController::managerOptions()` *(private)* | Controller | 2 | 0 | ✅ PASS |
| 11 | `Admin\FinancialTransactionController::index()` | Controller | 0 | 2 | ✅ PASS |
| 12 | `Admin\FinancialTransactionController::create()` | Controller | 2 | 0 | ✅ PASS |
| 13 | `Admin\FinancialTransactionController::store()` | Controller | 0 | 2 | ✅ PASS |
| 14 | `Admin\FinancialTransactionController::destroy()` | Controller | 2 | 1 | ✅ PASS |
| 15 | `Admin\ProjectController::store()` | Controller | 0 | 3 | ✅ PASS |
| 16 | `Admin\ProjectController::update()` | Controller | 0 | 2 | ✅ PASS |
| 17 | `Admin\ProjectController::destroy()` | Controller | 2 | 1 | ✅ PASS |
| 18 | `Admin\ProjectController::formOptions()` *(private)* | Controller | 2 | 0 | ✅ PASS |
| 19 | `Admin\ProjectInquiryController::show()` | Controller | 0 | 4 | ✅ PASS |
| 20 | `Admin\ProjectInquiryController::destroy()` | Controller | 0 | 4 | ✅ PASS |
| 21 | `Admin\ProjectInquiryStatusController::__invoke()` | Controller | 0 | 6 | ✅ PASS |
| 22 | `Admin\ProjectUpdateController::__invoke()` | Controller | 2 | 1 | ✅ PASS |
| 23 | `Admin\TaskController::index()` | Controller | 0 | 5 | ✅ PASS |
| 24 | `Admin\TaskController::store()` | Controller | 0 | 6 | ✅ PASS |
| 25 | `Admin\TaskController::update()` | Controller | 0 | 6 | ✅ PASS |
| 26 | `Admin\TaskController::destroy()` | Controller | 0 | 3 | ✅ PASS |
| 27 | `Admin\TaskController::formOptions()` *(private)* | Controller | 2 | 0 | ✅ PASS |
| 28 | `Api\V1\EmployeeController::store()` | Controller | 0 | 3 | ✅ PASS |
| 29 | `Api\V1\EmployeeController::update()` | Controller | 0 | 3 | ✅ PASS |
| 30 | `Api\V1\TaskController::store()` | Controller | 0 | 4 | ✅ PASS |
| 31 | `Api\V1\TaskController::update()` | Controller | 0 | 3 | ✅ PASS |
| 32 | `Api\V1\TaskController::destroy()` | Controller | 0 | 2 | ✅ PASS |
| 33 | `Employee\TaskController::index()` | Controller | 0 | 8 | ✅ PASS |
| 34 | `ProjectInquiryController::store()` | Controller | 0 | 26 | ✅ PASS |
| 35 | `Workspace\MarkNotificationsReadController::__invoke()` | Controller | 2 | 1 | ✅ PASS |
| 36 | `Workspace\ProfileController::update()` | Controller | 2 | 1 | ✅ PASS |
| 37 | `DestroyEmployeeRequest::authorize()` | Form request | 2 | 0 | ✅ PASS |
| 38 | `DestroyEmployeeRequest::rules()` | Form request | 2 | 0 | ✅ PASS |
| 39 | `DestroyEmployeeRequest::messages()` | Form request | 2 | 0 | ✅ PASS |
| 40 | `DestroyFinancialTransactionRequest::authorize()` | Form request | 2 | 0 | ✅ PASS |
| 41 | `DestroyFinancialTransactionRequest::rules()` | Form request | 2 | 0 | ✅ PASS |
| 42 | `DestroyFinancialTransactionRequest::messages()` | Form request | 2 | 0 | ✅ PASS |
| 43 | `DestroyProjectInquiryRequest::authorize()` | Form request | 2 | 0 | ✅ PASS |
| 44 | `DestroyProjectInquiryRequest::rules()` | Form request | 2 | 0 | ✅ PASS |
| 45 | `DestroyProjectInquiryRequest::messages()` | Form request | 2 | 0 | ✅ PASS |
| 46 | `DestroyProjectRequest::authorize()` | Form request | 2 | 0 | ✅ PASS |
| 47 | `DestroyProjectRequest::rules()` | Form request | 2 | 0 | ✅ PASS |
| 48 | `DestroyProjectRequest::messages()` | Form request | 2 | 0 | ✅ PASS |
| 49 | `DestroyTaskRequest::authorize()` | Form request | 2 | 0 | ✅ PASS |
| 50 | `DestroyTaskRequest::rules()` | Form request | 2 | 0 | ✅ PASS |
| 51 | `DestroyTaskRequest::messages()` | Form request | 2 | 0 | ✅ PASS |
| 52 | `StoreAdministratorRequest::authorize()` | Form request | 2 | 0 | ✅ PASS |
| 53 | `StoreAdministratorRequest::rules()` | Form request | 2 | 0 | ✅ PASS |
| 54 | `StoreAdministratorRequest::messages()` | Form request | 2 | 0 | ✅ PASS |
| 55 | `StoreAdministratorRequest::prepareForValidation()` *(protected)* | Form request | 2 | 0 | ✅ PASS |
| 56 | `StoreEmployeeRequest::authorize()` | Form request | 2 | 0 | ✅ PASS |
| 57 | `StoreEmployeeRequest::rules()` | Form request | 2 | 0 | ✅ PASS |
| 58 | `StoreEmployeeRequest::profileRules()` *(protected)* | Form request | 2 | 0 | ✅ PASS |
| 59 | `StoreEmployeeRequest::messages()` | Form request | 2 | 0 | ✅ PASS |
| 60 | `StoreEmployeeRequest::accountDetails()` | Form request | 2 | 0 | ✅ PASS |
| 61 | `StoreEmployeeRequest::profileDetails()` | Form request | 2 | 0 | ✅ PASS |
| 62 | `StoreEmployeeRequest::prepareForValidation()` *(protected)* | Form request | 2 | 0 | ✅ PASS |
| 63 | `StoreFinancialTransactionRequest::authorize()` | Form request | 2 | 0 | ✅ PASS |
| 64 | `StoreFinancialTransactionRequest::rules()` | Form request | 2 | 0 | ✅ PASS |
| 65 | `StoreFinancialTransactionRequest::after()` | Form request | 2 | 0 | ✅ PASS |
| 66 | `StoreFinancialTransactionRequest::messages()` | Form request | 2 | 0 | ✅ PASS |
| 67 | `StoreProjectRequest::authorize()` | Form request | 2 | 0 | ✅ PASS |
| 68 | `StoreProjectRequest::rules()` | Form request | 2 | 0 | ✅ PASS |
| 69 | `StoreProjectRequest::messages()` | Form request | 2 | 0 | ✅ PASS |
| 70 | `StoreProjectRequest::projectDetails()` | Form request | 2 | 0 | ✅ PASS |
| 71 | `StoreProjectRequest::memberIds()` | Form request | 2 | 0 | ✅ PASS |
| 72 | `StoreProjectRequest::assignableEmployeeIds()` *(protected)* | Form request | 2 | 0 | ✅ PASS |
| 73 | `StoreProjectUpdateRequest::authorize()` | Form request | 2 | 0 | ✅ PASS |
| 74 | `StoreProjectUpdateRequest::rules()` | Form request | 2 | 0 | ✅ PASS |
| 75 | `StoreProjectUpdateRequest::messages()` | Form request | 2 | 0 | ✅ PASS |
| 76 | `StoreTaskRequest::authorize()` | Form request | 2 | 0 | ✅ PASS |
| 77 | `StoreTaskRequest::rules()` | Form request | 2 | 0 | ✅ PASS |
| 78 | `StoreTaskRequest::assigneeRules()` *(protected)* | Form request | 2 | 0 | ✅ PASS |
| 79 | `StoreTaskRequest::deadlineRules()` *(protected)* | Form request | 2 | 0 | ✅ PASS |
| 80 | `StoreTaskRequest::messages()` | Form request | 2 | 0 | ✅ PASS |
| 81 | `StoreTaskRequest::taskDetails()` | Form request | 2 | 0 | ✅ PASS |
| 82 | `StoreTaskRequest::deadline()` | Form request | 2 | 0 | ✅ PASS |
| 83 | `StoreTaskRequest::assignees()` | Form request | 2 | 0 | ✅ PASS |
| 84 | `StoreTaskRequest::project()` | Form request | 2 | 0 | ✅ PASS |
| 85 | `StoreTaskRequest::visibleProjectIds()` *(protected)* | Form request | 2 | 0 | ✅ PASS |
| 86 | `StoreTaskRequest::assignableEmployeeIds()` *(protected)* | Form request | 2 | 0 | ✅ PASS |
| 87 | `UpdateAdministratorRequest::authorize()` | Form request | 2 | 0 | ✅ PASS |
| 88 | `UpdateAdministratorRequest::rules()` | Form request | 2 | 0 | ✅ PASS |
| 89 | `UpdateAdministratorStatusRequest::authorize()` | Form request | 2 | 0 | ✅ PASS |
| 90 | `UpdateAdministratorStatusRequest::rules()` | Form request | 2 | 0 | ✅ PASS |
| 91 | `UpdateEmployeeRequest::authorize()` | Form request | 2 | 0 | ✅ PASS |
| 92 | `UpdateEmployeeRequest::rules()` | Form request | 2 | 0 | ✅ PASS |
| 93 | `UpdateEmployeeRequest::accountDetails()` | Form request | 2 | 0 | ✅ PASS |
| 94 | `UpdateEmployeeStatusRequest::authorize()` | Form request | 2 | 0 | ✅ PASS |
| 95 | `UpdateEmployeeStatusRequest::rules()` | Form request | 2 | 0 | ✅ PASS |
| 96 | `UpdateProjectInquiryStatusRequest::authorize()` | Form request | 2 | 0 | ✅ PASS |
| 97 | `UpdateProjectInquiryStatusRequest::rules()` | Form request | 2 | 0 | ✅ PASS |
| 98 | `UpdateProjectInquiryStatusRequest::messages()` | Form request | 2 | 0 | ✅ PASS |
| 99 | `UpdateProjectRequest::authorize()` | Form request | 2 | 0 | ✅ PASS |
| 100 | `UpdateProjectRequest::assignableEmployeeIds()` *(protected)* | Form request | 2 | 0 | ✅ PASS |
| 101 | `UpdateTaskAssignmentRequest::rules()` | Form request | 2 | 0 | ✅ PASS |
| 102 | `UpdateTaskAssignmentRequest::deadlineRules()` *(protected)* | Form request | 2 | 0 | ✅ PASS |
| 103 | `UpdateTaskRequest::authorize()` | Form request | 2 | 0 | ✅ PASS |
| 104 | `UpdateTaskRequest::deadlineRules()` *(protected)* | Form request | 2 | 0 | ✅ PASS |
| 105 | `UpdateTaskRequest::deadlineChanged()` *(protected)* | Form request | 2 | 0 | ✅ PASS |
| 106 | `UpdateTaskRequest::visibleProjectIds()` *(protected)* | Form request | 2 | 0 | ✅ PASS |
| 107 | `UpdateTaskRequest::assignableEmployeeIds()` *(protected)* | Form request | 2 | 0 | ✅ PASS |
| 108 | `UpdateTaskRequest::task()` *(protected)* | Form request | 2 | 0 | ✅ PASS |
| 109 | `LoginRequest::prepareForValidation()` *(protected)* | Form request | 2 | 0 | ✅ PASS |
| 110 | `LoginRequest::rules()` | Form request | 2 | 0 | ✅ PASS |
| 111 | `LoginRequest::messages()` | Form request | 2 | 0 | ✅ PASS |
| 112 | `StoreProjectInquiryRequest::authorize()` | Form request | 2 | 0 | ✅ PASS |
| 113 | `StoreProjectInquiryRequest::rules()` | Form request | 2 | 0 | ✅ PASS |
| 114 | `StoreProjectInquiryRequest::attributes()` | Form request | 2 | 0 | ✅ PASS |
| 115 | `StoreProjectInquiryRequest::messages()` | Form request | 2 | 0 | ✅ PASS |
| 116 | `StoreProjectInquiryRequest::getRedirectUrl()` *(protected)* | Form request | 2 | 0 | ✅ PASS |
| 117 | `StoreTaskCommentRequest::authorize()` | Form request | 2 | 0 | ✅ PASS |
| 118 | `StoreTaskCommentRequest::rules()` | Form request | 2 | 0 | ✅ PASS |
| 119 | `StoreTaskCommentRequest::messages()` | Form request | 2 | 0 | ✅ PASS |
| 120 | `StoreTaskUpdateRequest::authorize()` | Form request | 2 | 0 | ✅ PASS |
| 121 | `StoreTaskUpdateRequest::rules()` | Form request | 2 | 0 | ✅ PASS |
| 122 | `StoreTaskUpdateRequest::messages()` | Form request | 2 | 0 | ✅ PASS |
| 123 | `StoreTaskUpdateRequest::uploads()` | Form request | 2 | 0 | ✅ PASS |
| 124 | `UpdateProfileRequest::authorize()` | Form request | 2 | 0 | ✅ PASS |
| 125 | `UpdateProfileRequest::rules()` | Form request | 2 | 0 | ✅ PASS |
| 126 | `UpdateProfileRequest::messages()` | Form request | 2 | 0 | ✅ PASS |
| 127 | `UpdateTaskStatusRequest::authorize()` | Form request | 2 | 0 | ✅ PASS |
| 128 | `UpdateTaskStatusRequest::rules()` | Form request | 2 | 0 | ✅ PASS |
| 129 | `UpdateTaskStatusRequest::after()` | Form request | 2 | 0 | ✅ PASS |
| 130 | `UpdateTaskStatusRequest::messages()` | Form request | 2 | 0 | ✅ PASS |
| 131 | `AppServiceProvider::configureRouteBindings()` *(private)* | Provider | 2 | 0 | ✅ PASS |
| 132 | `AppServiceProvider::configureGates()` *(private)* | Provider | 2 | 0 | ✅ PASS |
| 133 | `AppServiceProvider::configureRateLimiting()` *(private)* | Provider | 2 | 0 | ✅ PASS |
| 134 | `FortifyServiceProvider::lockedOutResponse()` *(private)* | Provider | 2 | 0 | ✅ PASS |
| 135 | `CompanyMetrics::financialSummary()` | Service | 2 | 0 | ✅ PASS |
| 136 | `CompanyMetrics::monthlyFinancials()` | Service | 2 | 0 | ✅ PASS |
| 137 | `CompanyMetrics::totalsByCategory()` | Service | 2 | 0 | ✅ PASS |
| 138 | `EmployeeAccounts::create()` | Service | 2 | 0 | ✅ PASS |
| 139 | `EmployeeAccounts::update()` | Service | 2 | 0 | ✅ PASS |
| 140 | `EmployeeAccounts::setActive()` | Service | 2 | 0 | ✅ PASS |
| 141 | `TaskWorkflow::create()` | Service | 2 | 0 | ✅ PASS |
| 142 | `TaskWorkflow::update()` | Service | 2 | 0 | ✅ PASS |
| 143 | `TaskWorkflow::assign()` | Service | 2 | 0 | ✅ PASS |
| 144 | `TaskWorkflow::unassign()` | Service | 2 | 0 | ✅ PASS |
| 145 | `TaskWorkflow::delete()` | Service | 2 | 0 | ✅ PASS |
| 146 | `TaskWorkflow::changeStatus()` | Service | 3 | 0 | ✅ PASS |
| 147 | `TaskWorkflow::postUpdate()` | Service | 2 | 0 | ✅ PASS |
| 148 | `TaskWorkflow::comment()` | Service | 2 | 0 | ✅ PASS |
| 149 | `TaskWorkflow::peopleInvolved()` *(private)* | Service | 2 | 0 | ✅ PASS |
| 150 | `Columns::__construct()` | View component | 2 | 0 | ✅ PASS |
| 151 | `Columns::format()` | View component | 2 | 0 | ✅ PASS |
| 152 | `Columns::layout()` *(private)* | View component | 2 | 0 | ✅ PASS |
| 153 | `Columns::barPath()` *(private)* | View component | 2 | 0 | ✅ PASS |
| 154 | `Columns::niceMaximum()` *(private)* | View component | 2 | 0 | ✅ PASS |
| 155 | `Picture::__construct()` | View component | 2 | 0 | ✅ PASS |
| 156 | `Picture::shouldRender()` | View component | 2 | 0 | ✅ PASS |
| 157 | `Seo::__construct()` | View component | 2 | 0 | ✅ PASS |
| 158 | `Seo::structuredData()` | View component | 2 | 0 | ✅ PASS |
| 159 | `Sidebar::__construct()` | View component | 2 | 0 | ✅ PASS |
| 160 | `Sidebar::sectionsFor()` *(private)* | View component | 2 | 0 | ✅ PASS |
| 161 | `Sidebar::unreadInquiries()` *(private)* | View component | 2 | 0 | ✅ PASS |
| 162 | `Sidebar::homeRoute()` | View component | 2 | 0 | ✅ PASS |
| 163 | `Topbar::__construct()` | View component | 2 | 0 | ✅ PASS |
| 164 | `Topbar::homeRoute()` | View component | 2 | 0 | ✅ PASS |
| 165 | `Topbar::panelName()` | View component | 2 | 0 | ✅ PASS |

**Methods that could not be tested:** none. Every Group 2 method has at least two tests that were executed. Private and protected methods are tested through the public method or page that uses them (the describe name says which). The protected `passwordRules()` trait method is tested through a tiny class that uses the trait.

## 10. Notes from development

While the tests were being written, some first versions failed because of mistakes in the tests themselves, not the application. Each was corrected so that it checks the application's real, intended behaviour. **No expected result was changed to hide an application problem, and no application code was changed.**

| Test | What was wrong in the first version | Correction |
|---|---|---|
| `UpdateAdministratorStatusRequest::rules` | Expected the words "true" and "false" to be accepted. Laravel's `boolean` rule accepts only `true`, `false`, `1`, `0`, `"1"` and `"0"` (forms send "1"/"0", JSON sends real booleans) | Data set changed to the documented values |
| `Seo::structuredData` | The escaped text `\u003C` in the test file was turned into a literal `<` when the file was saved, so the test checked the opposite of what was meant | The test now checks that no raw `<` appears and that decoding the JSON gives the original name back |
| `AppServiceProvider::configureRateLimiting` | The helper treated every rate limiter as returning a list; three return a single `Limit` | Helper handles both |
| `TaskWorkflow::create` | Expected a smuggled `status` field to be silently ignored. The application is stricter: outside production it runs models in strict mode (`Model::shouldBeStrict()`) and refuses the field with a `MassAssignmentException` | The test now checks that such details are refused and that no task is created |
| `UpdateTaskRequest` set-up | Used `update()` on fields that are not mass-assignable (`project_id`, `is_active`); caught before the first run | Uses `forceFill()` |
| Group 1 regression run | The first shell loop read the file list from standard input, which `php artisan test` also reads, so only one file ran | Loop rewritten; all 52 files then ran |

## 11. Files

**Shared test helpers (new):**

- `tests/Concerns/SubmitsFormRequests.php`
- `tests/Concerns/FormRequestResult.php`

**Test files (47, all new):**

- `tests/Unit/View/Components/Chart/ColumnsTest.php`
- `tests/Feature/Actions/Fortify/PasswordValidationRulesTest.php`
- `tests/Feature/Http/Controllers/Admin/AdministratorControllerStoreUpdateTest.php`
- `tests/Feature/Http/Controllers/Admin/AdministratorStatusControllerTest.php`
- `tests/Feature/Http/Controllers/Admin/EmployeeControllerDestroyTest.php`
- `tests/Feature/Http/Controllers/Admin/EmployeeControllerManagerOptionsTest.php`
- `tests/Feature/Http/Controllers/Admin/FinancialTransactionControllerCreateDestroyTest.php`
- `tests/Feature/Http/Controllers/Admin/ProjectControllerDestroyTest.php`
- `tests/Feature/Http/Controllers/Admin/ProjectControllerFormOptionsTest.php`
- `tests/Feature/Http/Controllers/Admin/ProjectUpdateControllerTest.php`
- `tests/Feature/Http/Controllers/Admin/TaskControllerFormOptionsTest.php`
- `tests/Feature/Http/Controllers/Workspace/MarkNotificationsReadControllerTest.php`
- `tests/Feature/Http/Controllers/Workspace/ProfileControllerUpdateTest.php`
- `tests/Feature/Http/Requests/Admin/DestroyEmployeeRequestTest.php`
- `tests/Feature/Http/Requests/Admin/DestroyFinancialTransactionRequestTest.php`
- `tests/Feature/Http/Requests/Admin/DestroyProjectInquiryRequestTest.php`
- `tests/Feature/Http/Requests/Admin/DestroyProjectRequestTest.php`
- `tests/Feature/Http/Requests/Admin/DestroyTaskRequestTest.php`
- `tests/Feature/Http/Requests/Admin/StoreAdministratorRequestTest.php`
- `tests/Feature/Http/Requests/Admin/StoreEmployeeRequestTest.php`
- `tests/Feature/Http/Requests/Admin/StoreFinancialTransactionRequestTest.php`
- `tests/Feature/Http/Requests/Admin/StoreProjectRequestTest.php`
- `tests/Feature/Http/Requests/Admin/StoreProjectUpdateRequestTest.php`
- `tests/Feature/Http/Requests/Admin/StoreTaskRequestTest.php`
- `tests/Feature/Http/Requests/Admin/UpdateAdministratorRequestTest.php`
- `tests/Feature/Http/Requests/Admin/UpdateAdministratorStatusRequestTest.php`
- `tests/Feature/Http/Requests/Admin/UpdateEmployeeRequestTest.php`
- `tests/Feature/Http/Requests/Admin/UpdateEmployeeStatusRequestTest.php`
- `tests/Feature/Http/Requests/Admin/UpdateProjectInquiryStatusRequestTest.php`
- `tests/Feature/Http/Requests/Admin/UpdateProjectRequestTest.php`
- `tests/Feature/Http/Requests/Admin/UpdateTaskAssignmentRequestTest.php`
- `tests/Feature/Http/Requests/Admin/UpdateTaskRequestTest.php`
- `tests/Feature/Http/Requests/Auth/LoginRequestTest.php`
- `tests/Feature/Http/Requests/StoreProjectInquiryRequestTest.php`
- `tests/Feature/Http/Requests/Workspace/StoreTaskCommentRequestTest.php`
- `tests/Feature/Http/Requests/Workspace/StoreTaskUpdateRequestTest.php`
- `tests/Feature/Http/Requests/Workspace/UpdateProfileRequestTest.php`
- `tests/Feature/Http/Requests/Workspace/UpdateTaskStatusRequestTest.php`
- `tests/Feature/Providers/AppServiceProviderTest.php`
- `tests/Feature/Providers/FortifyServiceProviderTest.php`
- `tests/Feature/Services/CompanyMetricsFinanceTest.php`
- `tests/Feature/Services/EmployeeAccountsTest.php`
- `tests/Feature/Services/TaskWorkflowActionsTest.php`
- `tests/Feature/View/Components/PictureTest.php`
- `tests/Feature/View/Components/Site/SeoTest.php`
- `tests/Feature/View/Components/Workspace/SidebarTest.php`
- `tests/Feature/View/Components/Workspace/TopbarTest.php`

**Application code:** one approved line changed in `app/View/Components/Chart/Columns.php` (section 4.3).

**Not changed:** any other application code, routes, views, configuration, `.env`, `php.ini`, the database and every existing test file (including all Group 1 files). No packages or extensions were installed, and no migrations or database commands were run.

---

*Group 2 is complete. Group 3, Phase 3 and Phase 4 will not be started until you approve.*
