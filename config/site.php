<?php

/*
|--------------------------------------------------------------------------
| Public Website Identity
|--------------------------------------------------------------------------
|
| Company details shared by every public page (header, footer, metadata).
| Values marked PLACEHOLDER must be replaced with the company's verified
| information before launch.
|
*/

return [

    'name' => env('APP_NAME', 'Foundrio'),

    // PLACEHOLDER: registered company name.
    'legal_name' => 'Foundrio Ltd.',

    'descriptor' => 'Architecture · Engineering · Construction',

    'tagline' => 'Building what lasts.',

    'description' => 'An integrated architecture, engineering and construction practice based in Dhaka, Bangladesh — designing and delivering buildings, structures and spaces made to endure.',

    'locale' => 'en_US',

    'theme_color' => '#0c0d0e',

    // Image registered in public/images/site/manifest.json used for social previews.
    'og_image' => 'og-default',

    // PLACEHOLDER: contact details.
    'contact' => [
        'email' => 'hello@foundrio.example',
        'projects_email' => 'projects@foundrio.example',
        'careers_email' => 'careers@foundrio.example',
        'phone' => '+880 2 0000 0000',
        'phone_href' => '+880200000000',
        'address' => ['Gulshan Avenue', 'Dhaka 1212', 'Bangladesh'],
        'hours' => 'Sunday – Thursday, 9:00 – 18:00',
    ],

    // PLACEHOLDER: set a profile URL to activate each link; null renders a muted placeholder.
    'social' => [
        'linkedin' => ['label' => 'LinkedIn', 'url' => null],
        'facebook' => ['label' => 'Facebook', 'url' => null],
        'instagram' => ['label' => 'Instagram', 'url' => null],
        'youtube' => ['label' => 'YouTube', 'url' => null],
    ],

    /*
    | Primary navigation. `anchor` targets a homepage section. When the
    | dedicated pages are built, add a `route` key and it takes precedence.
    */
    'navigation' => [
        ['label' => 'Home', 'anchor' => 'top'],
        ['label' => 'About', 'anchor' => 'about'],
        ['label' => 'Services', 'anchor' => 'services'],
        ['label' => 'Projects', 'anchor' => 'projects'],
        ['label' => 'Expertise', 'anchor' => 'expertise'],
        ['label' => 'Process', 'anchor' => 'process'],
        ['label' => 'Careers', 'anchor' => 'careers'],
        ['label' => 'Contact', 'anchor' => 'contact'],
    ],

    // Pages that will exist later; rendered as inactive until a route is set.
    'legal_links' => [
        ['label' => 'Privacy Policy', 'route' => null],
        ['label' => 'Terms & Conditions', 'route' => null],
    ],

];
