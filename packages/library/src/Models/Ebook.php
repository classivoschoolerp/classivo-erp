<?php

namespace Classivo\Library\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Classivo\Library\Support\Library;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Ebook (spec §16 "eBooks / Digital Library") — a digital title backed by either an
 * uploaded file (medialibrary 'file' collection) or an external URL, with a cover
 * image ('cover' collection). Tenant + branch scoped, soft-deleting.
 */
class Ebook extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    /** Format value => translated label. */
    public static function formatLabels(): array
    {
        return [
            'pdf' => 'PDF',
            'epub' => 'EPUB',
            'url' => __('classivo-library::library.enums.ebook.url'),
        ];
    }

    protected $fillable = [
        'school_id',
        'branch_id',
        'book_category_id',
        'title',
        'author',
        'description',
        'format',
        'external_url',
        'file_path',
        'cover_path',
        'downloadable',
        'downloads_count',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'downloadable' => 'boolean',
            'downloads_count' => 'integer',
            'status' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BookCategory::class, 'book_category_id');
    }

    /** Reader link: the uploaded file URL, else the external URL (empty if neither). */
    public function getFileUrlAttribute(): string
    {
        return Library::url($this->file_path) ?: (string) $this->external_url;
    }

    public function getCoverUrlAttribute(): string
    {
        return Library::url($this->cover_path);
    }
}
