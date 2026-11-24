# Phase 2 – Testing Group 3 Report

**Project:** Foundrio (Laravel 13, PHP 8.4, Pest 5)  
**Date of the recorded run:** 2026-11-24  
**Scope:** Group 3 only, the final third of the testable methods. Phase 3 (black-box testing) and Phase 4 have not been started.

Every result in this report comes from a real run of `php artisan test` on 2026-11-24, recorded in a JUnit log, and from running each test file on its own. No result was typed in by hand.

## Contents

1. [Results at a glance](#1-results-at-a-glance)
2. [How Group 3 was chosen](#2-how-group-3-was-chosen)
3. [How to run the tests](#3-how-to-run-the-tests)
4. [Group 3 execution summary](#4-group-3-execution-summary)
5. [Full test suite execution summary](#5-full-test-suite-execution-summary)
6. [Group 1 and Group 2 regression check](#6-group-1-and-group-2-regression-check)
7. [Test case evidence](#7-test-case-evidence)
8. [Summary per application method](#8-summary-per-application-method)
9. [Methods that could not be tested](#9-methods-that-could-not-be-tested)
10. [Application defects](#10-application-defects)
11. [Notes from development](#11-notes-from-development)
12. [Files](#12-files)

## 1. Results at a glance

| Measure | Result |
|---|---|
| Methods in the Phase 1 inventory | 534 |
| Relevant, testable methods (Phase 1) | **496** |
| Split into three groups | 166 / 165 / 165 |
| **Methods assigned to Group 3** | **165** |
| Group 3 methods with at least two tests, all passing | **165 / 165** |
| Group 3 methods with a failing test (FAIL) | 0 |
| Group 3 methods with a test that stopped on an error (ERROR) | 0 |
| Group 3 methods that could not be tested | 0 (section 9) |
| Test cases written in Group 3 | 379 (492 runs, counting each data set; 900 assertions) |
| Group 3 test cases that passed / failed / errored | 379 / 0 / 0 |
| New test files | 47 (13 unit, 34 feature) |
| **Whole suite: `php artisan test`** | **2007 passed (6168 assertions)**, 83.06s |
| Whole suite before Group 3 (same day) | 1515 passed (5268 assertions) |
| **Group 1 regression check** | **52 / 52** Group 1 files give the same result as when Group 1 was completed (section 6) |
| **Group 2 regression check** | **47 / 47** Group 2 files give the same result as when Group 2 was completed (section 6) |
| Application changes in Group 3 | None |

## 2. How Group 3 was chosen

Phase 1 found **534** methods in `app/`. **38** of them are not testable on their own (36 framework boilerplate methods such as `casts()`, `render()`, `register()`/`boot()` and empty constructors, plus 2 interface declarations), which leaves **496 relevant, testable methods**. These were split into three groups of 166, 165 and 165:

| Group | Methods | What it covered |
|---|---:|---|
| Group 1 (2026-11-12) | 166 | All 85 *Authentication / security* and 81 *Business logic* methods |
| Group 2 (2026-11-17) | 165 | The 20 remaining *Business logic* methods, all 95 *Validation* methods and 50 *Application workflow* methods |
| **Group 3 (this report)** | **165** | **Everything left: the methods not assigned to Group 1 or Group 2** |

Group 3 was not re-chosen: it is exactly the testable methods of the Phase 1 inventory that are in neither the Group 1 list nor the Group 2 list (no overlap, nothing reassigned). It is the list Group 2's report already named as "left for Group 3". It still contains database logic (relationships and query scopes that decide who sees which records), the read-only dashboard, report and detail pages, a file download, e-mail and file-storage services, the website's data loader, two console commands and the enum labels used across the interface.

| Area | Methods | Examples |
|---|---:|---|
| Models | 82 | relationships (e.g. `Task::assignees`), query scopes that limit what each role sees (e.g. `Task::visibleTo`, `User::manageableBy`), `Project::uniqueSlug`, image URLs |
| Controllers (read-only pages and file download) | 13 | admin dashboard, reports, administrator/employee/project detail pages, inquiry list, employee dashboard, task file download |
| Console commands | 6 | `user:create` (create a staff account) and `site:image` (responsive website images) |
| Middleware | 1 | the Content-Security-Policy header |
| Mail | 5 | the two project-inquiry e-mails |
| Services | 7 | e-mail adapter, inquiry mailer, private task-file storage |
| Support classes | 25 | the website data loader (`FoundrioData`) and the image manifest |
| Enums | 26 | labels, badge colours and status lists |
| **Total** | **165** | |

### Selected classes and methods

*(relationship)*, *(query scope)*, *(private)* and *(protected)* mark methods that are not called directly; their tests go through the public code that uses them, and the test's describe name says how.

**Models** (82)

- `Models\ActivityLog`: `user` *(relationship)*, `subject` *(relationship)*
- `Models\EmployeeProfile`: `user` *(relationship)*, `manager` *(relationship)*
- `Models\FinancialTransaction`: `creator` *(relationship)*, `project` *(relationship)*, `revenue` *(query scope)*, `expenses` *(query scope)*
- `Models\Inquiry`: `handler` *(relationship)*, `unread` *(query scope)*, `quoteRequests` *(query scope)*
- `Models\Project`: `uniqueSlug`, `mainImageUrl`, `images` *(relationship)*, `manager` *(relationship)*, `members` *(relationship)*, `tasks` *(relationship)*, `updates` *(relationship)*, `transactions` *(relationship)*, `creator` *(relationship)*, `editor` *(relationship)*, `withTaskProgress` *(query scope)*, `visibleTo` *(query scope)*, `involving` *(query scope)*, `ongoing` *(query scope)*, `published` *(query scope)*, `featured` *(query scope)*, `ordered` *(query scope)*
- `Models\ProjectImage`: `url`, `project` *(relationship)*
- `Models\ProjectUpdate`: `project` *(relationship)*, `author` *(relationship)*
- `Models\Service`: `imageUrl`, `editor` *(relationship)*, `published` *(query scope)*, `ordered` *(query scope)*
- `Models\Task`: `creator` *(relationship)*, `approver` *(relationship)*, `project` *(relationship)*, `assignees` *(relationship)*, `submissions` *(relationship)*, `latestSubmission` *(relationship)*, `attachments` *(relationship)*, `briefAttachments` *(relationship)*, `comments` *(relationship)*, `activities` *(relationship)*, `isAssignedTo`, `isManagedBy`, `assignedTo` *(query scope)*, `managedBy` *(query scope)*, `visibleTo` *(query scope)*, `open` *(query scope)*, `done` *(query scope)*, `overdue` *(query scope)*, `byUrgency` *(query scope)*
- `Models\TaskAttachment`: `task` *(relationship)*, `submission` *(relationship)*, `uploader` *(relationship)*
- `Models\TaskComment`: `task` *(relationship)*, `author` *(relationship)*
- `Models\TaskSubmission`: `task` *(relationship)*, `submitter` *(relationship)*, `reviewer` *(relationship)*, `attachments` *(relationship)*
- `Models\User`: `employeeProfile` *(relationship)*, `managedProfiles` *(relationship)*, `managedProjects` *(relationship)*, `projects` *(relationship)*, `assignedTasks` *(relationship)*, `createdTasks` *(relationship)*, `taskSubmissions` *(relationship)*, `taskComments` *(relationship)*, `activityLogs` *(relationship)*, `superAdmins` *(query scope)*, `admins` *(query scope)*, `employees` *(query scope)*, `active` *(query scope)*, `withTaskStatistics` *(query scope)*, `managedBy` *(query scope)*, `manageableBy` *(query scope)*
- `Models\VerificationCode`: `prunable`
- `Models\WebsiteContent`: `editor` *(relationship)*

**Controllers (read-only pages and file download)** (13)

- `Http\Controllers\Admin\AdministratorController`: `index`, `show`
- `Http\Controllers\Admin\DashboardController`: `__invoke`, `inquirySummary` *(private)*
- `Http\Controllers\Admin\EmployeeController`: `show`
- `Http\Controllers\Admin\ProjectController`: `index`, `show`
- `Http\Controllers\Admin\ProjectInquiryController`: `index`
- `Http\Controllers\Admin\ReportController`: `__invoke`, `openTasksByPriority` *(private)*, `taskTrend` *(private)*
- `Http\Controllers\Employee\DashboardController`: `__invoke`
- `Http\Controllers\Workspace\TaskAttachmentController`: `__invoke`

**Console commands** (6)

- `Console\Commands\CreateUser`: `handle`
- `Console\Commands\GenerateResponsiveImage`: `handle`, `resize` *(private)*, `cropToRatio` *(private)*, `applyExifOrientation` *(private)*, `deletePreviousVariants` *(private)*

**Middleware** (1)

- `Http\Middleware\SecurityHeaders`: `contentSecurityPolicy` *(private)*

**Mail** (5)

- `Mail\NewProjectInquiry`: `envelope`, `content`, `details` *(private)*
- `Mail\ProjectInquiryConfirmation`: `envelope`, `content`

**Services** (7)

- `Services\Email\EmailAdapter`: `send`
- `Services\ProjectInquiryMailer`: `sendConfirmation`, `notifyOffice`, `deliver` *(private)*
- `Services\TaskFileStorage`: `store`, `delete`, `displayName` *(private)*

**Support classes** (25)

- `Support\FoundrioData`: `company`, `scrapedAt`, `teamMembers`, `projectCategories`, `completedProjects`, `findCompletedProject`, `serviceGroups`, `services`, `stats`, `futureProjects`, `futureProjectLocations`, `dataset` *(private)*, `loadFutureProjects` *(private)*, `normaliseFutureProject` *(private)*, `categoryLabel` *(private)*, `text` *(private)*, `coordinate` *(private)*, `mapUrl` *(private)*
- `Support\ImageManifest`: `path`, `get`, `all`, `put`, `url`, `srcset`, `fallbackUrl`

**Enums** (26)

- `Enums\ContactMethod`: `label`, `icon`
- `Enums\ContentType`: `rules`
- `Enums\Department`: `label`
- `Enums\InquiryBudget`: `label`
- `Enums\InquiryProjectType`: `label`
- `Enums\InquiryStatus`: `label`, `tone`
- `Enums\InquiryType`: `label`
- `Enums\ProjectCategory`: `label`
- `Enums\ProjectStatus`: `label`, `tone`, `ongoingStatuses`
- `Enums\SubmissionStatus`: `label`, `tone`
- `Enums\TaskPriority`: `label`, `tone`, `weight`
- `Enums\TaskStatus`: `label`, `tone`, `openStatuses`, `doneStatuses`
- `Enums\TransactionCategory`: `label`, `type`
- `Enums\TransactionType`: `label`, `tone`

## 3. How to run the tests

Open a terminal in the project folder and use:

| What to run | Command |
|---|---|
| Every test in the project | `php artisan test` |
| All Group 3 model tests | `php artisan test tests/Feature/Models` |
| All enum tests | `php artisan test tests/Unit/Enums tests/Feature/Enums` |
| One test file | `php artisan test tests/Feature/Models/TaskRelationsAndScopesTest.php` |
| All tests for one method | `php artisan test --filter="Task::visibleTo"` |

The exact command for every file is in section 4 and above each table in section 7. As in Groups 1 and 2, the tests use a temporary in-memory SQLite database and the in-memory mailer, so they never touch the real MySQL database or send real e-mail. Tests that store or read files use Laravel's fake disks or temporary folders and never change the real `public/` or `storage/` files.

### How to read a Group 3 test

Every Group 3 test sits in a `describe('Class::method', …)` block named after the application method it tests, and has an `// Expected:` comment above it stating the expected result in plain words. That comment is the *Expected result* column in section 7. For example:

```php
describe('TaskPriority::weight', function () {
    // Expected: sorting shuffled priorities by weight, highest first, gives Urgent, High, Medium, Low.
    it('sorts priorities from most to least urgent', function () {
        $priorities = [TaskPriority::Medium, TaskPriority::Urgent, TaskPriority::Low, TaskPriority::High];

        usort($priorities, fn (TaskPriority $a, TaskPriority $b): int => $b->weight() <=> $a->weight());

        expect($priorities)->toBe([TaskPriority::Urgent, TaskPriority::High, TaskPriority::Medium, TaskPriority::Low]);
    });
});
```

## 4. Group 3 execution summary

Each Group 3 file was run on its own with the command shown. *Individual run* is the real result of that command; *Tests* is the number of test cases (`it` blocks) in the file and *Runs* counts each data set separately.

| # | Test file | Application class tested | Tests | Runs | Command | Individual run | Result |
|---:|---|---|---:|---:|---|---|---|
| 1 | `tests/Unit/Enums/ContactMethodTest.php` | `Enums\ContactMethod` | 4 | 7 | `php artisan test tests/Unit/Enums/ContactMethodTest.php` | 7 passed (8 assertions) | ✅ PASS |
| 2 | `tests/Unit/Enums/DepartmentTest.php` | `Enums\Department` | 2 | 9 | `php artisan test tests/Unit/Enums/DepartmentTest.php` | 9 passed (11 assertions) | ✅ PASS |
| 3 | `tests/Unit/Enums/InquiryBudgetTest.php` | `Enums\InquiryBudget` | 2 | 7 | `php artisan test tests/Unit/Enums/InquiryBudgetTest.php` | 7 passed (13 assertions) | ✅ PASS |
| 4 | `tests/Unit/Enums/InquiryProjectTypeTest.php` | `Enums\InquiryProjectType` | 2 | 8 | `php artisan test tests/Unit/Enums/InquiryProjectTypeTest.php` | 8 passed (9 assertions) | ✅ PASS |
| 5 | `tests/Unit/Enums/InquiryStatusTest.php` | `Enums\InquiryStatus` | 4 | 10 | `php artisan test tests/Unit/Enums/InquiryStatusTest.php` | 10 passed (15 assertions) | ✅ PASS |
| 6 | `tests/Unit/Enums/InquiryTypeTest.php` | `Enums\InquiryType` | 2 | 3 | `php artisan test tests/Unit/Enums/InquiryTypeTest.php` | 3 passed (5 assertions) | ✅ PASS |
| 7 | `tests/Unit/Enums/ProjectCategoryTest.php` | `Enums\ProjectCategory` | 2 | 9 | `php artisan test tests/Unit/Enums/ProjectCategoryTest.php` | 9 passed (11 assertions) | ✅ PASS |
| 8 | `tests/Unit/Enums/ProjectStatusMappingTest.php` | `Enums\ProjectStatus` | 6 | 12 | `php artisan test tests/Unit/Enums/ProjectStatusMappingTest.php` | 12 passed (17 assertions) | ✅ PASS |
| 9 | `tests/Unit/Enums/SubmissionStatusTest.php` | `Enums\SubmissionStatus` | 4 | 8 | `php artisan test tests/Unit/Enums/SubmissionStatusTest.php` | 8 passed (12 assertions) | ✅ PASS |
| 10 | `tests/Unit/Enums/TaskPriorityTest.php` | `Enums\TaskPriority` | 6 | 15 | `php artisan test tests/Unit/Enums/TaskPriorityTest.php` | 15 passed (20 assertions) | ✅ PASS |
| 11 | `tests/Unit/Enums/TaskStatusMappingTest.php` | `Enums\TaskStatus` | 8 | 16 | `php artisan test tests/Unit/Enums/TaskStatusMappingTest.php` | 16 passed (23 assertions) | ✅ PASS |
| 12 | `tests/Unit/Enums/TransactionCategoryMappingTest.php` | `Enums\TransactionCategory` | 4 | 29 | `php artisan test tests/Unit/Enums/TransactionCategoryMappingTest.php` | 29 passed (30 assertions) | ✅ PASS |
| 13 | `tests/Unit/Enums/TransactionTypeTest.php` | `Enums\TransactionType` | 4 | 6 | `php artisan test tests/Unit/Enums/TransactionTypeTest.php` | 6 passed (9 assertions) | ✅ PASS |
| 14 | `tests/Feature/Console/Commands/CreateUserCommandTest.php` | `Console\Commands\CreateUser` | 6 | 6 | `php artisan test tests/Feature/Console/Commands/CreateUserCommandTest.php` | 6 passed (34 assertions) | ✅ PASS |
| 15 | `tests/Feature/Console/Commands/GenerateResponsiveImageStepsTest.php` | `Console\Commands\GenerateResponsiveImage` | 15 | 20 | `php artisan test tests/Feature/Console/Commands/GenerateResponsiveImageStepsTest.php` | 20 passed (113 assertions) | ✅ PASS |
| 16 | `tests/Feature/Enums/ContentTypeTest.php` | `Enums\ContentType` | 5 | 10 | `php artisan test tests/Feature/Enums/ContentTypeTest.php` | 10 passed (17 assertions) | ✅ PASS |
| 17 | `tests/Feature/Http/Controllers/Admin/AdministratorControllerIndexShowTest.php` | `Http\Controllers\Admin\AdministratorController` | 6 | 6 | `php artisan test tests/Feature/Http/Controllers/Admin/AdministratorControllerIndexShowTest.php` | 6 passed (18 assertions) | ✅ PASS |
| 18 | `tests/Feature/Http/Controllers/Admin/DashboardControllerOverviewTest.php` | `Http\Controllers\Admin\DashboardController` | 5 | 5 | `php artisan test tests/Feature/Http/Controllers/Admin/DashboardControllerOverviewTest.php` | 5 passed (13 assertions) | ✅ PASS |
| 19 | `tests/Feature/Http/Controllers/Admin/EmployeeControllerShowTest.php` | `Http\Controllers\Admin\EmployeeController` | 4 | 4 | `php artisan test tests/Feature/Http/Controllers/Admin/EmployeeControllerShowTest.php` | 4 passed (6 assertions) | ✅ PASS |
| 20 | `tests/Feature/Http/Controllers/Admin/ProjectControllerIndexShowTest.php` | `Http\Controllers\Admin\ProjectController` | 6 | 6 | `php artisan test tests/Feature/Http/Controllers/Admin/ProjectControllerIndexShowTest.php` | 6 passed (14 assertions) | ✅ PASS |
| 21 | `tests/Feature/Http/Controllers/Admin/ProjectInquiryControllerIndexTest.php` | `Http\Controllers\Admin\ProjectInquiryController` | 3 | 3 | `php artisan test tests/Feature/Http/Controllers/Admin/ProjectInquiryControllerIndexTest.php` | 3 passed (11 assertions) | ✅ PASS |
| 22 | `tests/Feature/Http/Controllers/Admin/ReportControllerFiguresTest.php` | `Http\Controllers\Admin\ReportController` | 7 | 7 | `php artisan test tests/Feature/Http/Controllers/Admin/ReportControllerFiguresTest.php` | 7 passed (17 assertions) | ✅ PASS |
| 23 | `tests/Feature/Http/Controllers/Employee/DashboardControllerWorkTest.php` | `Http\Controllers\Employee\DashboardController` | 3 | 3 | `php artisan test tests/Feature/Http/Controllers/Employee/DashboardControllerWorkTest.php` | 3 passed (4 assertions) | ✅ PASS |
| 24 | `tests/Feature/Http/Controllers/Workspace/TaskAttachmentControllerTest.php` | `Http\Controllers\Workspace\TaskAttachmentController` | 3 | 3 | `php artisan test tests/Feature/Http/Controllers/Workspace/TaskAttachmentControllerTest.php` | 3 passed (10 assertions) | ✅ PASS |
| 25 | `tests/Feature/Http/Middleware/SecurityHeadersPolicyTest.php` | `Http\Middleware\SecurityHeaders` | 3 | 3 | `php artisan test tests/Feature/Http/Middleware/SecurityHeadersPolicyTest.php` | 3 passed (11 assertions) | ✅ PASS |
| 26 | `tests/Feature/Mail/NewProjectInquiryMessageTest.php` | `Mail\NewProjectInquiry` | 6 | 6 | `php artisan test tests/Feature/Mail/NewProjectInquiryMessageTest.php` | 6 passed (27 assertions) | ✅ PASS |
| 27 | `tests/Feature/Mail/ProjectInquiryConfirmationMessageTest.php` | `Mail\ProjectInquiryConfirmation` | 4 | 4 | `php artisan test tests/Feature/Mail/ProjectInquiryConfirmationMessageTest.php` | 4 passed (10 assertions) | ✅ PASS |
| 28 | `tests/Feature/Models/ActivityLogTest.php` | `Models\ActivityLog` | 5 | 5 | `php artisan test tests/Feature/Models/ActivityLogTest.php` | 5 passed (9 assertions) | ✅ PASS |
| 29 | `tests/Feature/Models/EmployeeProfileRelationsTest.php` | `Models\EmployeeProfile` | 5 | 5 | `php artisan test tests/Feature/Models/EmployeeProfileRelationsTest.php` | 5 passed (8 assertions) | ✅ PASS |
| 30 | `tests/Feature/Models/FinancialTransactionRelationsAndScopesTest.php` | `Models\FinancialTransaction` | 8 | 8 | `php artisan test tests/Feature/Models/FinancialTransactionRelationsAndScopesTest.php` | 8 passed (11 assertions) | ✅ PASS |
| 31 | `tests/Feature/Models/InquiryRelationsAndScopesTest.php` | `Models\Inquiry` | 6 | 6 | `php artisan test tests/Feature/Models/InquiryRelationsAndScopesTest.php` | 6 passed (8 assertions) | ✅ PASS |
| 32 | `tests/Feature/Models/ProjectImageTest.php` | `Models\ProjectImage` | 4 | 4 | `php artisan test tests/Feature/Models/ProjectImageTest.php` | 4 passed (7 assertions) | ✅ PASS |
| 33 | `tests/Feature/Models/ProjectRelationsAndScopesTest.php` | `Models\Project` | 37 | 38 | `php artisan test tests/Feature/Models/ProjectRelationsAndScopesTest.php` | 38 passed (48 assertions) | ✅ PASS |
| 34 | `tests/Feature/Models/ProjectUpdateTest.php` | `Models\ProjectUpdate` | 4 | 4 | `php artisan test tests/Feature/Models/ProjectUpdateTest.php` | 4 passed (4 assertions) | ✅ PASS |
| 35 | `tests/Feature/Models/ServiceTest.php` | `Models\Service` | 8 | 9 | `php artisan test tests/Feature/Models/ServiceTest.php` | 9 passed (11 assertions) | ✅ PASS |
| 36 | `tests/Feature/Models/TaskAttachmentRelationsTest.php` | `Models\TaskAttachment` | 6 | 6 | `php artisan test tests/Feature/Models/TaskAttachmentRelationsTest.php` | 6 passed (8 assertions) | ✅ PASS |
| 37 | `tests/Feature/Models/TaskCommentTest.php` | `Models\TaskComment` | 4 | 4 | `php artisan test tests/Feature/Models/TaskCommentTest.php` | 4 passed (6 assertions) | ✅ PASS |
| 38 | `tests/Feature/Models/TaskRelationsAndScopesTest.php` | `Models\Task` | 42 | 42 | `php artisan test tests/Feature/Models/TaskRelationsAndScopesTest.php` | 42 passed (52 assertions) | ✅ PASS |
| 39 | `tests/Feature/Models/TaskSubmissionTest.php` | `Models\TaskSubmission` | 9 | 9 | `php artisan test tests/Feature/Models/TaskSubmissionTest.php` | 9 passed (12 assertions) | ✅ PASS |
| 40 | `tests/Feature/Models/UserRelationsAndScopesTest.php` | `Models\User` | 32 | 32 | `php artisan test tests/Feature/Models/UserRelationsAndScopesTest.php` | 32 passed (38 assertions) | ✅ PASS |
| 41 | `tests/Feature/Models/VerificationCodePrunableTest.php` | `Models\VerificationCode` | 3 | 3 | `php artisan test tests/Feature/Models/VerificationCodePrunableTest.php` | 3 passed (4 assertions) | ✅ PASS |
| 42 | `tests/Feature/Models/WebsiteContentTest.php` | `Models\WebsiteContent` | 3 | 3 | `php artisan test tests/Feature/Models/WebsiteContentTest.php` | 3 passed (4 assertions) | ✅ PASS |
| 43 | `tests/Feature/Services/Email/EmailAdapterSendTest.php` | `Services\Email\EmailAdapter` | 2 | 2 | `php artisan test tests/Feature/Services/Email/EmailAdapterSendTest.php` | 2 passed (12 assertions) | ✅ PASS |
| 44 | `tests/Feature/Services/ProjectInquiryMailerTest.php` | `Services\ProjectInquiryMailer` | 6 | 6 | `php artisan test tests/Feature/Services/ProjectInquiryMailerTest.php` | 6 passed (12 assertions) | ✅ PASS |
| 45 | `tests/Feature/Services/TaskFileStorageTest.php` | `Services\TaskFileStorage` | 6 | 6 | `php artisan test tests/Feature/Services/TaskFileStorageTest.php` | 6 passed (24 assertions) | ✅ PASS |
| 46 | `tests/Feature/Support/FoundrioDataAccessorsTest.php` | `Support\FoundrioData` | 46 | 58 | `php artisan test tests/Feature/Support/FoundrioDataAccessorsTest.php` | 58 passed (106 assertions) | ✅ PASS |
| 47 | `tests/Feature/Support/ImageManifestTest.php` | `Support\ImageManifest` | 17 | 17 | `php artisan test tests/Feature/Support/ImageManifestTest.php` | 17 passed (28 assertions) | ✅ PASS |

**47 of 47 Group 3 files pass when run on their own.** In the full-suite run (section 5) the Group 3 files gave **492 runs: 492 passed, 0 failed, 0 errors, 0 skipped** (900 assertions).

| Group 3 area | Methods | Test cases | Runs | Status |
|---|---:|---:|---:|---|
| Models | 82 | 176 | 178 | ✅ all PASS |
| Controllers (read-only pages and file download) | 13 | 37 | 37 | ✅ all PASS |
| Console commands | 6 | 21 | 26 | ✅ all PASS |
| Middleware | 1 | 3 | 3 | ✅ all PASS |
| Mail | 5 | 10 | 10 | ✅ all PASS |
| Services | 7 | 14 | 14 | ✅ all PASS |
| Support classes | 25 | 63 | 75 | ✅ all PASS |
| Enums | 26 | 55 | 149 | ✅ all PASS |
| **Total** | **165** | **379** | **492** | ✅ all PASS |

## 5. Full test suite execution summary

Command: `php artisan test` (the whole project, every test file), run on 2026-11-24 after all Group 3 files were added.

| Measure | Result |
|---|---|
| Tests run | 2007 |
| **Passed** | **2007** |
| **Failed** | **0** |
| **Errors** | **0** |
| Skipped | 0 |
| Assertions | 6168 |
| Duration | 83.06s |

Last lines of the real terminal output:

```text

  Tests:    2007 passed (6168 assertions)
  Duration: 83.06s
```

Where the 2007 runs come from:

| Tests | Runs | Passed | Failed | Errors |
|---|---:|---:|---:|---:|
| Group 1 files (52 files, including the tests written before Phase 2 that live in the 14 extended files) | 691 | 691 | 0 | 0 |
| Group 2 files (47 files) | 314 | 314 | 0 | 0 |
| **Group 3 files (47 files)** | **492** | **492** | **0** | **0** |
| All other test files (written before Phase 2) | 510 | 510 | 0 | 0 |
| **Total** | **2007** | **2007** | **0** | **0** |

## 6. Group 1 and Group 2 regression check

After the Group 3 tests were added, every Group 1 and Group 2 test file was run again on its own. The tables compare each result with the result recorded when that group was completed. No Group 1 or Group 2 test file was edited, skipped or weakened in Group 3.

### Group 1 files (baseline 2026-11-12)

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

**52 of 52 Group 1 files** give the same result as before. In the full-suite run the Group 1 Phase 2 tests gave 518 runs, of which 518 passed.

### Group 2 files (baseline 2026-11-17)

| # | Group 2 test file | Result on 2026-11-17 | Result now | Same? |
|---:|---|---|---|---|
| 1 | `tests/Feature/Actions/Fortify/PasswordValidationRulesTest.php` | 3 passed (5 assertions) | 3 passed (5 assertions) | ✅ |
| 2 | `tests/Feature/Http/Controllers/Admin/AdministratorControllerStoreUpdateTest.php` | 4 passed (15 assertions) | 4 passed (15 assertions) | ✅ |
| 3 | `tests/Feature/Http/Controllers/Admin/AdministratorStatusControllerTest.php` | 3 passed (9 assertions) | 3 passed (9 assertions) | ✅ |
| 4 | `tests/Feature/Http/Controllers/Admin/EmployeeControllerDestroyTest.php` | 2 passed (7 assertions) | 2 passed (7 assertions) | ✅ |
| 5 | `tests/Feature/Http/Controllers/Admin/EmployeeControllerManagerOptionsTest.php` | 2 passed (4 assertions) | 2 passed (4 assertions) | ✅ |
| 6 | `tests/Feature/Http/Controllers/Admin/FinancialTransactionControllerCreateDestroyTest.php` | 4 passed (13 assertions) | 4 passed (13 assertions) | ✅ |
| 7 | `tests/Feature/Http/Controllers/Admin/ProjectControllerDestroyTest.php` | 2 passed (6 assertions) | 2 passed (6 assertions) | ✅ |
| 8 | `tests/Feature/Http/Controllers/Admin/ProjectControllerFormOptionsTest.php` | 2 passed (4 assertions) | 2 passed (4 assertions) | ✅ |
| 9 | `tests/Feature/Http/Controllers/Admin/ProjectUpdateControllerTest.php` | 2 passed (7 assertions) | 2 passed (7 assertions) | ✅ |
| 10 | `tests/Feature/Http/Controllers/Admin/TaskControllerFormOptionsTest.php` | 2 passed (5 assertions) | 2 passed (5 assertions) | ✅ |
| 11 | `tests/Feature/Http/Controllers/Workspace/MarkNotificationsReadControllerTest.php` | 2 passed (5 assertions) | 2 passed (5 assertions) | ✅ |
| 12 | `tests/Feature/Http/Controllers/Workspace/ProfileControllerUpdateTest.php` | 2 passed (8 assertions) | 2 passed (8 assertions) | ✅ |
| 13 | `tests/Feature/Http/Requests/Admin/DestroyEmployeeRequestTest.php` | 6 passed (7 assertions) | 6 passed (7 assertions) | ✅ |
| 14 | `tests/Feature/Http/Requests/Admin/DestroyFinancialTransactionRequestTest.php` | 6 passed (7 assertions) | 6 passed (7 assertions) | ✅ |
| 15 | `tests/Feature/Http/Requests/Admin/DestroyProjectInquiryRequestTest.php` | 7 passed (8 assertions) | 7 passed (8 assertions) | ✅ |
| 16 | `tests/Feature/Http/Requests/Admin/DestroyProjectRequestTest.php` | 6 passed (7 assertions) | 6 passed (7 assertions) | ✅ |
| 17 | `tests/Feature/Http/Requests/Admin/DestroyTaskRequestTest.php` | 9 passed (10 assertions) | 9 passed (10 assertions) | ✅ |
| 18 | `tests/Feature/Http/Requests/Admin/StoreAdministratorRequestTest.php` | 9 passed (13 assertions) | 9 passed (13 assertions) | ✅ |
| 19 | `tests/Feature/Http/Requests/Admin/StoreEmployeeRequestTest.php` | 15 passed (24 assertions) | 15 passed (24 assertions) | ✅ |
| 20 | `tests/Feature/Http/Requests/Admin/StoreFinancialTransactionRequestTest.php` | 9 passed (12 assertions) | 9 passed (12 assertions) | ✅ |
| 21 | `tests/Feature/Http/Requests/Admin/StoreProjectRequestTest.php` | 13 passed (19 assertions) | 13 passed (19 assertions) | ✅ |
| 22 | `tests/Feature/Http/Requests/Admin/StoreProjectUpdateRequestTest.php` | 6 passed (7 assertions) | 6 passed (7 assertions) | ✅ |
| 23 | `tests/Feature/Http/Requests/Admin/StoreTaskRequestTest.php` | 23 passed (36 assertions) | 23 passed (36 assertions) | ✅ |
| 24 | `tests/Feature/Http/Requests/Admin/UpdateAdministratorRequestTest.php` | 4 passed (5 assertions) | 4 passed (5 assertions) | ✅ |
| 25 | `tests/Feature/Http/Requests/Admin/UpdateAdministratorStatusRequestTest.php` | 8 passed (9 assertions) | 8 passed (9 assertions) | ✅ |
| 26 | `tests/Feature/Http/Requests/Admin/UpdateEmployeeRequestTest.php` | 6 passed (7 assertions) | 6 passed (7 assertions) | ✅ |
| 27 | `tests/Feature/Http/Requests/Admin/UpdateEmployeeStatusRequestTest.php` | 8 passed (9 assertions) | 8 passed (9 assertions) | ✅ |
| 28 | `tests/Feature/Http/Requests/Admin/UpdateProjectInquiryStatusRequestTest.php` | 10 passed (11 assertions) | 10 passed (11 assertions) | ✅ |
| 29 | `tests/Feature/Http/Requests/Admin/UpdateProjectRequestTest.php` | 4 passed (5 assertions) | 4 passed (5 assertions) | ✅ |
| 30 | `tests/Feature/Http/Requests/Admin/UpdateTaskAssignmentRequestTest.php` | 4 passed (5 assertions) | 4 passed (5 assertions) | ✅ |
| 31 | `tests/Feature/Http/Requests/Admin/UpdateTaskRequestTest.php` | 12 passed (13 assertions) | 12 passed (13 assertions) | ✅ |
| 32 | `tests/Feature/Http/Requests/Auth/LoginRequestTest.php` | 6 passed (8 assertions) | 6 passed (8 assertions) | ✅ |
| 33 | `tests/Feature/Http/Requests/StoreProjectInquiryRequestTest.php` | 10 passed (13 assertions) | 10 passed (13 assertions) | ✅ |
| 34 | `tests/Feature/Http/Requests/Workspace/StoreTaskCommentRequestTest.php` | 6 passed (7 assertions) | 6 passed (7 assertions) | ✅ |
| 35 | `tests/Feature/Http/Requests/Workspace/StoreTaskUpdateRequestTest.php` | 8 passed (10 assertions) | 8 passed (10 assertions) | ✅ |
| 36 | `tests/Feature/Http/Requests/Workspace/UpdateProfileRequestTest.php` | 8 passed (10 assertions) | 8 passed (10 assertions) | ✅ |
| 37 | `tests/Feature/Http/Requests/Workspace/UpdateTaskStatusRequestTest.php` | 8 passed (9 assertions) | 8 passed (9 assertions) | ✅ |
| 38 | `tests/Feature/Providers/AppServiceProviderTest.php` | 6 passed (23 assertions) | 6 passed (23 assertions) | ✅ |
| 39 | `tests/Feature/Providers/FortifyServiceProviderTest.php` | 2 passed (8 assertions) | 2 passed (8 assertions) | ✅ |
| 40 | `tests/Feature/Services/CompanyMetricsFinanceTest.php` | 6 passed (14 assertions) | 6 passed (14 assertions) | ✅ |
| 41 | `tests/Feature/Services/EmployeeAccountsTest.php` | 6 passed (20 assertions) | 6 passed (20 assertions) | ✅ |
| 42 | `tests/Feature/Services/TaskWorkflowActionsTest.php` | 19 passed (51 assertions) | 19 passed (51 assertions) | ✅ |
| 43 | `tests/Feature/View/Components/PictureTest.php` | 4 passed (8 assertions) | 4 passed (8 assertions) | ✅ |
| 44 | `tests/Feature/View/Components/Site/SeoTest.php` | 4 passed (21 assertions) | 4 passed (21 assertions) | ✅ |
| 45 | `tests/Feature/View/Components/Workspace/SidebarTest.php` | 9 passed (17 assertions) | 9 passed (17 assertions) | ✅ |
| 46 | `tests/Feature/View/Components/Workspace/TopbarTest.php` | 7 passed (8 assertions) | 7 passed (8 assertions) | ✅ |
| 47 | `tests/Unit/View/Components/Chart/ColumnsTest.php` | 10 passed (20 assertions) | 10 passed (20 assertions) | ✅ |

**47 of 47 Group 2 files** give the same result as before.

`git status` after the final run confirms that Group 3 only **added** files: the new test files and these two reports. No Group 1, Group 2 or other existing test file and nothing in `app/`, `routes/`, `resources/`, `config/`, `bootstrap/`, `database/` or `public/` was modified. The only application change in the working copy is still the approved one-line `Columns.php` fix from Group 2, byte-for-byte as approved. The tracked image manifest `public/images/site/manifest.json` is unmodified and no temporary test images were left in `public/images/site`.

## 7. Test case evidence

One table per test file. **Expected result** is the `// Expected:` comment written above each test in the source code. **Actual result** and **Status** come from the recorded full-suite run.

### `tests/Unit/Enums/ContactMethodTest.php`

Tests for App\Enums\ContactMethod: the label and icon shown for the client's preferred contact method on a project inquiry (Phase 2, Group 3).

- **Test class:** `Tests\Unit\Enums\ContactMethodTest`
- **Application class:** `App\Enums\ContactMethod`
- **Run this file:** `php artisan test tests/Unit/Enums/ContactMethodTest.php`
- **Individual run:** 7 passed (8 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | ContactMethod::label → it names each contact method for display | `ContactMethod::label()` | Email → "Email" and Phone → "Phone". | Passed in both data sets (2 assertions) | ✅ PASS |
| 2 | ContactMethod::label → it gives the right label for a value read back from the database | `ContactMethod::label()` | the value stored in the database ("phone") reads back as the label "Phone". | Passed (2 assertions) | ✅ PASS |
| 3 | ContactMethod::icon → it picks the matching icon for each contact method | `ContactMethod::icon()` | Email → the "mail" icon and Phone → the "phone" icon. | Passed in both data sets (2 assertions) | ✅ PASS |
| 4 | ContactMethod::icon → it only uses icons that the icon component can draw | `ContactMethod::icon()` | every icon name is one the x-icon component can draw (it has an @case for it), so no contact method ever shows an empty icon. | Passed in both data sets (2 assertions) | ✅ PASS |

### `tests/Unit/Enums/DepartmentTest.php`

Tests for App\Enums\Department: the name shown for each employee department (Phase 2, Group 3).

- **Test class:** `Tests\Unit\Enums\DepartmentTest`
- **Application class:** `App\Enums\Department`
- **Run this file:** `php artisan test tests/Unit/Enums/DepartmentTest.php`
- **Individual run:** 9 passed (11 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | Department::label → it names every department for display | `Department::label()` | each department has its full display name, e.g. mep → "MEP Engineering". | Passed in all 8 data sets (8 assertions) | ✅ PASS |
| 2 | Department::label → it gives every department a different, non-empty name | `Department::label()` | 8 departments give 8 different, non-empty names, so the department filter never shows two options with the same text. | Passed (3 assertions) | ✅ PASS |

### `tests/Unit/Enums/InquiryBudgetTest.php`

Tests for App\Enums\InquiryBudget: the budget ranges offered on the project inquiry form (Phase 2, Group 3).

- **Test class:** `Tests\Unit\Enums\InquiryBudgetTest`
- **Application class:** `App\Enums\InquiryBudget`
- **Run this file:** `php artisan test tests/Unit/Enums/InquiryBudgetTest.php`
- **Individual run:** 7 passed (13 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | InquiryBudget::label → it describes every budget range in taka | `InquiryBudget::label()` | each range reads in Bangladeshi taka, e.g. 10_to_50_lakh → "BDT 10 lakh – 50 lakh", and undecided → "Not sure yet". | Passed in all 6 data sets (6 assertions) | ✅ PASS |
| 2 | InquiryBudget::label → it names the currency on every money range, but not on "not sure yet" | `InquiryBudget::label()` | all five money ranges mention "BDT"; only "Not sure yet" does not. | Passed (7 assertions) | ✅ PASS |

### `tests/Unit/Enums/InquiryProjectTypeTest.php`

Tests for App\Enums\InquiryProjectType: the project types a client can choose on the project inquiry form (Phase 2, Group 3).

- **Test class:** `Tests\Unit\Enums\InquiryProjectTypeTest`
- **Application class:** `App\Enums\InquiryProjectType`
- **Run this file:** `php artisan test tests/Unit/Enums/InquiryProjectTypeTest.php`
- **Individual run:** 8 passed (9 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | InquiryProjectType::label → it names every project type for display | `InquiryProjectType::label()` | each type has its display name, e.g. commercial → "Commercial Project". | Passed in all 7 data sets (7 assertions) | ✅ PASS |
| 2 | InquiryProjectType::label → it gives every type a different name and reads stored values back correctly | `InquiryProjectType::label()` | 7 project types give 7 different names, and the value stored in the database ("interior_design") reads back as "Interior Design". | Passed (2 assertions) | ✅ PASS |

### `tests/Unit/Enums/InquiryStatusTest.php`

Tests for App\Enums\InquiryStatus: the name and badge colour of each inquiry follow-up status (Phase 2, Group 3).

- **Test class:** `Tests\Unit\Enums\InquiryStatusTest`
- **Application class:** `App\Enums\InquiryStatus`
- **Run this file:** `php artisan test tests/Unit/Enums/InquiryStatusTest.php`
- **Individual run:** 10 passed (15 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | InquiryStatus::label → it names every inquiry status for display | `InquiryStatus::label()` | New → "New", Reviewed → "Reviewed", In progress → "In progress", Completed → "Completed". | Passed in all 4 data sets (4 assertions) | ✅ PASS |
| 2 | InquiryStatus::label → it turns the stored value into readable words | `InquiryStatus::label()` | the value stored in the database ("in_progress") reads back as "In progress", not the raw value with an underscore. | Passed (2 assertions) | ✅ PASS |
| 3 | InquiryStatus::tone → it gives every inquiry status its badge colour | `InquiryStatus::tone()` | New → info, Reviewed → neutral, In progress → progress, Completed → success. | Passed in all 4 data sets (4 assertions) | ✅ PASS |
| 4 | InquiryStatus::tone → it uses only tones the status badge supports, one per status | `InquiryStatus::tone()` | every tone is one of the seven tones the status badge can colour, and the four statuses use four different tones, so they can be told apart at a glance. | Passed (5 assertions) | ✅ PASS |

### `tests/Unit/Enums/InquiryTypeTest.php`

Tests for App\Enums\InquiryType: the names of the two kinds of website inquiry (Phase 2, Group 3).

- **Test class:** `Tests\Unit\Enums\InquiryTypeTest`
- **Application class:** `App\Enums\InquiryType`
- **Run this file:** `php artisan test tests/Unit/Enums/InquiryTypeTest.php`
- **Individual run:** 3 passed (5 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | InquiryType::label → it names both kinds of inquiry | `InquiryType::label()` | Contact → "General Enquiry" and Quote → "Quote Request". | Passed in both data sets (2 assertions) | ✅ PASS |
| 2 | InquiryType::label → it reads stored values back as two different names | `InquiryType::label()` | the stored value "quote" reads back as "Quote Request" and "contact" as "General Enquiry", so the two kinds never share a name. | Passed (3 assertions) | ✅ PASS |

### `tests/Unit/Enums/ProjectCategoryTest.php`

Tests for App\Enums\ProjectCategory: the name shown for each project category (Phase 2, Group 3).

- **Test class:** `Tests\Unit\Enums\ProjectCategoryTest`
- **Application class:** `App\Enums\ProjectCategory`
- **Run this file:** `php artisan test tests/Unit/Enums/ProjectCategoryTest.php`
- **Individual run:** 9 passed (11 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | ProjectCategory::label → it names every project category for display | `ProjectCategory::label()` | each category has its display name, e.g. interior → "Interior Design". | Passed in all 8 data sets (8 assertions) | ✅ PASS |
| 2 | ProjectCategory::label → it gives every category a different, non-empty name | `ProjectCategory::label()` | 8 categories give 8 different, non-empty names. | Passed (3 assertions) | ✅ PASS |

### `tests/Unit/Enums/ProjectStatusMappingTest.php`

Tests for App\Enums\ProjectStatus: the name and badge colour of each project status, and the list of ongoing statuses (Phase 2, Group 3).

- **Test class:** `Tests\Unit\Enums\ProjectStatusMappingTest`
- **Application class:** `App\Enums\ProjectStatus`
- **Run this file:** `php artisan test tests/Unit/Enums/ProjectStatusMappingTest.php`
- **Individual run:** 12 passed (17 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | ProjectStatus::label → it names every project status for display | `ProjectStatus::label()` | Pending → "Pending", In Design → "In Design", Under Construction → "Under Construction", Completed → "Completed". | Passed in all 4 data sets (4 assertions) | ✅ PASS |
| 2 | ProjectStatus::label → it turns the stored value into readable words | `ProjectStatus::label()` | the stored value "under_construction" reads back as "Under Construction". | Passed (1 assertion) | ✅ PASS |
| 3 | ProjectStatus::tone → it gives every project status its badge colour | `ProjectStatus::tone()` | Pending → neutral, In Design → info, Under Construction → progress, Completed → success. | Passed in all 4 data sets (4 assertions) | ✅ PASS |
| 4 | ProjectStatus::tone → it uses only tones the status badge supports, one per status | `ProjectStatus::tone()` | every tone is one the status badge supports, and the four statuses use four different tones. | Passed (5 assertions) | ✅ PASS |
| 5 | ProjectStatus::ongoingStatuses → it lists the design and construction phases as ongoing | `ProjectStatus::ongoingStatuses()` | exactly [In Design, Under Construction], in that order. | Passed (1 assertion) | ✅ PASS |
| 6 | ProjectStatus::ongoingStatuses → it leaves out projects that have not started or are finished | `ProjectStatus::ongoingStatuses()` | Pending (not started) and Completed (finished) are not in the list. | Passed (2 assertions) | ✅ PASS |

### `tests/Unit/Enums/SubmissionStatusTest.php`

Tests for App\Enums\SubmissionStatus: the name and badge colour of each review status of a work submission (Phase 2, Group 3).

- **Test class:** `Tests\Unit\Enums\SubmissionStatusTest`
- **Application class:** `App\Enums\SubmissionStatus`
- **Run this file:** `php artisan test tests/Unit/Enums/SubmissionStatusTest.php`
- **Individual run:** 8 passed (12 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | SubmissionStatus::label → it names every review status for display | `SubmissionStatus::label()` | Pending → "Awaiting Review", Approved → "Approved", Revision Requested → "Revision Requested". | Passed in all 3 data sets (3 assertions) | ✅ PASS |
| 2 | SubmissionStatus::label → it reads stored values back as the reviewer-facing wording | `SubmissionStatus::label()` | the stored value "pending" reads back as "Awaiting Review" (not "Pending"), and "revision_requested" as "Revision Requested". | Passed (2 assertions) | ✅ PASS |
| 3 | SubmissionStatus::tone → it gives every review status its badge colour | `SubmissionStatus::tone()` | Pending → warning, Approved → success, Revision Requested → danger. | Passed in all 3 data sets (3 assertions) | ✅ PASS |
| 4 | SubmissionStatus::tone → it uses only tones the status badge supports, one per status | `SubmissionStatus::tone()` | every tone is one the status badge supports, and the three statuses use three different tones. | Passed (4 assertions) | ✅ PASS |

### `tests/Unit/Enums/TaskPriorityTest.php`

Tests for App\Enums\TaskPriority: the name, badge colour and sorting weight of each task priority (Phase 2, Group 3).

- **Test class:** `Tests\Unit\Enums\TaskPriorityTest`
- **Application class:** `App\Enums\TaskPriority`
- **Run this file:** `php artisan test tests/Unit/Enums/TaskPriorityTest.php`
- **Individual run:** 15 passed (20 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | TaskPriority::label → it names every priority for display | `TaskPriority::label()` | Low → "Low", Medium → "Medium", High → "High", Urgent → "Urgent". | Passed in all 4 data sets (4 assertions) | ✅ PASS |
| 2 | TaskPriority::label → it shows older "critical" tasks as Urgent | `TaskPriority::label()` | a task saved by an earlier version with the value "critical" still reads back as "Urgent". | Passed (2 assertions) | ✅ PASS |
| 3 | TaskPriority::tone → it gives every priority its badge colour | `TaskPriority::tone()` | Low → neutral, Medium → info, High → warning, Urgent → danger. | Passed in all 4 data sets (4 assertions) | ✅ PASS |
| 4 | TaskPriority::tone → it uses only tones the status badge supports, one per priority | `TaskPriority::tone()` | every tone is one the status badge supports, and the four priorities use four different tones. | Passed (5 assertions) | ✅ PASS |
| 5 | TaskPriority::weight → it gives every priority its numeric weight | `TaskPriority::weight()` | Low → 1, Medium → 2, High → 3, Urgent → 4. | Passed in all 4 data sets (4 assertions) | ✅ PASS |
| 6 | TaskPriority::weight → it sorts priorities from most to least urgent | `TaskPriority::weight()` | sorting shuffled priorities by weight, highest first, gives Urgent, High, Medium, Low. | Passed (1 assertion) | ✅ PASS |

### `tests/Unit/Enums/TaskStatusMappingTest.php`

Tests for App\Enums\TaskStatus: the name and badge colour of each task status, and the lists of open and done statuses (Phase 2, Group 3).

- **Test class:** `Tests\Unit\Enums\TaskStatusMappingTest`
- **Application class:** `App\Enums\TaskStatus`
- **Run this file:** `php artisan test tests/Unit/Enums/TaskStatusMappingTest.php`
- **Individual run:** 16 passed (23 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | TaskStatus::label → it names every task status for display | `TaskStatus::label()` | Pending → "Pending", In Progress → "In Progress", Completed → "Completed", Revision Required → "Revision Required", Approved → "Approved". | Passed in all 5 data sets (5 assertions) | ✅ PASS |
| 2 | TaskStatus::label → it turns the stored value into readable words | `TaskStatus::label()` | the stored value "revision_required" reads back as "Revision Required". | Passed (1 assertion) | ✅ PASS |
| 3 | TaskStatus::tone → it gives every task status its badge colour | `TaskStatus::tone()` | Pending → neutral, In Progress → progress, Completed → success, Revision Required → danger, Approved → accent. | Passed in all 5 data sets (5 assertions) | ✅ PASS |
| 4 | TaskStatus::tone → it uses only tones the status badge supports, one per status | `TaskStatus::tone()` | every tone is one the status badge supports, and the five statuses use five different tones. | Passed (6 assertions) | ✅ PASS |
| 5 | TaskStatus::openStatuses → it lists pending, in-progress and sent-back work as open | `TaskStatus::openStatuses()` | exactly [Pending, In Progress, Revision Required], in that order. | Passed (1 assertion) | ✅ PASS |
| 6 | TaskStatus::openStatuses → it leaves finished work out of the open list | `TaskStatus::openStatuses()` | Completed and Approved are not in the open list. | Passed (2 assertions) | ✅ PASS |
| 7 | TaskStatus::doneStatuses → it lists completed and approved work as done | `TaskStatus::doneStatuses()` | exactly [Completed, Approved], in that order. | Passed (1 assertion) | ✅ PASS |
| 8 | TaskStatus::doneStatuses → it never overlaps the open list and together they cover every status | `TaskStatus::doneStatuses()` | the done and open lists share no status, and together they hold all five statuses, so every task is counted exactly once on the dashboards. | Passed (2 assertions) | ✅ PASS |

### `tests/Unit/Enums/TransactionCategoryMappingTest.php`

Tests for App\Enums\TransactionCategory: the name of each ledger category and whether it is revenue or an expense (Phase 2, Group 3).

- **Test class:** `Tests\Unit\Enums\TransactionCategoryMappingTest`
- **Application class:** `App\Enums\TransactionCategory`
- **Run this file:** `php artisan test tests/Unit/Enums/TransactionCategoryMappingTest.php`
- **Individual run:** 29 passed (30 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | TransactionCategory::label → it names every ledger category for display | `TransactionCategory::label()` | each category has its display name, e.g. materials → "Construction materials", rent_and_utilities → "Rent & utilities". | Passed in all 14 data sets (14 assertions) | ✅ PASS |
| 2 | TransactionCategory::label → it gives every category a different name | `TransactionCategory::label()` | 14 categories give 14 different names, so no two ledger rows look alike. | Passed (2 assertions) | ✅ PASS |
| 3 | TransactionCategory::type → it files income categories as revenue | `TransactionCategory::type()` | project payment, design fee, consultancy fee and other income are Revenue. | Passed in all 4 data sets (4 assertions) | ✅ PASS |
| 4 | TransactionCategory::type → it files every other category as an expense | `TransactionCategory::type()` | the other ten categories (salaries … other expense) are Expense. | Passed in all 10 data sets (10 assertions) | ✅ PASS |

### `tests/Unit/Enums/TransactionTypeTest.php`

Tests for App\Enums\TransactionType: the name and badge colour of revenue and expense records (Phase 2, Group 3).

- **Test class:** `Tests\Unit\Enums\TransactionTypeTest`
- **Application class:** `App\Enums\TransactionType`
- **Run this file:** `php artisan test tests/Unit/Enums/TransactionTypeTest.php`
- **Individual run:** 6 passed (9 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | TransactionType::label → it names both transaction types | `TransactionType::label()` | Revenue → "Revenue" and Expense → "Expense". | Passed in both data sets (2 assertions) | ✅ PASS |
| 2 | TransactionType::label → it reads stored values back as their names | `TransactionType::label()` | the stored values "revenue" and "expense" read back as "Revenue" and "Expense". | Passed (2 assertions) | ✅ PASS |
| 3 | TransactionType::tone → it shows revenue as success and expenses as danger | `TransactionType::tone()` | Revenue → success (green) and Expense → danger (red). | Passed in both data sets (2 assertions) | ✅ PASS |
| 4 | TransactionType::tone → it uses two different tones the status badge supports | `TransactionType::tone()` | both tones are ones the status badge supports, and they differ from each other. | Passed (3 assertions) | ✅ PASS |

### `tests/Feature/Console/Commands/CreateUserCommandTest.php`

Tests for App\Console\Commands\CreateUser (php artisan user:create): asking for missing details, cleaning the email address and refusing invalid input (Phase 2, Group 3). Accounts are only ever created in the in-memory test database.

- **Test class:** `Tests\Feature\Console\Commands\CreateUserCommandTest`
- **Application class:** `App\Console\Commands\CreateUser`
- **Run this file:** `php artisan test tests/Feature/Console/Commands/CreateUserCommandTest.php`
- **Individual run:** 6 passed (34 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | CreateUser::handle → it asks for the name and email address when they are not given as options | `CreateUser::handle()` | without --name and --email the command asks for both, then creates an active employee with those details. | Passed (10 assertions) | ✅ PASS |
| 2 | CreateUser::handle → it removes surrounding spaces from the email address and stores it in lower case | `CreateUser::handle()` | an email typed as "  Rafi@Foundrio.TEST  " is stored as "rafi@foundrio.test". | Passed (4 assertions) | ✅ PASS |
| 3 | CreateUser::handle → it treats an existing address typed differently as already taken | `CreateUser::handle()` | an existing address typed in another case and with spaces is still "already taken" and no second account is created. | Passed (5 assertions) | ✅ PASS |
| 4 | CreateUser::handle → it refuses a password confirmation that does not match | `CreateUser::handle()` | a confirmation that differs from the password is refused ("does not match") and no account is created. | Passed (5 assertions) | ✅ PASS |
| 5 | CreateUser::handle → it refuses an email address that is not valid | `CreateUser::handle()` | "rafi-at-foundrio" is refused as an invalid email address and no account is created. | Passed (5 assertions) | ✅ PASS |
| 6 | CreateUser::handle → it refuses a name longer than 255 characters | `CreateUser::handle()` | a 256-character name is refused ("must not be greater than 255 characters") and no account is created. | Passed (5 assertions) | ✅ PASS |

### `tests/Feature/Console/Commands/GenerateResponsiveImageStepsTest.php`

Tests for App\Console\Commands\GenerateResponsiveImage (php artisan site:image): input checks, the width list, resizing, cropping, EXIF orientation and the clean-up of earlier variants (Phase 2, Group 3). Every test points the application's public folder at a new temporary directory, so the real public/images/site folder and its manifest are never read, written or deleted.

- **Test class:** `Tests\Feature\Console\Commands\GenerateResponsiveImageStepsTest`
- **Application class:** `App\Console\Commands\GenerateResponsiveImage`
- **Run this file:** `php artisan test tests/Feature/Console/Commands/GenerateResponsiveImageStepsTest.php`
- **Individual run:** 20 passed (113 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | GenerateResponsiveImage::handle → it refuses image types other than JPEG, PNG and WebP | `GenerateResponsiveImage::handle()` | a GIF is refused with "Only JPEG, PNG and WebP sources are supported." and nothing is written or registered. | Passed (4 assertions) | ✅ PASS |
| 2 | GenerateResponsiveImage::handle → it refuses a source file that does not exist | `GenerateResponsiveImage::handle()` | a path that does not exist is refused as "not a readable image" and nothing is written. | Passed (3 assertions) | ✅ PASS |
| 3 | GenerateResponsiveImage::handle → it uses the source width when every requested width would upscale | `GenerateResponsiveImage::handle()` | when every requested width is wider than the 500-pixel source, one 500-pixel WebP and a 500-pixel JPEG fallback are made. | Passed (3 assertions) | ✅ PASS |
| 4 | GenerateResponsiveImage::handle → it turns the name into a slug and cleans up the list of widths | `GenerateResponsiveImage::handle()` | the name "Hero Shot 2026" is stored as "hero-shot-2026"; duplicate, blank, zero, negative and non-numeric widths are dropped and the rest sorted: [400, 800]. | Passed (4 assertions) | ✅ PASS |
| 5 | GenerateResponsiveImage::handle → it makes the JPEG fallback at the largest width up to 1280 pixels | `GenerateResponsiveImage::handle()` | with widths 640, 1280 and 1600 the JPEG fallback is the 1280 version, the largest width not over 1280 pixels. | Passed (3 assertions) | ✅ PASS |
| 6 | GenerateResponsiveImage::resize (private, via handle) → it keeps the proportions of a landscape image when scaling it down | `GenerateResponsiveImage::resize()` *(private)* | a 1200×800 landscape at 640 wide becomes 640×427 (height rounded), for both the WebP and the JPEG. | Passed (3 assertions) | ✅ PASS |
| 7 | GenerateResponsiveImage::resize (private, via handle) → it keeps the proportions of a portrait image at every width | `GenerateResponsiveImage::resize()` *(private)* | a 600×900 portrait gives 300×450 and 600×900 variants; the source size is recorded unchanged. | Passed (7 assertions) | ✅ PASS |
| 8 | GenerateResponsiveImage::cropToRatio (private, via handle --ratio) → it crops a tall image to a wide ratio from its vertical centre | `GenerateResponsiveImage::cropToRatio()` *(private)* | a 900×1600 portrait cropped to 16:9 becomes 900×506, cut from the middle band (green), not the red top or blue bottom. | Passed (11 assertions) | ✅ PASS |
| 9 | GenerateResponsiveImage::cropToRatio (private, via handle --ratio) → it takes a square crop from the horizontal centre of a wide image | `GenerateResponsiveImage::cropToRatio()` *(private)* | a 300×100 image (red \| green \| blue stripes) cropped to 1:1 keeps only the centre: 100×100 and green at both edges. | Passed (9 assertions) | ✅ PASS |
| 10 | GenerateResponsiveImage::cropToRatio (private, via handle --ratio) → it ignores a ratio it cannot use | `GenerateResponsiveImage::cropToRatio()` *(private)* | a ratio that cannot be used (no number, a zero or a negative side) leaves the 400×300 image uncropped. | Passed in all 5 data sets (30 assertions) | ✅ PASS |
| 11 | GenerateResponsiveImage::applyExifOrientation (private, via handle) → it turns a sideways camera photo upright | `GenerateResponsiveImage::applyExifOrientation()` *(private)* | a 400×200 photo tagged "rotate 90° clockwise" (6) becomes a 200×400 portrait with the left (red) half on top; tagged "rotate 90° anticlockwise" (8) the right (blue) half is on top. | Passed in both data sets (12 assertions) | ✅ PASS |
| 12 | GenerateResponsiveImage::applyExifOrientation (private, via handle) → it turns an upside-down camera photo the right way up | `GenerateResponsiveImage::applyExifOrientation()` *(private)* | a photo tagged "upside down" (3) keeps its 400×200 size but is turned 180°: blue on the left, red on the right. | Passed (9 assertions) | ✅ PASS |
| 13 | GenerateResponsiveImage::applyExifOrientation (private, via handle) → it leaves an upright photo unchanged and strips its EXIF data | `GenerateResponsiveImage::applyExifOrientation()` *(private)* | orientation 1 (already upright) leaves the photo as it is (red left, blue right), and the JPEG fallback carries no EXIF orientation. | Passed (9 assertions) | ✅ PASS |
| 14 | GenerateResponsiveImage::deletePreviousVariants (private, via handle) → it removes the variants left by an earlier run of the same image | `GenerateResponsiveImage::deletePreviousVariants()` *(private)* | after a second run with only width 400, the 640 and 1024 files of the first run are gone. | Passed (4 assertions) | ✅ PASS |
| 15 | GenerateResponsiveImage::deletePreviousVariants (private, via handle) → it keeps files that belong to other images or are not variants | `GenerateResponsiveImage::deletePreviousVariants()` *(private)* | only files named exactly "hero-<digits>.webp\|jpg" are removed; other images and other file types are kept. | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Enums/ContentTypeTest.php`

Tests for App\Enums\ContentType: the validation rules applied to each kind of editable website text (Phase 2, Group 3). The rules are run through Laravel's validator, the same way a form would use them.

- **Test class:** `Tests\Feature\Enums\ContentTypeTest`
- **Application class:** `App\Enums\ContentType`
- **Run this file:** `php artisan test tests/Feature/Enums/ContentTypeTest.php`
- **Individual run:** 10 passed (17 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | ContentType::rules → it lets every kind of content be left empty | `ContentType::rules()` | every type lets the value be left empty (null passes). | Passed in all 5 data sets (5 assertions) | ✅ PASS |
| 2 | ContentType::rules → it limits the length of short and long text | `ContentType::rules()` | plain text allows 255 characters and refuses 256; long text allows 5000 and refuses 5001. | Passed in both data sets (4 assertions) | ✅ PASS |
| 3 | ContentType::rules → it accepts only a real email address for email content | `ContentType::rules()` | an email address passes, "not-an-email" is refused. | Passed (2 assertions) | ✅ PASS |
| 4 | ContentType::rules → it accepts only digits, spaces, +, brackets and dashes for phone content | `ContentType::rules()` | "+880 (17) 1234-5678" passes; letters or markup such as "<b>017</b>" are refused. | Passed (3 assertions) | ✅ PASS |
| 5 | ContentType::rules → it accepts only secure https links for URL content | `ContentType::rules()` | an https:// link passes; an http:// link and a javascript: link are refused. | Passed (3 assertions) | ✅ PASS |

### `tests/Feature/Http/Controllers/Admin/AdministratorControllerIndexShowTest.php`

Tests for App\Http\Controllers\Admin\AdministratorController::index and ::show: the super administrator's list of administrators and the page for one administrator (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Http\Controllers\Admin\AdministratorControllerIndexShowTest`
- **Application class:** `App\Http\Controllers\Admin\AdministratorController`
- **Run this file:** `php artisan test tests/Feature/Http/Controllers/Admin/AdministratorControllerIndexShowTest.php`
- **Individual run:** 6 passed (18 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | AdministratorController::index → it searches administrators by name or email | `Admin\AdministratorController::index()` | searching by part of the name ("tanvir") or of the email ("@tanvir-mail") lists only Tanvir Ahmed, and the page keeps the search term. | Passed (6 assertions) | ✅ PASS |
| 2 | AdministratorController::index → it lists only administrators, by name, fifteen per page | `Admin\AdministratorController::index()` | only Administrator accounts are listed (no super administrators or employees), sorted by name, 15 per page: 16 administrators give 15 on page 1 and the 16th on page 2. | Passed (2 assertions) | ✅ PASS |
| 3 | AdministratorController::index → it is only open to super administrators | `Admin\AdministratorController::index()` | an administrator and an employee both get 403 Forbidden. | Passed (2 assertions) | ✅ PASS |
| 4 | AdministratorController::show → it reports accounts that are not administrators as not found | `Admin\AdministratorController::show()` | the page of an employee's or a super administrator's account answers 404 Not Found, because it only exists for administrators. | Passed (2 assertions) | ✅ PASS |
| 5 | AdministratorController::show → it shows only the administrator's own activity, newest first, and counts their tasks | `Admin\AdministratorController::show()` | the recent activity shows only this administrator's entries, newest first ("Second step" before "First step"), and the created-task count is 2. | Passed (4 assertions) | ✅ PASS |
| 6 | AdministratorController::show → it is only open to super administrators | `Admin\AdministratorController::show()` | an administrator gets 403 Forbidden for another administrator's page and for their own. | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Http/Controllers/Admin/DashboardControllerOverviewTest.php`

Tests for App\Http\Controllers\Admin\DashboardController: which dashboard each administrator role gets, the upcoming-task list, the recent activity and the project inquiry totals (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Http\Controllers\Admin\DashboardControllerOverviewTest`
- **Application class:** `App\Http\Controllers\Admin\DashboardController`
- **Run this file:** `php artisan test tests/Feature/Http/Controllers/Admin/DashboardControllerOverviewTest.php`
- **Individual run:** 5 passed (13 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | DashboardController::__invoke → it gives each administrator role its own dashboard, with finances for super administrators only | `Admin\DashboardController::__invoke()` | a super administrator gets the "admin.dashboard.super-admin" view with the finances; an administrator gets "admin.dashboard.admin" with their team and no finances at all. | Passed (9 assertions) | ✅ PASS |
| 2 | DashboardController::__invoke → it lists at most six of the administrator's open tasks, nearest deadline first | `Admin\DashboardController::__invoke()` | "upcoming tasks" holds the administrator's six open tasks with the nearest deadlines, nearest first; a finished task and another administrator's task are left out even though their deadlines are earlier. | Passed (1 assertion) | ✅ PASS |
| 3 | DashboardController::__invoke → it shows the super administrator the eight newest activity entries | `Admin\DashboardController::__invoke()` | the super administrator's "recent activity" holds the 8 newest of 10 log entries, newest first ("Entry 10" down to "Entry 3"). | Passed (1 assertion) | ✅ PASS |
| 4 | DashboardController::inquirySummary (private, via the dashboard) → it counts nothing when there are no live project inquiries | `Admin\DashboardController::inquirySummary()` *(private)* | with only a contact message and a deleted project inquiry, every total is 0: total 0, new 0, unread 0, in progress 0, completed 0. | Passed (1 assertion) | ✅ PASS |
| 5 | DashboardController::inquirySummary (private, via the dashboard) → it counts unopened inquiries separately from their status | `Admin\DashboardController::inquirySummary()` *(private)* | total 5 (the reviewed one counts only here), new 1, unread 2 (every unopened inquiry, whatever its status), in progress 1, completed 2. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Controllers/Admin/EmployeeControllerShowTest.php`

Tests for App\Http\Controllers\Admin\EmployeeController::show: the profile page of one employee, with their tasks, projects and recent activity (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Http\Controllers\Admin\EmployeeControllerShowTest`
- **Application class:** `App\Http\Controllers\Admin\EmployeeController`
- **Run this file:** `php artisan test tests/Feature/Http/Controllers/Admin/EmployeeControllerShowTest.php`
- **Individual run:** 4 passed (6 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | EmployeeController::show → it reports accounts that are not employees as not found | `Admin\EmployeeController::show()` | the profile address of an administrator's or a super administrator's account answers 404 Not Found; only employees have a profile page. | Passed (2 assertions) | ✅ PASS |
| 2 | EmployeeController::show → it lists unfinished tasks first, then finished ones | `Admin\EmployeeController::show()` | unfinished tasks come first, nearest deadline first ("Due Monday", "Due Friday"), and the finished task comes last even though its deadline was earliest. | Passed (1 assertion) | ✅ PASS |
| 3 | EmployeeController::show → it lists at most ten of the employee's own tasks | `Admin\EmployeeController::show()` | of the employee's 11 tasks only 10 are listed, and another employee's task never appears. | Passed (1 assertion) | ✅ PASS |
| 4 | EmployeeController::show → it shows the employee's own eight newest activity entries and their projects by name | `Admin\EmployeeController::show()` | the recent activity holds the employee's 8 newest entries, newest first ("Step 9" down to "Step 2"), never another user's entry; the projects are listed by name ("Alpha Tower" before "Zeta Plaza"). | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Http/Controllers/Admin/ProjectControllerIndexShowTest.php`

Tests for App\Http\Controllers\Admin\ProjectController::index and ::show: the project list with its search and filters, and the page for one project (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Http\Controllers\Admin\ProjectControllerIndexShowTest`
- **Application class:** `App\Http\Controllers\Admin\ProjectController`
- **Run this file:** `php artisan test tests/Feature/Http/Controllers/Admin/ProjectControllerIndexShowTest.php`
- **Individual run:** 6 passed (14 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | ProjectController::index → it searches by name, client or location and filters by status | `Admin\ProjectController::index()` | "Banani" finds the project by its location and "Rahman" by its client; the "completed" status filter keeps only the completed project. | Passed (3 assertions) | ✅ PASS |
| 2 | ProjectController::index → it lets only super administrators filter by responsible administrator | `Admin\ProjectController::index()` | a super administrator filtering by manager sees only that administrator's project; an administrator's "manager" filter is ignored (managerId stays null) and they still see only their own project. | Passed (5 assertions) | ✅ PASS |
| 3 | ProjectController::index → it shows twelve projects per page, newest first | `Admin\ProjectController::index()` | 13 projects give 12 on page 1, newest first ("Project 13" … "Project 2"), and the oldest ("Project 1") alone on page 2. | Passed (2 assertions) | ✅ PASS |
| 4 | ProjectController::show → it lists the project's unfinished tasks before finished ones | `Admin\ProjectController::show()` | unfinished tasks come first by deadline ("Pour slab", "Fit windows"), then the finished one ("Survey site"), and each task points back to this project. | Passed (1 assertion) | ✅ PASS |
| 5 | ProjectController::show → it adds up this project's revenue and expenses for super administrators only | `Admin\ProjectController::show()` | the super administrator sees revenue 700000 (500000 + 200000) and expenses 300000 for this project only, ignoring another project's 999000; the responsible administrator gets no figures (null). | Passed (2 assertions) | ✅ PASS |
| 6 | ProjectController::show → it lists the team by name and the updates newest first | `Admin\ProjectController::show()` | team members are listed by name ("Anika", "Zahid") and the updates newest first ("Second update" before "First update"). | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Controllers/Admin/ProjectInquiryControllerIndexTest.php`

Tests for App\Http\Controllers\Admin\ProjectInquiryController::index: how the project inquiry list treats the search box and what it offers in its filters (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Http\Controllers\Admin\ProjectInquiryControllerIndexTest`
- **Application class:** `App\Http\Controllers\Admin\ProjectInquiryController`
- **Run this file:** `php artisan test tests/Feature/Http/Controllers/Admin/ProjectInquiryControllerIndexTest.php`
- **Individual run:** 3 passed (11 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | ProjectInquiryController::index → it trims spaces around the search term | `Admin\ProjectInquiryController::index()` | "   ayesha   " is trimmed to "ayesha", which is what the page keeps, and it still finds Ayesha's inquiry only. | Passed (3 assertions) | ✅ PASS |
| 2 | ProjectInquiryController::index → it ignores a search longer than one hundred characters | `Admin\ProjectInquiryController::index()` | a 101-character search is ignored (the search is empty and both inquiries are listed) instead of being run. | Passed (3 assertions) | ✅ PASS |
| 3 | ProjectInquiryController::index → it opens to super administrators and offers every status and project type as a filter | `Admin\ProjectInquiryController::index()` | a super administrator can open the list too, and the filters offer every inquiry status and project type (4 statuses, 7 project types). | Passed (5 assertions) | ✅ PASS |

### `tests/Feature/Http/Controllers/Admin/ReportControllerFiguresTest.php`

Tests for App\Http\Controllers\Admin\ReportController: who may open the reports, which figures each administrator role gets, the open tasks by priority and the monthly task trend (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Http\Controllers\Admin\ReportControllerFiguresTest`
- **Application class:** `App\Http\Controllers\Admin\ReportController`
- **Run this file:** `php artisan test tests/Feature/Http/Controllers/Admin/ReportControllerFiguresTest.php`
- **Individual run:** 7 passed (17 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | ReportController::__invoke → it adds the financial reports for super administrators only | `Admin\ReportController::__invoke()` | an administrator gets no financial figures (canViewFinances false, finances null, empty monthly and category lists); a super administrator gets them, with 12 months of figures. | Passed (10 assertions) | ✅ PASS |
| 2 | ReportController::__invoke → it limits an administrator's report to their own employees and projects | `Admin\ReportController::__invoke()` | an administrator's report lists only their own employee ("Mine") and their own project ("My Project"), not another administrator's. | Passed (2 assertions) | ✅ PASS |
| 3 | ReportController::__invoke → it is closed to employees | `Admin\ReportController::__invoke()` | an employee gets 403 Forbidden. | Passed (1 assertion) | ✅ PASS |
| 4 | ReportController::openTasksByPriority (private, via the reports page) → it counts open tasks per priority, including priorities with none | `Admin\ReportController::openTasksByPriority()` *(private)* | open tasks are counted per priority in the order Low, Medium, High, Urgent: Low 1, Medium 2, High 0, Urgent 1; the completed and approved tasks are not counted. | Passed (1 assertion) | ✅ PASS |
| 5 | ReportController::openTasksByPriority (private, via the reports page) → it counts only the tasks the administrator can see | `Admin\ReportController::openTasksByPriority()` *(private)* | an administrator's counts include only their own tasks: High 1, and 0 for the other administrator's two Urgent tasks. | Passed (1 assertion) | ✅ PASS |
| 6 | ReportController::taskTrend (private, via the reports page) → it counts tasks created and completed in each of the last six months | `Admin\ReportController::taskTrend()` *(private)* | on 15 Nov 2026 the trend covers Jun ’26 to Nov ’26, oldest first, with tasks created (Jun 1, Aug 1, Nov 2) and completed (Aug 1, Nov 1) per month; a task from May is outside the six months and not counted. | Passed (1 assertion) | ✅ PASS |
| 7 | ReportController::taskTrend (private, via the reports page) → it counts only the tasks the administrator can see | `Admin\ReportController::taskTrend()` *(private)* | an administrator's trend counts only their own task (Nov: created 1, completed 1); the other administrator's three tasks this month are not counted. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Controllers/Employee/DashboardControllerWorkTest.php`

Tests for App\Http\Controllers\Employee\DashboardController: what the employee's own dashboard lists (upcoming tasks, current projects, latest notifications) (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Http\Controllers\Employee\DashboardControllerWorkTest`
- **Application class:** `App\Http\Controllers\Employee\DashboardController`
- **Run this file:** `php artisan test tests/Feature/Http/Controllers/Employee/DashboardControllerWorkTest.php`
- **Individual run:** 3 passed (4 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | DashboardController::__invoke → it lists at most six of the employee's own open tasks, nearest deadline first | `Employee\DashboardController::__invoke()` | "upcoming tasks" holds the employee's six open tasks with the nearest deadlines, nearest first; their finished task and another employee's task are left out although their deadlines are earlier. | Passed (2 assertions) | ✅ PASS |
| 2 | DashboardController::__invoke → it lists the unfinished projects the employee is involved in, with their own open task count | `Employee\DashboardController::__invoke()` | the current projects are the unfinished ones the employee is on (as a team member or through a task), by name: "Alpha" with 2 of the employee's open tasks and "Beta" with 0; the completed project and a project they are not on are left out. | Passed (1 assertion) | ✅ PASS |
| 3 | DashboardController::__invoke → it shows the employee's five newest notifications | `Employee\DashboardController::__invoke()` | of the employee's 6 notifications only the 5 newest are shown, newest first, and a colleague's notification never appears. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Http/Controllers/Workspace/TaskAttachmentControllerTest.php`

Tests for App\Http\Controllers\Workspace\TaskAttachmentController: downloading a private task file safely (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Http\Controllers\Workspace\TaskAttachmentControllerTest`
- **Application class:** `App\Http\Controllers\Workspace\TaskAttachmentController`
- **Run this file:** `php artisan test tests/Feature/Http/Controllers/Workspace/TaskAttachmentControllerTest.php`
- **Individual run:** 3 passed (10 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | TaskAttachmentController::__invoke → it always sends the file as a plain download, never as a page | `Workspace\TaskAttachmentController::__invoke()` | even an HTML file is sent as a download ("attachment", original name "site-photo.html") with Content-Type "application/octet-stream" and "X-Content-Type-Options: nosniff", so the browser never renders it. | Passed (7 assertions) | ✅ PASS |
| 2 | TaskAttachmentController::__invoke → it answers not found when the stored file is missing | `Workspace\TaskAttachmentController::__invoke()` | 404 Not Found when the record exists but the file is missing from the disk. | Passed (1 assertion) | ✅ PASS |
| 3 | TaskAttachmentController::__invoke → it answers not found for files of a deleted task | `Workspace\TaskAttachmentController::__invoke()` | once the task is deleted, its files answer 404 Not Found, even for the super administrator. | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Http/Middleware/SecurityHeadersPolicyTest.php`

Tests for App\Http\Middleware\SecurityHeaders::contentSecurityPolicy: the exact Content-Security-Policy sent with each page, its per-request nonce and the extra sources allowed while the Vite development server runs (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Http\Middleware\SecurityHeadersPolicyTest`
- **Application class:** `App\Http\Middleware\SecurityHeaders`
- **Run this file:** `php artisan test tests/Feature/Http/Middleware/SecurityHeadersPolicyTest.php`
- **Individual run:** 3 passed (11 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | SecurityHeaders::contentSecurityPolicy (private, via handle) → it allows only the site itself, nonce-tagged scripts and styles, and the font host | `SecurityHeaders::contentSecurityPolicy()` *(private)* | on a plain HTTP request without the Vite dev server the policy is exactly "default-src 'self'; script-src 'self' 'nonce-…'; style-src 'self' 'nonce-…' https://fonts.bunny.net; font-src 'self' https://fonts.bunny.net data:; img-src 'self' data: blob:; connect-src 'self'; media-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'". | Passed (1 assertion) | ✅ PASS |
| 2 | SecurityHeaders::contentSecurityPolicy (private, via handle) → it uses a fresh nonce for every request | `SecurityHeaders::contentSecurityPolicy()` *(private)* | every request gets a new 40-character nonce, used in both script-src and style-src, so two requests never share one. | Passed (7 assertions) | ✅ PASS |
| 3 | SecurityHeaders::contentSecurityPolicy (private, via handle) → it adds the Vite development server while it is running | `SecurityHeaders::contentSecurityPolicy()` *(private)* | while the Vite dev server (http://[::1]:5173) runs, scripts may also load from it, styles allow 'unsafe-inline' (and drop the nonce), and connect-src adds the server and its websocket ws://[::1]:5173. | Passed (3 assertions) | ✅ PASS |

### `tests/Feature/Mail/NewProjectInquiryMessageTest.php`

Tests for App\Mail\NewProjectInquiry: the envelope, templates and detail rows of the email that tells the office about a new project inquiry (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Mail\NewProjectInquiryMessageTest`
- **Application class:** `App\Mail\NewProjectInquiry`
- **Run this file:** `php artisan test tests/Feature/Mail/NewProjectInquiryMessageTest.php`
- **Individual run:** 6 passed (27 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | NewProjectInquiry::envelope → it squeezes the spacing of the project title in the subject | `NewProjectInquiry::envelope()` | tabs, repeated spaces and spaces at the ends of the visitor's title are squeezed: "New Project Submission – Office fit-out phase 2". | Passed (1 assertion) | ✅ PASS |
| 2 | NewProjectInquiry::envelope → it sends replies only to the visitor and names no recipients itself | `NewProjectInquiry::envelope()` | exactly one reply-to address, the visitor's (ayesha@example.com, "Ayesha Rahman"), and no recipients on the envelope itself; the mailer adds the office. | Passed (7 assertions) | ✅ PASS |
| 3 | NewProjectInquiry::content → it uses the office HTML and plain-text templates | `NewProjectInquiry::content()` | the HTML template "mail.project-inquiry.new" and the plain-text template "mail.project-inquiry.new-text", given exactly the "details" and "reviewUrl" values. | Passed (3 assertions) | ✅ PASS |
| 4 | NewProjectInquiry::content → it links to the inquiry in the admin panel | `NewProjectInquiry::content()` | the review link is the absolute admin address of this inquiry (route admin.inquiries.show), ending in "/admin/inquiries/{id}". | Passed (3 assertions) | ✅ PASS |
| 5 | NewProjectInquiry::details (private, via content) → it lists the twelve submission rows in a fixed order | `NewProjectInquiry::details()` *(private)* | exactly twelve rows, in this order: Reference, Customer Name, Customer Email, Phone Number, Company, Project Name, Project Category, Project Location, Budget, Expected Start Date, Preferred Contact, Submission Date & Time. | Passed (1 assertion) | ✅ PASS |
| 6 | NewProjectInquiry::details (private, via content) → it turns stored values into readable text | `NewProjectInquiry::details()` *(private)* | a blank location reads "Not provided", the enums read as labels ("Interior Design", "Not sure yet", "Email"), the reference is "#" plus the padded id and the time reads "2 November 2026, 3:45 PM" followed by the application's time zone, e.g. "(Asia/Dhaka)". | Passed (12 assertions) | ✅ PASS |

### `tests/Feature/Mail/ProjectInquiryConfirmationMessageTest.php`

Tests for App\Mail\ProjectInquiryConfirmation: the envelope and templates of the confirmation email a visitor receives after submitting a project inquiry (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Mail\ProjectInquiryConfirmationMessageTest`
- **Application class:** `App\Mail\ProjectInquiryConfirmation`
- **Run this file:** `php artisan test tests/Feature/Mail/ProjectInquiryConfirmationMessageTest.php`
- **Individual run:** 4 passed (10 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | ProjectInquiryConfirmation::envelope → it sends replies to the configured office inbox | `ProjectInquiryConfirmation::envelope()` | replies go to whatever office inbox is configured: with projects@foundrio.test and the sender name "Foundrio Studio", the only reply-to address is "Foundrio Studio <projects@foundrio.test>". | Passed (3 assertions) | ✅ PASS |
| 2 | ProjectInquiryConfirmation::envelope → it uses a fixed subject that contains nothing the visitor typed | `ProjectInquiryConfirmation::envelope()` | the subject is always "Thank You for Choosing Foundrio – Project Request Received!", whatever the visitor typed as the project title. | Passed (2 assertions) | ✅ PASS |
| 3 | ProjectInquiryConfirmation::content → it uses the visitor templates with the website and office addresses | `ProjectInquiryConfirmation::content()` | the HTML template "mail.project-inquiry.confirmation" and the plain-text template "mail.project-inquiry.confirmation-text", with the website address (route "home") and the configured office email. | Passed (4 assertions) | ✅ PASS |
| 4 | ProjectInquiryConfirmation::content → it summarizes only the project name, type and submission date | `ProjectInquiryConfirmation::content()` | the summary repeats only three rows: Project Name "Lakeview Residence", Project Type "Residential Project" and Submitted Date "2 November 2026"; no phone, budget or other personal details. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Models/ActivityLogTest.php`

Tests for App\Models\ActivityLog: which staff member an audit entry belongs to and which record it is about (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Models\ActivityLogTest`
- **Application class:** `App\Models\ActivityLog`
- **Run this file:** `php artisan test tests/Feature/Models/ActivityLogTest.php`
- **Individual run:** 5 passed (9 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | ActivityLog::user → it is the staff member who did it, even after their account is deleted | `ActivityLog::user()` | the entry's user is the staff member stored in user_id, even after their account is soft-deleted. | Passed (1 assertion) | ✅ PASS |
| 2 | ActivityLog::user → it is empty for an entry not made by a signed-in user | `ActivityLog::user()` | an entry with no user (e.g. a failed sign-in for an unknown address) has no user (null). | Passed (1 assertion) | ✅ PASS |
| 3 | ActivityLog::subject → it resolves the record the entry is about from its short type name | `ActivityLog::subject()` | an entry stored with subject type "task" resolves to that Task, and one with type "project" resolves to that Project. | Passed (4 assertions) | ✅ PASS |
| 4 | ActivityLog::subject → it is empty for an entry that is not about a record | `ActivityLog::subject()` | an entry not about any record (sign-in) has no subject (null). | Passed (1 assertion) | ✅ PASS |
| 5 | ActivityLog::subject → it stores the short type name, not the class name, when a record is associated | `ActivityLog::subject()` | associating a task stores the short alias "task", not the PHP class name. | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Models/EmployeeProfileRelationsTest.php`

Tests for App\Models\EmployeeProfile: the employee account a staff profile belongs to and the administrator who manages the employee (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Models\EmployeeProfileRelationsTest`
- **Application class:** `App\Models\EmployeeProfile`
- **Run this file:** `php artisan test tests/Feature/Models/EmployeeProfileRelationsTest.php`
- **Individual run:** 5 passed (8 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | EmployeeProfile::user → it is the employee account the profile describes | `EmployeeProfile::user()` | the profile's user is the employee account stored in user_id. | Passed (2 assertions) | ✅ PASS |
| 2 | EmployeeProfile::user → it gives each profile its own account when loaded together | `EmployeeProfile::user()` | when two profiles are loaded together, each gets its own account. | Passed (2 assertions) | ✅ PASS |
| 3 | EmployeeProfile::manager → it is the administrator responsible for the employee | `EmployeeProfile::manager()` | the manager is the administrator stored in managed_by. | Passed (1 assertion) | ✅ PASS |
| 4 | EmployeeProfile::manager → it still names the manager after their account has been deleted | `EmployeeProfile::manager()` | the manager is still returned after their account is soft-deleted. | Passed (2 assertions) | ✅ PASS |
| 5 | EmployeeProfile::manager → it is empty for an employee nobody manages yet | `EmployeeProfile::manager()` | an employee without a managing administrator has no manager (null). | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Models/FinancialTransactionRelationsAndScopesTest.php`

Tests for App\Models\FinancialTransaction: who recorded an entry, the project it belongs to and the revenue and expenses query scopes (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Models\FinancialTransactionRelationsAndScopesTest`
- **Application class:** `App\Models\FinancialTransaction`
- **Run this file:** `php artisan test tests/Feature/Models/FinancialTransactionRelationsAndScopesTest.php`
- **Individual run:** 8 passed (11 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | FinancialTransaction::creator → it returns the user who recorded the entry | `FinancialTransaction::creator()` | the super administrator in created_by. | Passed (1 assertion) | ✅ PASS |
| 2 | FinancialTransaction::creator → it still finds a creator whose account was deleted | `FinancialTransaction::creator()` | the creator is still returned after their account is deleted, so the ledger keeps its history. | Passed (1 assertion) | ✅ PASS |
| 3 | FinancialTransaction::project → it returns the linked project, or null for a general entry | `FinancialTransaction::project()` | the linked project; an entry with no project (general overhead) gives null. | Passed (2 assertions) | ✅ PASS |
| 4 | FinancialTransaction::project → it still finds a deleted project | `FinancialTransaction::project()` | a deleted project is still returned, so old entries keep their project. | Passed (1 assertion) | ✅ PASS |
| 5 | FinancialTransaction::revenue (query scope) → it selects only revenue entries | `FinancialTransaction::revenue()` *(protected)* | only the two revenue entries, not the expense. | Passed (2 assertions) | ✅ PASS |
| 6 | FinancialTransaction::revenue (query scope) → it totals revenue without expenses or deleted entries | `FinancialTransaction::revenue()` *(protected)* | total revenue is 15000.00 (10000 + 5000); the expense and the deleted revenue entry are not counted. | Passed (1 assertion) | ✅ PASS |
| 7 | FinancialTransaction::expenses (query scope) → it selects only expense entries | `FinancialTransaction::expenses()` *(protected)* | only the two expense entries, not the revenue. | Passed (2 assertions) | ✅ PASS |
| 8 | FinancialTransaction::expenses (query scope) → it totals expenses without revenue or deleted entries | `FinancialTransaction::expenses()` *(protected)* | total expenses are 4500.00 (3000 + 1500); the revenue and the deleted expense are not counted. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Models/InquiryRelationsAndScopesTest.php`

Tests for App\Models\Inquiry: who handled an inquiry and the unread and quote request query scopes (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Models\InquiryRelationsAndScopesTest`
- **Application class:** `App\Models\Inquiry`
- **Run this file:** `php artisan test tests/Feature/Models/InquiryRelationsAndScopesTest.php`
- **Individual run:** 6 passed (8 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | Inquiry::handler → it returns the administrator handling the inquiry, or null | `Inquiry::handler()` | the administrator in handled_by; an inquiry nobody has handled gives null. | Passed (2 assertions) | ✅ PASS |
| 2 | Inquiry::handler → it still finds a handler whose account was deleted | `Inquiry::handler()` | the handler is still returned after their account is deleted. | Passed (1 assertion) | ✅ PASS |
| 3 | Inquiry::unread (query scope) → it selects inquiries whose status is still New | `Inquiry::unread()` *(protected)* | only the inquiry with status New, not the Reviewed, In progress or Completed ones. | Passed (1 assertion) | ✅ PASS |
| 4 | Inquiry::unread (query scope) → it goes by the New status, not by whether the inquiry was opened | `Inquiry::unread()` *(protected)* | the scope goes by status only: a New inquiry that has been opened is still selected, and a Reviewed inquiry that was never opened is not. | Passed (1 assertion) | ✅ PASS |
| 5 | Inquiry::quoteRequests (query scope) → it selects project quote requests, not contact messages | `Inquiry::quoteRequests()` *(protected)* | the two "Start a project" quote requests, not the contact message. | Passed (1 assertion) | ✅ PASS |
| 6 | Inquiry::quoteRequests (query scope) → it leaves out deleted quotes and combines with other scopes | `Inquiry::quoteRequests()` *(protected)* | a deleted quote request is left out, and combined with unread() only the New quote request remains. | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Models/ProjectImageTest.php`

Tests for App\Models\ProjectImage: the public URL of a gallery image and the project it belongs to (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Models\ProjectImageTest`
- **Application class:** `App\Models\ProjectImage`
- **Run this file:** `php artisan test tests/Feature/Models/ProjectImageTest.php`
- **Individual run:** 4 passed (7 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | ProjectImage::url → it gives the public URL of the stored image | `ProjectImage::url()` | the public-disk URL of the image, ending in "/storage/projects/banani/lobby.jpg". | Passed (2 assertions) | ✅ PASS |
| 2 | ProjectImage::url → it builds each image's URL from its own path | `ProjectImage::url()` | two images of the same project get two different URLs, each ending in its own file name. | Passed (3 assertions) | ✅ PASS |
| 3 | ProjectImage::project → it returns the project the image belongs to | `ProjectImage::project()` | the project the image was added to. | Passed (1 assertion) | ✅ PASS |
| 4 | ProjectImage::project → it does not return a deleted project | `ProjectImage::project()` | null once the project has been deleted, because this relationship does not include deleted projects. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Models/ProjectRelationsAndScopesTest.php`

Tests for App\Models\Project: unique slugs, the main image URL, relationships and query scopes (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Models\ProjectRelationsAndScopesTest`
- **Application class:** `App\Models\Project`
- **Run this file:** `php artisan test tests/Feature/Models/ProjectRelationsAndScopesTest.php`
- **Individual run:** 38 passed (48 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | Project::uniqueSlug → it turns the name into a URL slug when it is free | `Project::uniqueSlug()` | "Gulshan Tower Phase 2" → "gulshan-tower-phase-2" when no project uses it. | Passed (1 assertion) | ✅ PASS |
| 2 | Project::uniqueSlug → it adds the first free number when the slug is already taken | `Project::uniqueSlug()` | with "gulshan-tower" and "gulshan-tower-2" taken, the next slug is "gulshan-tower-3". | Passed (1 assertion) | ✅ PASS |
| 3 | Project::uniqueSlug → it counts deleted projects as using their slug | `Project::uniqueSlug()` | a deleted project still holds its slug, so the new one becomes "banani-residence-2". | Passed (1 assertion) | ✅ PASS |
| 4 | Project::uniqueSlug → it falls back to "project" for a name that gives an empty slug | `Project::uniqueSlug()` | a name with no letters or digits gives "project", then "project-2" once "project" is taken. | Passed (2 assertions) | ✅ PASS |
| 5 | Project::uniqueSlug → it shortens a very long name to 180 characters | `Project::uniqueSlug()` | a 250-character name gives a slug of at most 180 characters. | Passed (1 assertion) | ✅ PASS |
| 6 | Project::mainImageUrl → it gives the public URL of the main image | `Project::mainImageUrl()` | the public-disk URL of the stored main image, ending in "/storage/projects/gulshan/main.jpg". | Passed (2 assertions) | ✅ PASS |
| 7 | Project::mainImageUrl → it is null when the project has no main image | `Project::mainImageUrl()` | null when the project has no main image (null or empty path). | Passed in both data sets (2 assertions) | ✅ PASS |
| 8 | Project::images → it lists the gallery images by their sort order | `Project::images()` | images come back by sort_order (0, 1, 2), not in the order they were added. | Passed (1 assertion) | ✅ PASS |
| 9 | Project::images → it breaks sort-order ties by id and keeps to its own project | `Project::images()` | images with the same sort order keep the order they were added (lower id first), and another project's images are not included. | Passed (1 assertion) | ✅ PASS |
| 10 | Project::manager → it returns the responsible administrator | `Project::manager()` | the administrator named in manager_id. | Passed (1 assertion) | ✅ PASS |
| 11 | Project::manager → it still finds a deleted administrator, and is null without a manager | `Project::manager()` | a deleted administrator is still returned; a project with no manager gives null. | Passed (2 assertions) | ✅ PASS |
| 12 | Project::members → it lists the team members with who added them | `Project::members()` | both team members, each with the administrator who added them in pivot assigned_by. | Passed (2 assertions) | ✅ PASS |
| 13 | Project::members → it timestamps each membership and keeps to its own team | `Project::members()` | the pivot row records when the member was added (created_at set), and an employee on another project's team is not a member. | Passed (2 assertions) | ✅ PASS |
| 14 | Project::tasks → it lists the tasks filed under the project | `Project::tasks()` | only the two tasks filed under this project. | Passed (1 assertion) | ✅ PASS |
| 15 | Project::tasks → it leaves out deleted tasks | `Project::tasks()` | a deleted task is no longer listed (1 task left of 2). | Passed (1 assertion) | ✅ PASS |
| 16 | Project::updates → it lists the progress notes posted on the project | `Project::updates()` | the project's two progress notes, not the note on another project. | Passed (1 assertion) | ✅ PASS |
| 17 | Project::updates → it is empty for a project without progress notes | `Project::updates()` | an empty list for a project nobody has posted on. | Passed (1 assertion) | ✅ PASS |
| 18 | Project::transactions → it lists the ledger entries linked to the project | `Project::transactions()` | only the ledger entries linked to this project (2 of 3). | Passed (1 assertion) | ✅ PASS |
| 19 | Project::transactions → it leaves out deleted entries when totalling the project | `Project::transactions()` | a deleted entry is left out, so revenue for the project totals 5000.00. | Passed (1 assertion) | ✅ PASS |
| 20 | Project::creator → it returns the user who created the project | `Project::creator()` | the user in created_by. | Passed (1 assertion) | ✅ PASS |
| 21 | Project::creator → it still finds a deleted creator, and is null when nobody is recorded | `Project::creator()` | a deleted creator is still returned; no creator gives null. | Passed (2 assertions) | ✅ PASS |
| 22 | Project::editor → it returns the user who last edited the project | `Project::editor()` | the user in updated_by, not the creator. | Passed (1 assertion) | ✅ PASS |
| 23 | Project::editor → it still finds a deleted editor, and is null when nobody has edited it | `Project::editor()` | a deleted editor is still returned; no editor gives null. | Passed (2 assertions) | ✅ PASS |
| 24 | Project::withTaskProgress (query scope) → it adds the number of tasks and the number that are done | `Project::withTaskProgress()` *(protected)* | tasks_count 5 and done_tasks_count 2 (Completed and Approved count as done; Pending, In Progress and Revision Required do not). | Passed (2 assertions) | ✅ PASS |
| 25 | Project::withTaskProgress (query scope) → it counts each project separately and ignores deleted tasks | `Project::withTaskProgress()` *(protected)* | each project gets its own counts (2/1 and 0/0), and a deleted task is not counted. | Passed (2 assertions) | ✅ PASS |
| 26 | Project::visibleTo (query scope) → it shows a super administrator every project | `Project::visibleTo()` *(protected)* | a super administrator sees all three projects, including unmanaged ones. | Passed (1 assertion) | ✅ PASS |
| 27 | Project::visibleTo (query scope) → it limits an administrator to their own projects and shows employees none | `Project::visibleTo()` *(protected)* | an administrator sees only the project they manage; an employee sees none. | Passed (2 assertions) | ✅ PASS |
| 28 | Project::involving (query scope) → it finds projects the employee is on the team of or has tasks in | `Project::involving()` *(protected)* | the project the employee is a team member of, and the project where they have a task, but not a third project. | Passed (1 assertion) | ✅ PASS |
| 29 | Project::involving (query scope) → it ignores other employees' work and lists a project once | `Project::involving()` *(protected)* | another employee's team membership and tasks do not involve this employee, and a project that matches both ways is listed once. | Passed (1 assertion) | ✅ PASS |
| 30 | Project::ongoing (query scope) → it includes projects in design or under construction | `Project::ongoing()` *(protected)* | projects In Design or Under Construction are listed. | Passed (1 assertion) | ✅ PASS |
| 31 | Project::ongoing (query scope) → it leaves out pending and completed projects | `Project::ongoing()` *(protected)* | Pending and Completed projects are left out (count 0). | Passed (1 assertion) | ✅ PASS |
| 32 | Project::published (query scope) → it includes only projects published to the website | `Project::published()` *(protected)* | only the project marked is_published is listed. | Passed (1 assertion) | ✅ PASS |
| 33 | Project::published (query scope) → it does not treat a featured project as published | `Project::published()` *(protected)* | a featured but unpublished project is still left out. | Passed (1 assertion) | ✅ PASS |
| 34 | Project::featured (query scope) → it includes only featured projects | `Project::featured()` *(protected)* | only the project marked is_featured is listed. | Passed (1 assertion) | ✅ PASS |
| 35 | Project::featured (query scope) → it narrows to featured and published projects when combined with published | `Project::featured()` *(protected)* | combined with published(), only the project that is both featured and published remains (1 of 3). | Passed (1 assertion) | ✅ PASS |
| 36 | Project::ordered (query scope) → it orders by the manual sort order first | `Project::ordered()` *(protected)* | projects come back by sort_order 1, 2, 3 whatever their completion dates. | Passed (1 assertion) | ✅ PASS |
| 37 | Project::ordered (query scope) → it breaks ties by newest completion date, then newest record | `Project::ordered()` *(protected)* | with equal sort orders the most recently completed project comes first, and with equal dates too the newest record (highest id) comes first. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Models/ProjectUpdateTest.php`

Tests for App\Models\ProjectUpdate: the project a progress note belongs to and who wrote it (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Models\ProjectUpdateTest`
- **Application class:** `App\Models\ProjectUpdate`
- **Run this file:** `php artisan test tests/Feature/Models/ProjectUpdateTest.php`
- **Individual run:** 4 passed (4 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | ProjectUpdate::project → it returns the project the note was posted on | `ProjectUpdate::project()` | the project the note was posted on, not another project. | Passed (1 assertion) | ✅ PASS |
| 2 | ProjectUpdate::project → it does not return a deleted project | `ProjectUpdate::project()` | null once the project has been deleted, because this relationship does not include deleted projects. | Passed (1 assertion) | ✅ PASS |
| 3 | ProjectUpdate::author → it returns the administrator who wrote the note | `ProjectUpdate::author()` | the administrator in user_id. | Passed (1 assertion) | ✅ PASS |
| 4 | ProjectUpdate::author → it still finds an author whose account was deleted | `ProjectUpdate::author()` | the author is still returned after their account is deleted, so old notes keep their name. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Models/ServiceTest.php`

Tests for App\Models\Service: the image URL, who last edited a service and the published and ordered query scopes (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Models\ServiceTest`
- **Application class:** `App\Models\Service`
- **Run this file:** `php artisan test tests/Feature/Models/ServiceTest.php`
- **Individual run:** 9 passed (11 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | Service::imageUrl → it gives the public URL of the service image | `Service::imageUrl()` | the public-disk URL of the image, ending in "/storage/services/design.jpg". | Passed (2 assertions) | ✅ PASS |
| 2 | Service::imageUrl → it is null when the service has no image | `Service::imageUrl()` | null when the service has no image (null or empty path). | Passed in both data sets (2 assertions) | ✅ PASS |
| 3 | Service::editor → it returns the user who last edited the service | `Service::editor()` | the user in updated_by. | Passed (1 assertion) | ✅ PASS |
| 4 | Service::editor → it still finds a deleted editor, and is null when nobody has edited it | `Service::editor()` | a deleted editor is still returned; a service nobody edited gives null. | Passed (2 assertions) | ✅ PASS |
| 5 | Service::published (query scope) → it includes only services published to the website | `Service::published()` *(protected)* | only the published service is listed. | Passed (1 assertion) | ✅ PASS |
| 6 | Service::published (query scope) → it leaves out deleted services | `Service::published()` *(protected)* | a deleted service is left out even though it is marked published. | Passed (1 assertion) | ✅ PASS |
| 7 | Service::ordered (query scope) → it orders by the manual sort order | `Service::ordered()` *(protected)* | services come back by sort_order 1, 2, 3, not in the order they were added. | Passed (1 assertion) | ✅ PASS |
| 8 | Service::ordered (query scope) → it breaks ties by the order the services were added | `Service::ordered()` *(protected)* | services with the same sort order keep the order they were added (lowest id first). | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Models/TaskAttachmentRelationsTest.php`

Tests for App\Models\TaskAttachment: which task, work update and uploader a stored task file belongs to (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Models\TaskAttachmentRelationsTest`
- **Application class:** `App\Models\TaskAttachment`
- **Run this file:** `php artisan test tests/Feature/Models/TaskAttachmentRelationsTest.php`
- **Individual run:** 6 passed (8 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | TaskAttachment::task → it is the task the file was attached to | `TaskAttachment::task()` | the file's task is the task stored in task_id. | Passed (1 assertion) | ✅ PASS |
| 2 | TaskAttachment::task → it gives each file its own task when loaded together | `TaskAttachment::task()` | when several files are loaded together, each one gets its own task. | Passed (2 assertions) | ✅ PASS |
| 3 | TaskAttachment::submission → it is the work update a proof-of-work file was uploaded with | `TaskAttachment::submission()` | a proof-of-work file returns the work update it was uploaded with. | Passed (1 assertion) | ✅ PASS |
| 4 | TaskAttachment::submission → it is empty for a reference file attached to the brief | `TaskAttachment::submission()` | a brief file (no work update) has no submission (null). | Passed (1 assertion) | ✅ PASS |
| 5 | TaskAttachment::uploader → it is the person who uploaded the file | `TaskAttachment::uploader()` | the uploader is the user stored in uploaded_by. | Passed (1 assertion) | ✅ PASS |
| 6 | TaskAttachment::uploader → it still names the uploader after their account has been deleted | `TaskAttachment::uploader()` | the uploader is still returned after their account is soft-deleted. | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Models/TaskCommentTest.php`

Tests for App\Models\TaskComment: which task a comment was posted on and who wrote it (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Models\TaskCommentTest`
- **Application class:** `App\Models\TaskComment`
- **Run this file:** `php artisan test tests/Feature/Models/TaskCommentTest.php`
- **Individual run:** 4 passed (6 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | TaskComment::task → it is the task the comment was posted on | `TaskComment::task()` | the comment's task is the task stored in task_id. | Passed (1 assertion) | ✅ PASS |
| 2 | TaskComment::task → it gives each comment its own task when loaded together | `TaskComment::task()` | when comments on two tasks are loaded together, each gets its own task. | Passed (2 assertions) | ✅ PASS |
| 3 | TaskComment::author → it is the person who wrote the comment | `TaskComment::author()` | the author is the user stored in user_id. | Passed (1 assertion) | ✅ PASS |
| 4 | TaskComment::author → it still names the author after their account has been deleted | `TaskComment::author()` | the author is still returned after their account is soft-deleted, so old comments keep their name. | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Models/TaskRelationsAndScopesTest.php`

Tests for App\Models\Task: the task's related records (creator, approver, project, assignees, work updates, files, comments, audit entries), who it is assigned to or managed by, and the query scopes that decide which tasks each user sees (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Models\TaskRelationsAndScopesTest`
- **Application class:** `App\Models\Task`
- **Run this file:** `php artisan test tests/Feature/Models/TaskRelationsAndScopesTest.php`
- **Individual run:** 42 passed (52 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | Task::creator → it is the administrator who assigned the task | `Task::creator()` | the creator is the administrator stored in created_by. | Passed (1 assertion) | ✅ PASS |
| 2 | Task::creator → it still names the creator after their account has been deleted | `Task::creator()` | the creator is still returned after their account is soft-deleted. | Passed (2 assertions) | ✅ PASS |
| 3 | Task::approver → it is the administrator who approved the task, even after their account is deleted | `Task::approver()` | the approver is the administrator stored in approved_by, even after their account is soft-deleted. | Passed (1 assertion) | ✅ PASS |
| 4 | Task::approver → it is empty for a task nobody has approved | `Task::approver()` | a task nobody has approved has no approver (null). | Passed (1 assertion) | ✅ PASS |
| 5 | Task::project → it is the project the task belongs to | `Task::project()` | the task's project is the one stored in project_id. | Passed (1 assertion) | ✅ PASS |
| 6 | Task::project → it still returns the project after it has been deleted | `Task::project()` | a soft-deleted project is still returned, so old tasks keep their context. | Passed (2 assertions) | ✅ PASS |
| 7 | Task::project → it is empty for a task that is not part of a project | `Task::project()` | a task outside any project has no project (null). | Passed (1 assertion) | ✅ PASS |
| 8 | Task::assignees → it lists only the employees assigned to this task | `Task::assignees()` | only the two employees attached to this task are listed, not the employee assigned to another task. | Passed (1 assertion) | ✅ PASS |
| 9 | Task::assignees → it records who assigned each employee and when | `Task::assignees()` | the pivot row keeps who assigned the employee (assigned_by) and when (timestamps are filled). | Passed (2 assertions) | ✅ PASS |
| 10 | Task::submissions → it lists every work update posted on the task | `Task::submissions()` | the two work updates posted on this task are listed, the update on another task is not. | Passed (1 assertion) | ✅ PASS |
| 11 | Task::submissions → it is empty before anyone posts an update | `Task::submissions()` | a task without work updates has an empty list. | Passed (1 assertion) | ✅ PASS |
| 12 | Task::latestSubmission → it is the most recently posted work update | `Task::latestSubmission()` | of three updates on the task, the one posted last is returned. | Passed (1 assertion) | ✅ PASS |
| 13 | Task::latestSubmission → it gives each task its own newest update when loaded for several tasks | `Task::latestSubmission()` | when loaded for several tasks at once, each task gets its own newest update, and a task with no updates gets null. | Passed (3 assertions) | ✅ PASS |
| 14 | Task::attachments → it lists the brief files and the proof-of-work files of the task | `Task::attachments()` | both the brief file and the proof-of-work file of this task are listed, and no file from another task. | Passed (1 assertion) | ✅ PASS |
| 15 | Task::attachments → it is empty for a task without files | `Task::attachments()` | a task without files has an empty list. | Passed (1 assertion) | ✅ PASS |
| 16 | Task::briefAttachments → it lists only the reference files supplied with the brief | `Task::briefAttachments()` | only the file attached without a work update (the brief file) is listed. | Passed (1 assertion) | ✅ PASS |
| 17 | Task::briefAttachments → it is empty when every file was uploaded as proof of work | `Task::briefAttachments()` | a task whose only files are proof of work has no brief files. | Passed (2 assertions) | ✅ PASS |
| 18 | Task::comments → it lists the comments on the task | `Task::comments()` | the two comments on this task are listed, the comment on another task is not. | Passed (1 assertion) | ✅ PASS |
| 19 | Task::comments → it leaves out comments that have been deleted | `Task::comments()` | a deleted (soft-deleted) comment is no longer listed. | Passed (1 assertion) | ✅ PASS |
| 20 | Task::activities → it lists the audit entries recorded about the task | `Task::activities()` | the audit entry recorded about this task is listed, with subject type "task" (the morph-map alias, not the class name). | Passed (2 assertions) | ✅ PASS |
| 21 | Task::activities → it does not list entries about another kind of record with the same id | `Task::activities()` | an entry about a project with the same id as the task is not listed. | Passed (1 assertion) | ✅ PASS |
| 22 | Task::isAssignedTo → it is true only for an employee assigned to the task | `Task::isAssignedTo()` | true for the assigned employee, false for another employee. | Passed (2 assertions) | ✅ PASS |
| 23 | Task::isAssignedTo → it answers from the already-loaded assignees without another query | `Task::isAssignedTo()` | with the assignees already loaded, the answer comes from them and no database query is run. | Passed (2 assertions) | ✅ PASS |
| 24 | Task::isManagedBy → it is true for the administrator who assigned the task | `Task::isManagedBy()` | true for the administrator who created (assigned) the task. | Passed (1 assertion) | ✅ PASS |
| 25 | Task::isManagedBy → it is true for the project manager and for the manager of an assigned employee | `Task::isManagedBy()` | true for the manager of the task's project and for the manager of an assigned employee, even though neither created the task. | Passed (2 assertions) | ✅ PASS |
| 26 | Task::isManagedBy → it is false for an unrelated administrator | `Task::isManagedBy()` | false for an administrator with no link to the task. | Passed (1 assertion) | ✅ PASS |
| 27 | Task::assignedTo (query scope) → it returns only the tasks assigned to the user | `Task::assignedTo()` *(protected)* | only the two tasks assigned to the employee are returned, including one shared with a colleague. | Passed (1 assertion) | ✅ PASS |
| 28 | Task::assignedTo (query scope) → it does not count tasks the user created but is not assigned to | `Task::assignedTo()` *(protected)* | an administrator who created tasks but is assigned to none gets no tasks. | Passed (1 assertion) | ✅ PASS |
| 29 | Task::managedBy (query scope) → it returns tasks the administrator created, tasks in their projects and tasks of their employees | `Task::managedBy()` *(protected)* | the tasks the administrator created, the task in their project and the task of their employee are returned; another administrator's task is not. | Passed (1 assertion) | ✅ PASS |
| 30 | Task::managedBy (query scope) → it lists a task once even when the administrator is responsible for it in several ways | `Task::managedBy()` *(protected)* | a task linked to the administrator in all three ways is returned once. | Passed (1 assertion) | ✅ PASS |
| 31 | Task::visibleTo (query scope) → it shows a super administrator every task | `Task::visibleTo()` *(protected)* | a super administrator sees all three tasks. | Passed (1 assertion) | ✅ PASS |
| 32 | Task::visibleTo (query scope) → it shows an administrator only the tasks they manage | `Task::visibleTo()` *(protected)* | an administrator sees only the task they manage, not another administrator's task. | Passed (1 assertion) | ✅ PASS |
| 33 | Task::visibleTo (query scope) → it shows an employee only their own assignments | `Task::visibleTo()` *(protected)* | an employee sees only the task assigned to them. | Passed (1 assertion) | ✅ PASS |
| 34 | Task::visibleTo (query scope) → it shows an account with the retired User role nothing | `Task::visibleTo()` *(protected)* | an account with the retired User role sees no tasks at all. | Passed (1 assertion) | ✅ PASS |
| 35 | Task::open (query scope) → it returns tasks whose work is still outstanding | `Task::open()` *(protected)* | Pending, In Progress and Revision Required tasks are returned; Completed and Approved tasks are not. | Passed (1 assertion) | ✅ PASS |
| 36 | Task::open (query scope) → it returns nothing when all work is finished | `Task::open()` *(protected)* | no tasks are returned when every task is finished. | Passed (1 assertion) | ✅ PASS |
| 37 | Task::done (query scope) → it returns completed and approved tasks | `Task::done()` *(protected)* | only the Completed and Approved tasks are returned. | Passed (1 assertion) | ✅ PASS |
| 38 | Task::done (query scope) → it returns nothing while all work is still open | `Task::done()` *(protected)* | no tasks are returned while all work is still open. | Passed (1 assertion) | ✅ PASS |
| 39 | Task::overdue (query scope) → it returns open tasks past their deadline only | `Task::overdue()` *(protected)* | the open task past its deadline is returned; the open task still before its deadline and the completed task past its deadline are not. | Passed (1 assertion) | ✅ PASS |
| 40 | Task::overdue (query scope) → it treats a task as overdue only once the deadline has passed | `Task::overdue()` *(protected)* | a deadline one second ago is overdue; a deadline at this exact second is not yet overdue. | Passed (1 assertion) | ✅ PASS |
| 41 | Task::byUrgency (query scope) → it puts the nearest deadline first | `Task::byUrgency()` *(protected)* | tasks are ordered by deadline, nearest first: tomorrow, next week, next month. | Passed (1 assertion) | ✅ PASS |
| 42 | Task::byUrgency (query scope) → it puts the newest task first when deadlines are equal | `Task::byUrgency()` *(protected)* | tasks with the same deadline are ordered newest task (highest id) first. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Models/TaskSubmissionTest.php`

Tests for App\Models\TaskSubmission: the task a work update belongs to, who posted it, who reviewed it and the files uploaded with it (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Models\TaskSubmissionTest`
- **Application class:** `App\Models\TaskSubmission`
- **Run this file:** `php artisan test tests/Feature/Models/TaskSubmissionTest.php`
- **Individual run:** 9 passed (12 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | TaskSubmission::task → it is the task the work update was posted on | `TaskSubmission::task()` | the work update's task is the task stored in task_id. | Passed (1 assertion) | ✅ PASS |
| 2 | TaskSubmission::task → it gives each work update its own task when loaded together | `TaskSubmission::task()` | when updates on two tasks are loaded together, each gets its own task. | Passed (2 assertions) | ✅ PASS |
| 3 | TaskSubmission::submitter → it is the employee who posted the work update | `TaskSubmission::submitter()` | the submitter is the employee stored in user_id. | Passed (1 assertion) | ✅ PASS |
| 4 | TaskSubmission::submitter → it still names the employee after their account has been deleted | `TaskSubmission::submitter()` | the submitter is still returned after their account is soft-deleted. | Passed (2 assertions) | ✅ PASS |
| 5 | TaskSubmission::reviewer → it is the administrator who reviewed the work update | `TaskSubmission::reviewer()` | the reviewer is the administrator stored in reviewed_by. | Passed (1 assertion) | ✅ PASS |
| 6 | TaskSubmission::reviewer → it is empty while the update is awaiting review | `TaskSubmission::reviewer()` | an update still awaiting review has no reviewer (null). | Passed (2 assertions) | ✅ PASS |
| 7 | TaskSubmission::reviewer → it still names the reviewer after their account has been deleted | `TaskSubmission::reviewer()` | the reviewer is still returned after their account is soft-deleted. | Passed (1 assertion) | ✅ PASS |
| 8 | TaskSubmission::attachments → it lists only the files uploaded with this work update | `TaskSubmission::attachments()` | only the two files uploaded with this update are listed, not the task's brief file and not the file of another update on the same task. | Passed (1 assertion) | ✅ PASS |
| 9 | TaskSubmission::attachments → it is empty for an update posted without files | `TaskSubmission::attachments()` | an update posted with notes only has no files. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Models/UserRelationsAndScopesTest.php`

Tests for App\Models\User: relationships to profiles, projects, tasks, comments and audit entries, and the role, activity, statistics and management query scopes (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Models\UserRelationsAndScopesTest`
- **Application class:** `App\Models\User`
- **Run this file:** `php artisan test tests/Feature/Models/UserRelationsAndScopesTest.php`
- **Individual run:** 32 passed (38 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | User::employeeProfile → it returns the employee's staff profile | `User::employeeProfile()` | the employee's own staff profile, with its employee code. | Passed (2 assertions) | ✅ PASS |
| 2 | User::employeeProfile → it is null for an account without a staff profile | `User::employeeProfile()` | null for an administrator, who has no staff profile. | Passed (1 assertion) | ✅ PASS |
| 3 | User::managedProfiles → it lists the profiles of the employees the administrator manages | `User::managedProfiles()` | the two profiles naming this administrator in managed_by. | Passed (1 assertion) | ✅ PASS |
| 4 | User::managedProfiles → it is empty for an administrator who manages nobody | `User::managedProfiles()` | an empty list for an administrator nobody reports to, even when an unmanaged employee exists. | Passed (1 assertion) | ✅ PASS |
| 5 | User::managedProjects → it lists the projects the administrator is responsible for | `User::managedProjects()` | the two projects with this administrator in manager_id. | Passed (1 assertion) | ✅ PASS |
| 6 | User::managedProjects → it leaves out deleted projects | `User::managedProjects()` | a deleted project is no longer listed (1 of 2 left). | Passed (1 assertion) | ✅ PASS |
| 7 | User::projects → it lists the projects whose team the employee is on, with who added them | `User::projects()` | the project whose team includes the employee, with the administrator who added them in pivot assigned_by. | Passed (2 assertions) | ✅ PASS |
| 8 | User::projects → it does not count a project where the employee only has a task | `User::projects()` | a project where the employee only has a task is not listed, because projects() is about team membership. | Passed (1 assertion) | ✅ PASS |
| 9 | User::assignedTasks → it lists the tasks assigned to the user, with who assigned them | `User::assignedTasks()` | the two tasks assigned to the employee, each with the assigning administrator in pivot assigned_by. | Passed (2 assertions) | ✅ PASS |
| 10 | User::assignedTasks → it leaves out tasks the user only created, and deleted tasks | `User::assignedTasks()` | the administrator who created a task does not have it among their assigned tasks; a deleted task is left out of the employee's list. | Passed (2 assertions) | ✅ PASS |
| 11 | User::createdTasks → it lists the tasks the administrator created | `User::createdTasks()` | the two tasks with this administrator in created_by. | Passed (1 assertion) | ✅ PASS |
| 12 | User::createdTasks → it does not include tasks the user was only assigned | `User::createdTasks()` | the employee a task is assigned to has no created tasks. | Passed (1 assertion) | ✅ PASS |
| 13 | User::taskSubmissions → it lists the work updates the employee posted | `User::taskSubmissions()` | the two work updates the employee posted, not a colleague's. | Passed (1 assertion) | ✅ PASS |
| 14 | User::taskSubmissions → it is empty for a user who never posted a work update | `User::taskSubmissions()` | an employee who never posted gets an empty list. | Passed (1 assertion) | ✅ PASS |
| 15 | User::taskComments → it lists the comments the user wrote | `User::taskComments()` | the two comments the user wrote, not a colleague's. | Passed (1 assertion) | ✅ PASS |
| 16 | User::taskComments → it leaves out deleted comments | `User::taskComments()` | a deleted comment is no longer listed (1 of 2 left). | Passed (1 assertion) | ✅ PASS |
| 17 | User::activityLogs → it lists the audit entries recorded for the user | `User::activityLogs()` | the two audit entries recorded for this user, not another user's entry. | Passed (1 assertion) | ✅ PASS |
| 18 | User::activityLogs → it does not include entries recorded without a user | `User::activityLogs()` | entries without a user (e.g. a failed sign-in for an unknown address) belong to nobody, so the user's list stays empty. | Passed (1 assertion) | ✅ PASS |
| 19 | User::superAdmins (query scope) → it selects only super administrators | `User::superAdmins()` *(protected)* | only the super administrator account out of one of each role. | Passed (1 assertion) | ✅ PASS |
| 20 | User::superAdmins (query scope) → it includes deactivated super administrators | `User::superAdmins()` *(protected)* | a deactivated super administrator is still selected (the scope filters by role only). | Passed (1 assertion) | ✅ PASS |
| 21 | User::admins (query scope) → it selects only administrators, not super administrators | `User::admins()` *(protected)* | only the administrator, not the super administrator or the employee. | Passed (1 assertion) | ✅ PASS |
| 22 | User::admins (query scope) → it includes deactivated administrators but not deleted ones | `User::admins()` *(protected)* | an active and a deactivated administrator are both selected; a deleted one is not. | Passed (1 assertion) | ✅ PASS |
| 23 | User::employees (query scope) → it selects only employees | `User::employees()` *(protected)* | the two employees, not the administrators. | Passed (1 assertion) | ✅ PASS |
| 24 | User::employees (query scope) → it includes deactivated employees but not deleted ones | `User::employees()` *(protected)* | a deactivated employee is still an employee; a deleted one is left out. | Passed (1 assertion) | ✅ PASS |
| 25 | User::active (query scope) → it selects only accounts that are not deactivated | `User::active()` *(protected)* | only the account that has not been deactivated. | Passed (1 assertion) | ✅ PASS |
| 26 | User::active (query scope) → it combines with the role scopes | `User::active()` *(protected)* | combined with employees(), active administrators are left out, giving 1 active employee. | Passed (1 assertion) | ✅ PASS |
| 27 | User::withTaskStatistics (query scope) → it adds the assigned, done, open, overdue and on-time task counts | `User::withTaskStatistics()` *(protected)* | assigned 5, done 2, open 3, overdue 1, on time 1 (one done task finished before its deadline, one after it). | Passed (1 assertion) | ✅ PASS |
| 28 | User::withTaskStatistics (query scope) → it counts each user's own tasks and treats finished late work as not overdue | `User::withTaskStatistics()` *(protected)* | each employee is counted separately (1 assigned for one, 0 for the other), and a late finished task is not counted as overdue. | Passed (2 assertions) | ✅ PASS |
| 29 | User::managedBy (query scope) → it selects the employees whose profile names the administrator | `User::managedBy()` *(protected)* | only the two employees whose profile names this administrator. | Passed (1 assertion) | ✅ PASS |
| 30 | User::managedBy (query scope) → it leaves out employees without a manager or without a profile | `User::managedBy()` *(protected)* | an employee with no manager and an employee with no profile at all are left out (count 0). | Passed (1 assertion) | ✅ PASS |
| 31 | User::manageableBy (query scope) → it lets a super administrator manage every employee | `User::manageableBy()` *(protected)* | a super administrator may manage all three employees, managed or not, but no administrator accounts. | Passed (1 assertion) | ✅ PASS |
| 32 | User::manageableBy (query scope) → it limits an administrator to their own employees and gives employees none | `User::manageableBy()` *(protected)* | an administrator may manage only their own employee; an employee may manage nobody. | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Models/VerificationCodePrunableTest.php`

Tests for App\Models\VerificationCode: which old password-reset codes are deleted by the daily clean-up (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Models\VerificationCodePrunableTest`
- **Application class:** `App\Models\VerificationCode`
- **Run this file:** `php artisan test tests/Feature/Models/VerificationCodePrunableTest.php`
- **Individual run:** 3 passed (4 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | VerificationCode::prunable → it selects only codes that expired more than a day ago | `VerificationCode::prunable()` | only the code that expired more than a day ago is selected; a code that expired an hour ago and a code still valid are kept. | Passed (1 assertion) | ✅ PASS |
| 2 | VerificationCode::prunable → it keeps a code until a full day has passed since it expired | `VerificationCode::prunable()` | a code that expired exactly one day ago is kept; one second earlier it is selected. | Passed (1 assertion) | ✅ PASS |
| 3 | VerificationCode::prunable → it lets the prune delete the old codes and keep the recent ones | `VerificationCode::prunable()` | running the prune deletes the 2 old codes and leaves the recent one. | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Models/WebsiteContentTest.php`

Tests for App\Models\WebsiteContent: who last edited a block of website copy (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Models\WebsiteContentTest`
- **Application class:** `App\Models\WebsiteContent`
- **Run this file:** `php artisan test tests/Feature/Models/WebsiteContentTest.php`
- **Individual run:** 3 passed (4 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | WebsiteContent::editor → it is the administrator who last edited the copy | `WebsiteContent::editor()` | the editor is the administrator stored in updated_by. | Passed (1 assertion) | ✅ PASS |
| 2 | WebsiteContent::editor → it still names the editor after their account has been deleted | `WebsiteContent::editor()` | the editor is still returned after their account is soft-deleted. | Passed (2 assertions) | ✅ PASS |
| 3 | WebsiteContent::editor → it is empty for copy nobody has edited yet | `WebsiteContent::editor()` | copy that nobody has edited yet (seeded text) has no editor (null). | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Services/Email/EmailAdapterSendTest.php`

Tests for App\Services\Email\EmailAdapter::send: how the Adapter turns the application's EmailMessage into the Mailable that Laravel's mailer sends (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Services\Email\EmailAdapterSendTest`
- **Application class:** `App\Services\Email\EmailAdapter`
- **Run this file:** `php artisan test tests/Feature/Services/Email/EmailAdapterSendTest.php`
- **Individual run:** 2 passed (12 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | EmailAdapter::send → it translates the message into one Mailable for the mailer | `Email\EmailAdapter::send()` | the mailer receives exactly one Mailable, addressed to jane@example.com with the subject "Your code", the HTML template "mail.message", the plain-text template "mail.message-text" and every part of the message as template data. | Passed (7 assertions) | ✅ PASS |
| 2 | EmailAdapter::send → it sends a message that has no code and no closing lines | `Email\EmailAdapter::send()` | a message without a code or closing lines is still sent once; its text shows the heading and intro and no code, and its data holds code null and no closing lines. | Passed (5 assertions) | ✅ PASS |

### `tests/Feature/Services/ProjectInquiryMailerTest.php`

Tests for App\Services\ProjectInquiryMailer: emailing a stored project inquiry to the visitor and to the office, and what happens when sending fails (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Services\ProjectInquiryMailerTest`
- **Application class:** `App\Services\ProjectInquiryMailer`
- **Run this file:** `php artisan test tests/Feature/Services/ProjectInquiryMailerTest.php`
- **Individual run:** 6 passed (12 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | ProjectInquiryMailer::sendConfirmation → it sends the visitor their confirmation and reports success | `ProjectInquiryMailer::sendConfirmation()` | returns true and sends exactly one email, the confirmation, to "Ayesha Rahman <ayesha@example.com>", and nothing to the office. | Passed (4 assertions) | ✅ PASS |
| 2 | ProjectInquiryMailer::sendConfirmation → it reports failure instead of throwing when the email cannot be sent | `ProjectInquiryMailer::sendConfirmation()` | when the mail server refuses the message, it returns false instead of throwing, so the visitor's saved inquiry is not lost. | Passed (1 assertion) | ✅ PASS |
| 3 | ProjectInquiryMailer::notifyOffice → it notifies the configured office inbox and reports success | `ProjectInquiryMailer::notifyOffice()` | returns true and sends exactly one email, the new-inquiry notice, to the configured office inbox office@foundrio.test and not to the visitor. | Passed (3 assertions) | ✅ PASS |
| 4 | ProjectInquiryMailer::notifyOffice → it reports failure instead of throwing when the office cannot be notified | `ProjectInquiryMailer::notifyOffice()` | when the mail server refuses the message, it returns false instead of throwing. | Passed (1 assertion) | ✅ PASS |
| 5 | ProjectInquiryMailer::deliver (private, via sendConfirmation and notifyOffice) → it sends immediately rather than queueing | `ProjectInquiryMailer::deliver()` *(private)* | both emails are sent straight away, none is put on the queue. | Passed (2 assertions) | ✅ PASS |
| 6 | ProjectInquiryMailer::deliver (private, via sendConfirmation and notifyOffice) → it logs a failure with the inquiry id but without the recipient's address | `ProjectInquiryMailer::deliver()` *(private)* | a failure is logged once as "Project inquiry email could not be sent." with only the inquiry id, the email class (NewProjectInquiry) and the exception; the recipient's address is not in the log. | Passed (1 assertion) | ✅ PASS |

### `tests/Feature/Services/TaskFileStorageTest.php`

Tests for App\Services\TaskFileStorage: storing task files privately under generated names, removing them again, and cleaning the display name (Phase 2, Group 3).

- **Test class:** `Tests\Feature\Services\TaskFileStorageTest`
- **Application class:** `App\Services\TaskFileStorage`
- **Run this file:** `php artisan test tests/Feature/Services/TaskFileStorageTest.php`
- **Individual run:** 6 passed (24 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | TaskFileStorage::store → it stores a briefing file privately and records its details | `TaskFileStorage::store()` | the file is saved on the private "local" disk in task-attachments/{task id}/ under a generated name, and the record keeps the original name "Site plan.pdf", the type "application/pdf", the size 122880 bytes, the uploader and the task, with no work update (a briefing file). | Passed (12 assertions) | ✅ PASS |
| 2 | TaskFileStorage::store → it links a file stored with a work update to that update | `TaskFileStorage::store()` | a file stored with a work update is linked to that update, so it counts as proof of work. | Passed (2 assertions) | ✅ PASS |
| 3 | TaskFileStorage::delete → it removes exactly the given files from the disk | `TaskFileStorage::delete()` | the two given files are removed from the disk; a third file that was not given stays. | Passed (3 assertions) | ✅ PASS |
| 4 | TaskFileStorage::delete → it tolerates missing files and leaves the records alone | `TaskFileStorage::delete()` | deleting a file that is already gone, or an empty list, raises no error, and the attachment records themselves are left in the database. | Passed (1 assertion) | ✅ PASS |
| 5 | TaskFileStorage::displayName (private, via store) → it keeps only the file name, without any folders | `TaskFileStorage::displayName()` *(private)* | folder parts of the uploaded name are dropped: "C:\Users\Arif\plan.pdf" → "plan.pdf" and "../../secret/report.pdf" → "report.pdf". | Passed (2 assertions) | ✅ PASS |
| 6 | TaskFileStorage::displayName (private, via store) → it removes control characters, shortens long names and falls back to a generic name | `TaskFileStorage::displayName()` *(private)* | control characters are removed ("site" + NUL + BEL + "plan.pdf" → "siteplan.pdf"), a 250-character name is cut to 200 characters, and a name with nothing left falls back to "file.pdf". | Passed (4 assertions) | ✅ PASS |

### `tests/Feature/Support/FoundrioDataAccessorsTest.php`

Tests for App\Support\FoundrioData: reading the scraped company data and the hand-entered upcoming projects, and how each upcoming project is cleaned up (Phase 2, Group 3). The tests read the fixture tests/Fixtures/foundrio.json (through useFoundrioFixture() in tests/Pest.php) or temporary copies of it, never the real files in resources/data.

- **Test class:** `Tests\Feature\Support\FoundrioDataAccessorsTest`
- **Application class:** `App\Support\FoundrioData`
- **Run this file:** `php artisan test tests/Feature/Support/FoundrioDataAccessorsTest.php`
- **Individual run:** 58 passed (106 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | FoundrioData::company → it returns the company details from the data file | `FoundrioData::company()` | the company name, both email addresses, the map link and the contact page it was scraped from. | Passed (4 assertions) | ✅ PASS |
| 2 | FoundrioData::company → it keeps details the website does not publish as null | `FoundrioData::company()` | details the website does not publish (phone, Facebook page) stay null; nothing is filled in. | Passed (4 assertions) | ✅ PASS |
| 3 | FoundrioData::scrapedAt → it returns when the data was scraped | `FoundrioData::scrapedAt()` | "2026-10-01T09:00:00.000Z", the time recorded in the file's meta section. | Passed (1 assertion) | ✅ PASS |
| 4 | FoundrioData::scrapedAt → it reads the time from the meta section, not from a record | `FoundrioData::scrapedAt()` | the meta time (2026-11-20T06:30:00.000Z) is returned even though the company record still carries the older time. | Passed (2 assertions) | ✅ PASS |
| 5 | FoundrioData::teamMembers → it lists the team members in the order the website shows them | `FoundrioData::teamMembers()` | the two team members in the website's order, with their names and roles. | Passed (1 assertion) | ✅ PASS |
| 6 | FoundrioData::teamMembers → it returns an empty list when nobody is listed | `FoundrioData::teamMembers()` | an empty list when the website lists no team members. | Passed (1 assertion) | ✅ PASS |
| 7 | FoundrioData::projectCategories → it keeps the website's order instead of sorting the categories | `FoundrioData::projectCategories()` | with the website's category list reversed, the result follows that order: residential, interior, commercial. | Passed (1 assertion) | ✅ PASS |
| 8 | FoundrioData::projectCategories → it starts listing a category once a project belongs to it | `FoundrioData::projectCategories()` | "Mixed use" appears, with a count of 1, as soon as one project is listed under it. | Passed (2 assertions) | ✅ PASS |
| 9 | FoundrioData::projectCategories → it is empty when there are no completed projects | `FoundrioData::projectCategories()` | no categories at all when there are no completed projects. | Passed (1 assertion) | ✅ PASS |
| 10 | FoundrioData::completedProjects → it returns every completed project when no category is given | `FoundrioData::completedProjects()` | all five portfolio projects, in the order of the file. | Passed (1 assertion) | ✅ PASS |
| 11 | FoundrioData::completedProjects → it returns no projects for a category without projects | `FoundrioData::completedProjects()` | an empty list for a category no project belongs to (religious) or that does not exist. | Passed in both data sets (2 assertions) | ✅ PASS |
| 12 | FoundrioData::completedProjects → it matches the category slug exactly | `FoundrioData::completedProjects()` | the category must match the slug exactly: "Residential" and "resident" find nothing. | Passed in both data sets (2 assertions) | ✅ PASS |
| 13 | FoundrioData::findCompletedProject → it finds a completed project by its slug | `FoundrioData::findCompletedProject()` | "masud-residence" finds project 9773, "Masud Residence", marked completed. | Passed (3 assertions) | ✅ PASS |
| 14 | FoundrioData::findCompletedProject → it returns null when no project has exactly that slug | `FoundrioData::findCompletedProject()` | null for an unknown slug, a slug in another case and a partial slug. | Passed in all 3 data sets (3 assertions) | ✅ PASS |
| 15 | FoundrioData::serviceGroups → it lists the service groups in website order | `FoundrioData::serviceGroups()` | Design, Development and Engineering in that order; Engineering has no published title (null). | Passed (3 assertions) | ✅ PASS |
| 16 | FoundrioData::serviceGroups → it returns an empty list when there are no service groups | `FoundrioData::serviceGroups()` | an empty list when the website publishes no service groups. | Passed (1 assertion) | ✅ PASS |
| 17 | FoundrioData::services → it lists every service with the group it belongs to | `FoundrioData::services()` | three services, each belonging to one of the published service groups. | Passed (4 assertions) | ✅ PASS |
| 18 | FoundrioData::services → it keeps the order of the data file | `FoundrioData::services()` | with the services reversed in the file, they come back reversed: the file order is kept, not sorted. | Passed (1 assertion) | ✅ PASS |
| 19 | FoundrioData::stats → it returns the published company figures | `FoundrioData::stats()` | "10+ Years of experience" and "250+ Design projects completed", with whole-number values. | Passed (1 assertion) | ✅ PASS |
| 20 | FoundrioData::stats → it returns an empty list when no figures are published | `FoundrioData::stats()` | an empty list when the website publishes no figures. | Passed (1 assertion) | ✅ PASS |
| 21 | FoundrioData::futureProjects → it limits the upcoming projects to one location | `FoundrioData::futureProjects()` | filtering by "uttara" returns only the two Uttara projects, in file order. | Passed (2 assertions) | ✅ PASS |
| 22 | FoundrioData::futureProjects → it filters by the location slug only | `FoundrioData::futureProjects()` | no projects for an unknown location, or for the location's display name instead of its slug ("Uttara"). | Passed in both data sets (2 assertions) | ✅ PASS |
| 23 | FoundrioData::futureProjects → it reads the upcoming projects file only once | `FoundrioData::futureProjects()` | the file is read once per instance; projects added to the file afterwards are not seen by the same instance. | Passed (2 assertions) | ✅ PASS |
| 24 | FoundrioData::futureProjectLocations → it is empty when there are no upcoming projects | `FoundrioData::futureProjectLocations()` | no locations when there are no upcoming projects. | Passed (1 assertion) | ✅ PASS |
| 25 | FoundrioData::futureProjectLocations → it sorts the locations naturally, ignoring upper and lower case | `FoundrioData::futureProjectLocations()` | names sorted naturally and ignoring case: Banani, sector 2, Sector 10. | Passed (1 assertion) | ✅ PASS |
| 26 | FoundrioData::futureProjectLocations → it counts different spellings of the same location together | `FoundrioData::futureProjectLocations()` | "Uttara" and "UTTARA" share the slug "uttara", so they form one location of 2 projects named as first entered ("Uttara"). | Passed (1 assertion) | ✅ PASS |
| 27 | FoundrioData::dataset (private, via company and services) → it reads the company data file only once | `FoundrioData::dataset()` *(private)* | the data file is read once per instance; a change to the file afterwards is not seen by the same instance. | Passed (3 assertions) | ✅ PASS |
| 28 | FoundrioData::dataset (private, via company and services) → it refuses a company data file that is not valid JSON | `FoundrioData::dataset()` *(private)* | a damaged company data file stops with a JsonException (unlike the upcoming projects file, it is not skipped quietly). | Passed (1 assertion) | ✅ PASS |
| 29 | FoundrioData::loadFutureProjects (private, via futureProjects) → it shows no projects when the file has no projects list | `FoundrioData::loadFutureProjects()` *(private)* | a file without a "projects" list gives no upcoming projects and reports no problem. | Passed in all 4 data sets (8 assertions) | ✅ PASS |
| 30 | FoundrioData::loadFutureProjects (private, via futureProjects) → it logs which entry was skipped and why | `FoundrioData::loadFutureProjects()` *(private)* | the warning for a skipped entry names its position (#2) and says a title and location.name are required. | Passed (1 assertion) | ✅ PASS |
| 31 | FoundrioData::loadFutureProjects (private, via futureProjects) → it reads projects stored under names as a plain list | `FoundrioData::loadFutureProjects()` *(private)* | projects stored under names (a JSON object) are still read, as a numbered list in file order. | Passed (2 assertions) | ✅ PASS |
| 32 | FoundrioData::normaliseFutureProject (private, via futureProjects) → it keeps the optional details that were entered | `FoundrioData::normaliseFutureProject()` *(private)* | the entered id, description, expected start, source and address are kept, with surrounding spaces removed. | Passed (5 assertions) | ✅ PASS |
| 33 | FoundrioData::normaliseFutureProject (private, via futureProjects) → it skips an entry whose location is not an object | `FoundrioData::normaliseFutureProject()` *(private)* | an entry whose location is plain text instead of an object with a name is skipped. | Passed (2 assertions) | ✅ PASS |
| 34 | FoundrioData::normaliseFutureProject (private, via futureProjects) → it leaves the category and its label empty when none is entered | `FoundrioData::normaliseFutureProject()` *(private)* | without a category, both the category and its label are null. | Passed (2 assertions) | ✅ PASS |
| 35 | FoundrioData::categoryLabel (private, via futureProjects) → it recognises a category label typed in any case | `FoundrioData::categoryLabel()` *(private)* | a website label typed in another case gets the website's spelling: "RESIDENTIAL" → "Residential", "mixed USE" → "Mixed use". | Passed in both data sets (4 assertions) | ✅ PASS |
| 36 | FoundrioData::categoryLabel (private, via futureProjects) → it recognises a category slug typed in any case | `FoundrioData::categoryLabel()` *(private)* | a slug typed in another case is recognised: "MixedUse" → "Mixed use". | Passed (1 assertion) | ✅ PASS |
| 37 | FoundrioData::categoryLabel (private, via futureProjects) → it shows an unknown category as it was entered | `FoundrioData::categoryLabel()` *(private)* | a category the website does not use ("Hospital") is shown as entered. | Passed (2 assertions) | ✅ PASS |
| 38 | FoundrioData::text (private, via futureProjects) → it treats text made only of spaces as missing | `FoundrioData::text()` *(private)* | fields containing only spaces become null; a blank source falls back to "manual" and a blank id to the title's slug. | Passed (5 assertions) | ✅ PASS |
| 39 | FoundrioData::text (private, via futureProjects) → it turns numbers into text | `FoundrioData::text()` *(private)* | numbers are turned into text: id 42 → "42", expected start 2027 → "2027", title 1971.5 → "1971.5". | Passed (3 assertions) | ✅ PASS |
| 40 | FoundrioData::text (private, via futureProjects) → it ignores values that are not text or numbers | `FoundrioData::text()` *(private)* | lists, true/false and null are ignored: description and expected start are null and the source is "manual". | Passed (3 assertions) | ✅ PASS |
| 41 | FoundrioData::coordinate (private, via futureProjects) → it accepts coordinates on the limits | `FoundrioData::coordinate()` *(private)* | the exact limits are accepted as decimals: latitude 90 → 90.0, longitude -180 → -180.0. | Passed (2 assertions) | ✅ PASS |
| 42 | FoundrioData::coordinate (private, via futureProjects) → it accepts coordinates written as text | `FoundrioData::coordinate()` *(private)* | numbers typed as text are accepted: "23.81" → 23.81 and "90.41" → 90.41. | Passed (2 assertions) | ✅ PASS |
| 43 | FoundrioData::coordinate (private, via futureProjects) → it drops coordinates that are out of range or not numbers | `FoundrioData::coordinate()` *(private)* | coordinates outside ±90 / ±180, words and true are dropped (null). | Passed in all 4 data sets (8 assertions) | ✅ PASS |
| 44 | FoundrioData::mapUrl (private, via futureProjects) → it prefers exact coordinates over the address | `FoundrioData::mapUrl()` *(private)* | with both coordinates and an address, the map link uses the coordinates ("23.81,90.41"). | Passed (1 assertion) | ✅ PASS |
| 45 | FoundrioData::mapUrl (private, via futureProjects) → it falls back to the address when only one coordinate is usable | `FoundrioData::mapUrl()` *(private)* | with only a latitude and an address, the map link searches for the address. | Passed (1 assertion) | ✅ PASS |
| 46 | FoundrioData::mapUrl (private, via futureProjects) → it gives no map link for a single coordinate without an address | `FoundrioData::mapUrl()` *(private)* | with only a latitude and no address there is no map link (null). | Passed (2 assertions) | ✅ PASS |

### `tests/Feature/Support/ImageManifestTest.php`

Tests for App\Support\ImageManifest: the registry of responsive website images, where it is stored, and the URLs and srcset it builds (Phase 2, Group 3). Every test points the application's public folder at a new temporary directory, so the real public/images/site/manifest.json is never read or changed.

- **Test class:** `Tests\Feature\Support\ImageManifestTest`
- **Application class:** `App\Support\ImageManifest`
- **Run this file:** `php artisan test tests/Feature/Support/ImageManifestTest.php`
- **Individual run:** 17 passed (28 assertions)

| # | Test method | Application method | Expected result | Actual result | Status |
|---:|---|---|---|---|---|
| 1 | ImageManifest::path → it points at manifest.json in the images/site folder of the public directory | `ImageManifest::path()` | <public folder>/images/site/manifest.json. | Passed (2 assertions) | ✅ PASS |
| 2 | ImageManifest::path → it follows the application's public folder instead of a fixed location | `ImageManifest::path()` | the path changes with the application's public folder, and the test path is not the real manifest. | Passed (2 assertions) | ✅ PASS |
| 3 | ImageManifest::all → it is empty when the manifest file does not exist yet | `ImageManifest::all()` | an empty list when no manifest file exists yet, and no file is created by reading. | Passed (2 assertions) | ✅ PASS |
| 4 | ImageManifest::all → it returns every registered image from the file | `ImageManifest::all()` | every entry in the file, keyed by image name. | Passed (1 assertion) | ✅ PASS |
| 5 | ImageManifest::all → it reads the file only once per instance | `ImageManifest::all()` | the file is read once per instance; a later change on disk is not seen by the same instance. | Passed (2 assertions) | ✅ PASS |
| 6 | ImageManifest::all → it refuses a damaged manifest file | `ImageManifest::all()` | a JsonException for a manifest that is not valid JSON. | Passed (1 assertion) | ✅ PASS |
| 7 | ImageManifest::get → it returns the entry of a registered image | `ImageManifest::get()` | the widths, dimensions and fallback width recorded for "hero". | Passed (1 assertion) | ✅ PASS |
| 8 | ImageManifest::get → it returns null for an image that is not registered | `ImageManifest::get()` | null for a name that is not registered, and null when there is no manifest at all. | Passed (3 assertions) | ✅ PASS |
| 9 | ImageManifest::put → it creates the folder and saves the entry to the file | `ImageManifest::put()` | the folder is created, the entry is saved, and a new instance reads it back from the file. | Passed (2 assertions) | ✅ PASS |
| 10 | ImageManifest::put → it keeps the other entries and stores the names in alphabetical order | `ImageManifest::put()` | existing entries are kept, names are sorted alphabetically, and the file is readable JSON with unescaped slashes ending in a newline. | Passed (3 assertions) | ✅ PASS |
| 11 | ImageManifest::put → it replaces the entry of an image that is generated again | `ImageManifest::put()` | putting an existing name replaces its entry, and the same instance returns the new entry at once. | Passed (2 assertions) | ✅ PASS |
| 12 | ImageManifest::url → it builds the address of a WebP variant by default | `ImageManifest::url()` | http://foundrio.test/images/site/hero-640.webp. | Passed (1 assertion) | ✅ PASS |
| 13 | ImageManifest::url → it uses the requested file extension | `ImageManifest::url()` | http://foundrio.test/images/site/hero-architecture-1024.jpg. | Passed (1 assertion) | ✅ PASS |
| 14 | ImageManifest::srcset → it lists every generated WebP width with its w descriptor | `ImageManifest::srcset()` | "…/hero-640.webp 640w, …/hero-1024.webp 1024w, …/hero-1600.webp 1600w", in the recorded order. | Passed (1 assertion) | ✅ PASS |
| 15 | ImageManifest::srcset → it handles a single width and returns null for an unknown image | `ImageManifest::srcset()` | a single entry without a comma for one width, and null for an unregistered image. | Passed (2 assertions) | ✅ PASS |
| 16 | ImageManifest::fallbackUrl → it points at the JPEG of the recorded fallback width | `ImageManifest::fallbackUrl()` | the JPEG at the recorded fallback width (1024), not the largest WebP width. | Passed (1 assertion) | ✅ PASS |
| 17 | ImageManifest::fallbackUrl → it returns null for an image that is not registered | `ImageManifest::fallbackUrl()` | null for an image that is not in the manifest. | Passed (1 assertion) | ✅ PASS |

## 8. Summary per application method

*Group 3 tests* are the new tests written for the method. *Earlier tests* counts tests written before Phase 2 that send a real request to the same page (controllers only); they ran in the same recorded run and are listed after this table for reference. The status is decided by the Group 3 tests.

| # | Application method | Area | Group 3 tests | Earlier tests | Status |
|---:|---|---|---:|---:|---|
| 1 | `CreateUser::handle()` | Command | 6 |  | ✅ PASS |
| 2 | `GenerateResponsiveImage::handle()` | Command | 5 |  | ✅ PASS |
| 3 | `GenerateResponsiveImage::resize()` *(private)* | Command | 2 |  | ✅ PASS |
| 4 | `GenerateResponsiveImage::cropToRatio()` *(private)* | Command | 3 |  | ✅ PASS |
| 5 | `GenerateResponsiveImage::applyExifOrientation()` *(private)* | Command | 3 |  | ✅ PASS |
| 6 | `GenerateResponsiveImage::deletePreviousVariants()` *(private)* | Command | 2 |  | ✅ PASS |
| 7 | `ContactMethod::label()` | Enum | 2 |  | ✅ PASS |
| 8 | `ContactMethod::icon()` | Enum | 2 |  | ✅ PASS |
| 9 | `ContentType::rules()` | Enum | 5 |  | ✅ PASS |
| 10 | `Department::label()` | Enum | 2 |  | ✅ PASS |
| 11 | `InquiryBudget::label()` | Enum | 2 |  | ✅ PASS |
| 12 | `InquiryProjectType::label()` | Enum | 2 |  | ✅ PASS |
| 13 | `InquiryStatus::label()` | Enum | 2 |  | ✅ PASS |
| 14 | `InquiryStatus::tone()` | Enum | 2 |  | ✅ PASS |
| 15 | `InquiryType::label()` | Enum | 2 |  | ✅ PASS |
| 16 | `ProjectCategory::label()` | Enum | 2 |  | ✅ PASS |
| 17 | `ProjectStatus::label()` | Enum | 2 |  | ✅ PASS |
| 18 | `ProjectStatus::tone()` | Enum | 2 |  | ✅ PASS |
| 19 | `ProjectStatus::ongoingStatuses()` | Enum | 2 |  | ✅ PASS |
| 20 | `SubmissionStatus::label()` | Enum | 2 |  | ✅ PASS |
| 21 | `SubmissionStatus::tone()` | Enum | 2 |  | ✅ PASS |
| 22 | `TaskPriority::label()` | Enum | 2 |  | ✅ PASS |
| 23 | `TaskPriority::tone()` | Enum | 2 |  | ✅ PASS |
| 24 | `TaskPriority::weight()` | Enum | 2 |  | ✅ PASS |
| 25 | `TaskStatus::label()` | Enum | 2 |  | ✅ PASS |
| 26 | `TaskStatus::tone()` | Enum | 2 |  | ✅ PASS |
| 27 | `TaskStatus::openStatuses()` | Enum | 2 |  | ✅ PASS |
| 28 | `TaskStatus::doneStatuses()` | Enum | 2 |  | ✅ PASS |
| 29 | `TransactionCategory::label()` | Enum | 2 |  | ✅ PASS |
| 30 | `TransactionCategory::type()` | Enum | 2 |  | ✅ PASS |
| 31 | `TransactionType::label()` | Enum | 2 |  | ✅ PASS |
| 32 | `TransactionType::tone()` | Enum | 2 |  | ✅ PASS |
| 33 | `Admin\AdministratorController::index()` | Controller | 3 | 1 | ✅ PASS |
| 34 | `Admin\AdministratorController::show()` | Controller | 3 | 1 | ✅ PASS |
| 35 | `Admin\DashboardController::__invoke()` | Controller | 3 | 13 | ✅ PASS |
| 36 | `Admin\DashboardController::inquirySummary()` *(private)* | Controller | 2 |  | ✅ PASS |
| 37 | `Admin\EmployeeController::show()` | Controller | 4 | 2 | ✅ PASS |
| 38 | `Admin\ProjectController::index()` | Controller | 3 | 1 | ✅ PASS |
| 39 | `Admin\ProjectController::show()` | Controller | 3 | 4 | ✅ PASS |
| 40 | `Admin\ProjectInquiryController::index()` | Controller | 3 | 12 | ✅ PASS |
| 41 | `Admin\ReportController::__invoke()` | Controller | 3 | 2 | ✅ PASS |
| 42 | `Admin\ReportController::openTasksByPriority()` *(private)* | Controller | 2 |  | ✅ PASS |
| 43 | `Admin\ReportController::taskTrend()` *(private)* | Controller | 2 |  | ✅ PASS |
| 44 | `Employee\DashboardController::__invoke()` | Controller | 3 | 12 | ✅ PASS |
| 45 | `Workspace\TaskAttachmentController::__invoke()` | Controller | 3 | 2 | ✅ PASS |
| 46 | `SecurityHeaders::contentSecurityPolicy()` *(private)* | Middleware | 3 |  | ✅ PASS |
| 47 | `NewProjectInquiry::envelope()` | Mail | 2 |  | ✅ PASS |
| 48 | `NewProjectInquiry::content()` | Mail | 2 |  | ✅ PASS |
| 49 | `NewProjectInquiry::details()` *(private)* | Mail | 2 |  | ✅ PASS |
| 50 | `ProjectInquiryConfirmation::envelope()` | Mail | 2 |  | ✅ PASS |
| 51 | `ProjectInquiryConfirmation::content()` | Mail | 2 |  | ✅ PASS |
| 52 | `ActivityLog::user()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 53 | `ActivityLog::subject()` *(relationship)* | Model | 3 |  | ✅ PASS |
| 54 | `EmployeeProfile::user()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 55 | `EmployeeProfile::manager()` *(relationship)* | Model | 3 |  | ✅ PASS |
| 56 | `FinancialTransaction::creator()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 57 | `FinancialTransaction::project()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 58 | `FinancialTransaction::revenue()` *(query scope)* | Model | 2 |  | ✅ PASS |
| 59 | `FinancialTransaction::expenses()` *(query scope)* | Model | 2 |  | ✅ PASS |
| 60 | `Inquiry::handler()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 61 | `Inquiry::unread()` *(query scope)* | Model | 2 |  | ✅ PASS |
| 62 | `Inquiry::quoteRequests()` *(query scope)* | Model | 2 |  | ✅ PASS |
| 63 | `Project::uniqueSlug()` | Model | 5 |  | ✅ PASS |
| 64 | `Project::mainImageUrl()` | Model | 2 |  | ✅ PASS |
| 65 | `Project::images()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 66 | `Project::manager()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 67 | `Project::members()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 68 | `Project::tasks()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 69 | `Project::updates()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 70 | `Project::transactions()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 71 | `Project::creator()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 72 | `Project::editor()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 73 | `Project::withTaskProgress()` *(query scope)* | Model | 2 |  | ✅ PASS |
| 74 | `Project::visibleTo()` *(query scope)* | Model | 2 |  | ✅ PASS |
| 75 | `Project::involving()` *(query scope)* | Model | 2 |  | ✅ PASS |
| 76 | `Project::ongoing()` *(query scope)* | Model | 2 |  | ✅ PASS |
| 77 | `Project::published()` *(query scope)* | Model | 2 |  | ✅ PASS |
| 78 | `Project::featured()` *(query scope)* | Model | 2 |  | ✅ PASS |
| 79 | `Project::ordered()` *(query scope)* | Model | 2 |  | ✅ PASS |
| 80 | `ProjectImage::url()` | Model | 2 |  | ✅ PASS |
| 81 | `ProjectImage::project()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 82 | `ProjectUpdate::project()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 83 | `ProjectUpdate::author()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 84 | `Service::imageUrl()` | Model | 2 |  | ✅ PASS |
| 85 | `Service::editor()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 86 | `Service::published()` *(query scope)* | Model | 2 |  | ✅ PASS |
| 87 | `Service::ordered()` *(query scope)* | Model | 2 |  | ✅ PASS |
| 88 | `Task::creator()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 89 | `Task::approver()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 90 | `Task::project()` *(relationship)* | Model | 3 |  | ✅ PASS |
| 91 | `Task::assignees()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 92 | `Task::submissions()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 93 | `Task::latestSubmission()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 94 | `Task::attachments()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 95 | `Task::briefAttachments()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 96 | `Task::comments()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 97 | `Task::activities()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 98 | `Task::isAssignedTo()` | Model | 2 |  | ✅ PASS |
| 99 | `Task::isManagedBy()` | Model | 3 |  | ✅ PASS |
| 100 | `Task::assignedTo()` *(query scope)* | Model | 2 |  | ✅ PASS |
| 101 | `Task::managedBy()` *(query scope)* | Model | 2 |  | ✅ PASS |
| 102 | `Task::visibleTo()` *(query scope)* | Model | 4 |  | ✅ PASS |
| 103 | `Task::open()` *(query scope)* | Model | 2 |  | ✅ PASS |
| 104 | `Task::done()` *(query scope)* | Model | 2 |  | ✅ PASS |
| 105 | `Task::overdue()` *(query scope)* | Model | 2 |  | ✅ PASS |
| 106 | `Task::byUrgency()` *(query scope)* | Model | 2 |  | ✅ PASS |
| 107 | `TaskAttachment::task()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 108 | `TaskAttachment::submission()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 109 | `TaskAttachment::uploader()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 110 | `TaskComment::task()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 111 | `TaskComment::author()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 112 | `TaskSubmission::task()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 113 | `TaskSubmission::submitter()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 114 | `TaskSubmission::reviewer()` *(relationship)* | Model | 3 |  | ✅ PASS |
| 115 | `TaskSubmission::attachments()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 116 | `User::employeeProfile()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 117 | `User::managedProfiles()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 118 | `User::managedProjects()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 119 | `User::projects()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 120 | `User::assignedTasks()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 121 | `User::createdTasks()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 122 | `User::taskSubmissions()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 123 | `User::taskComments()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 124 | `User::activityLogs()` *(relationship)* | Model | 2 |  | ✅ PASS |
| 125 | `User::superAdmins()` *(query scope)* | Model | 2 |  | ✅ PASS |
| 126 | `User::admins()` *(query scope)* | Model | 2 |  | ✅ PASS |
| 127 | `User::employees()` *(query scope)* | Model | 2 |  | ✅ PASS |
| 128 | `User::active()` *(query scope)* | Model | 2 |  | ✅ PASS |
| 129 | `User::withTaskStatistics()` *(query scope)* | Model | 2 |  | ✅ PASS |
| 130 | `User::managedBy()` *(query scope)* | Model | 2 |  | ✅ PASS |
| 131 | `User::manageableBy()` *(query scope)* | Model | 2 |  | ✅ PASS |
| 132 | `VerificationCode::prunable()` | Model | 3 |  | ✅ PASS |
| 133 | `WebsiteContent::editor()` *(relationship)* | Model | 3 |  | ✅ PASS |
| 134 | `Email\EmailAdapter::send()` | Service | 2 |  | ✅ PASS |
| 135 | `ProjectInquiryMailer::sendConfirmation()` | Service | 2 |  | ✅ PASS |
| 136 | `ProjectInquiryMailer::notifyOffice()` | Service | 2 |  | ✅ PASS |
| 137 | `ProjectInquiryMailer::deliver()` *(private)* | Service | 2 |  | ✅ PASS |
| 138 | `TaskFileStorage::store()` | Service | 2 |  | ✅ PASS |
| 139 | `TaskFileStorage::delete()` | Service | 2 |  | ✅ PASS |
| 140 | `TaskFileStorage::displayName()` *(private)* | Service | 2 |  | ✅ PASS |
| 141 | `FoundrioData::company()` | Support | 2 |  | ✅ PASS |
| 142 | `FoundrioData::scrapedAt()` | Support | 2 |  | ✅ PASS |
| 143 | `FoundrioData::teamMembers()` | Support | 2 |  | ✅ PASS |
| 144 | `FoundrioData::projectCategories()` | Support | 3 |  | ✅ PASS |
| 145 | `FoundrioData::completedProjects()` | Support | 3 |  | ✅ PASS |
| 146 | `FoundrioData::findCompletedProject()` | Support | 2 |  | ✅ PASS |
| 147 | `FoundrioData::serviceGroups()` | Support | 2 |  | ✅ PASS |
| 148 | `FoundrioData::services()` | Support | 2 |  | ✅ PASS |
| 149 | `FoundrioData::stats()` | Support | 2 |  | ✅ PASS |
| 150 | `FoundrioData::futureProjects()` | Support | 3 |  | ✅ PASS |
| 151 | `FoundrioData::futureProjectLocations()` | Support | 3 |  | ✅ PASS |
| 152 | `FoundrioData::dataset()` *(private)* | Support | 2 |  | ✅ PASS |
| 153 | `FoundrioData::loadFutureProjects()` *(private)* | Support | 3 |  | ✅ PASS |
| 154 | `FoundrioData::normaliseFutureProject()` *(private)* | Support | 3 |  | ✅ PASS |
| 155 | `FoundrioData::categoryLabel()` *(private)* | Support | 3 |  | ✅ PASS |
| 156 | `FoundrioData::text()` *(private)* | Support | 3 |  | ✅ PASS |
| 157 | `FoundrioData::coordinate()` *(private)* | Support | 3 |  | ✅ PASS |
| 158 | `FoundrioData::mapUrl()` *(private)* | Support | 3 |  | ✅ PASS |
| 159 | `ImageManifest::path()` | Support | 2 |  | ✅ PASS |
| 160 | `ImageManifest::get()` | Support | 2 |  | ✅ PASS |
| 161 | `ImageManifest::all()` | Support | 4 |  | ✅ PASS |
| 162 | `ImageManifest::put()` | Support | 3 |  | ✅ PASS |
| 163 | `ImageManifest::url()` | Support | 2 |  | ✅ PASS |
| 164 | `ImageManifest::srcset()` | Support | 2 |  | ✅ PASS |
| 165 | `ImageManifest::fallbackUrl()` | Support | 2 |  | ✅ PASS |

**Tests written before Phase 2 that also exercise Group 3 controller methods** (these were not changed and are not counted as Group 3 tests):

| Application method | Test file | Test | Actual result | Status |
|---|---|---|---|---|
| `Admin\AdministratorController::index()` | `tests/Feature/Http/Controllers/Admin/AdministratorControllerTest.php` | it lists administrators with how many employees, projects and tasks each manages | Passed (2 assertions) | ✅ PASS |
| `Admin\AdministratorController::show()` | `tests/Feature/Http/Controllers/Admin/AdministratorControllerTest.php` | it shows which employees and projects an administrator manages and what they have done | Passed (4 assertions) | ✅ PASS |
| `Admin\DashboardController::__invoke()` | `tests/Feature/Auth/AdminAuthenticationTest.php` | it keeps an employee who signs in on the staff page out of the admin panel | Passed (9 assertions) | ✅ PASS |
| `Admin\DashboardController::__invoke()` | `tests/Feature/Http/Controllers/Admin/DashboardControllerTest.php` | it updates the inquiry totals as soon as an inquiry changes status | Passed (2 assertions) | ✅ PASS |
| `Admin\DashboardController::__invoke()` | `tests/Feature/Http/Controllers/Admin/DashboardControllerTest.php` | it totals the project inquiries by status | Passed (2 assertions) | ✅ PASS |
| `Admin\DashboardController::__invoke()` | | *… and 10 more* | | ✅ PASS |
| `Admin\EmployeeController::show()` | `tests/Feature/Http/Controllers/Admin/EmployeeControllerTest.php` | it shows an employee profile with their task performance | Passed (6 assertions) | ✅ PASS |
| `Admin\EmployeeController::show()` | `tests/Feature/Http/Controllers/Admin/EmployeeControllerTest.php` | it reports another administrator's employee as not found | Passed (1 assertion) | ✅ PASS |
| `Admin\ProjectController::index()` | `tests/Feature/Http/Controllers/Admin/ProjectControllerTest.php` | it lists only the projects an administrator is responsible for | Passed (2 assertions) | ✅ PASS |
| `Admin\ProjectController::show()` | `tests/Feature/Http/Controllers/Admin/ProjectControllerTest.php` | it shows progress from the project's finished tasks | Passed (2 assertions) | ✅ PASS |
| `Admin\ProjectController::show()` | `tests/Feature/Http/Controllers/Admin/ProjectControllerTest.php` | it shows project finances to super administrators only | Passed (4 assertions) | ✅ PASS |
| `Admin\ProjectController::show()` | `tests/Feature/Http/Controllers/Admin/ProjectControllerTest.php` | it reports another administrator's project as not found | Passed (3 assertions) | ✅ PASS |
| `Admin\ProjectController::show()` | | *… and 1 more* | | ✅ PASS |
| `Admin\ProjectInquiryController::index()` | `tests/Feature/Auth/AdminAuthenticationTest.php` | it returns an administrator to the admin page they asked for before signing in | Passed (4 assertions) | ✅ PASS |
| `Admin\ProjectInquiryController::index()` | `tests/Feature/Auth/AdminAuthenticationTest.php` | it keeps an employee who signs in on the staff page out of the admin panel | Passed (9 assertions) | ✅ PASS |
| `Admin\ProjectInquiryController::index()` | `tests/Feature/Http/Controllers/Admin/ProjectInquiryControllerTest.php` | it lists project inquiries with their details, newest first | Passed (3 assertions) | ✅ PASS |
| `Admin\ProjectInquiryController::index()` | | *… and 9 more* | | ✅ PASS |
| `Admin\ReportController::__invoke()` | `tests/Feature/Http/Controllers/Admin/ReportControllerTest.php` | it reports each employee's completion and on-time rates | Passed (2 assertions) | ✅ PASS |
| `Admin\ReportController::__invoke()` | `tests/Feature/Http/Controllers/Admin/ReportControllerTest.php` | it includes the monthly financial report for super administrators | Passed (3 assertions) | ✅ PASS |
| `Employee\DashboardController::__invoke()` | `tests/Feature/Auth/AuthenticationTest.php` | it signs out other sessions once the password has changed | Passed (4 assertions) | ✅ PASS |
| `Employee\DashboardController::__invoke()` | `tests/Feature/Auth/RoleAccessTest.php` | it signs out a deactivated account on its next request | Passed (5 assertions) | ✅ PASS |
| `Employee\DashboardController::__invoke()` | `tests/Feature/Auth/RoleAccessTest.php` | it escapes the user name on the welcome page | Passed (3 assertions) | ✅ PASS |
| `Employee\DashboardController::__invoke()` | | *… and 9 more* | | ✅ PASS |
| `Workspace\TaskAttachmentController::__invoke()` | `tests/Feature/Http/Controllers/Workspace/TaskUpdateControllerTest.php` | it downloads a task file as an attachment for people who can see the task | Passed in all 3 data sets (12 assertions) | ✅ PASS |
| `Workspace\TaskAttachmentController::__invoke()` | `tests/Feature/Http/Controllers/Workspace/TaskUpdateControllerTest.php` | it reports a task file as not found to people who cannot see the task | Passed in both data sets (2 assertions) | ✅ PASS |

## 9. Methods that could not be tested

**None.** Every one of the 165 Group 3 methods has at least two Group 3 tests that were executed. Private and protected methods, relationships and query scopes were tested through the public code that uses them (the describe name says which).

**Limits of what the tests can show:**

- `TaskFileStorage::store` has a branch that throws a `RuntimeException` when the disk refuses to save a file. Laravel's fake disk cannot be made to fail without mocking the framework itself, so that branch is not triggered; the normal behaviour of `store()` has its own tests (and the clean-up after a failed save is covered by the Group 2 test *removes already stored files when saving the update fails*).
- Mail tests check the messages Laravel builds (recipients, subject, reply-to, view data and rendered text) with the in-memory mailer; no e-mail is actually delivered to a mail server.

## 10. Application defects

**No application defect was found by the Group 3 tests.** No application code was changed in Group 3.

**Observations (not defects, no action taken):**

- `Inquiry::unread()` selects inquiries by status (`status = New`), not by whether they have been opened (`read_at`). The dashboard and the sidebar count unopened inquiries with `whereNull('read_at')` instead, and nothing in the application calls this scope. The Group 3 tests check the scope as it is written; you may want to decide which meaning "unread" should have.
- Phase 1 listed `TaskPriority::weight`, `TaskSubmission::reviewer` and `WebsiteContent::editor` as possibly unused by the application. They were still tested, because they are public methods that work as documented.
- The test file `tests/Feature/Console/Commands/GenerateResponsiveImageTest.php` (written before Phase 2, not changed) writes temporary `pest-fixture-*` images into the real `public/images/site` folder and backs up and restores the real image manifest. The Group 3 command and manifest tests avoid this by pointing the public folder at a temporary directory; the real manifest's checksum was the same before and after their runs.

## 11. Notes from development

While the tests were being written, some first versions failed because of mistakes in the tests themselves, not the application. Each was corrected so that it checks the application's real, intended behaviour. **No expected result was changed to hide an application problem, and no application code was changed.**

| Test | What was wrong in the first version | Correction |
|---|---|---|
| `TaskAttachmentRelationsTest` / `TaskRelationsAndScopesTest` set-up (file rows) | The first helper that creates a task file row called `->tap()` on a model, which Eloquent models do not support (caught before the first run) | The row is now built with `forceFill()` and then `save()` |
| `Task::latestSubmission` (several tasks) | The set-up assigned the same variable twice by mistake, so it did not clearly build two separate tasks (caught before the first run) | Set-up rewritten so the second task's updates are clearly newer than the first task's, and the test checks each task gets its own latest update |
| `ImageManifest::url`, `ImageManifest::srcset`, `ImageManifest::fallbackUrl` (5 tests) | Expected addresses starting with `https://foundrio.test`, but `URL::forceRootUrl()` keeps the test request's `http` scheme | The fixed site root and the expected addresses use `http://foundrio.test`; what is checked (path, width list, fallback) is unchanged |
| `GenerateResponsiveImage::applyExifOrientation` (sideways photo) | The test function's parameter was typed `array`, but the data set passes a colour name (a string), so PHP refused the data set | Parameter typed as `string` |
| `NewProjectInquiry::details` › turns stored values into readable text | Expected the submission time to end in "(UTC)". The application formats it in the configured time zone (`APP_TIMEZONE`, Asia/Dhaka), which is the intended behaviour | The expected text now uses the configured time zone (`config('app.timezone')`) |
| `SecurityHeaders::contentSecurityPolicy` (all tests) | The result would have changed while `npm run dev` is running, because Vite's `public/hot` file adds the dev-server address to the policy (caught before any failure) | Each test points Vite at a hot file that does not exist; the dev-server test creates its own temporary hot file |
| `TaskFileStorage::displayName` (control characters) | The `// Expected:` comment contained escaped control-character text, which a tool could turn into real control characters in the file | Comment reworded to "NUL + BEL"; the file was checked to contain no control characters |

## 12. Files

**Test files (47, all new):**

- `tests/Unit/Enums/ContactMethodTest.php`
- `tests/Unit/Enums/DepartmentTest.php`
- `tests/Unit/Enums/InquiryBudgetTest.php`
- `tests/Unit/Enums/InquiryProjectTypeTest.php`
- `tests/Unit/Enums/InquiryStatusTest.php`
- `tests/Unit/Enums/InquiryTypeTest.php`
- `tests/Unit/Enums/ProjectCategoryTest.php`
- `tests/Unit/Enums/ProjectStatusMappingTest.php`
- `tests/Unit/Enums/SubmissionStatusTest.php`
- `tests/Unit/Enums/TaskPriorityTest.php`
- `tests/Unit/Enums/TaskStatusMappingTest.php`
- `tests/Unit/Enums/TransactionCategoryMappingTest.php`
- `tests/Unit/Enums/TransactionTypeTest.php`
- `tests/Feature/Console/Commands/CreateUserCommandTest.php`
- `tests/Feature/Console/Commands/GenerateResponsiveImageStepsTest.php`
- `tests/Feature/Enums/ContentTypeTest.php`
- `tests/Feature/Http/Controllers/Admin/AdministratorControllerIndexShowTest.php`
- `tests/Feature/Http/Controllers/Admin/DashboardControllerOverviewTest.php`
- `tests/Feature/Http/Controllers/Admin/EmployeeControllerShowTest.php`
- `tests/Feature/Http/Controllers/Admin/ProjectControllerIndexShowTest.php`
- `tests/Feature/Http/Controllers/Admin/ProjectInquiryControllerIndexTest.php`
- `tests/Feature/Http/Controllers/Admin/ReportControllerFiguresTest.php`
- `tests/Feature/Http/Controllers/Employee/DashboardControllerWorkTest.php`
- `tests/Feature/Http/Controllers/Workspace/TaskAttachmentControllerTest.php`
- `tests/Feature/Http/Middleware/SecurityHeadersPolicyTest.php`
- `tests/Feature/Mail/NewProjectInquiryMessageTest.php`
- `tests/Feature/Mail/ProjectInquiryConfirmationMessageTest.php`
- `tests/Feature/Models/ActivityLogTest.php`
- `tests/Feature/Models/EmployeeProfileRelationsTest.php`
- `tests/Feature/Models/FinancialTransactionRelationsAndScopesTest.php`
- `tests/Feature/Models/InquiryRelationsAndScopesTest.php`
- `tests/Feature/Models/ProjectImageTest.php`
- `tests/Feature/Models/ProjectRelationsAndScopesTest.php`
- `tests/Feature/Models/ProjectUpdateTest.php`
- `tests/Feature/Models/ServiceTest.php`
- `tests/Feature/Models/TaskAttachmentRelationsTest.php`
- `tests/Feature/Models/TaskCommentTest.php`
- `tests/Feature/Models/TaskRelationsAndScopesTest.php`
- `tests/Feature/Models/TaskSubmissionTest.php`
- `tests/Feature/Models/UserRelationsAndScopesTest.php`
- `tests/Feature/Models/VerificationCodePrunableTest.php`
- `tests/Feature/Models/WebsiteContentTest.php`
- `tests/Feature/Services/Email/EmailAdapterSendTest.php`
- `tests/Feature/Services/ProjectInquiryMailerTest.php`
- `tests/Feature/Services/TaskFileStorageTest.php`
- `tests/Feature/Support/FoundrioDataAccessorsTest.php`
- `tests/Feature/Support/ImageManifestTest.php`

**Not changed:** application code (`app/`), routes, views, configuration, `.env`, `php.ini`, `phpunit.xml`, the database, the shared test helpers (`tests/Pest.php`, `tests/TestCase.php`, `tests/Concerns/`, `tests/Fixtures/`) and every existing test file, including all Group 1 and Group 2 files. The approved one-line `Columns.php` fix from Group 2 was left exactly as it is. No packages or extensions were installed, and no migrations or database commands were run.

---

*Group 3 is complete. Phase 3 (black-box testing) and Phase 4 will not be started until you approve.*
