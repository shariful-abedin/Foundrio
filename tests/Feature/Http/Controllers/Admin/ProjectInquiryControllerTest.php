<?php

use App\Enums\AuditEvent;
use App\Enums\ContactMethod;
use App\Enums\InquiryBudget;
use App\Enums\InquiryProjectType;
use App\Enums\InquiryStatus;
use App\Enums\UserRole;
use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lists project inquiries with their details, newest first', function () {
    $this->travelTo('2026-11-02 15:30:00');
    Inquiry::factory()->create(['subject' => 'Older warehouse', 'created_at' => now()->subDay()]);
    $inquiry = Inquiry::factory()->status(InquiryStatus::InProgress)->create([
        'name' => 'Ayesha Rahman',
        'email' => 'ayesha@example.com',
        'phone' => '+880 1712-345678',
        'company' => 'Rahman Holdings',
        'subject' => 'Six-storey family residence',
        'project_type' => InquiryProjectType::Residential,
        'budget' => InquiryBudget::OneToFiveCrore,
    ]);

    $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.inquiries.index'));

    $response->assertOk();
    $response->assertSeeTextInOrder([
        $inquiry->reference(), 'Ayesha Rahman', 'ayesha@example.com', '+880 1712-345678', 'Rahman Holdings',
        'Six-storey family residence', 'Residential Project', 'BDT 1 crore – 5 crore', '2 Nov 2026', 'In progress',
        'Older warehouse',
    ]);
    $response->assertSee('href="'.route('admin.inquiries.show', $inquiry).'"', escape: false);
});

it('lists an inquiry as soon as it is submitted through the public start a project form', function () {
    $this->post(route('project-inquiry.store'), [
        'name' => 'Karim Hossain',
        'email' => 'karim@example.com',
        'project_type' => 'commercial',
        'subject' => 'Riverside office tower',
        'project_location' => 'Motijheel, Dhaka',
        'message' => 'A twelve-storey office building beside the river.',
        'budget' => 'above_5_crore',
        'preferred_contact_method' => 'email',
    ])->assertSessionHasNoErrors();

    $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.inquiries.index'));

    $response->assertSeeTextInOrder(['Karim Hossain', 'karim@example.com', 'Riverside office tower', 'Commercial Project', 'Above BDT 5 crore', 'New']);
});

it('leaves contact messages and deleted inquiries out of the list', function () {
    Inquiry::factory()->contactMessage()->create(['subject' => 'General question']);
    Inquiry::factory()->trashed()->create(['subject' => 'Deleted inquiry']);

    $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.inquiries.index'));

    $response->assertDontSeeText('General question');
    $response->assertDontSeeText('Deleted inquiry');
    $response->assertSeeText('No project inquiries yet');
});

it('searches by client name, project title or email', function (string $term) {
    Inquiry::factory()->create(['name' => 'Ayesha Rahman', 'email' => 'ayesha@example.com', 'subject' => 'Riverside office tower']);
    Inquiry::factory()->create(['name' => 'Karim Hossain', 'email' => 'karim@example.com', 'subject' => 'Lakeside villa']);

    $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.inquiries.index', ['search' => $term]));

    $response->assertSeeText('Riverside office tower');
    $response->assertDontSeeText('Lakeside villa');
    $response->assertSeeText('1 inquiry matches the filters');
})->with([
    'client name' => 'ayesha',
    'project title' => 'Riverside',
    'email' => 'ayesha@example',
]);

it('finds an inquiry by its ID', function (Closure $searchTerm) {
    $wanted = Inquiry::factory()->create(['subject' => 'Riverside office tower']);
    Inquiry::factory()->create(['subject' => 'Lakeside villa', 'name' => 'Lakeside Client', 'email' => 'lakeside@example.com']);

    $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.inquiries.index', ['search' => $searchTerm($wanted)]));

    $response->assertSeeText('Riverside office tower');
    $response->assertDontSeeText('Lakeside villa');
})->with([
    'plain number' => [fn (Inquiry $inquiry): string => (string) $inquiry->id],
    'reference as shown in the list' => [fn (Inquiry $inquiry): string => $inquiry->reference()],
    'number with a hash' => [fn (Inquiry $inquiry): string => '#'.$inquiry->id],
]);

it('combines the search with the status and project type filters', function () {
    Inquiry::factory()->status(InquiryStatus::InProgress)->create(['name' => 'Ayesha Rahman', 'project_type' => InquiryProjectType::Commercial, 'subject' => 'Matching tower']);
    Inquiry::factory()->status(InquiryStatus::New)->create(['name' => 'Ayesha Rahman', 'project_type' => InquiryProjectType::Commercial, 'subject' => 'Wrong status']);
    Inquiry::factory()->status(InquiryStatus::InProgress)->create(['name' => 'Ayesha Rahman', 'project_type' => InquiryProjectType::Residential, 'subject' => 'Wrong type']);
    Inquiry::factory()->status(InquiryStatus::InProgress)->create(['name' => 'Karim Hossain', 'project_type' => InquiryProjectType::Commercial, 'subject' => 'Wrong client']);

    $response = $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.inquiries.index', ['search' => 'ayesha', 'status' => 'in_progress', 'type' => 'commercial']));

    $response->assertSeeText('Matching tower');
    $response->assertDontSeeText(['Wrong status', 'Wrong type', 'Wrong client']);
    $response->assertSeeText('1 inquiry matches the filters');
});

