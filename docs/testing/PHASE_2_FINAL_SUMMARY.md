# Phase 2 – Final Summary (White-Box Unit and Feature Testing)

**Project:** Foundrio (Laravel 13, PHP 8.4, Pest 5)  
**Date of the final recorded run:** 2026-11-24  
**Covers:** Phase 2 Groups 1, 2 and 3. Phase 3 (black-box testing) and Phase 4 have not been started.

All figures come from the three group reports and from the final full-suite run of `php artisan test` on 2026-11-24 (JUnit log). Nothing was typed in by hand.

| Document | What it contains |
|---|---|
| `docs/testing/METHOD_INVENTORY.md` | Phase 1: every method in `app/`, and which are testable |
| `docs/testing/PHASE_2_GROUP_1_REPORT.md` | Group 1: 166 methods, test-by-test evidence |
| `docs/testing/PHASE_2_GROUP_2_REPORT.md` | Group 2: 165 methods, test-by-test evidence, the `Columns.php` defect |
| `docs/testing/PHASE_2_GROUP_3_REPORT.md` | Group 3: 165 methods, test-by-test evidence, final full-suite run |

## 1. Methods

| Figure | Value |
|---|---:|
| Methods found in `app/` (Phase 1) | 534 |
| Not testable on their own (36 framework boilerplate + 2 interface declarations) | 38 |
| **Relevant, testable methods** | **496** |
| Group 1 | 166 |
| Group 2 | 165 |
| Group 3 | 165 |
| **Total assigned to a group** | **496** |

## 2. Coverage by group

| Group | Date | Methods | Methods with at least two passing tests | New test cases | Runs (each data set counted) | Methods covered only by tests written before Phase 2 | Test files |
|---|---|---:|---:|---:|---:|---:|---|
| Group 1 | 2026-11-12 | 166 | 166 | 298 | 518 | 32 | 52 (38 new, 14 extended) |
| Group 2 | 2026-11-17 | 165 | 165 | 289 | 314 | 22 | 47 new + 2 helpers |
| Group 3 | 2026-11-24 | 165 | 165 | 379 | 492 | 0 | 47 new |
| **Total** | | **496** | **496** | **966** | **1324** | 54 | 146 |

*Methods covered only by tests written before Phase 2* are methods (mostly controller actions) that already had at least two tests sending real requests to them; Groups 1 and 2 cited those tests instead of duplicating them. Group 3 wrote at least two new tests for every one of its methods.

**Total test cases created in Phase 2: 966** (298 in Group 1, 289 in Group 2, 379 in Group 3). Counting each data set separately they make 1324 runs.

## 3. Final test execution

Command: `php artisan test` on 2026-11-24, after all three groups were in place.

| Measure | Result |
|---|---:|
| Tests run | 2007 |
| **Passed** | **2007** |
| **Failed** | **0** |
| **Errors** | **0** |
| Skipped | 0 |
| Assertions | 6168 |
| Duration | 83.06s |

| Part of the suite | Runs | Passed | Failed | Errors | Individual file re-runs |
|---|---:|---:|---:|---:|---|
| Group 1 files | 691 | 691 | 0 | 0 | 52 / 52 files identical to their 2026-11-12 result |
| Group 2 files | 314 | 314 | 0 | 0 | 47 / 47 files identical to their 2026-11-17 result |
| Group 3 files | 492 | 492 | 0 | 0 | 47 / 47 files pass |
| Tests written before Phase 2 (other files) | 510 | 510 | 0 | 0 | |
| **Whole suite** | **2007** | **2007** | **0** | **0** | |

**All three groups passed the final test execution.** Every Group 1, Group 2 and Group 3 test ran and passed, and every Group 1 and Group 2 file gives exactly the result recorded when its group was completed.

## 4. Methods still without tests

**Among the 496 testable methods: none.** Each of them has at least two executed tests (Group 1: 166/166, Group 2: 165/165, Group 3: 165/165).

The 38 methods that Phase 1 classed as not testable on their own have no dedicated tests. They are listed here with the reason:

