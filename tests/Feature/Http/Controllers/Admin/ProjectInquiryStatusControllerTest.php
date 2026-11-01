<?php

use App\Enums\AuditEvent;
use App\Enums\InquiryStatus;
use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('changes the status, records who handled it and audits the change', function (InquiryStatus $status, string $label) {
    $admin = User::factory()->admin()->create();
    $inquiry = Inquiry::factory()->create();

    $response = $this->actingAs($admin)->patch(route('admin.inquiries.status', $inquiry), ['status' => $status->value]);

    $response->assertRedirect(route('admin.inquiries.show', $inquiry));
    $response->assertSessionHas('status', "Status changed to {$label}.");
    expect($inquiry->fresh())
        ->status->toBe($status)
        ->handled_by->toBe($admin->id);
    $this->assertDatabaseHas('activity_logs', [
        'event' => AuditEvent::InquiryStatusChanged->value,
        'user_id' => $admin->id,
        'subject_type' => 'inquiry',
        'subject_id' => $inquiry->id,
    ]);
})->with([
    'reviewed' => [InquiryStatus::Reviewed, 'Reviewed'],
    'in progress' => [InquiryStatus::InProgress, 'In progress'],
    'completed' => [InquiryStatus::Completed, 'Completed'],
]);

it('can move an inquiry back to new', function () {
    $inquiry = Inquiry::factory()->status(InquiryStatus::Completed)->create();

    $this->actingAs(User::factory()->admin()->create())
        ->patch(route('admin.inquiries.status', $inquiry), ['status' => 'new'])
        ->assertSessionHas('status', 'Status changed to New.');

    expect($inquiry->fresh()->status)->toBe(InquiryStatus::New);
});

it('rejects a status that does not exist', function (mixed $status, string $message) {
    $inquiry = Inquiry::factory()->create();

    $response = $this->actingAs(User::factory()->admin()->create())
        ->from(route('admin.inquiries.show', $inquiry))
        ->patch(route('admin.inquiries.status', $inquiry), ['status' => $status]);

    $response->assertRedirect(route('admin.inquiries.show', $inquiry));
    $response->assertSessionHasErrors(['status' => $message]);
    expect($inquiry->fresh()->status)->toBe(InquiryStatus::New);
})->with([
    'unknown status' => ['archived', 'Choose one of the listed statuses.'],
    'missing status' => ['', 'Choose a status.'],
]);

it('leaves the inquiry untouched when it already has the chosen status', function () {
    $inquiry = Inquiry::factory()->status(InquiryStatus::Reviewed)->create();

    $response = $this->actingAs(User::factory()->admin()->create())
        ->patch(route('admin.inquiries.status', $inquiry), ['status' => 'reviewed']);

    $response->assertSessionHas('status', 'The inquiry is already marked as Reviewed.');
    expect($inquiry->fresh()->handled_by)->toBeNull();
    $this->assertDatabaseMissing('activity_logs', ['event' => AuditEvent::InquiryStatusChanged->value]);
});