it('filters by status', function () {
    Inquiry::factory()->status(InquiryStatus::Completed)->create(['subject' => 'Finished clinic']);
    Inquiry::factory()->status(InquiryStatus::New)->create(['subject' => 'Fresh brief']);

    $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.inquiries.index', ['status' => 'completed']));

    $response->assertSeeText('Finished clinic');
    $response->assertDontSeeText('Fresh brief');
    $response->assertSee('<option value="completed" selected>', escape: false);
});

it('filters by project type', function () {
    Inquiry::factory()->create(['subject' => 'Lobby refit', 'project_type' => InquiryProjectType::InteriorDesign]);
    Inquiry::factory()->create(['subject' => 'Warehouse shell', 'project_type' => InquiryProjectType::Construction]);

    $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.inquiries.index', ['type' => 'interior_design']));

    $response->assertSeeText('Lobby refit');
    $response->assertDontSeeText('Warehouse shell');
});

it('ignores filter values it does not recognise', function () {
    Inquiry::factory()->create(['subject' => 'Lobby refit']);

    $response = $this->actingAs(User::factory()->admin()->create())->get('/admin/inquiries?status=archived&type[]=castle&search[]=x');

    $response->assertOk();
    $response->assertSeeText('Lobby refit');
    $response->assertDontSeeText('Clear filters');
});

it('shows fifteen inquiries per page and keeps the filters on the page links', function () {
    $this->freezeTime();
    $inquiries = Inquiry::factory()
        ->count(16)
        ->sequence(fn ($sequence) => ['created_at' => now()->subMinutes(16 - $sequence->index)])
        ->create();
    [$oldest, $newest] = [$inquiries->first(), $inquiries->last()];
    $admin = User::factory()->admin()->create();

    $firstPage = $this->actingAs($admin)->get(route('admin.inquiries.index', ['status' => 'new']));

    $firstPage->assertSeeText('Showing 1 to 15 of 16');
    $firstPage->assertSee('href="'.route('admin.inquiries.show', $newest).'"', escape: false);
    $firstPage->assertDontSee('href="'.route('admin.inquiries.show', $oldest).'"', escape: false);
    $firstPage->assertSee(e(route('admin.inquiries.index', ['status' => 'new', 'page' => 2])), escape: false);

    $secondPage = $this->actingAs($admin)->get(route('admin.inquiries.index', ['status' => 'new', 'page' => 2]));

    $secondPage->assertSee('href="'.route('admin.inquiries.show', $oldest).'"', escape: false);
    $secondPage->assertDontSee('href="'.route('admin.inquiries.show', $newest).'"', escape: false);
});

it('shows the full inquiry, including the description, start date and preferred contact method', function () {
    $inquiry = Inquiry::factory()->create([
        'name' => 'Ayesha Rahman',
        'email' => 'ayesha@example.com',
        'phone' => '+880 1712-345678',
        'company' => 'Rahman Holdings',
        'subject' => 'Six-storey family residence',
        'project_location' => 'Plot 12, Road 5, Bashundhara R/A, Dhaka',
        'message' => "A six-storey residence.\nParking on the ground floor.",
        'project_type' => InquiryProjectType::Residential,
        'budget' => InquiryBudget::OneToFiveCrore,
        'expected_start_date' => '2027-01-15',
        'preferred_contact_method' => ContactMethod::Phone,
    ]);

    $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.inquiries.show', $inquiry));

    $response->assertOk();
    $response->assertSeeTextInOrder([
        'Inquiry '.$inquiry->reference(), 'Six-storey family residence',
        'Project description', 'A six-storey residence.', 'Parking on the ground floor.',
        'Project type', 'Residential Project', 'Project location', 'Plot 12, Road 5, Bashundhara R/A, Dhaka', 'Estimated budget', 'BDT 1 crore – 5 crore',
        'Expected start date', '15 January 2027', 'Preferred contact method', 'Phone',
        'Name', 'Ayesha Rahman', 'Company / organization', 'Rahman Holdings', 'Email', 'ayesha@example.com', 'Phone', '+880 1712-345678',
    ]);
    $response->assertSee('href="tel:+8801712345678"', escape: false);
    $response->assertSee('action="'.route('admin.inquiries.status', $inquiry).'"', escape: false);
    $response->assertSee('action="'.route('admin.inquiries.destroy', $inquiry).'"', escape: false);
    $response->assertSee('name="confirm_deletion"', escape: false);
});

it('marks an inquiry as read the first time it is opened without changing when it was last updated', function () {
    $this->freezeTime();
    $inquiry = Inquiry::factory()->create(['updated_at' => now()->subDay()]);

    $this->actingAs(User::factory()->admin()->create())->get(route('admin.inquiries.show', $inquiry))->assertOk();

    $inquiry->refresh();
    expect($inquiry->read_at?->toDateTimeString())->toBe(now()->toDateTimeString())
        ->and($inquiry->updated_at->toDateTimeString())->toBe(now()->subDay()->toDateTimeString());
});

