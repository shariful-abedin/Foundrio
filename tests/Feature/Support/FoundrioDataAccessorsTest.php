<?php

/*
 * Tests for App\Support\FoundrioData: reading the scraped company data and the
 * hand-entered upcoming projects, and how each upcoming project is cleaned up
 * (Phase 2, Group 3).
 *
 * The tests read the fixture tests/Fixtures/foundrio.json (through
 * useFoundrioFixture() in tests/Pest.php) or temporary copies of it, never the
 * real files in resources/data.
 *
 * Run: php artisan test tests/Feature/Support/FoundrioDataAccessorsTest.php
 */

use App\Support\FoundrioData;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Log;

describe('FoundrioData::company', function () {
    // Expected: the company name, both email addresses, the map link and the contact page it was scraped from.
    it('returns the company details from the data file', function () {
        $company = useFoundrioFixture()->company();

        expect($company)
            ->name->toBe('Foundrio Design & Consultant')
            ->emails->toBe(['info@foundrio-bd.com', 'foundriodesign@foundrio-bd.com'])
            ->mapUrl->toBe('https://maps.app.goo.gl/4uxqcrkVVrSUff5f6')
            ->sourceUrl->toBe('https://foundrio-bd.com/contact/');
    });

    // Expected: details the website does not publish (phone, Facebook page) stay null; nothing is filled in.
    it('keeps details the website does not publish as null', function () {
        $data = useFoundrioFixture(modifyDataset: fn (array $dataset): array => array_replace_recursive($dataset, [
            'company' => ['phone' => null, 'phoneInternational' => null, 'facebookUrl' => null],
        ]));

        expect($data->company())
            ->phone->toBeNull()
            ->phoneInternational->toBeNull()
            ->facebookUrl->toBeNull()
            ->address->toBe('House-21, Road-17, Banani C/A, Dhaka-1213');
    });
});

describe('FoundrioData::scrapedAt', function () {
    // Expected: "2026-10-01T09:00:00.000Z", the time recorded in the file's meta section.
    it('returns when the data was scraped', function () {
        expect(useFoundrioFixture()->scrapedAt())->toBe('2026-10-01T09:00:00.000Z');
    });

    // Expected: the meta time (2026-11-20T06:30:00.000Z) is returned even though the company record still carries the older time.
    it('reads the time from the meta section, not from a record', function () {
        $data = useFoundrioFixture(modifyDataset: fn (array $dataset): array => array_replace_recursive($dataset, [
            'meta' => ['scrapedAt' => '2026-11-20T06:30:00.000Z'],
        ]));

        expect($data->scrapedAt())->toBe('2026-11-20T06:30:00.000Z')
            ->and($data->company()['scrapedAt'])->toBe('2026-10-01T09:00:00.000Z');
    });
});

describe('FoundrioData::teamMembers', function () {
    // Expected: the two team members in the website's order, with their names and roles.
    it('lists the team members in the order the website shows them', function () {
        $members = useFoundrioFixture()->teamMembers();

        expect(array_map(fn (array $member): array => [$member['id'], $member['name'], $member['role']], $members))->toBe([
            ['engr-arafat-rahman', 'Engr. Arafat Rahman', 'Founder & Managing Director'],
            ['arch-md-ali-aslam', 'Arch. Md. Ali Aslam', 'Principal Architect'],
        ]);
    });

    // Expected: an empty list when the website lists no team members.
    it('returns an empty list when nobody is listed', function () {
        $data = useFoundrioFixture(modifyDataset: fn (array $dataset): array => [...$dataset, 'teamMembers' => []]);

        expect($data->teamMembers())->toBe([]);
    });
});

