<?php

namespace App\Services;

use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskSubmission;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Stores task files on the private disk under a generated name. The name the
 * uploader chose is kept for display only and never used as a path.
 */
class TaskFileStorage
{
    public const DISK = 'local';

    public function store(Task $task, UploadedFile $file, User $uploader, ?TaskSubmission $submission = null): TaskAttachment
    {
        $path = $file->store("task-attachments/{$task->getKey()}", self::DISK);

        if ($path === false) {
            throw new RuntimeException('The uploaded file could not be stored.');
        }

        $attachment = new TaskAttachment([
            'disk' => self::DISK,
            'path' => $path,
            'original_name' => $this->displayName($file),
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'size' => $file->getSize() ?: 0,
        ]);
        $attachment->task()->associate($task);
        $attachment->submission()->associate($submission);
        $attachment->uploaded_by = $uploader->id;
        $attachment->save();

        return $attachment;
    }

    /**
     * Removes stored files, e.g. after a failed upload request.
     *
     * @param  iterable<TaskAttachment>  $attachments
     */
    public function delete(iterable $attachments): void
    {
        foreach ($attachments as $attachment) {
            Storage::disk($attachment->disk)->delete($attachment->path);
        }
    }

    /**
     * The client's file name without any directory part or control
     * characters, shortened to fit the column.
     */
    private function displayName(UploadedFile $file): string
    {
        $name = preg_replace('/[\x00-\x1F\x7F]+/u', '', basename(str_replace('\\', '/', $file->getClientOriginalName()))) ?? '';

        return Str::limit(trim($name), 200, '') ?: 'file.'.($file->guessExtension() ?? 'bin');
    }
}
