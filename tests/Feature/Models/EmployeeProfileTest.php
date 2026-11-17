<?php

/*
 * Tests for App\Models\EmployeeProfile: building an employee's staff code.
 *
 * Run: php artisan test tests/Feature/Models/EmployeeProfileTest.php
 */

use App\Models\EmployeeProfile;
use App\Models\User;

describe('EmployeeProfile::codeFor', function () {
    // Expected: user 6 → "FDR-0006", user 10 → "FDR-0010", user 2024 → "FDR-2024".
    it('builds the staff code from the user id, padded to four digits', function (int $id, string $code) {
        expect(EmployeeProfile::codeFor((new User)->forceFill(['id' => $id])))->toBe($code);
    })->with([[6, 'FDR-0006'], [10, 'FDR-0010'], [2024, 'FDR-2024']]);

    // Expected: two different users never get the same staff code.
    it('gives different users different codes', function () {
        $first = EmployeeProfile::codeFor((new User)->forceFill(['id' => 1]));
        $second = EmployeeProfile::codeFor((new User)->forceFill(['id' => 2]));

        expect($first)->not->toBe($second);
    });
});