describe('FoundrioData::projectCategories', function () {
    // Expected: with the website's category list reversed, the result follows that order: residential, interior, commercial.
    it('keeps the website\'s order instead of sorting the categories', function () {
        $data = useFoundrioFixture(modifyDataset: fn (array $dataset): array => [...$dataset, 'projectCategories' => array_reverse($dataset['projectCategories'])]);

        expect(array_column($data->projectCategories(), 'slug'))->toBe(['residential', 'interior', 'commercial']);
    });

    // Expected: "Mixed use" appears, with a count of 1, as soon as one project is listed under it.
    it('starts listing a category once a project belongs to it', function () {
        $data = useFoundrioFixture(modifyDataset: function (array $dataset): array {
            $dataset['completedProjects'][0]['categories'][] = ['slug' => 'mixeduse', 'label' => 'Mixed use'];

            return $dataset;
        });

        expect($data->projectCategories())->toContain(['slug' => 'mixeduse', 'label' => 'Mixed use', 'count' => 1])
            ->and(array_column($data->projectCategories(), 'slug'))->toBe(['commercial', 'interior', 'mixeduse', 'residential']);
    });

    // Expected: no categories at all when there are no completed projects.
    it('is empty when there are no completed projects', function () {
        $data = useFoundrioFixture(modifyDataset: fn (array $dataset): array => [...$dataset, 'completedProjects' => []]);

        expect($data->projectCategories())->toBe([]);
    });
});

describe('FoundrioData::completedProjects', function () {
    // Expected: all five portfolio projects, in the order of the file.
    it('returns every completed project when no category is given', function () {
        expect(array_column(useFoundrioFixture()->completedProjects(), 'slug'))->toBe([
            'fortress-winterfall', 'football-field-uttara', 'masud-residence', 'nijhum-polli-resort', 'enamul-residence',
        ]);
    });

    // Expected: an empty list for a category no project belongs to (religious) or that does not exist.
    it('returns no projects for a category without projects', function (string $category) {
        expect(useFoundrioFixture()->completedProjects($category))->toBe([]);
    })->with(['religious', 'hospital']);

    // Expected: the category must match the slug exactly: "Residential" and "resident" find nothing.
    it('matches the category slug exactly', function (string $category) {
        expect(useFoundrioFixture()->completedProjects($category))->toBe([]);
    })->with(['Residential', 'resident']);
});

describe('FoundrioData::findCompletedProject', function () {
    // Expected: "masud-residence" finds project 9773, "Masud Residence", marked completed.
    it('finds a completed project by its slug', function () {
        $project = useFoundrioFixture()->findCompletedProject('masud-residence');

        expect($project)
            ->id->toBe(9773)
            ->title->toBe('Masud Residence')
            ->status->toBe('completed');
    });

    // Expected: null for an unknown slug, a slug in another case and a partial slug.
    it('returns null when no project has exactly that slug', function (string $slug) {
        expect(useFoundrioFixture()->findCompletedProject($slug))->toBeNull();
    })->with(['skyline-tower', 'Masud-Residence', 'masud']);
});

describe('FoundrioData::serviceGroups', function () {
    // Expected: Design, Development and Engineering in that order; Engineering has no published title (null).
    it('lists the service groups in website order', function () {
        $groups = useFoundrioFixture()->serviceGroups();

        expect(array_column($groups, 'group'))->toBe(['Design', 'Development', 'Engineering'])
            ->and($groups[0]['title'])->toBe('Connecting Ideas, People, and Spaces')
            ->and($groups[2]['title'])->toBeNull();
    });

    // Expected: an empty list when the website publishes no service groups.
    it('returns an empty list when there are no service groups', function () {
        $data = useFoundrioFixture(modifyDataset: fn (array $dataset): array => [...$dataset, 'serviceGroups' => []]);

        expect($data->serviceGroups())->toBe([]);
    });
});

