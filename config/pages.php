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
        'project_button' => 'Start a project',
    ],

    'project_inquiry' => [
        'meta' => [
            'title' => 'Start a Project — Foundrio Design & Consultant',
            'description' => 'Tell Foundrio Design & Consultant about your architecture, interior design, construction or renovation project in Bangladesh.',
        ],
        'eyebrow' => 'Start a project',
        'title' => ['Tell us about', 'your project.'],
        'intro' => 'Share your requirements — what you want to build, your budget and your timeline — and our team will review your brief and get in touch.',

        'steps_title' => 'What happens next',
        'steps' => [
            ['title' => 'Share your brief', 'text' => 'Tell us about the project, the budget range you have in mind and when you would like to start.'],
            ['title' => 'We review it', 'text' => 'Our architects and engineers study your requirements to understand the scope.'],
            ['title' => 'We get in touch', 'text' => 'We contact you by your preferred method to discuss the next steps.'],
        ],
        'direct_title' => 'Prefer to talk?',

        'form_title' => 'Project details',
        'form_intro' => 'All fields are required unless marked optional.',
        'submit' => 'Submit project inquiry',

        'success' => [
            'title' => 'Thank you — your project inquiry has been received.',
            'text' => 'We have emailed you a confirmation. Our team will review your requirements and contact you by your preferred method.',
            'confirmation_failed' => 'Your inquiry has been saved, but we could not send your confirmation email just now. Our team will still review your requirements and contact you by your preferred method.',
        ],
        'error_summary' => 'Some details need your attention. Please correct the highlighted fields and submit again.',
        'failed' => 'Sorry, we could not send your inquiry just now. Your details are still in the form below. Please try again in a few minutes, or call or email us.',
    ],

];
