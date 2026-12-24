<?php

namespace Classivo\Library\Models;

use Classivo\Core\Concerns\BelongsToBranch;
use Classivo\Core\Concerns\BelongsToTenant;
use Classivo\Library\Support\Library;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Book (spec §16 "Book List") — a library catalogue entry. `book_no` (accession no)
 * is unique per school; `quantity` is total copies owned and `available_qty` is the
 * count currently on the shelf (managed by {@see Classivo\Library\Services\LibraryService} on
 * issue/return). On create, `available_qty` defaults to `quantity` and `barcode`
 * defaults to `book_no` when left blank. Cover image stored at cover_path on the
 * configured disk. Tenant + branch scoped, soft-deleting.
 */
class Book extends Model
{
    use BelongsToBranch, BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'school_id',
        'branch_id',
        'book_category_id',
        'title',
        'book_no',
        'isbn',
        'author',
        'publisher',
        'edition',
        'publish_year',
        'language',
        'pages',
        'rack_no',
        'quantity',
        'available_qty',
        'price',
        'purchase_date',
        'vendor',
        'barcode',
        'description',
        'cover_path',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'available_qty' => 'integer',
            'pages' => 'integer',
            'price' => 'decimal:2',
            'purchase_date' => 'date',
            'status' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Book $book): void {
            // Default available copies to the total quantity when not supplied.
            if ($book->getAttribute('available_qty') === null) {
                $book->setAttribute('available_qty', (int) $book->getAttribute('quantity'));
            }

            // The barcode mirrors the accession number by default.
            if (blank($book->getAttribute('barcode'))) {
                $book->setAttribute('barcode', $book->getAttribute('book_no'));
            }
        });
    }

    // ---------------------------------------------------------------------
    // Relationships
    // ---------------------------------------------------------------------

    public function category(): BelongsTo
    {
        return $this->belongsTo(BookCategory::class, 'book_category_id');
    }

    public function issues(): HasMany
    {
        return $this->hasMany(BookIssue::class)->latest('issue_date');
    }

    /** Currently-outstanding (not yet returned) lendings of this book. */
    public function activeIssues(): HasMany
    {
        return $this->hasMany(BookIssue::class)->where('status', 'issued');
    }

    // ---------------------------------------------------------------------
    // Derived attributes / helpers
    // ---------------------------------------------------------------------

    public function isAvailable(): bool
    {
        return (int) $this->available_qty > 0;
    }

    /** Copies currently on loan (quantity minus what is available). */
    public function getIssuedCountAttribute(): int
    {
        return max(0, (int) $this->quantity - (int) $this->available_qty);
    }

    /** Inline-SVG data-URI QR encoding the accession/barcode (spec §16 barcode/QR). */
    public function getQrAttribute(): string
    {
        return Library::qr((string) ($this->barcode ?: $this->book_no));
    }

    /** Cover image URL (empty string if none). */
    public function getCoverUrlAttribute(): string
    {
        return Library::url($this->cover_path);
    }
}