describe('FoundrioData::services', function () {
    // Expected: three services, each belonging to one of the published service groups.
    it('lists every service with the group it belongs to', function () {
        $data = useFoundrioFixture();

        expect(array_column($data->services(), 'title'))->toBe(['Architecture & Structural Design', 'Land Development', 'Traffic Impact Assessment (TIA)'])
            ->and(array_column($data->services(), 'group'))->each->toBeIn(array_column($data->serviceGroups(), 'group'));
    });

    // Expected: with the services reversed in the file, they come back reversed: the file order is kept, not sorted.
    it('keeps the order of the data file', function () {
        $data = useFoundrioFixture(modifyDataset: fn (array $dataset): array => [...$dataset, 'services' => array_reverse($dataset['services'])]);

        expect(array_column($data->services(), 'id'))->toBe(['traffic-impact-assessment-tia', 'land-development', 'architecture-and-structural-design']);
    });
});

describe('FoundrioData::stats', function () {
    // Expected: "10+ Years of experience" and "250+ Design projects completed", with whole-number values.
    it('returns the published company figures', function () {
        $stats = useFoundrioFixture()->stats();

        expect(array_map(fn (array $stat): array => [$stat['value'], $stat['suffix'], $stat['label']], $stats))->toBe([
            [10, '+', 'Years of experience'],
            [250, '+', 'Design projects completed'],
        ]);
    });

    // Expected: an empty list when the website publishes no figures.
    it('returns an empty list when no figures are published', function () {
        $data = useFoundrioFixture(modifyDataset: fn (array $dataset): array => [...$dataset, 'stats' => []]);

        expect($data->stats())->toBe([]);
    });
});

describe('FoundrioData::futureProjects', function () {
    // Expected: filtering by "uttara" returns only the two Uttara projects, in file order.
    it('limits the upcoming projects to one location', function () {
        $data = useFoundrioFixture([
            ['title' => 'Tower A', 'location' => ['name' => 'Uttara']],
            ['title' => 'Villa B', 'location' => ['name' => 'Banani']],
            ['title' => 'Tower C', 'location' => ['name' => 'Uttara']],
        ]);

        expect(array_column($data->futureProjects('uttara'), 'title'))->toBe(['Tower A', 'Tower C'])
            ->and(array_column($data->futureProjects('banani'), 'title'))->toBe(['Villa B']);
    });

    // Expected: no projects for an unknown location, or for the location's display name instead of its slug ("Uttara").
    it('filters by the location slug only', function (string $location) {
        $data = useFoundrioFixture([['title' => 'Tower A', 'location' => ['name' => 'Uttara']]]);

        expect($data->futureProjects($location))->toBe([]);
    })->with(['gulshan', 'Uttara']);

    // Expected: the file is read once per instance; projects added to the file afterwards are not seen by the same instance.
    it('reads the upcoming projects file only once', function () {
        $path = temporaryFixtureFile(json_encode(['projects' => [['title' => 'Tower A', 'location' => ['name' => 'Uttara']]]]));
        $data = new FoundrioData(base_path('tests/Fixtures/foundrio.json'), $path);
        $data->futureProjects();

        file_put_contents($path, json_encode(['projects' => [
            ['title' => 'Tower A', 'location' => ['name' => 'Uttara']],
            ['title' => 'Tower B', 'location' => ['name' => 'Uttara']],
        ]]));

        expect(array_column($data->futureProjects(), 'title'))->toBe(['Tower A'])
            ->and(array_column((new FoundrioData(base_path('tests/Fixtures/foundrio.json'), $path))->futureProjects(), 'title'))->toBe(['Tower A', 'Tower B']);
    });
});

