<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\TaskAttachment;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TaskAttachmentController extends Controller
{
    /**
     * Download a task file. Only people who can see the task may download
     * it, and it is always sent as an attachment, never rendered inline, so
     * an uploaded file cannot run in the application's origin.
     */
    public function __invoke(TaskAttachment $attachment): StreamedResponse
    {
        $task = Task::query()->findOrFail($attachment->task_id);

        Gate::authorize('view', $task);

        $disk = Storage::disk($attachment->disk);

        abort_unless($disk->exists($attachment->path), 404);

        return $disk->download($attachment->path, $attachment->original_name, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
