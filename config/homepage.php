<?php

/*
|--------------------------------------------------------------------------
| Homepage Content
|--------------------------------------------------------------------------
|
| Copy and imagery for the public homepage, kept out of the templates so it
| can be edited in one place (and later moved to the CMS). `image` values
| are names registered by `php artisan site:image` in
| public/images/site/manifest.json.
|
| Entries flagged `placeholder` are preview content, not company facts. The
| page shows a small disclosure note while the flag is true.
|
| Company facts (statistics, services, projects) are not kept here: they are
| scraped from https://foundrio-bd.com/ into resources/data/foundrio.json and
| merged in by App\Http\Controllers\HomeController.
|
*/

return [

    'meta' => [
        'title' => 'Foundrio — Architecture, Engineering & Construction in Bangladesh',
        'description' => 'Foundrio is an integrated architecture, engineering and construction practice in Dhaka, Bangladesh, delivering commercial, residential, industrial and infrastructure projects from concept to completion.',
    ],

    'hero' => [
        'eyebrow' => 'Dhaka, Bangladesh',
        'title' => ['Building', 'what lasts.'],
        'disciplines' => ['Architecture', 'Engineering', 'Construction'],
        'lead' => 'We design, engineer and build spaces, structures and environments created for lasting impact — with one team accountable from first sketch to final handover.',
        'primary_cta' => ['label' => 'Explore our projects', 'anchor' => 'projects'],
        // A `route` key links to a dedicated page instead of the `anchor` section.
        'secondary_cta' => ['label' => 'Start a project', 'anchor' => 'contact', 'route' => 'project-inquiry.create'],
        'slide_interval' => 7000,
        'slides' => [
            ['image' => 'hero-architecture', 'label' => 'Architecture', 'caption' => 'Form shaped by purpose', 'alt' => 'Symmetrical glass towers rising into an overcast sky'],
            ['image' => 'hero-construction', 'label' => 'Construction', 'caption' => 'Built with precision', 'alt' => 'High-rise towers under construction with tower cranes'],
            ['image' => 'hero-residential', 'label' => 'Residential', 'caption' => 'Homes designed for living', 'alt' => 'Contemporary residence with warm interior lighting at dusk'],
            ['image' => 'hero-urban', 'label' => 'Urban Development', 'caption' => 'Infrastructure for growing cities', 'alt' => 'City skyline and riverfront at dusk'],
        ],
        'feature' => [
            'image' => 'hero-site-team',
            'alt' => 'Engineers in safety gear reviewing a construction site from above',
            'label' => 'On site',
            'title' => 'Engineering supervision',
            'meta' => 'Quality · Safety · Programme',
        ],
    ],

    'intro' => [
        'eyebrow' => 'Who we are',
        'title' => ['Designed with intent.', 'Built to endure.'],
        'paragraphs' => [
            'Foundrio brings architecture, engineering and construction together in a single practice. Keeping design and delivery in one team gives our clients a single point of accountability — and buildings that perform as well as they look.',
            'Our philosophy is simple: every project should outlast the moment it was built for. That means rigorous engineering, honest materials, careful detailing and construction run with discipline, safety and transparency.',
        ],
        'pillars' => [
            ['title' => 'Architecture', 'text' => 'Spaces shaped around people and place.'],
            ['title' => 'Engineering', 'text' => 'Structures resolved with rigour.'],
            ['title' => 'Construction', 'text' => 'Delivery managed with discipline.'],
        ],
        'cta' => ['label' => 'Our approach', 'anchor' => 'process'],
        'image' => ['image' => 'intro-architecture', 'alt' => 'White contemporary building with angular glazed facade'],
        'floating_image' => ['image' => 'intro-drafting', 'alt' => 'Architect drafting construction drawings by hand'],
        'floating_caption' => ['label' => 'Design studio', 'text' => 'Every detail drawn before it is built'],
    ],

    // Items come from foundrio-bd.com (see the file header).
    'stats' => [
        'placeholder' => false,
        'note' => 'Indicative figures shown for preview purposes — to be confirmed by the company.',
    ],

    // Items come from foundrio-bd.com (see the file header).
    'services' => [
        'eyebrow' => 'What we do',
        'title' => ['Design. Development.', 'Engineering.'],
        'intro' => 'From feasibility to handover, our services can be engaged individually or as a fully integrated design-and-build delivery.',
        'cta_label' => 'Discuss your project',

        // Presentation only: the icon and hover image for each service, by
        // service group, with optional overrides by service id.
        'media' => [
            'default' => ['icon' => 'consult', 'image' => 'service-consultancy'],
            'groups' => [
                'Design' => ['icon' => 'compass', 'image' => 'service-architecture'],
                'Development' => ['icon' => 'crane', 'image' => 'service-construction'],
                'Engineering' => ['icon' => 'beam', 'image' => 'service-engineering'],
            ],
            'services' => [
                'interior-design-and-space-planning' => ['icon' => 'interior', 'image' => 'service-interior'],
                '3d-visualization-and-animation' => ['icon' => 'innovation'],
                'electrical-plumbing-and-hvac-solutions' => ['icon' => 'integrated'],
                'fire-detection-and-protection-system-design' => ['icon' => 'safety'],
                'project-development-management' => ['icon' => 'timeline', 'image' => 'service-project-management'],
                'land-development' => ['icon' => 'experience'],
                'construction-project-management' => ['icon' => 'crane', 'image' => 'service-project-management'],
                'property-management' => ['icon' => 'quality', 'image' => 'service-consultancy'],
                'real-estate-development-consulting' => ['icon' => 'consult', 'image' => 'service-consultancy'],
                'feasibility-studies-and-environmental-impact' => ['icon' => 'consult'],
                'soil-testing-and-geotechnical-investigation' => ['icon' => 'experience'],
                'detailed-engineering-assessment' => ['icon' => 'precision'],
                'traffic-impact-assessment-tia' => ['icon' => 'timeline'],
            ],
        ],
    ],

    // Items come from foundrio-bd.com (see the file header): the first four
    // projects in the order the website lists them.
    'projects' => [
        'eyebrow' => 'Selected projects',
        'title' => ['Work that defines', 'skylines and streets.'],
        'intro' => 'A selection of residential, commercial, interior and mixed-use work from our portfolio.',
        'cta_label' => 'View all projects',
        'placeholder' => false,
        'note' => 'Sample portfolio entries shown for preview — to be replaced with the company’s completed projects.',
    ],

    'expertise' => [
        'eyebrow' => 'Our expertise',
        'title' => ['Expertise across', 'every scale.'],
        'intro' => 'Specialist knowledge across the full building lifecycle, applied to projects from single residences to city infrastructure.',
        'items' => [
            ['title' => 'Architecture', 'text' => 'Masterplanning, commercial, residential and institutional design', 'image' => 'intro-architecture'],
            ['title' => 'Structural Engineering', 'text' => 'High-rise frames, foundations, seismic and wind analysis', 'image' => 'service-engineering'],
            ['title' => 'Construction', 'text' => 'General contracting, design and build, site supervision', 'image' => 'hero-construction'],
            ['title' => 'Urban Development', 'text' => 'Mixed-use districts, public realm and infrastructure', 'image' => 'hero-urban'],
            ['title' => 'Interior Design', 'text' => 'Workplace, hospitality and residential interiors', 'image' => 'service-interior'],
            ['title' => 'Project Management', 'text' => 'Cost planning, scheduling, procurement and QA/QC', 'image' => 'service-project-management'],
        ],
    ],

    'process' => [
        'eyebrow' => 'Our process',
        'title' => ['A clear path from', 'idea to handover.'],
        'steps' => [
            ['title' => 'Discover', 'text' => 'We listen, study the site and define the brief, budget and programme.'],
            ['title' => 'Design', 'text' => 'Concepts develop into coordinated architectural designs and approvals.'],
            ['title' => 'Engineer', 'text' => 'Structural and building-services engineering resolve every detail before we build.'],
            ['title' => 'Build', 'text' => 'Disciplined construction with continuous quality, safety and cost control.'],
            ['title' => 'Deliver', 'text' => 'Testing, commissioning and a documented handover — with support beyond completion.'],
        ],
    ],

    'statement' => [
        'title' => ['From concept', 'to completion.'],
        'text' => 'One team carrying every project through design, engineering and construction.',
        'cta' => ['label' => 'View our projects', 'anchor' => 'projects'],
        'image' => 'statement',
        'alt' => 'Looking up between reflective glass towers glowing with warm light',
    ],

    'strengths' => [
        'eyebrow' => 'Why choose us',
        'title' => ['The standards behind', 'every structure.'],
        'items' => [
            ['title' => 'Precision', 'icon' => 'precision', 'text' => 'Coordinated drawings, careful detailing and tight tolerances on site.'],
            ['title' => 'Quality', 'icon' => 'quality', 'text' => 'Specified materials, inspected workmanship and documented quality checks.'],
            ['title' => 'Innovation', 'icon' => 'innovation', 'text' => 'Digital coordination and modern construction methods where they add value.'],
            ['title' => 'Safety', 'icon' => 'safety', 'text' => 'A site culture built so that every worker goes home safe, every day.'],
            ['title' => 'Experience', 'icon' => 'experience', 'text' => 'A multidisciplinary team with experience across sectors and scales.'],
            ['title' => 'Integrated Delivery', 'icon' => 'integrated', 'text' => 'One team accountable from the first sketch to the final handover.'],
        ],
    ],

    'careers' => [
        'eyebrow' => 'Careers',
        'title' => 'Build your career with us.',
        'text' => 'We are always keen to hear from talented architects, engineers, designers and construction professionals who share our standards.',
        'cta_label' => 'Send your CV',
    ],

    'cta' => [
        'eyebrow' => 'Start a project',
        'title' => ['Have a project', 'in mind?'],
        'text' => 'Let’s turn your vision into a structure built to last. Tell us about your site, brief and timeline, and our team will be in touch.',
        'button' => 'Start a project',
        'image' => 'cta',
    ],

];
