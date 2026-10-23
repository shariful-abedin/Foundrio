<?php

use App\Support\FoundrioData;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Log;

it('loads the scraped data with a foundrio-bd.com source and a scrape time on every record', function () {
    $data = app(FoundrioData::class);

    $records = [$data->company(), ...$data->teamMembers(), ...$data->completedProjects(), ...$data->services(), ...$data->stats()];

    expect($data->company())->toMatchArray([
        'name' => 'Foundrio Design & Consultant',
        'address' => 'House-21, Road-17, Banani C/A, Dhaka-1213',
        'phone' => '01813366009',
        'phoneInternational' => '+8801813366009',
        'facebookUrl' => 'https://www.facebook.com/foundrio.bd',
    ]);
    expect($records)->each(fn ($record) => $record->sourceUrl->toStartWith('https://foundrio-bd.com/')->scrapedAt->not->toBeEmpty());
});

it('does not invent personal contact details for team members', function () {
    $members = app(FoundrioData::class)->teamMembers();

    expect($members)
        ->not->toBeEmpty()
        ->each(fn ($member) => $member->email->toBeNull()->phone->toBeNull()->location->toBeNull());
});

it('marks every scraped portfolio project as completed', function () {
    $projects = app(FoundrioData::class)->completedProjects();

    expect($projects)
        ->not->toBeEmpty()
        ->each(fn ($project) => $project->status->toBe('completed'));
});

it('loads the shipped upcoming projects file without reporting a problem', function () {
    Exceptions::fake();
    Log::spy();

    app(FoundrioData::class)->futureProjects();

    Exceptions::assertNothingReported();
    Log::shouldNotHaveReceived('warning');
});

it('lists only categories that have completed projects, with their counts', function () {
    $data = useFoundrioFixture();

    $categories = $data->projectCategories();

    expect($categories)->toBe([
        ['slug' => 'commercial', 'label' => 'Commercial', 'count' => 3],
        ['slug' => 'interior', 'label' => 'Interior', 'count' => 1],
        ['slug' => 'residential', 'label' => 'Residential', 'count' => 3],
    ]);
});

it('returns projects listed under a category even when it is not their primary one', function () {
    $data = useFoundrioFixture();

    $projects = $data->completedProjects('residential');

    expect(array_column($projects, 'slug'))->toBe(['fortress-winterfall', 'masud-residence', 'enamul-residence']);
});

it('returns no upcoming projects when the file is missing', function () {
    $data = new FoundrioData(base_path('tests/Fixtures/foundrio.json'), base_path('tests/Fixtures/missing.json'));

    expect($data->futureProjects())->toBe([]);
});

it('normalises a hand-entered upcoming project and marks it as upcoming', function () {
    $data = useFoundrioFixture([
        [
            'title' => '  Aftabnagar Tower  ',
            'category' => 'mixeduse',
            'status' => 'completed',
            'location' => ['name' => 'Aftabnagar, Dhaka', 'lat' => 23.7671, 'lng' => 90.4473],
        ],
    ]);

    $projects = $data->futureProjects();

    expect($projects)->toBe([[
        'id' => 'aftabnagar-tower',
        'title' => 'Aftabnagar Tower',
        'category' => 'mixeduse',
        'categoryLabel' => 'Mixed use',
        'description' => null,
        'expectedStart' => null,
        'status' => 'upcoming',
        'source' => 'manual',
        'location' => [
            'name' => 'Aftabnagar, Dhaka',
            'slug' => 'aftabnagar-dhaka',
            'address' => null,
            'lat' => 23.7671,
            'lng' => 90.4473,
            'mapUrl' => 'https://www.google.com/maps/search/?api=1&query=23.7671%2C90.4473',
        ],
    ]]);
});

it('builds the map link from the address when no coordinates are entered', function () {
    $data = useFoundrioFixture([
        ['title' => 'Banani Office', 'location' => ['name' => 'Banani', 'address' => 'Road 17, Banani', 'lat' => 123.5, 'lng' => null]],
    ]);

    $location = $data->futureProjects()[0]['location'];

    expect($location)
        ->lat->toBeNull()
        ->mapUrl->toBe('https://www.google.com/maps/search/?api=1&query=Road+17%2C+Banani');
});

it('does not link to a map when only the location name is known', function () {
    $data = useFoundrioFixture([
        ['title' => 'Purbachal Villa', 'location' => ['name' => 'Purbachal']],
    ]);

    expect($data->futureProjects()[0]['location']['mapUrl'])->toBeNull();
});

it('gives a location name in Bengali an ascii filter slug', function () {
    $data = useFoundrioFixture([
        ['title' => 'Dhaka Tower', 'location' => ['name' => 'ঢাকা']],
    ]);

    expect($data->futureProjects()[0]['location']['slug'])->toBe('dhaka');
});

it('gives a location name without letters or digits a stable filter slug', function () {
    $data = useFoundrioFixture([
        ['title' => 'Unnamed Site', 'location' => ['name' => '★ ★']],
    ]);

    expect($data->futureProjects()[0]['location']['slug'])->toBe('location-'.substr(md5('★ ★'), 0, 8));
});

it('skips and logs upcoming projects without a title or location name', function () {
    Log::spy();
    $data = useFoundrioFixture([
        ['title' => 'Valid Project', 'location' => ['name' => 'Gulshan']],
        ['title' => '', 'location' => ['name' => 'Gulshan']],
        ['title' => 'No Location'],
        'not an object',
    ]);

    $projects = $data->futureProjects();

    expect(array_column($projects, 'title'))->toBe(['Valid Project']);
    Log::shouldHaveReceived('warning')->times(3);
});

it('reports invalid JSON in the upcoming projects file and shows no projects', function () {
    Exceptions::fake();
    $data = useFoundrioFixture('{"projects": [ { "title": "Unclosed" ');

    $projects = $data->futureProjects();

    expect($projects)->toBe([]);
    Exceptions::assertReported(fn (RuntimeException $exception): bool => str_contains($exception->getMessage(), 'is not valid JSON'));
});

it('groups upcoming project locations alphabetically with their counts', function () {
    $data = useFoundrioFixture([
        ['title' => 'Tower A', 'location' => ['name' => 'Uttara']],
        ['title' => 'Tower B', 'location' => ['name' => 'Aftabnagar']],
        ['title' => 'Tower C', 'location' => ['name' => 'Uttara']],
    ]);

    $locations = $data->futureProjectLocations();

    expect($locations)->toBe([
        ['slug' => 'aftabnagar', 'name' => 'Aftabnagar', 'count' => 1],
        ['slug' => 'uttara', 'name' => 'Uttara', 'count' => 2],
    ]);
});

it('explains how to regenerate the scraped data when its file is missing', function () {
    $data = new FoundrioData(base_path('tests/Fixtures/missing.json'), base_path('tests/Fixtures/missing.json'));

    expect(fn () => $data->company())->toThrow(RuntimeException::class, 'Run `npm run scrape` to generate it.');
});
