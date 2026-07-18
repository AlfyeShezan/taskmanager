<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\TaskTimeLog;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function exportTimesheet(Request $request, Project $project): StreamedResponse
    {
        $user = $request->user();

        // Authorize access
        if ($project->owner_id !== $user->id && !$project->members()->where('users.id', $user->id)->exists()) {
            abort(403, 'Unauthorized access to project');
        }

        // Get time logs in this project
        $taskIds = $project->tasks()->pluck('id');
        $logs = TaskTimeLog::with(['task', 'user'])
            ->whereIn('task_id', $taskIds)
            ->orderBy('created_at', 'desc')
            ->get();

        $headers = [
            'Content-type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="timesheet-project-' . $project->id . '.csv"',
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () use ($logs) {
            $file = fopen('php://output', 'w');

            // Add BOM for proper UTF-8 display in Microsoft Excel
            fputs($file, chr(239) . chr(187) . chr(191));

            // Headers
            fputcsv($file, [
                'Judul Task',
                'Nama Anggota',
                'Email Anggota',
                'Jam Kerja (Hours)',
                'Tanggal Log',
                'Keterangan Pekerjaan',
            ]);

            // Data rows
            foreach ($logs as $log) {
                fputcsv($file, [
                    $log->task?->title ?? '—',
                    $log->user?->name ?? '—',
                    $log->user?->email ?? '—',
                    $log->hours,
                    $log->date ? date('Y-m-d', strtotime($log->date)) : $log->created_at->format('Y-m-d'),
                    $log->description ?? '—',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
