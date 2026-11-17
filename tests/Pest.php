<?php

use App\Support\FoundrioData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
 // ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Serves the public pages from the fixture dataset in tests/Fixtures/foundrio.json
 * and the given hand-entered upcoming projects, instead of the real data files.
 *
 * @param  list<mixed>|string  $futureProjects  entries for the "projects" key, or the raw file contents
 * @param  (Closure(array<string, mixed>): array<string, mixed>)|null  $modifyDataset
 */
function useFoundrioFixture(array|string $futureProjects = [], ?Closure $modifyDataset = null): FoundrioData
{
    $datasetPath = __DIR__.'/Fixtures/foundrio.json';

    if ($modifyDataset !== null) {
        $datasetPath = temporaryFixtureFile(json_encode(
            $modifyDataset(json_decode((string) file_get_contents($datasetPath), true, flags: JSON_THROW_ON_ERROR)),
            JSON_THROW_ON_ERROR,
        ));
    }

    $futureProjectsPath = temporaryFixtureFile(
        is_string($futureProjects) ? $futureProjects : json_encode(['projects' => $futureProjects], JSON_THROW_ON_ERROR),
    );

    $data = new FoundrioData($datasetPath, $futureProjectsPath);
    app()->instance(FoundrioData::class, $data);

    return $data;
}

function temporaryFixtureFile(string $contents): string
{
    $path = (string) tempnam(sys_get_temp_dir(), 'foundrio');
    file_put_contents($path, $contents);
    register_shutdown_function(fn () => is_file($path) && unlink($path));

    return $path;
}

/**
 * The verification code in the latest email sent to the address, read the
 * way a user would read it: from the email. Requires Mail::fake().
 */
function sentVerificationCode(string $email): string
{
    $mail = Mail::sent(Mailable::class, fn (Mailable $mail): bool => $mail->hasTo($email))->last();

    expect($mail)->not->toBeNull("No email was sent to [{$email}].");

    return $mail->viewData['code'];
}

/**
 * A 6-digit code that is certainly not the given one.
 */
function differentCode(string $code): string
{
    return str_pad((string) (((int) $code + 1) % 1_000_000), 6, '0', STR_PAD_LEFT);
}

/**
 * Submit the sign-in form with a wrong password the given number of times.
 */
function failSignIn(string $email, int $times, string $route = 'admin.login.store'): void
{
    foreach (range(1, $times) as $attempt) {
        test()->post(route($route), ['email' => $email, 'password' => 'wrong-password']);
    }
}
