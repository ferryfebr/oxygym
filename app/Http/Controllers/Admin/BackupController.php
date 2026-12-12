<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use App\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function __construct(private readonly BackupService $backups) {}

    public function index(): View
    {
        Gate::authorize('view-admin');

        return view('admin.backups.index', [
            'backups' => $this->backups->backups(),
        ]);
    }

    public function run(): RedirectResponse
    {
        Gate::authorize('view-admin');

        try {
            $filename = $this->backups->run();
        } catch (\Throwable $exception) {
            return back()->withErrors(['backup' => $exception->getMessage()]);
        }

        return back()->with('status', 'Backup dibuat: '.$filename);
    }

    public function download(Request $request, string $filename): BinaryFileResponse
    {
        Gate::authorize('view-admin');

        abort_unless(preg_match('/^[A-Za-z0-9._-]+\.sql$/', $filename) === 1, 404);

        $path = Storage::disk('local')->path('backups/'.$filename);
        abort_unless(File::exists($path), 404);

        (new ActivityLogger)->log('activity', 'backup.downloaded', null, null, ['file' => $filename]);

        return response()->download($path);
    }
}
