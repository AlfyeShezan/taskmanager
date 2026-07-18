<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\TaskAttachment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TaskAttachmentController extends Controller
{
    public function store(Request $request, Task $task): JsonResponse
    {
        $request->validate([
            'file'   => 'required|file|max:10240', // 10MB max
            'files'  => 'sometimes|array',
            'files.*'=> 'file|max:10240',
        ]);

        $files    = $request->hasFile('files') ? $request->file('files') : [$request->file('file')];
        $uploaded = [];

        foreach ($files as $file) {
            $path = $file->store("attachments/task-{$task->id}", 'public');

            $attachment = TaskAttachment::create([
                'filename'    => $file->getClientOriginalName(),
                'path'        => $path,
                'mime_type'   => $file->getMimeType(),
                'size'        => $file->getSize(),
                'task_id'     => $task->id,
                'uploaded_by' => $request->user()->id,
            ]);

            $uploaded[] = $this->format($attachment->load('uploader'));
        }

        return response()->json([
            'message' => count($uploaded) . ' file berhasil diupload',
            'data'    => $uploaded,
        ], 201);
    }

    public function destroy(Request $request, Task $task, TaskAttachment $attachment): JsonResponse
    {
        if ($attachment->uploaded_by !== $request->user()->id && !$request->user()->hasRole('admin')) {
            return response()->json(['message' => 'Tidak bisa menghapus file milik orang lain'], 403);
        }

        Storage::disk('public')->delete($attachment->path);
        $attachment->delete();

        return response()->json(['message' => 'File berhasil dihapus']);
    }

    public function download(Task $task, TaskAttachment $attachment)
    {
        if (!Storage::disk('public')->exists($attachment->path)) {
            return response()->json(['message' => 'File tidak ditemukan'], 404);
        }

        return Storage::disk('public')->download($attachment->path, $attachment->filename);
    }

    private function format(TaskAttachment $a): array
    {
        return [
            'id'             => $a->id,
            'filename'       => $a->filename,
            'url'            => asset('storage/' . $a->path),
            'mime_type'      => $a->mime_type,
            'formatted_size' => $a->formatted_size,
            'is_image'       => str_starts_with($a->mime_type, 'image/'),
            'uploader'       => ['id' => $a->uploader->id, 'name' => $a->uploader->name],
            'created_at'     => $a->created_at,
        ];
    }
}
