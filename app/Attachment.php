<?php

namespace App;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpImap\IncomingMail;

class Attachment extends BaseModel
{
    // Only safe, non-executable file types are ever written under public storage.
    const ALLOWED_EXTENSIONS = [
        'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'pdf',
        'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
        'txt', 'csv', 'zip', 'rar', '7z',
        'mp4', 'mov', 'avi', 'mp3', 'wav',
    ];

    public function attachable()
    {
        return $this->morphTo();
    }

    public static function storeAttachmentFromRequest($request, $attachable)
    {
        $request->validate([
            'attachment' => 'required|file|max:10240|mimes:'.implode(',', static::ALLOWED_EXTENSIONS),
        ]);

        $file      = $request->file('attachment');
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());
        if (! in_array($extension, static::ALLOWED_EXTENSIONS, true)) {
            abort(422, 'File type not allowed');
        }

        $path = $attachable->id.'_'.Str::random(32).'.'.$extension;
        Storage::putFileAs('public/attachments/', $file, $path);
        $attachable->attachments()->create(['path' => $path]);
    }

    /**
     * @param IncomingMail $mail
     * @param $attachable
     */
    public static function storeAttachmentsFromEmail($mail, $attachable)
    {
        foreach ($mail->getAttachments() as $mailAttachment) {
            $extension = strtolower(pathinfo($mailAttachment->name, PATHINFO_EXTENSION));
            if (! in_array($extension, static::ALLOWED_EXTENSIONS, true)) {
                unlink($mailAttachment->filePath);
                continue;
            }
            $path = $attachable->id.'_'.Str::random(32).'.'.$extension;
            Storage::put('public/attachments/'.$path, file_get_contents($mailAttachment->filePath));
            $attachable->attachments()->create(['path' => $path]);
            unlink($mailAttachment->filePath);
        }
    }
}
