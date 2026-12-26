<?php

namespace Classivo\FrontOffice\Http\Controllers;

use Classivo\FrontOffice\Models\AdmissionEnquiry;
use Classivo\FrontOffice\Models\PostalRecord;
use Classivo\FrontOffice\Models\Visitor;
use Classivo\FrontOffice\Support\FrontOfficePermissions;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * GET front-office/files/{enquiry|postal|visitor-photo|visitor-id}/{id}: streams an
 * enquiry or postal attachment, or a visitor / ID photo, from the private
 * attachments disk. Needs the matching `view` permission; the record is looked up with an explicit school filter. Always
 * sent as a download so the browser never renders it on the app origin.
 */
class AttachmentController extends Controller
{
    /** type => [model, permission, path column] */
    private const SOURCES = [
        'enquiry' => [AdmissionEnquiry::class, 'front_office.enquiries.view', 'attachment_path'],
        'postal' => [PostalRecord::class, 'front_office.postal_records.view', 'attachment_path'],
        'visitor-photo' => [Visitor::class, 'front_office.visitors.view', 'photo_path'],
        'visitor-id' => [Visitor::class, 'front_office.visitors.view', 'id_photo_path'],
    ];

    public function __invoke(string $type, int $id): Response
    {
        [$model, $permission, $column] = self::SOURCES[$type] ?? abort(404);

        FrontOfficePermissions::authorize($permission);

        $record = $model::query()->where('school_id', current_school_id())->findOrFail($id);

        $disk = Storage::disk((string) config('classivo-front-office.attachments.disk', 'local'));
        $path = (string) $record->{$column};

        abort_if($path === '' || ! $disk->exists($path), 404);

        return $disk->download($path, $type.'-'.$record->getKey().'.'.pathinfo($path, PATHINFO_EXTENSION), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