describe('FoundrioData::futureProjectLocations', function () {
    // Expected: no locations when there are no upcoming projects.
    it('is empty when there are no upcoming projects', function () {
        expect(useFoundrioFixture([])->futureProjectLocations())->toBe([]);
    });

    // Expected: names sorted naturally and ignoring case: Banani, sector 2, Sector 10.
    it('sorts the locations naturally, ignoring upper and lower case', function () {
        $data = useFoundrioFixture([
            ['title' => 'Tower A', 'location' => ['name' => 'Sector 10']],
            ['title' => 'Tower B', 'location' => ['name' => 'sector 2']],
            ['title' => 'Tower C', 'location' => ['name' => 'Banani']],
        ]);

        expect($data->futureProjectLocations())->toBe([
            ['slug' => 'banani', 'name' => 'Banani', 'count' => 1],
            ['slug' => 'sector-2', 'name' => 'sector 2', 'count' => 1],
            ['slug' => 'sector-10', 'name' => 'Sector 10', 'count' => 1],
        ]);
    });

    // Expected: "Uttara" and "UTTARA" share the slug "uttara", so they form one location of 2 projects named as first entered ("Uttara").
    it('counts different spellings of the same location together', function () {
        $data = useFoundrioFixture([
            ['title' => 'Tower A', 'location' => ['name' => 'Uttara']],
            ['title' => 'Tower B', 'location' => ['name' => 'UTTARA']],
        ]);

        expect($data->futureProjectLocations())->toBe([['slug' => 'uttara', 'name' => 'Uttara', 'count' => 2]]);
    });
});

describe('FoundrioData::dataset (private, via company and services)', function () {
    // Expected: the data file is read once per instance; a change to the file afterwards is not seen by the same instance.
    it('reads the company data file only once', function () {
        $path = temporaryFixtureFile((string) file_get_contents(base_path('tests/Fixtures/foundrio.json')));
        $data = new FoundrioData($path, base_path('tests/Fixtures/missing.json'));
        $data->company();

        $changed = json_decode((string) file_get_contents($path), true);
        $changed['company']['name'] = 'Renamed Company';
        $changed['services'] = [];
        file_put_contents($path, json_encode($changed));

        expect($data->company()['name'])->toBe('Foundrio Design & Consultant')
            ->and($data->services())->toHaveCount(3)
            ->and((new FoundrioData($path, base_path('tests/Fixtures/missing.json')))->company()['name'])->toBe('Renamed Company');
    });

    // Expected: a damaged company data file stops with a JsonException (unlike the upcoming projects file, it is not skipped quietly).
    it('refuses a company data file that is not valid JSON', function () {
        $data = new FoundrioData(temporaryFixtureFile('{"company": {"name": "Foundrio"'), base_path('tests/Fixtures/missing.json'));

        expect(fn () => $data->company())->toThrow(JsonException::class);
    });
});

describe('FoundrioData::loadFutureProjects (private, via futureProjects)', function () {
    // Expected: a file without a "projects" list gives no upcoming projects and reports no problem.
    it('shows no projects when the file has no projects list', function (string $contents) {
        Exceptions::fake();

        expect(useFoundrioFixture($contents)->futureProjects())->toBe([]);

        Exceptions::assertNothingReported();
    })->with([
        'other key' => '{"items": [{"title": "Tower A", "location": {"name": "Uttara"}}]}',
        'projects is text' => '{"projects": "Tower A"}',
        'top-level list' => '[{"title": "Tower A", "location": {"name": "Uttara"}}]',
        'null' => 'null',
    ]);

    // Expected: the warning for a skipped entry names its position (#2) and says a title and location.name are required.
    it('logs which entry was skipped and why', function () {
        Log::spy();

        useFoundrioFixture([
            ['title' => 'Tower A', 'location' => ['name' => 'Uttara']],
            ['title' => 'Tower B'],
        ])->futureProjects();

        Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message): bool => str_contains($message, 'Skipped upcoming project #2 in [')
            && str_contains($message, 'a title and location.name are required.'));
    });

    // Expected: projects stored under names (a JSON object) are still read, as a numbered list in file order.
    it('reads projects stored under names as a plain list', function () {
        $data = useFoundrioFixture('{"projects": {"first": {"title": "Tower A", "location": {"name": "Uttara"}}, "second": {"title": "Villa B", "location": {"name": "Banani"}}}}');

        $projects = $data->futureProjects();

        expect(array_keys($projects))->toBe([0, 1])
            ->and(array_column($projects, 'title'))->toBe(['Tower A', 'Villa B']);
    });
});

