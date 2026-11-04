<?php

use App\Models\VerificationCode;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Deletes verification codes a day after they expired (VerificationCode::prunable()).
Schedule::command('model:prune', ['--model' => [VerificationCode::class]])->daily();
