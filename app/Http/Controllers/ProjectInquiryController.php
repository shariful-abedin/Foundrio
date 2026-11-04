<?php

namespace App\Http\Controllers;

use App\Enums\ContactMethod;
use App\Enums\InquiryBudget;
use App\Enums\InquiryProjectType;
use App\Enums\InquiryStatus;
use App\Enums\InquiryType;
use App\Http\Requests\StoreProjectInquiryRequest;
use App\Models\Inquiry;
use App\Services\ProjectInquiryMailer;
use App\Support\FoundrioData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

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
            'projectTypes' => InquiryProjectType::options(),
            'budgets' => InquiryBudget::options(),
            'contactMethods' => ContactMethod::cases(),
        ]);
    }

    /**
     * Store a project inquiry as a new quote request for the office to follow
     * up, then email the visitor a confirmation and notify the office.
     *
     * The inquiry is saved before any email is sent, so a mail failure never
     * loses it. Submitting the identical form again within ten minutes (a
     * double click, or going back and resending) stores and emails nothing
     * new and shows the first submission's outcome.
     */
    public function store(StoreProjectInquiryRequest $request, ProjectInquiryMailer $mailer): RedirectResponse
    {
        $details = $request->validated();
        $submissionKey = 'project-inquiry-submission:'.hash('sha256', serialize($details));
        $expiresAt = now()->addMinutes(10);

        if (! Cache::add($submissionKey, 'project-inquiry-submitted', $expiresAt)) {
            return $this->backToForm(Cache::get($submissionKey, 'project-inquiry-submitted'));
        }

        try {
            $inquiry = (new Inquiry($details))->forceFill([
                'type' => InquiryType::Quote,
                'status' => InquiryStatus::New,
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            ]);
            $inquiry->save();
        } catch (Throwable $exception) {
            // Nothing was stored, so the visitor must be able to send it again.
            Cache::forget($submissionKey);

            throw $exception;
        }

        $status = $mailer->sendConfirmation($inquiry) ? 'project-inquiry-submitted' : 'project-inquiry-confirmation-failed';
        $mailer->notifyOffice($inquiry);

        Cache::put($submissionKey, $status, $expiresAt);

        return $this->backToForm($status);
    }

    private function backToForm(string $status): RedirectResponse
    {
        return to_route('project-inquiry.create')
            ->withFragment('inquiry-form')
            ->with('status', $status);
    }
}