it('does not find contact messages, deleted inquiries or non-numeric ids', function (string $path) {
    $contactMessage = Inquiry::factory()->contactMessage()->create();
    $deletedInquiry = Inquiry::factory()->trashed()->create();

    $response = $this->actingAs(User::factory()->admin()->create())
        ->get(strtr($path, ['{contact}' => $contactMessage->id, '{deleted}' => $deletedInquiry->id]));

    $response->assertNotFound();
})->with([
    'contact message' => '/admin/inquiries/{contact}',
    'deleted inquiry' => '/admin/inquiries/{deleted}',
    'non-numeric id' => '/admin/inquiries/abc',
]);

it('escapes the client\'s submitted text', function () {
    $inquiry = Inquiry::factory()->create([
        'name' => '<script>alert("name")</script>',
        'subject' => '<script>alert("subject")</script>',
        'message' => '<img src=x onerror=alert(1)>',
    ]);
    $admin = User::factory()->admin()->create();

    $list = $this->actingAs($admin)->get(route('admin.inquiries.index'));
    $details = $this->actingAs($admin)->get(route('admin.inquiries.show', $inquiry));

    foreach ([$list, $details] as $response) {
        $response->assertSee('&lt;script&gt;alert(&quot;subject&quot;)&lt;/script&gt;', escape: false);
        $response->assertDontSee('<script>alert("name")</script>', escape: false);
        $response->assertDontSee('<script>alert("subject")</script>', escape: false);
    }
    $details->assertDontSee('<img src=x onerror=alert(1)>', escape: false);
});

it('answers not found when deleting an inquiry that no longer exists', function () {
    $inquiry = Inquiry::factory()->create();
    $inquiry->delete();

    $response = $this->actingAs(User::factory()->admin()->create())->delete(route('admin.inquiries.destroy', $inquiry->id), ['confirm_deletion' => '1']);

    $response->assertNotFound();
    $this->assertDatabaseCount('activity_logs', 0);
});

it('deletes an inquiry once the deletion is confirmed and records it in the audit log', function () {
    $admin = User::factory()->admin()->create();
    $inquiry = Inquiry::factory()->create();

    $response = $this->actingAs($admin)->delete(route('admin.inquiries.destroy', $inquiry), ['confirm_deletion' => '1']);

    $response->assertRedirect(route('admin.inquiries.index'));
    $response->assertSessionHas('status', "Inquiry {$inquiry->reference()} was deleted.");
    $this->assertSoftDeleted($inquiry);
    $this->assertDatabaseHas('activity_logs', [
        'event' => AuditEvent::InquiryDeleted->value,
        'user_id' => $admin->id,
        'subject_type' => 'inquiry',
        'subject_id' => $inquiry->id,
    ]);
});

it('keeps the inquiry when the deletion is not confirmed', function () {
    $inquiry = Inquiry::factory()->create();

    $response = $this->actingAs(User::factory()->admin()->create())
        ->from(route('admin.inquiries.show', $inquiry))
        ->delete(route('admin.inquiries.destroy', $inquiry));

    $response->assertRedirect(route('admin.inquiries.show', $inquiry));
    $response->assertSessionHasErrors(['confirm_deletion' => 'Tick the box to confirm that you want to delete this inquiry.']);
    $this->assertNotSoftDeleted($inquiry);
});

it('forbids employees from every inquiry page and action', function (User $user, string $method, string $routeName) {
    $inquiry = Inquiry::factory()->create();

    $response = $this->actingAs($user)->call($method, route($routeName, $inquiry), ['status' => 'completed', 'confirm_deletion' => '1']);

    $response->assertForbidden();
    expect($inquiry->fresh())->status->toBe(InquiryStatus::New)->trashed()->toBeFalse();
})->with([
    'employee' => fn () => User::factory()->employee()->create(),
])->with([
    'list' => ['GET', 'admin.inquiries.index'],
    'details' => ['GET', 'admin.inquiries.show'],
    'status update' => ['PATCH', 'admin.inquiries.status'],
    'deletion' => ['DELETE', 'admin.inquiries.destroy'],
]);

it('signs out an account with the retired User role before it can see or change an inquiry', function (string $method, string $routeName) {
    $inquiry = Inquiry::factory()->create();
    $user = User::factory()->create(['role' => UserRole::User]);

    $response = $this->actingAs($user)->call($method, route($routeName, $inquiry), ['status' => 'completed', 'confirm_deletion' => '1']);

    $response->assertRedirect(route('admin.login'));
    $this->assertGuest();
    expect($inquiry->fresh())->status->toBe(InquiryStatus::New)->trashed()->toBeFalse();
})->with([
    'list' => ['GET', 'admin.inquiries.index'],
    'details' => ['GET', 'admin.inquiries.show'],
    'status update' => ['PATCH', 'admin.inquiries.status'],
    'deletion' => ['DELETE', 'admin.inquiries.destroy'],
]);