describe('FoundrioData::normaliseFutureProject (private, via futureProjects)', function () {
    // Expected: the entered id, description, expected start, source and address are kept, with surrounding spaces removed.
    it('keeps the optional details that were entered', function () {
        $project = useFoundrioFixture([[
            'id' => ' gulshan-01 ',
            'title' => 'Gulshan Offices',
            'description' => '  Twelve-storey office building.  ',
            'expectedStart' => ' Early 2027 ',
            'source' => ' client brief ',
            'location' => ['name' => 'Gulshan', 'address' => ' Road 90, Gulshan 2 '],
        ]])->futureProjects()[0];

        expect($project)
            ->id->toBe('gulshan-01')
            ->description->toBe('Twelve-storey office building.')
            ->expectedStart->toBe('Early 2027')
            ->source->toBe('client brief')
            ->and($project['location']['address'])->toBe('Road 90, Gulshan 2');
    });

    // Expected: an entry whose location is plain text instead of an object with a name is skipped.
    it('skips an entry whose location is not an object', function () {
        Log::spy();

        $projects = useFoundrioFixture([
            ['title' => 'Tower A', 'location' => 'Uttara'],
            ['title' => 'Villa B', 'location' => ['name' => 'Banani']],
        ])->futureProjects();

        expect(array_column($projects, 'title'))->toBe(['Villa B']);
        Log::shouldHaveReceived('warning')->once();
    });

    // Expected: without a category, both the category and its label are null.
    it('leaves the category and its label empty when none is entered', function () {
        $project = useFoundrioFixture([['title' => 'Tower A', 'location' => ['name' => 'Uttara']]])->futureProjects()[0];

        expect($project)->category->toBeNull()->categoryLabel->toBeNull();
    });
});

describe('FoundrioData::categoryLabel (private, via futureProjects)', function () {
    // Expected: a website label typed in another case gets the website's spelling: "RESIDENTIAL" → "Residential", "mixed USE" → "Mixed use".
    it('recognises a category label typed in any case', function (string $entered, string $label) {
        $project = useFoundrioFixture([['title' => 'Tower A', 'category' => $entered, 'location' => ['name' => 'Uttara']]])->futureProjects()[0];

        expect($project['categoryLabel'])->toBe($label)
            ->and($project['category'])->toBe($entered);
    })->with([['RESIDENTIAL', 'Residential'], ['mixed USE', 'Mixed use']]);

    // Expected: a slug typed in another case is recognised: "MixedUse" → "Mixed use".
    it('recognises a category slug typed in any case', function () {
        $project = useFoundrioFixture([['title' => 'Tower A', 'category' => 'MixedUse', 'location' => ['name' => 'Uttara']]])->futureProjects()[0];

        expect($project['categoryLabel'])->toBe('Mixed use');
    });

    // Expected: a category the website does not use ("Hospital") is shown as entered.
    it('shows an unknown category as it was entered', function () {
        $project = useFoundrioFixture([['title' => 'Tower A', 'category' => 'Hospital', 'location' => ['name' => 'Uttara']]])->futureProjects()[0];

        expect($project)->category->toBe('Hospital')->categoryLabel->toBe('Hospital');
    });
});

describe('FoundrioData::text (private, via futureProjects)', function () {
    // Expected: fields containing only spaces become null; a blank source falls back to "manual" and a blank id to the title's slug.
    it('treats text made only of spaces as missing', function () {
        $project = useFoundrioFixture([[
            'id' => '   ',
            'title' => 'Tower A',
            'description' => "  \n\t ",
            'expectedStart' => ' ',
            'source' => '  ',
            'location' => ['name' => 'Uttara', 'address' => '   '],
        ]])->futureProjects()[0];

        expect($project)
            ->id->toBe('tower-a')
            ->description->toBeNull()
            ->expectedStart->toBeNull()
            ->source->toBe('manual')
            ->and($project['location']['address'])->toBeNull();
    });

    // Expected: numbers are turned into text: id 42 → "42", expected start 2027 → "2027", title 1971.5 → "1971.5".
    it('turns numbers into text', function () {
        $project = useFoundrioFixture([['id' => 42, 'title' => 1971.5, 'expectedStart' => 2027, 'location' => ['name' => 'Uttara']]])->futureProjects()[0];

        expect($project)->id->toBe('42')->title->toBe('1971.5')->expectedStart->toBe('2027');
    });

    // Expected: lists, true/false and null are ignored: description and expected start are null and the source is "manual".
    it('ignores values that are not text or numbers', function () {
        $project = useFoundrioFixture([[
            'title' => 'Tower A',
            'description' => ['Twelve storeys'],
            'expectedStart' => false,
            'source' => true,
            'location' => ['name' => 'Uttara', 'address' => null],
        ]])->futureProjects()[0];

        expect($project)->description->toBeNull()->expectedStart->toBeNull()->source->toBe('manual');
    });
});

