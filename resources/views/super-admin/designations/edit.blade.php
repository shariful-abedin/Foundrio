@extends('layouts.super-admin', ['title' => 'Edit designation'])

@section('content')
    @php $holders = $designation->employee_profiles_count; @endphp

    <a href="{{ route('super-admin.designations.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-3 transition hover:text-ink">
        <x-icon name="arrow-left" class="size-4" />Designations
    </a>

    <x-super-admin.page-header
        class="mt-4"
        :title="$designation->name"
        :description="$holders > 0
            ? trans_choice('{1} Held by :count employee. Renaming it gives them the new title too.|[2,*] Held by :count employees. Renaming it gives them all the new title too.', $holders)
            : 'No employee holds this designation yet.'"
    />

    <div class="mt-4 grid max-w-3xl gap-4">
        <form method="POST" action="{{ route('super-admin.designations.update', $designation) }}" class="grid gap-4" data-submit-state>
            @csrf
            @method('PUT')

            @include('super-admin.designations.partials.form')

            <div class="flex flex-wrap items-center gap-3">
                <x-super-admin.button type="submit" busy-label="Saving…">Save changes</x-super-admin.button>
                <x-super-admin.button :href="route('super-admin.designations.index')" variant="ghost">Cancel</x-super-admin.button>
            </div>
        </form>

        <section class="rounded-2xl border border-danger/20 bg-danger-soft/40 p-5 backdrop-blur-xl" aria-labelledby="delete-title">
            <h2 id="delete-title" class="flex items-center gap-2 font-display text-base font-semibold text-[#8a1a12]"><x-super-admin.icon name="trash" class="size-4.5" />Delete designation</h2>

            @if ($holders > 0)
                {{-- Blocked while in use, so no employee is left with a title the list no longer has. --}}
                <p class="mt-2 text-sm leading-relaxed text-ink-2">
                    {{ trans_choice('{1} :count employee still holds this designation.|[2,*] :count employees still hold this designation.', $holders) }}
                    Give {{ $holders === 1 ? 'them' : 'each of them' }} another designation from
                    <a href="{{ route('super-admin.employees.index') }}" class="font-semibold text-accent hover:underline">Employees</a>
                    before deleting it.
                </p>
                @error('designation')
                    <p class="mt-2 text-xs font-medium text-danger">{{ $message }}</p>
                @enderror
            @else
                <p class="mt-2 text-sm leading-relaxed text-ink-2">It is removed from the list and can no longer be chosen for an employee. The change is recorded in the audit log.</p>
                <form method="POST" action="{{ route('super-admin.designations.destroy', $designation) }}" class="mt-4 grid gap-4" data-submit-state>
                    @csrf
                    @method('DELETE')
                    <x-super-admin.checkbox name="confirm_deletion" :label="'Yes, delete “'.$designation->name.'”.'" required />
                    @error('designation')
                        <p class="text-xs font-medium text-danger">{{ $message }}</p>
                    @enderror
                    <div>
                        <x-super-admin.button type="submit" variant="danger" icon="trash" busy-label="Deleting…">Delete designation</x-super-admin.button>
                    </div>
                </form>
            @endif
        </section>
    </div>
@endsection
