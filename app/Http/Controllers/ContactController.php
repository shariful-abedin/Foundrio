<?php

namespace App\Http\Controllers;

use App\Support\FoundrioData;
use Illuminate\Contracts\View\View;

class ContactController extends Controller
{
    /**
     * Show the company's contact details.
     */
    public function __invoke(FoundrioData $data): View
    {
        return view('contact.index', [
            'page' => config('pages.contact'),
            'company' => $data->company(),
            'office' => config('site.office'),
        ]);
    }
}
