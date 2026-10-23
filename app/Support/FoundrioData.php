<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use JsonException;
use RuntimeException;

/**
 * Read-only access to the public company data of Foundrio Design & Consultant.
 *
 * - resources/data/foundrio.json is generated from https://foundrio-bd.com/ by
 *   `npm run scrape` (scripts/scrape-foundrio.ts). Re-run the scraper rather
 *   than editing it by hand.
 * - resources/data/future-projects.json is maintained by hand, because the
 *   public website does not publish upcoming work.
 *
 * Anything the source does not publish is null; nothing is invented.
 *
 * @phpstan-type ImageAsset array{src: string, width: int, height: int, srcset: list<array{src: string, width: int}>, remoteUrl: string}
 * @phpstan-type Company array{name: string, address: string|null, phone: string|null, phoneInternational: string|null, emails: list<string>, facebookUrl: string|null, mapUrl: string|null, sourceUrl: string, scrapedAt: string}
 * @phpstan-type TeamMember array{id: string, name: string, role: string|null, photo: ImageAsset|null, email: string|null, phone: string|null, location: string|null, sourceUrl: string, scrapedAt: string}
 * @phpstan-type ProjectCategory array{slug: string, label: string}
 * @phpstan-type CompletedProject array{id: int, title: string, slug: string, sourceSlug: string, category: string|null, categories: list<ProjectCategory>, image: ImageAsset|null, gallery: list<ImageAsset>, description: string|null, location: string|null, year: string|null, client: string|null, area: string|null, siteArea: string|null, storeys: string|null, projectType: string|null, facts: list<array{label: string, value: string}>, status: 'completed', sourceUrl: string, scrapedAt: string}
 * @phpstan-type ServiceGroup array{group: string, title: string|null, summary: string|null, sourceUrl: string}
 * @phpstan-type Service array{id: string, title: string, description: string|null, group: string, sourceUrl: string, scrapedAt: string}
 * @phpstan-type Stat array{value: int, suffix: string, label: string, sourceUrl: string, scrapedAt: string}
 * @phpstan-type FutureProject array{id: string, title: string, category: string|null, categoryLabel: string|null, description: string|null, expectedStart: string|null, status: 'upcoming', source: string, location: array{name: string, slug: string, address: string|null, lat: float|null, lng: float|null, mapUrl: string|null}}
 * @phpstan-type Dataset array{meta: array{source: string, scrapedAt: string, generator: string}, company: Company, teamMembers: list<TeamMember>, projectCategories: list<ProjectCategory>, completedProjects: list<CompletedProject>, serviceGroups: list<ServiceGroup>, services: list<Service>, stats: list<Stat>}
 */
class FoundrioData
{
    /**
     * @var Dataset|null
     */
    private ?array $dataset = null;

    /**
     * @var list<FutureProject>|null
     */
    private ?array $futureProjects = null;

    public function __construct(
        private readonly string $datasetPath,
        private readonly string $futureProjectsPath,
    ) {}

    /**
     * @return Company
     */
    public function company(): array
    {
        return $this->dataset()['company'];
    }

    public function scrapedAt(): string
    {
        return $this->dataset()['meta']['scrapedAt'];
    }

    /**
     * @return list<TeamMember>
     */
    public function teamMembers(): array
    {
        return $this->dataset()['teamMembers'];
    }

    /**
     * Categories that at least one completed project belongs to, in the
     * order the website lists them.
     *
     * @return list<array{slug: string, label: string, count: int}>
     */
    public function projectCategories(): array
    {
        return collect($this->dataset()['projectCategories'])
            ->map(fn (array $category): array => [...$category, 'count' => count($this->completedProjects($category['slug']))])
            ->filter(fn (array $category): bool => $category['count'] > 0)
            ->values()
            ->all();
    }

    /**
     * @return list<CompletedProject>
     */
    public function completedProjects(?string $category = null): array
    {
        $projects = $this->dataset()['completedProjects'];

        if ($category === null) {
            return $projects;
        }

        return array_values(array_filter(
            $projects,
            fn (array $project): bool => in_array($category, array_column($project['categories'], 'slug'), true),
        ));
    }

    /**
     * @return CompletedProject|null
     */
    public function findCompletedProject(string $slug): ?array
    {
        return collect($this->completedProjects())->firstWhere('slug', $slug);
    }

    /**
     * @return list<ServiceGroup>
     */
    public function serviceGroups(): array
    {
        return $this->dataset()['serviceGroups'];
    }

    /**
     * @return list<Service>
     */
    public function services(): array
    {
        return $this->dataset()['services'];
    }

    /**
     * @return list<Stat>
     */
    public function stats(): array
    {
        return $this->dataset()['stats'];
    }

