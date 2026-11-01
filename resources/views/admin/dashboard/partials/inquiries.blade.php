{{-- Project inquiries from the public "Start a project" form, shown on both admin dashboards. --}}
<section class="mt-14" aria-labelledby="inquiries-title">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h2 id="inquiries-title" class="font-display text-2xl font-medium tracking-tight">Recent project inquiries</h2>
        @if ($recentInquiries->isNotEmpty())
            <a href="{{ route('admin.inquiries.index') }}" class="link-arrow text-paper/75 transition-colors hover:text-paper">
                <span>See all</span>
                <x-icon name="arrow-right" class="size-4 text-brass" />
            </a>
        @endif
    </div>

    <dl class="mt-6 grid gap-px border border-paper/10 bg-paper/10 sm:grid-cols-2 xl:grid-cols-4">
        <div class="bg-charcoal p-5">
            <dt class="text-[0.68rem] tracking-[0.2em] text-paper/55 uppercase">Inquiries received</dt>
            <dd class="mt-3 font-display text-3xl font-medium tabular-nums">{{ $inquirySummary['total'] }}</dd>
        </div>
        <div class="bg-charcoal p-5">
            <dt class="text-[0.68rem] tracking-[0.2em] text-paper/55 uppercase">New inquiries</dt>
            <dd class="mt-3 font-display text-3xl font-medium tabular-nums">{{ $inquirySummary['new'] }}</dd>
            <dd class="mt-1 text-sm text-paper/55">{{ trans_choice('{0} None unread|{1} :count not yet opened|[2,*] :count not yet opened', $inquirySummary['unread']) }}</dd>
        </div>
        <div class="bg-charcoal p-5">
            <dt class="text-[0.68rem] tracking-[0.2em] text-paper/55 uppercase">In progress</dt>
            <dd class="mt-3 font-display text-3xl font-medium tabular-nums">{{ $inquirySummary['in_progress'] }}</dd>
        </div>
        <div class="bg-charcoal p-5">
            <dt class="text-[0.68rem] tracking-[0.2em] text-paper/55 uppercase">Completed</dt>
            <dd class="mt-3 font-display text-3xl font-medium tabular-nums">{{ $inquirySummary['completed'] }}</dd>
        </div>
    </dl>

    @if ($recentInquiries->isEmpty())
        <x-workspace.empty title="No project inquiries yet" class="mt-6">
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