describe('FoundrioData::coordinate (private, via futureProjects)', function () {
    // Expected: the exact limits are accepted as decimals: latitude 90 → 90.0, longitude -180 → -180.0.
    it('accepts coordinates on the limits', function () {
        $location = useFoundrioFixture([['title' => 'Tower A', 'location' => ['name' => 'Uttara', 'lat' => 90, 'lng' => -180]]])->futureProjects()[0]['location'];

        expect($location)->lat->toBe(90.0)->lng->toBe(-180.0);
    });

    // Expected: numbers typed as text are accepted: "23.81" → 23.81 and "90.41" → 90.41.
    it('accepts coordinates written as text', function () {
        $location = useFoundrioFixture([['title' => 'Tower A', 'location' => ['name' => 'Uttara', 'lat' => '23.81', 'lng' => '90.41']]])->futureProjects()[0]['location'];

        expect($location)->lat->toBe(23.81)->lng->toBe(90.41);
    });

    // Expected: coordinates outside ±90 / ±180, words and true are dropped (null).
    it('drops coordinates that are out of range or not numbers', function (mixed $latitude, mixed $longitude) {
        $location = useFoundrioFixture([['title' => 'Tower A', 'location' => ['name' => 'Uttara', 'lat' => $latitude, 'lng' => $longitude]]])->futureProjects()[0]['location'];

        expect($location)->lat->toBeNull()->lng->toBeNull();
    })->with([
        'just past the limits' => [90.5, 180.01],
        'negative past the limits' => [-91, -200],
        'words' => ['north', 'east'],
        'booleans' => [true, false],
    ]);
});

describe('FoundrioData::mapUrl (private, via futureProjects)', function () {
    // Expected: with both coordinates and an address, the map link uses the coordinates ("23.81,90.41").
    it('prefers exact coordinates over the address', function () {
        $location = useFoundrioFixture([[
            'title' => 'Tower A',
            'location' => ['name' => 'Banani', 'address' => 'Road 11, Banani', 'lat' => 23.81, 'lng' => 90.41],
        ]])->futureProjects()[0]['location'];

        expect($location['mapUrl'])->toBe('https://www.google.com/maps/search/?api=1&query=23.81%2C90.41');
    });

    // Expected: with only a latitude and an address, the map link searches for the address.
    it('falls back to the address when only one coordinate is usable', function () {
        $location = useFoundrioFixture([[
            'title' => 'Tower A',
            'location' => ['name' => 'Banani', 'address' => 'Road 11, Banani', 'lat' => 23.81],
        ]])->futureProjects()[0]['location'];

        expect($location['mapUrl'])->toBe('https://www.google.com/maps/search/?api=1&query=Road+11%2C+Banani');
    });

    // Expected: with only a latitude and no address there is no map link (null).
    it('gives no map link for a single coordinate without an address', function () {
        $location = useFoundrioFixture([['title' => 'Tower A', 'location' => ['name' => 'Banani', 'lat' => 23.81]]])->futureProjects()[0]['location'];

        expect($location)->lat->toBe(23.81)->mapUrl->toBeNull();
    });
});
