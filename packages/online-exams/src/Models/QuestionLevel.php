<?php

namespace Classivo\OnlineExams\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToSession;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A difficulty level for question-bank items (Easy / Medium / Hard) with a sort order. */
class QuestionLevel extends Model
{
    use BelongsToBranch, BelongsToSession, BelongsToTenant, SoftDeletes;

    protected $fillable = ['school_id', 'branch_id', 'session_id', 'name', 'order', 'status'];

    protected function casts(): array
    {
        return ['order' => 'integer', 'status' => 'boolean'];
    }

    public function questions(): HasMany
    {
        return $this->hasMany(QuestionBank::class);
    }
}
