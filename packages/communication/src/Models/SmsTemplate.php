<?php

namespace Classivo\Communication\Models;

use Classivo\Communication\Communication\TemplateRenderer;
use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A reusable SMS / WhatsApp body bound to an optional trigger event, with an
 * optional DLT template id (India) passed through to the gateway driver.
 */
class SmsTemplate extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'school_id', 'branch_id', 'name', 'event', 'channel', 'body', 'variables',
        'dlt_template_id', 'dlt_entity_id', 'dlt_sender_id', 'is_active',
    ];

    /** Database defaults mirrored on the model, so a freshly created instance already carries them. */
    protected $attributes = ['channel' => 'sms', 'is_active' => true];

    protected function casts(): array
    {
        return ['variables' => 'array', 'is_active' => 'boolean'];
    }

    /** @return array<string, string> DLT fields handed to the gateway driver; blanks dropped. */
    public function dltMeta(): array
    {
        return array_filter([
            'dlt_template_id' => $this->dlt_template_id,
            'dlt_entity_id' => $this->dlt_entity_id,
            'dlt_sender_id' => $this->dlt_sender_id,
        ], fn ($v): bool => $v !== null && $v !== '');
    }

    public function render(array $context): string
    {
        return app(TemplateRenderer::class)->render($this->body, $context);
    }
}
