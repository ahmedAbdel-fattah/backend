<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $search = $request->query('search');
        $query = auth()->user()->tasks();
        
        if ($status && in_array($status, Task::$statuses)) {
            $query->where('status', $status);
        }
        
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }
        
        $tasks = $query->orderBy('order')->get();
        
        return response()->json($tasks);
    }

    public function store(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|in:' . implode(',', Task::$statuses)
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Get the highest order value for the status
        $maxOrder = Task::where('status', $request->status ?? Task::STATUS_BACKLOG)
            ->where('user_id', auth()->id())
            ->max('order');

        $task = auth()->user()->tasks()->create([
            'title' => $request->title,
            'description' => $request->description ?? '',
            'status' => $request->status ?? Task::STATUS_BACKLOG,
            'order' => ($maxOrder ?? 0) + 1
        ]);

        return response()->json($task, 201);
    }

    public function show(Task $task)
    {
        $this->authorize('view', $task);
        return response()->json($task);
    }

    public function update(Request $request, Task $task)
    {
        $this->authorize('update', $task);

        $validator = Validator::make($request->all(), [
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'status' => 'sometimes|in:' . implode(',', Task::$statuses),
            'order' => 'sometimes|integer'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $task->update($validator->validated());

        return response()->json($task);
    }

    public function destroy(Task $task)
    {
        $this->authorize('delete', $task);
        $task->delete();

        return response()->json(null, 204);
    }

    public function reorder(Request $request)
    {
        $request->validate([
            'tasks' => 'required|array',
            'tasks.*.id' => 'required|exists:tasks,id',
            'tasks.*.order' => 'required|integer',
            'tasks.*.status' => 'required|in:' . implode(',', Task::$statuses)
        ]);

        foreach ($request->tasks as $taskData) {
            $task = Task::find($taskData['id']);
            $this->authorize('update', $task);
            
            $task->update([
                'order' => $taskData['order'],
                'status' => $taskData['status']
            ]);
        }

        return response()->json(['message' => 'Tasks reordered successfully']);
    }
}