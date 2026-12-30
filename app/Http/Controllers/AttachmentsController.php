<?php

namespace App\Http\Controllers;

use App\Idea;
use App\Rules\ValidRepository;
use Illuminate\Support\Facades\Storage;

class AttachmentsController extends Controller
{
    public function show($filename)
    {
        $filename = basename($filename);
        abort_unless(preg_match('/^[A-Za-z0-9_.-]+$/', $filename), 404);
        abort_unless(Storage::exists("public/attachments/{$filename}"), 404);

        return Storage::download("public/attachments/{$filename}");
    }
}
