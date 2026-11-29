{{-- Project inquiries from the public "Start a project" form, shown on both admin dashboards. --}}
@use('App\Enums\InquiryStatus')

<section class="mt-14" aria-labelledby="inquiries-title">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h2 id="inquiries-title" class="font-display text-xl font-semibold tracking-tight">Recent project inquiries</h2>
        @if ($recentInquiries->isNotEmpty())
            <a href="{{ route('admin.inquiries.index') }}" class="link-arrow text-paper/75 transition-colors hover:text-paper">
                <span>See all</span>
                <x-icon name="arrow-right" class="size-4 text-brass" />
            </a>
        @endif
    </div>

    {{-- The same cards as the figures above, so the whole dashboard reads as one set. --}}
    <ul class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <li>
            <x-workspace.stat
                label="Inquiries received"
                :value="$inquirySummary['total']"
                note="Quote requests from the website"
                icon="consult"
                tone="info"
                :href="route('admin.inquiries.index')"
            />
        </li>
        <li>
            <x-workspace.stat
                label="New inquiries"
                :value="$inquirySummary['new']"
                :note="trans_choice('{0} None unread|{1} :count not yet opened|[2,*] :count not yet opened', $inquirySummary['unread'])"
                icon="mail"
                :href="route('admin.inquiries.index', ['status' => InquiryStatus::New->value])"
            />
        </li>
        <li>
            <x-workspace.stat
                label="In progress"
                :value="$inquirySummary['in_progress']"
                note="Being handled right now"
                icon="clock"
                tone="warning"
                :href="route('admin.inquiries.index', ['status' => InquiryStatus::InProgress->value])"
            />
        </li>
        <li>
            <x-workspace.stat
                label="Completed"
                :value="$inquirySummary['completed']"
                note="Answered and closed"
                icon="check-square"
                tone="success"
                :href="route('admin.inquiries.index', ['status' => InquiryStatus::Completed->value])"
            />
        </li>
    </ul>

    @if ($recentInquiries->isEmpty())
        <x-workspace.empty icon="consult" title="No project inquiries yet" class="mt-6">
            <p>Submissions from the public “Start a project” form will be listed here automatically.</p>
            <a href="{{ route('project-inquiry.create') }}" class="link-arrow mt-5 text-paper/75 transition-colors hover:text-paper">
                <span>Open the form</span>
                <x-icon name="arrow-up-right" class="size-4 text-brass" />
            </a>
        </x-workspace.empty>
    @else
        <x-admin.inquiry-table :inquiries="$recentInquiries" caption="Recent project inquiries" class="mt-6" />
    @endif
</section>
