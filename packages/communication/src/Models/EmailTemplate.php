<?php

namespace Classivo\Communication\Models;

use Classivo\Communication\Communication\TemplateRenderer;
use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A reusable email subject + body bound to an optional trigger event. */
class EmailTemplate extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    protected $fillable = ['school_id', 'branch_id', 'name', 'event', 'subject', 'body', 'variables', 'is_active'];

    /** Database defaults mirrored on the model, so a freshly created instance already carries them. */
    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['variables' => 'array', 'is_active' => 'boolean'];
    }

    public function renderSubject(array $context): string
    {
        return app(TemplateRenderer::class)->render((string) $this->subject, $context);
    }

    public function renderBody(array $context): string
    {
        return app(TemplateRenderer::class)->render($this->body, $context);
    }
}
