<?php

namespace App\Shared\Models;

use App\Shared\Enums\FeedbackCategory;
use App\Shared\Enums\FormSubmissionType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Override;

#[Fillable([
    'type',
    'category',
    'name',
    'email',
    'message',
    'ip_address',
    'user_agent',
])]
class FormSubmission extends Model
{
    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'type' => FormSubmissionType::class,
            'category' => FeedbackCategory::class,
        ];
    }
}
