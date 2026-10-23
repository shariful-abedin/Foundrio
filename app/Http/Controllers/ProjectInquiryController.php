<?php

namespace App\Http\Controllers;

use App\Enums\ContactMethod;
use App\Enums\InquiryBudget;
use App\Enums\InquiryProjectType;
use App\Enums\InquiryStatus;
use App\Enums\InquiryType;
use App\Http\Requests\StoreProjectInquiryRequest;
use App\Models\Inquiry;
use App\Support\FoundrioData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class ProjectInquiryController extends Controller
{
    /**
     * Show the "Start a project" inquiry form.
     */
    public function create(FoundrioData $data): View
    {
        return view('project-inquiry.create', [
            'page' => config('pages.project_inquiry'),
            'company' => $data->company(),
            'projectTypes' => $this->optionLabels(InquiryProjectType::cases()),
            'budgets' => $this->optionLabels(InquiryBudget::cases()),
            'contactMethods' => ContactMethod::cases(),
        ]);
    }

    /**
     * Store a project inquiry as a new quote request for the office to follow up.
     */
    public function store(StoreProjectInquiryRequest $request): RedirectResponse
    {
        (new Inquiry($request->validated()))->forceFill([
            'type' => InquiryType::Quote,
            'status' => InquiryStatus::New,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ])->save();

        return to_route('project-inquiry.create')
            ->withFragment('inquiry-form')
            ->with('status', 'project-inquiry-submitted');
    }

    /**
     * @param  list<InquiryProjectType|InquiryBudget>  $cases
     * @return array<string, string>
     */
    private function optionLabels(array $cases): array
    {
        return collect($cases)
            ->mapWithKeys(fn (InquiryProjectType|InquiryBudget $case): array => [$case->value => $case->label()])
            ->all();
    }
}
