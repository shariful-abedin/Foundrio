<?php

/*
 * Tests for App\Models\TaskAttachment: what kind of file an attachment is and its
 * readable size.
 *
 * Run: php artisan test tests/Feature/Models/TaskAttachmentTest.php
 */

use App\Models\TaskAttachment;

describe('TaskAttachment::isProofOfWork', function () {
    // Expected: true when the file belongs to a work update.
    it('is true for a file attached to a work update', function () {
        expect((new TaskAttachment)->forceFill(['task_submission_id' => 3])->isProofOfWork())->toBeTrue();
    });

    // Expected: false when the file belongs to the task brief.
    it('is false for a reference file attached to the task brief', function () {
        expect((new TaskAttachment)->forceFill(['task_submission_id' => null])->isProofOfWork())->toBeFalse();
    });
});

describe('TaskAttachment::isImage', function () {
    // Expected: true for image/png, image/jpeg and image/webp.
    it('is true for any image MIME type', function (string $mime) {
        expect((new TaskAttachment)->forceFill(['mime_type' => $mime])->isImage())->toBeTrue();
    })->with(['image/png', 'image/jpeg', 'image/webp']);

    // Expected: false for PDF, ZIP, plain text and "application/x-image".
    it('is false for documents and archives, even with "image" elsewhere in the type', function (string $mime) {
        expect((new TaskAttachment)->forceFill(['mime_type' => $mime])->isImage())->toBeFalse();
    })->with(['application/pdf', 'application/zip', 'text/plain', 'application/x-image']);
});

describe('TaskAttachment::humanSize', function () {
    // Expected: 1536 → "1.5 KB", 2048 → "2.0 KB", 10485760 → "10.0 MB".
    it('formats the size with one decimal and the right unit', function (int $bytes, string $size) {
        expect((new TaskAttachment)->forceFill(['size' => $bytes])->humanSize())->toBe($size);
    })->with([[1536, '1.5 KB'], [2048, '2.0 KB'], [10485760, '10.0 MB']]);

    // Expected: 0 → "0.0 B", 512 → "512.0 B".
    it('shows small and empty files in bytes', function (int $bytes, string $size) {
        expect((new TaskAttachment)->forceFill(['size' => $bytes])->humanSize())->toBe($size);
    })->with([[0, '0.0 B'], [512, '512.0 B']]);
});
