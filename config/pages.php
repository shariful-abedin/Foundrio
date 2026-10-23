<?php

/*
|--------------------------------------------------------------------------
| Inner Page Copy
|--------------------------------------------------------------------------
|
| Headings and metadata for the public pages other than the homepage. The
| records these pages list (projects, team members, contact details) are
| scraped from https://foundrio-bd.com/ into resources/data/foundrio.json;
| upcoming projects are entered by hand in resources/data/future-projects.json.
|
*/

return [

    'projects' => [
        'meta' => [
            'title' => 'Projects — Foundrio Design & Consultant',
            'description' => 'Residential, commercial, interior and mixed-use projects designed by Foundrio Design & Consultant in Bangladesh.',
        ],
        'eyebrow' => 'Our projects',
        'title' => ['Completed', 'projects.'],
        'intro' => 'Residential, commercial, interior and mixed-use work from our portfolio. Filter by category to narrow the list.',

        'upcoming' => [
            'eyebrow' => 'Future work',
            'title' => ['Upcoming projects', 'and locations.'],
            'intro' => 'Projects we have announced and where they will be built.',
            'empty' => 'No upcoming projects announced yet.',
        ],
    ],

    'team' => [
        'meta' => [
            'title' => 'Our Team — Foundrio Design & Consultant',
            'description' => 'Meet the architects, engineers, consultants and site teams of Foundrio Design & Consultant, Dhaka.',
        ],
        'eyebrow' => 'Our team',
        'title' => ['The people', 'behind the work.'],
        'intro' => 'Advisors, architects, engineers, consultants and site teams.',
        'contact_note' => 'Individual contact details are not published. To reach a team member, contact the office.',
    ],

    'contact' => [
        'meta' => [
            'title' => 'Contact — Foundrio Design & Consultant',
            'description' => 'Office address, directions, phone number and email addresses for Foundrio Design & Consultant in Dhaka.',
        ],
        'eyebrow' => 'Contact us',
        'title' => ['Want to chat', 'further?'],
        'intro' => 'We’d love to hear from you. Have a project in mind? Send us a message.',
        'button' => 'Send a message',
    ],

];