| # | Method | Reason |
|---:|---|---|
| 1 | `Actions\Fortify\UpdateUserPassword::__construct()` | Constructor that only stores its arguments (dependency injection); exercised whenever the class is used in tests |
| 2 | `Listeners\RecordAuthenticationActivity::__construct()` | Constructor that only stores its arguments (dependency injection); exercised whenever the class is used in tests |
| 3 | `Mail\NewProjectInquiry::__construct()` | Constructor that only stores its arguments (dependency injection); exercised whenever the class is used in tests |
| 4 | `Mail\ProjectInquiryConfirmation::__construct()` | Constructor that only stores its arguments (dependency injection); exercised whenever the class is used in tests |
| 5 | `Models\ActivityLog::casts()` | Laravel reads this list of attribute types itself; the casts are exercised by every test that saves and reads the model |
| 6 | `Models\EmployeeProfile::casts()` | Laravel reads this list of attribute types itself; the casts are exercised by every test that saves and reads the model |
| 7 | `Models\FinancialTransaction::casts()` | Laravel reads this list of attribute types itself; the casts are exercised by every test that saves and reads the model |
| 8 | `Models\Inquiry::casts()` | Laravel reads this list of attribute types itself; the casts are exercised by every test that saves and reads the model |
| 9 | `Models\Project::casts()` | Laravel reads this list of attribute types itself; the casts are exercised by every test that saves and reads the model |
| 10 | `Models\ProjectImage::casts()` | Laravel reads this list of attribute types itself; the casts are exercised by every test that saves and reads the model |
| 11 | `Models\Service::casts()` | Laravel reads this list of attribute types itself; the casts are exercised by every test that saves and reads the model |
| 12 | `Models\Task::casts()` | Laravel reads this list of attribute types itself; the casts are exercised by every test that saves and reads the model |
| 13 | `Models\TaskAttachment::casts()` | Laravel reads this list of attribute types itself; the casts are exercised by every test that saves and reads the model |
| 14 | `Models\TaskSubmission::casts()` | Laravel reads this list of attribute types itself; the casts are exercised by every test that saves and reads the model |
| 15 | `Models\User::casts()` | Laravel reads this list of attribute types itself; the casts are exercised by every test that saves and reads the model |
| 16 | `Models\VerificationCode::casts()` | Laravel reads this list of attribute types itself; the casts are exercised by every test that saves and reads the model |
| 17 | `Models\WebsiteContent::casts()` | Laravel reads this list of attribute types itself; the casts are exercised by every test that saves and reads the model |
| 18 | `Notifications\TaskActivityPosted::__construct()` | Constructor that only stores its arguments (dependency injection); exercised whenever the class is used in tests |
| 19 | `Notifications\TaskAssigned::__construct()` | Constructor that only stores its arguments (dependency injection); exercised whenever the class is used in tests |
| 20 | `Notifications\TaskStatusChanged::__construct()` | Constructor that only stores its arguments (dependency injection); exercised whenever the class is used in tests |
| 21 | `Providers\AppServiceProvider::register()` | Framework start-up hook run by Laravel before every test; its effects (gates, rate limits, bindings) are tested in Groups 1 and 2 |
| 22 | `Providers\AppServiceProvider::boot()` | Framework start-up hook run by Laravel before every test; its effects (gates, rate limits, bindings) are tested in Groups 1 and 2 |
| 23 | `Providers\FortifyServiceProvider::register()` | Framework start-up hook run by Laravel before every test; its effects (gates, rate limits, bindings) are tested in Groups 1 and 2 |
| 24 | `Providers\FortifyServiceProvider::boot()` | Framework start-up hook run by Laravel before every test; its effects (gates, rate limits, bindings) are tested in Groups 1 and 2 |
| 25 | `Services\Auth\AuthenticationProxy::__construct()` | Constructor that only stores its arguments (dependency injection); exercised whenever the class is used in tests |
| 26 | `Services\Auth\AuthenticationService::authenticate()` | Interface declaration with no code of its own; its implementations are tested |
| 27 | `Services\Auth\VerificationService::__construct()` | Constructor that only stores its arguments (dependency injection); exercised whenever the class is used in tests |
| 28 | `Services\Email\EmailAdapter::__construct()` | Constructor that only stores its arguments (dependency injection); exercised whenever the class is used in tests |
| 29 | `Services\Email\EmailMessage::__construct()` | Constructor that only stores its arguments (dependency injection); exercised whenever the class is used in tests |
| 30 | `Services\Email\EmailSenderInterface::send()` | Interface declaration with no code of its own; its implementations are tested |
| 31 | `Services\EmployeeAccounts::__construct()` | Constructor that only stores its arguments (dependency injection); exercised whenever the class is used in tests |
| 32 | `Services\TaskWorkflow::__construct()` | Constructor that only stores its arguments (dependency injection); exercised whenever the class is used in tests |
| 33 | `Support\FoundrioData::__construct()` | Constructor that only stores its arguments (dependency injection); exercised whenever the class is used in tests |
| 34 | `View\Components\Chart\Columns::render()` | Only returns the component's Blade view; exercised whenever the component is rendered in tests |
| 35 | `View\Components\Picture::render()` | Only returns the component's Blade view; exercised whenever the component is rendered in tests |
| 36 | `View\Components\Site\Seo::render()` | Only returns the component's Blade view; exercised whenever the component is rendered in tests |
| 37 | `View\Components\Workspace\Sidebar::render()` | Only returns the component's Blade view; exercised whenever the component is rendered in tests |
| 38 | `View\Components\Workspace\Topbar::render()` | Only returns the component's Blade view; exercised whenever the component is rendered in tests |

