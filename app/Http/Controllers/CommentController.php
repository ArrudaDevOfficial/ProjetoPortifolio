<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'task_id'           => 'required|exists:tasks,id',
            'body'              => 'required|string',
            'is_client_visible' => 'boolean',
        ]);

        Comment::create([
            'task_id'           => $request->task_id,
            'employee_id'       => auth()->id(),
            'body'              => $request->body,
            'is_client_visible' => $request->boolean('is_client_visible'),
        ]);

        return redirect()->route('tasks.show', $request->task_id)
            ->with('success', 'Comentário adicionado.');
    }

    public function destroy(Comment $comment)
    {
        $comment->delete();

        return redirect()->back()->with('success', 'Comentário removido.');
    }
}