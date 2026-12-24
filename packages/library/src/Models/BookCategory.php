<?php

namespace Classivo\Library\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * BookCategory (spec §16 "Book Categories") — a CRUD master grouping books and
 * eBooks by subject/category. Tenant + branch scoped, soft-deleting.
 */
class BookCategory extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'school_id',
        'branch_id',
        'name',
        'description',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'boolean',
        ];
    }

    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    public function ebooks(): HasMany
    {
        return $this->hasMany(Ebook::class);
    }
}
