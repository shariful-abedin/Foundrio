<?php

namespace App\Models;

use App\Enums\ContactMethod;
use App\Enums\InquiryBudget;
use App\Enums\InquiryProjectType;
use App\Enums\InquiryStatus;
use App\Enums\InquiryType;
use Database\Factories\InquiryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A message submitted through the public contact or quote forms; the
 * "Start a project" form stores quotes. `type`, `status` and the request
 * metadata are set by the application, never from the submitted payload.
 */
#[Fillable(['name', 'email', 'phone', 'company', 'project_type', 'subject', 'project_location', 'message', 'budget', 'expected_start_date', 'preferred_contact_method'])]
#[Hidden(['ip_address', 'user_agent'])]
class Inquiry extends Model
{
    /** @use HasFactory<InquiryFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => InquiryType::class,
            'status' => InquiryStatus::class,
            'project_type' => InquiryProjectType::class,
            'budget' => InquiryBudget::class,
            'expected_start_date' => 'date',
            'preferred_contact_method' => ContactMethod::class,
            'read_at' => 'datetime',
            'contacted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by')->withTrashed();
    }

    /**
     * Short identifier shown to staff, e.g. "#0042".
     */
    public function reference(): string
    {
        return '#'.str_pad((string) $this->getKey(), 4, '0', STR_PAD_LEFT);
    }

    /**
     * @param  Builder<Inquiry>  $query
     */
    #[Scope]
    protected function unread(Builder $query): void
    {
        $query->where('status', InquiryStatus::New);
    }

    /**
     * Project inquiries from the "Start a project" form, as opposed to
     * general contact messages.
     *
     * @param  Builder<Inquiry>  $query
     */
    #[Scope]
    protected function quoteRequests(Builder $query): void
    {
        $query->where('type', InquiryType::Quote);
    }
}
