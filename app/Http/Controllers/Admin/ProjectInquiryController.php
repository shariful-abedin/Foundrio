<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Enums\InquiryProjectType;
use App\Enums\InquiryStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DestroyProjectInquiryRequest;
use App\Models\Inquiry;
use App\Services\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ProjectInquiryController extends Controller
{
    /**
     * List project inquiries, newest first, optionally searched by client
     * name, project title, email or inquiry ID ("42", "#42" or "#0042") and
     * filtered by status and project type. The search and both filters
     * combine. Invalid filter values are ignored, so the full list is shown
     * instead.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Inquiry::class);

        /** @var array{search?: string, status?: string, type?: string} $filters */
        $filters = Validator::make($request->query(), [
            'search' => ['string', 'max:100'],
            'status' => [Rule::enum(InquiryStatus::class)],
            'type' => [Rule::enum(InquiryProjectType::class)],
        ])->valid();

        $search = trim($filters['search'] ?? '');
        $status = InquiryStatus::tryFrom($filters['status'] ?? '');
        $projectType = InquiryProjectType::tryFrom($filters['type'] ?? '');
        $inquiryId = preg_match('/^#?(\d{1,18})$/', $search, $matches) === 1 ? (int) $matches[1] : null;

        $inquiries = Inquiry::query()
            ->quoteRequests()
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('subject', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->when($inquiryId, fn (Builder $query, int $inquiryId) => $query->orWhere('id', $inquiryId))))
            ->when($status, fn (Builder $query, InquiryStatus $status) => $query->where('status', $status))
            ->when($projectType, fn (Builder $query, InquiryProjectType $projectType) => $query->where('project_type', $projectType))
            ->latest()
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.inquiries.index', [
            'inquiries' => $inquiries,
            'search' => $search,
            'status' => $status,
            'projectType' => $projectType,
            'statuses' => InquiryStatus::options(),
            'projectTypes' => InquiryProjectType::options(),
        ]);
    }

    /**
     * Show one inquiry in full. Opening it the first time marks it as read.
     */
    public function show(Inquiry $projectInquiry): View
    {
        Gate::authorize('view', $projectInquiry);

        if ($projectInquiry->read_at === null) {
            Inquiry::withoutTimestamps(fn () => $projectInquiry->forceFill(['read_at' => now()])->save());
        }

        return view('admin.inquiries.show', [
            'inquiry' => $projectInquiry->load('handler'),
            'statuses' => InquiryStatus::options(),
        ]);
    }

    /**
     * Delete an inquiry once the administrator has confirmed it. The record
     * is soft deleted: it leaves the panel but stays recoverable.
     */
    public function destroy(DestroyProjectInquiryRequest $request, Inquiry $projectInquiry, ActivityLogger $logger): RedirectResponse
    {
        $projectInquiry->delete();

        $logger->log(AuditEvent::InquiryDeleted, "Deleted project inquiry {$projectInquiry->reference()}", $projectInquiry);

        return to_route('admin.inquiries.index')
            ->with('status', __('Inquiry :reference was deleted.', ['reference' => $projectInquiry->reference()]));
    }
}
