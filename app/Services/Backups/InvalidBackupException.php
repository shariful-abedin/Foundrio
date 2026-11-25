<?php

namespace App\Services\Backups;

use RuntimeException;

/**
 * A backup file that cannot be read, was altered, was made with another
 * application key, or does not match the current database structure. The
 * message is safe to show to the Super Admin.
 */
class InvalidBackupException extends RuntimeException {}
