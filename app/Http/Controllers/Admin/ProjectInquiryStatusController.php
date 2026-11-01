<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Enums\InquiryStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateProjectInquiryStatusRequest;
use App\Models\Inquiry;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;

class ProjectInquiryStatusController extends Controller
{
    /**
     * Move an inquiry to another follow-up status, recording which
     * administrator handled it.
     */
    public function __invoke(UpdateProjectInquiryStatusRequest $request, Inquiry $projectInquiry, ActivityLogger $logger): RedirectResponse
    {
        $previous = $projectInquiry->status;
        $status = $request->enum('status', InquiryStatus::class);

        if ($status === $previous) {
            return to_route('admin.inquiries.show', $projectInquiry)
                ->with('status', __('The inquiry is already marked as :status.', ['status' => $status->label()]));
        }

        $projectInquiry->status = $status;
        $projectInquiry->handled_by = $request->user()->id;
        $projectInquiry->save();

        $logger->log(
            AuditEvent::InquiryStatusChanged,
            "Changed project inquiry {$projectInquiry->reference()} from {$previous->label()} to {$status->label()}",
            $projectInquiry,
            ['from' => $previous->value, 'to' => $status->value],
        );

        return to_route('admin.inquiries.show', $projectInquiry)
            ->with('status', __('Status changed to :status.', ['status' => $status->label()]));
    }
}
