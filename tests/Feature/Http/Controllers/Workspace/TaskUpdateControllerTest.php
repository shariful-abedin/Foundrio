<?php

use App\Enums\AuditEvent;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\User;
use App\Notifications\TaskActivityPosted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');

    $this->administrator = User::factory()->admin()->create();
    $this->employee = User::factory()->managedBy($this->administrator)->create();
    $this->task = Task::factory()->assignedTo($this->employee)->create(['created_by' => $this->administrator->id]);
});

it('stores a work update with its files privately under generated names', function () {
    Notification::fake();
    $file = UploadedFile::fake()->create('../../Site Report.pdf', 120, 'application/pdf');

    $response = $this->actingAs($this->employee)->post(route('workspace.tasks.updates.store', $this->task), [
        'notes' => 'Ground floor slab poured.',
        'files' => [$file],
    ]);

    $response->assertRedirect(route('employee.tasks.show', $this->task).'#updates');
    $attachment = TaskAttachment::query()->sole();
    expect($attachment)
        ->original_name->toBe('Site Report.pdf')
        ->uploaded_by->toBe($this->employee->id)
        ->task_submission_id->toBe($this->task->submissions()->sole()->id)
        ->and($attachment->path)->toStartWith("task-attachments/{$this->task->id}/")->not->toContain('Site Report');
    Storage::disk('local')->assertExists($attachment->path);
    Notification::assertSentTo($this->administrator, TaskActivityPosted::class);
    $this->assertDatabaseHas('activity_logs', ['event' => AuditEvent::TaskUpdatePosted->value, 'user_id' => $this->employee->id]);

    $this->actingAs($this->administrator)->get(route('admin.tasks.show', $this->task))
        ->assertSeeText('Ground floor slab poured.')
        ->assertSeeText('Site Report.pdf');
});

it('refuses files that are not an allowed type, too large or too many', function (Closure $files, string $error) {
    $response = $this->actingAs($this->employee)->post(route('workspace.tasks.updates.store', $this->task), ['files' => $files()]);

    $response->assertSessionHasErrors();
    expect(collect(session('errors')->getBag('default')->all())->implode(' '))->toContain($error);
    expect(TaskAttachment::query()->count())->toBe(0);
})->with([
    'a script' => [fn () => [UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;')], 'Upload PDF, Office, text, image or zip files only.'],
    'an html page' => [fn () => [UploadedFile::fake()->createWithContent('page.html', '<html><script>alert(1)</script></html>')], 'Upload PDF, Office, text, image or zip files only.'],
    'a file over 10 MB' => [fn () => [UploadedFile::fake()->create('big.pdf', 10241, 'application/pdf')], 'Each file must be 10 MB or smaller.'],
    'six files' => [fn () => array_map(fn ($n) => UploadedFile::fake()->create("f{$n}.pdf", 1, 'application/pdf'), range(1, 6)), 'Attach at most 5 files at a time.'],
]);

it('needs a note or a file', function () {
    $response = $this->actingAs($this->employee)->post(route('workspace.tasks.updates.store', $this->task), ['notes' => '']);

    $response->assertSessionHasErrors(['notes' => 'Describe your progress or attach at least one file.']);
});

it('downloads a task file as an attachment for people who can see the task', function (Closure $viewer) {
    $this->actingAs($this->employee)->post(route('workspace.tasks.updates.store', $this->task), [
        'files' => [UploadedFile::fake()->createWithContent('notes.txt', 'Measurements')],
    ]);
    $attachment = TaskAttachment::query()->sole();

    $response = $this->actingAs($viewer($this))->get(route('workspace.files.show', $attachment));

    $response->assertOk();
    $response->assertDownload('notes.txt');
    $response->assertHeader('X-Content-Type-Options', 'nosniff');
})->with([
    'assigned employee' => [fn ($test) => $test->employee],
    'responsible administrator' => [fn ($test) => $test->administrator],
    'super administrator' => [fn () => User::factory()->superAdmin()->create()],
]);

it('reports a task file as not found to people who cannot see the task', function (Closure $viewer) {
    $this->actingAs($this->employee)->post(route('workspace.tasks.updates.store', $this->task), [
        'files' => [UploadedFile::fake()->createWithContent('notes.txt', 'Measurements')],
    ]);

    $this->actingAs($viewer())->get(route('workspace.files.show', TaskAttachment::query()->sole()))->assertNotFound();
})->with([
    'another employee' => [fn () => User::factory()->employee()->create()],
    'an unrelated administrator' => [fn () => User::factory()->admin()->create()],
]);

it('lets either side comment on the task and escapes the comment', function () {
    Notification::fake();

    $this->actingAs($this->employee)->post(route('workspace.tasks.comments.store', $this->task), ['body' => 'Need the <b>survey</b> first.'])
        ->assertRedirect(route('employee.tasks.show', $this->task).'#comments');
    $this->actingAs($this->administrator)->post(route('workspace.tasks.comments.store', $this->task), ['body' => 'Sent it by email.']);

    Notification::assertSentTo($this->administrator, TaskActivityPosted::class);
    Notification::assertSentTo($this->employee, TaskActivityPosted::class);
    $this->actingAs($this->employee)->get(route('employee.tasks.show', $this->task))
        ->assertSeeTextInOrder(['Need the <b>survey</b> first.', 'Sent it by email.'])
        ->assertDontSee('<b>survey</b>', escape: false);
});

it('does not let another employee post on the task', function () {
    $intruder = User::factory()->employee()->create();

    $this->actingAs($intruder)->post(route('workspace.tasks.comments.store', $this->task), ['body' => 'Hi'])->assertNotFound();
    $this->actingAs($intruder)->post(route('workspace.tasks.updates.store', $this->task), ['notes' => 'Hi'])->assertNotFound();

    expect($this->task->comments()->count())->toBe(0)
        ->and($this->task->submissions()->count())->toBe(0);
});
