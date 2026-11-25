@php
    /** @var \App\Models\Task $task */
    /** @var \App\Models\User $viewer */
    $isEmployee = $viewer->isEmployee();
    $details = [
        'Project' => $task->project?->name ?? 'Not part of a project',
        'Assigned to' => $task->assignees->pluck('name')->join(', ') ?: 'Unassigned',
        'Assigned by' => $task->creator->name,
        'Start date' => $task->start_date?->format('j F Y'),
        'Deadline' => $task->deadline->format('j F Y'),
        'Created' => $task->created_at->format('j M Y, g:i a'),
        'Started' => $task->started_at?->format('j M Y, g:i a'),
        'Completed' => $task->completed_at?->format('j M Y, g:i a'),
        'Approved by' => $task->approver ? $task->approver->name.' on '.$task->approved_at->format('j M Y') : null,
    ];
    $fileAccept = collect(explode(',', $allowedExtensions))->map(fn ($extension) => '.'.$extension)->implode(',');
@endphp

@extends('layouts.workspace', ['title' => 'Task '.$task->reference()])

@section('content')
    <a href="{{ route($isEmployee ? 'employee.tasks.index' : 'admin.tasks.index') }}" class="inline-flex min-h-11 items-center gap-3 text-sm text-paper/65 transition-colors hover:text-paper">
        <x-icon name="arrow-left" class="size-4 text-brass" />
        {{ $isEmployee ? 'My tasks' : 'All tasks' }}
    </a>

    <x-workspace.page-header class="mt-6" :eyebrow="'Task '.$task->reference()" :title="$task->title">
        <x-slot:actions>
            <x-admin.status-badge :status="$task->status" />
            <x-admin.status-badge :status="$task->priority" />
            @if ($task->isOverdue())
                <span class="inline-flex items-center gap-2 border border-red-300/40 bg-red-400/15 px-2.5 py-1 text-[0.68rem] font-medium tracking-[0.14em] text-red-200 uppercase">
                    <x-icon name="alert" class="size-3.5" />
                    Overdue
                </span>
            @endif
            @can('update', $task)
                <x-workspace.action :href="route('admin.tasks.edit', $task)" icon="edit" variant="outline">Edit</x-workspace.action>
            @endcan
        </x-slot:actions>
    </x-workspace.page-header>

    <div class="mt-10 grid gap-8 lg:grid-cols-12">
        <div class="grid content-start gap-8 lg:col-span-8">
            <x-workspace.panel title="Description">
                <p class="leading-relaxed break-words whitespace-pre-line text-paper/85">{{ $task->description }}</p>

                @if ($task->briefAttachments->isNotEmpty())
                    <h3 class="mt-6 text-sm font-medium text-paper/70">Reference files</h3>
                    <ul class="mt-3 grid gap-2 text-sm">
                        @foreach ($task->briefAttachments as $file)
                            <li>
                                <a href="{{ route('workspace.files.show', $file) }}" class="inline-flex items-center gap-2 text-paper transition-colors hover:text-brass">
                                    <x-icon name="download" class="size-4 text-brass" />
                                    {{ $file->original_name }} <span class="text-paper/50">({{ $file->humanSize() }})</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-workspace.panel>

            <x-workspace.panel title="Work updates" id="updates">
                @can('postUpdate', $task)
                <form method="POST" action="{{ route('workspace.tasks.updates.store', $task) }}" enctype="multipart/form-data" class="grid gap-4" data-submit-state>
                    @csrf
                    <x-form.textarea tone="dark" name="notes" label="Post a work update" :value="old('notes')" maxlength="5000" class="min-h-28" placeholder="What you have done, what is left, anything blocking you…" />

                    <div class="grid gap-2">
                        <label for="files" class="text-[0.7rem] font-medium tracking-[0.2em] text-paper/65 uppercase">Attach files</label>
                        <input
                            id="files"
                            name="files[]"
                            type="file"
                            multiple
                            accept="{{ $fileAccept }}"
                            aria-describedby="files-hint"
                            class="block w-full cursor-pointer border border-paper/15 bg-paper/4 text-sm text-paper/80 file:mr-4 file:cursor-pointer file:border-0 file:bg-paper/10 file:px-4 file:py-3 file:text-paper hover:border-paper/35"
                        >
                        <p id="files-hint" class="text-sm text-paper/55">Up to {{ $maxFiles }} files, 10 MB each: PDF, Word, Excel, PowerPoint, text, images or zip.</p>
                        @foreach (array_filter([$errors->first('files'), $errors->first('files.*')]) as $fileError)
                            <p class="text-sm text-red-300">{{ $fileError }}</p>
                        @endforeach
                    </div>

                    <x-form.submit variant="primary" busy-label="Posting…" class="sm:w-auto sm:justify-self-start">Post update</x-form.submit>
                </form>
                @else
                    <p class="text-sm text-paper/55">Posting work updates has been switched off for your role.</p>
                @endcan

                @if ($task->submissions->isEmpty())
                    <p class="mt-6 text-sm text-paper/55">No work updates yet.</p>
                @else
                    <ol class="mt-8 grid gap-6">
                        @foreach ($task->submissions as $submission)
                            <li class="border-l-2 border-brass/50 pl-5">
                                <p class="text-sm text-paper/55">
                                    <span class="font-medium text-paper">{{ $submission->submitter->name }}</span>
                                    · <time datetime="{{ $submission->created_at->toIso8601String() }}">{{ $submission->created_at->format('j M Y, g:i a') }}</time>
                                </p>
                                @if ($submission->notes)
                                    <p class="mt-2 leading-relaxed break-words whitespace-pre-line text-paper/85">{{ $submission->notes }}</p>
                                @endif
                                @if ($submission->attachments->isNotEmpty())
                                    <ul class="mt-3 grid gap-2 text-sm">
                                        @foreach ($submission->attachments as $file)
                                            <li>
                                                <a href="{{ route('workspace.files.show', $file) }}" class="inline-flex items-center gap-2 break-all text-paper transition-colors hover:text-brass">
                                                    <x-icon name="paperclip" class="size-4 shrink-0 text-brass" />
                                                    {{ $file->original_name }} <span class="text-paper/50">({{ $file->humanSize() }})</span>
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-workspace.panel>

            <x-workspace.panel title="Discussion" id="comments">
                @if ($task->comments->isEmpty())
                    <p class="text-sm text-paper/55">No comments yet.</p>
                @else
                    <ol class="grid gap-5">
                        @foreach ($task->comments as $comment)
                            <li class="flex gap-4">
                                <span class="flex size-9 shrink-0 items-center justify-center border border-paper/20 font-display text-xs" aria-hidden="true">{{ $comment->author->initials() }}</span>
                                <div class="min-w-0">
                                    <p class="text-sm text-paper/55">
                                        <span class="font-medium text-paper">{{ $comment->author->name }}</span>
                                        · <time datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->diffForHumans() }}</time>
                                    </p>
                                    <p class="mt-1 leading-relaxed break-words whitespace-pre-line text-paper/85">{{ $comment->body }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif

                @can('comment', $task)
                <form method="POST" action="{{ route('workspace.tasks.comments.store', $task) }}" class="mt-6 grid gap-4 border-t border-paper/10 pt-6" data-submit-state>
                    @csrf
                    <x-form.textarea tone="dark" name="body" label="Add a comment" :value="old('body')" required maxlength="2000" class="min-h-24" />
                    <x-form.submit variant="primary" busy-label="Posting…" class="sm:w-auto sm:justify-self-start">Post comment</x-form.submit>
                </form>
                @else
                    <p class="mt-6 border-t border-paper/10 pt-6 text-sm text-paper/55">Commenting has been switched off for your role.</p>
                @endcan
            </x-workspace.panel>

            <x-workspace.panel title="History">
                <x-workspace.activity-list :entries="$task->activities" />
            </x-workspace.panel>
        </div>

        <aside class="grid content-start gap-8 lg:col-span-4" aria-label="Task status and details">
            <x-workspace.panel title="Status">
                @if ($statusOptions === [])
                    <p class="text-sm leading-relaxed text-paper/65">{{ $statusLockedMessage ?? 'This task has been approved and can no longer be changed.' }}</p>
                @else
                    <form method="POST" action="{{ route('workspace.tasks.status', $task) }}" class="grid gap-4" data-submit-state>
                        @csrf
                        @method('PATCH')
                        <x-form.select tone="dark" name="status" label="Move to" :options="$statusOptions" placeholder="Choose a status" required />
                        <x-form.submit variant="primary" busy-label="Saving…">Update status</x-form.submit>
                    </form>
                @endif
            </x-workspace.panel>

            <x-workspace.panel title="Details">
                <dl class="grid gap-4 text-sm">
                    @foreach ($details as $label => $value)
                        @continue($value === null)
                        <div>
                            <dt class="text-paper/55">{{ $label }}</dt>
                            <dd @class(['mt-1 break-words', 'font-medium text-red-300' => $label === 'Deadline' && $task->isOverdue()])>{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-workspace.panel>

            @can('delete', $task)
                <section class="border border-red-400/30 bg-red-500/5 p-6" aria-labelledby="delete-title">
                    <h2 id="delete-title" class="text-[0.7rem] font-medium tracking-[0.22em] text-red-200 uppercase">Delete task</h2>
                    <p class="mt-3 text-sm leading-relaxed text-paper/65">The task is removed from every list, including the employee’s.</p>

                    <form method="POST" action="{{ route('admin.tasks.destroy', $task) }}" class="mt-5 grid gap-4" data-submit-state>
                        @csrf
                        @method('DELETE')
                        <div>
                            <label class="flex cursor-pointer items-start gap-3 text-sm text-paper/85">
                                <input type="checkbox" name="confirm_deletion" value="1" class="mt-0.5 size-4 shrink-0 cursor-pointer accent-red-500" required @error('confirm_deletion') aria-invalid="true" aria-describedby="confirm_deletion-error" @enderror>
                                Yes, delete task {{ $task->reference() }}
                            </label>
                            @error('confirm_deletion')
                                <p id="confirm_deletion-error" class="mt-2 text-sm leading-relaxed text-red-300">{{ $message }}</p>
                            @enderror
                        </div>
                        <x-form.submit variant="danger" busy-label="Deleting…">Delete task</x-form.submit>
                    </form>
                </section>
            @endcan
        </aside>
    </div>
@endsection
