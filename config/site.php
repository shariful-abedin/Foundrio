<?php

/*
|--------------------------------------------------------------------------
| Public Website Identity
|--------------------------------------------------------------------------
|
| Branding and navigation shared by every public page. Company facts
| (registered name, address, phone, emails, social links) are not kept here:
| they are scraped from https://foundrio-bd.com/ into
| resources/data/foundrio.json and read through App\Support\FoundrioData.
|
*/

return [

    'name' => env('APP_NAME', 'Foundrio'),

    'descriptor' => 'Architecture · Engineering · Construction',

    'tagline' => 'Building what lasts.',

    'description' => 'An integrated architecture, engineering and construction practice based in Dhaka, Bangladesh — designing and delivering buildings, structures and spaces made to endure.',

    'locale' => 'en_US',

    'theme_color' => '#0c0d0e',

    // Image registered in public/images/site/manifest.json used for social previews.
    'og_image' => 'og-default',

    /*
    | Office details provided by the company that foundrio-bd.com does not
    | publish. Leave a value null until it is confirmed; null hides it.
    */
    'office' => [
        'plus_code' => 'QCV3+8Q Dhaka',
        'hours' => null,
    ],

    /*
    | Primary navigation. `anchor` targets a homepage section; a `route`
    | key links to a dedicated page instead and takes precedence. `active`
    | is the route name pattern that marks the link as the current page.
    */
    'navigation' => [
        ['label' => 'Home', 'anchor' => 'top'],
        ['label' => 'About', 'anchor' => 'about'],
        ['label' => 'Services', 'anchor' => 'services'],
        ['label' => 'Projects', 'anchor' => 'projects', 'route' => 'projects.index', 'active' => 'projects.*'],
        ['label' => 'Team', 'anchor' => 'team', 'route' => 'team'],
        ['label' => 'Expertise', 'anchor' => 'expertise'],
        ['label' => 'Process', 'anchor' => 'process'],
        ['label' => 'Careers', 'anchor' => 'careers'],
        ['label' => 'Contact', 'anchor' => 'contact', 'route' => 'contact'],
    ],

    // Pages that will exist later; rendered as inactive until a route is set.
    'legal_links' => [
        ['label' => 'Privacy Policy', 'route' => null],
        ['label' => 'Terms & Conditions', 'route' => null],
    ],

];
