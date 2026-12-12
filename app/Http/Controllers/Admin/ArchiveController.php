<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ArchiveController extends Controller
{
    public function download(Request $request, string $filename): BinaryFileResponse
    {
        Gate::authorize('view-admin');

        abort_unless(preg_match('/^transactions-\d{4}-\d{2}\.csv$/', $filename) === 1, 404);

        $path = Storage::disk('local')->path('archives/'.$filename);
        abort_unless(File::exists($path), 404);

        (new ActivityLogger)->log('activity', 'archive.downloaded', null, null, ['file' => $filename]);

        return response()->download($path);
    }
}
