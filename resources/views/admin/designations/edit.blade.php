@extends('layouts.workspace', ['title' => 'Edit designation'])

@section('content')
    @php $holders = $designation->employee_profiles_count; @endphp

    <a href="{{ route('admin.designations.index') }}" class="inline-flex min-h-11 items-center gap-3 text-sm text-paper/65 transition-colors hover:text-paper">
        <x-icon name="arrow-left" class="size-4 text-brass" />
        All designations
    </a>

    <x-workspace.page-header
        class="mt-4"
        eyebrow="People"
        :title="$designation->name"
        :description="$holders > 0
            ? trans_choice('{1} Held by :count employee. Renaming it gives them the new title too.|[2,*] Held by :count employees. Renaming it gives them all the new title too.', $holders)
            : 'No employee holds this designation yet.'"
    />

    <div class="mt-8 grid max-w-4xl gap-8">
        <form method="POST" action="{{ route('admin.designations.update', $designation) }}" class="grid gap-8" data-submit-state>
            @csrf
            @method('PUT')

            @include('admin.designations.partials.form')

            <div class="flex flex-wrap items-center gap-6">
                <x-form.submit variant="primary" busy-label="Saving…" class="sm:w-auto">Save changes</x-form.submit>
                <a href="{{ route('admin.designations.index') }}" class="text-sm text-paper/65 underline-offset-4 hover:text-paper hover:underline">Cancel</a>
            </div>
        </form>

        @can('delete', $designation)
            <section class="rounded-xl border border-red-400/30 bg-red-500/5 p-6" aria-labelledby="delete-title">
                <h2 id="delete-title" class="text-base font-semibold text-red-200">Delete designation</h2>

                @if ($holders > 0)
                    {{-- Blocked while in use, so no employee is left with a title the list no longer has. --}}
                    <p class="mt-3 text-sm leading-relaxed text-paper/65">
                        {{ trans_choice('{1} :count employee still holds this designation.|[2,*] :count employees still hold this designation.', $holders) }}
                        Give {{ $holders === 1 ? 'them' : 'each of them' }} another designation from
                        <a href="{{ route('admin.employees.index') }}" class="text-brass underline-offset-4 hover:underline">Employees</a>
                        before deleting it.
                    </p>
                    @error('designation')
                        <p class="mt-3 text-sm leading-relaxed text-red-300">{{ $message }}</p>
                    @enderror
                @else
                    <p class="mt-3 text-sm leading-relaxed text-paper/65">It is removed from the list and can no longer be chosen for an employee.</p>

                    <form method="POST" action="{{ route('admin.designations.destroy', $designation) }}" class="mt-5 grid gap-4" data-submit-state>
                        @csrf
                        @method('DELETE')
                        <div>
                            <label class="flex cursor-pointer items-start gap-3 text-sm text-paper/85">
                                <input type="checkbox" name="confirm_deletion" value="1" class="mt-0.5 size-4 shrink-0 cursor-pointer accent-red-500" required @error('confirm_deletion') aria-invalid="true" aria-describedby="confirm_deletion-error" @enderror>
                                Yes, delete “{{ $designation->name }}”
                            </label>
                            @error('confirm_deletion')
                                <p id="confirm_deletion-error" class="mt-2 text-sm leading-relaxed text-red-300">{{ $message }}</p>
                            @enderror
                            @error('designation')
                                <p class="mt-2 text-sm leading-relaxed text-red-300">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <x-form.submit variant="danger" busy-label="Deleting…" class="sm:w-auto">Delete designation</x-form.submit>
                        </div>
                    </form>
                @endif
            </section>
        @endcan
    </div>
@endsection
