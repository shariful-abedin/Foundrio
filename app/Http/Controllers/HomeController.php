<?php

namespace App\Http\Controllers;

use App\Support\FoundrioData;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /**
     * Show the public corporate homepage: copy from config/homepage.php,
     * company facts from the data scraped from foundrio-bd.com.
     */
    public function __invoke(FoundrioData $data): View
    {
        $page = config('homepage');
        $media = $page['services']['media'];

        $page['stats']['items'] = $data->stats();

        $page['services']['items'] = array_map(fn (array $service): array => [
            ...$service,
            ...$media['default'],
            ...$media['groups'][$service['group']] ?? [],
            ...$media['services'][$service['id']] ?? [],
        ], $data->services());

        $page['projects']['items'] = array_slice($data->completedProjects(), 0, 4);

        return view('home.index', [
            'page' => $page,
        ]);
    }
}
