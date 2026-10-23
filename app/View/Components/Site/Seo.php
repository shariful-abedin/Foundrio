<?php

namespace App\View\Components\Site;

use App\Support\FoundrioData;
use App\Support\ImageManifest;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Title, description, canonical URL, Open Graph / Twitter cards and the
 * Organization structured data for a public page.
 */
class Seo extends Component
{
    public string $canonical;

    public ?string $image;

    /**
     * @var array{name: string, address: string|null, phoneInternational: string|null, emails: list<string>, facebookUrl: string|null}
     */
    private array $company;

    public function __construct(
        ImageManifest $manifest,
        FoundrioData $data,
        public string $title,
        public string $description,
        ?string $canonical = null,
        ?string $image = null,
        public string $type = 'website',
    ) {
        $this->canonical = $canonical ?? url()->current();
        $this->image = $image ?? $manifest->fallbackUrl(config('site.og_image'));
        $this->company = $data->company();
    }

    /**
     * JSON-LD for the organisation, encoded so it cannot break out of the
     * surrounding <script> element.
     */
    public function structuredData(): string
    {
        return json_encode(array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => config('site.name'),
            'legalName' => $this->company['name'],
            'url' => url('/'),
            'description' => config('site.description'),
            'telephone' => $this->company['phoneInternational'],
            'email' => $this->company['emails'][0] ?? null,
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => $this->company['address'],
                'addressLocality' => 'Dhaka',
                'addressCountry' => 'BD',
            ]),
            'sameAs' => array_values(array_filter([$this->company['facebookUrl']])) ?: null,
        ], fn (mixed $value): bool => $value !== null), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR);
    }

    public function render(): View|Closure|string
    {
        return view('components.site.seo');
    }
}
