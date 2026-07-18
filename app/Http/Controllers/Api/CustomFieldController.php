<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectCustomField;
use App\Models\Task;
use App\Models\TaskCustomFieldValue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomFieldController extends Controller
{
    public function store(Request $request, Project $project): JsonResponse
    {
        $request->validate([
            'name'    => 'required|string|max:255',
            'type'    => 'required|in:text,number,select',
            'options' => 'nullable|array',
        ]);

        $customField = $project->customFields()->create([
            'name'    => $request->name,
            'type'    => $request->type,
            'options' => $request->options,
        ]);

        return response()->json([
            'message' => 'Custom field created successfully',
            'data'    => $customField,
        ], 201);
    }

    public function destroy(Project $project, ProjectCustomField $customField): JsonResponse
    {
        if ($customField->project_id !== $project->id) {
            return response()->json(['message' => 'Not found'], 404);
        }

        $customField->delete();

        return response()->json([
            'message' => 'Custom field deleted successfully',
        ]);
    }

    public function saveValues(Request $request, Task $task): JsonResponse
    {
        $request->validate([
            'values'           => 'required|array',
            'values.*.field_id'=> 'required|exists:project_custom_fields,id',
            'values.*.value'   => 'nullable|string',
        ]);

        foreach ($request->values as $item) {
            TaskCustomFieldValue::updateOrCreate(
                ['task_id' => $task->id, 'field_id' => $item['field_id']],
                ['value' => $item['value']]
            );
        }

        return response()->json([
            'message' => 'Custom field values saved successfully',
            'data'    => $task->customFieldValues()->with('field')->get(),
        ]);
    }
}