    /**
     * Upcoming projects entered by hand, optionally limited to one location.
     *
     * @return list<FutureProject>
     */
    public function futureProjects(?string $location = null): array
    {
        $this->futureProjects ??= $this->loadFutureProjects();

        if ($location === null) {
            return $this->futureProjects;
        }

        return array_values(array_filter(
            $this->futureProjects,
            fn (array $project): bool => $project['location']['slug'] === $location,
        ));
    }

    /**
     * @return list<array{slug: string, name: string, count: int}>
     */
    public function futureProjectLocations(): array
    {
        return collect($this->futureProjects())
            ->groupBy('location.slug')
            ->map(fn ($projects): array => [
                'slug' => $projects->first()['location']['slug'],
                'name' => $projects->first()['location']['name'],
                'count' => $projects->count(),
            ])
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }

    /**
     * @return Dataset
     */
    private function dataset(): array
    {
        if ($this->dataset === null) {
            if (! File::exists($this->datasetPath)) {
                throw new RuntimeException("Company data file [{$this->datasetPath}] is missing. Run `npm run scrape` to generate it.");
            }

            $this->dataset = json_decode(File::get($this->datasetPath), true, flags: JSON_THROW_ON_ERROR);
        }

        return $this->dataset;
    }

    /**
     * The file is edited by hand, so a mistake in it is logged and the site
     * shows its empty state instead of failing.
     *
     * @return list<FutureProject>
     */
    private function loadFutureProjects(): array
    {
        if (! File::exists($this->futureProjectsPath)) {
            return [];
        }

        try {
            $contents = json_decode(File::get($this->futureProjectsPath), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            report(new RuntimeException("Upcoming projects file [{$this->futureProjectsPath}] is not valid JSON: {$exception->getMessage()}", previous: $exception));

            return [];
        }

        $entries = is_array($contents) && is_array($contents['projects'] ?? null) ? array_values($contents['projects']) : [];
        $projects = [];

        foreach ($entries as $index => $entry) {
            $project = $this->normaliseFutureProject($entry);

            if ($project === null) {
                Log::warning('Skipped upcoming project #'.($index + 1)." in [{$this->futureProjectsPath}]: a title and location.name are required.");

                continue;
            }

            $projects[] = $project;
        }

        return $projects;
    }

    /**
     * @return FutureProject|null
     */
    private function normaliseFutureProject(mixed $entry): ?array
    {
        if (! is_array($entry)) {
            return null;
        }

        $location = is_array($entry['location'] ?? null) ? $entry['location'] : [];
        $title = $this->text($entry['title'] ?? null);
        $locationName = $this->text($location['name'] ?? null);

        if ($title === null || $locationName === null) {
            return null;
        }

        $category = $this->text($entry['category'] ?? null);
        $address = $this->text($location['address'] ?? null);
        $latitude = $this->coordinate($location['lat'] ?? null, 90);
        $longitude = $this->coordinate($location['lng'] ?? null, 180);

        return [
            'id' => $this->text($entry['id'] ?? null) ?? Str::slug($title),
            'title' => $title,
            'category' => $category,
            'categoryLabel' => $category === null ? null : $this->categoryLabel($category),
            'description' => $this->text($entry['description'] ?? null),
            'expectedStart' => $this->text($entry['expectedStart'] ?? null),
            'status' => 'upcoming',
            'source' => $this->text($entry['source'] ?? null) ?? 'manual',
            'location' => [
                'name' => $locationName,
                // Bengali is transliterated ("ঢাকা" → "dhaka"); a name with nothing to transliterate gets a stable hash.
                'slug' => Str::slug($locationName) ?: 'location-'.substr(md5($locationName), 0, 8),
                'address' => $address,
                'lat' => $latitude,
                'lng' => $longitude,
                'mapUrl' => $this->mapUrl($latitude, $longitude, $address),
            ],
        ];
    }

    /**
     * The website's label for a category entered by slug or label (e.g.
     * "mixeduse" → "Mixed use"); anything else is shown as entered.
     */
    private function categoryLabel(string $category): string
    {
        $match = collect($this->dataset()['projectCategories'])->first(
            fn (array $known): bool => strcasecmp($known['slug'], $category) === 0 || strcasecmp($known['label'], $category) === 0,
        );

        return $match['label'] ?? $category;
    }

    private function text(mixed $value): ?string
    {
        if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function coordinate(mixed $value, int $limit): ?float
    {
        return is_numeric($value) && abs((float) $value) <= $limit ? (float) $value : null;
    }

    /**
     * Google Maps link from exact coordinates, or from the street address
     * when no coordinates were entered.
     */
    private function mapUrl(?float $latitude, ?float $longitude, ?string $address): ?string
    {
        $query = match (true) {
            $latitude !== null && $longitude !== null => $latitude.','.$longitude,
            $address !== null => $address,
            default => null,
        };

        return $query === null ? null : 'https://www.google.com/maps/search/?'.http_build_query(['api' => 1, 'query' => $query]);
    }
}