## 5. The `Columns.php` defect and its approved correction

| | |
|---|---|
| **Found by** | Group 2 test `tests/Unit/View/Components/Chart/ColumnsTest.php` → *Columns::__construct → it still draws an axis when there is no data* |
| **Symptom** | `TypeError: max(): Argument #1 ($value) must be of type array, int given` at `app/View/Components/Chart/Columns.php:80` when a chart is given no rows |
| **Cause** | `layout()` called `max(0, ...$values)`. With no values this becomes `max(0)`, and PHP 8 only accepts a single argument to `max()` if it is an array |
| **Investigation** | The test was confirmed correct (an empty list is valid input and the component is designed to draw an empty 0–4 axis); the fault was in the application. The test was never changed |
| **Approved correction (2026-11-17)** | One line: `max(0, ...$values)` → `max([0, ...$values])`. Same result whenever there is data; 0 (an empty axis) when there is none |
| **Result** | The test passes; all other chart tests unchanged; full suite 1515 passed after the fix |
| **Status in Group 3** | Left exactly as approved. It is the only application change made during Phase 2 testing |

```diff
- $largest = max(0, ...collect($this->rows)->flatMap(fn (array $row) => collect($this->series)->map(fn (array $series) => (float) $row[$series['key']]))->all());
+ $largest = max([0, ...collect($this->rows)->flatMap(fn (array $row) => collect($this->series)->map(fn (array $series) => (float) $row[$series['key']]))->all()]);
```

Groups 1 and 3 found no application defects. Group 1 left two observations for review (its section 9) and Group 3 left three (its section 10); none of them is a failing test, and no code was changed for them.

## 6. What these results do and do not show

- **Code coverage was not measured.** No coverage driver (Xdebug or PCOV) is installed, and installing one was not part of the approved work. This summary therefore makes **no claim of a code-coverage percentage**, and the method counts above are not a coverage measurement.
- The method counts come from mapping each test to the method named in its `describe('Class::method')` block (Phase 2 tests) or to the route it requests (tests written before Phase 2). A method counts as tested when at least two such tests ran and passed. Private and protected methods, relationships and query scopes are tested through the public code that uses them.
- All tests run against an in-memory SQLite database with a fake mailer and fake or temporary file storage. They do not exercise the production MySQL server, the real mail server or the real web server; that belongs to the black-box testing of Phase 3.
- Phase 3 (black-box testing) and Phase 4 have not been started.

---

*Phase 2 is complete. Waiting for your approval before Phase 3.*
