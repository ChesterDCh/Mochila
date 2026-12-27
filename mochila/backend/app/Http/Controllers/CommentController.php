<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Content;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    /**
     * Listar comentarios aprobados de un contenido
     * GET /api/content/{content}/comments
     */
    public function index(Content $content, Request $request)
    {
        $comments = $content->comments()
            ->whereNull('parent_comment_id')
            ->where('is_approved', true)
            ->with('user:id,name,avatar_url')
            ->latest()
            ->paginate($request->input('per_page', 10));

        return response()->json([
            'message' => 'Comentarios obtenidos exitosamente',
            'data' => $comments
        ]);
    }

    /**
     * Publicar un comentario (cualquier usuario autenticado)
     * POST /api/content/{content}/comments
     */
    public function store(Request $request, Content $content)
    {
        $validated = $request->validate([
            'comment_text' => 'required|string|max:500',
        ]);

        $comment = $content->comments()->create([
            'user_id' => $request->user()->id,
            'comment_text' => $validated['comment_text'],
            'is_approved' => false,
        ]);

        $comment->load('user:id,name,avatar_url');

        return response()->json([
            'message' => 'Comentario enviado, queda pendiente de aprobación',
            'data' => $comment
        ], 201);
    }

    /**
     * Cola de moderación: todos los comentarios de nivel superior, con
     * filtro opcional por estado (Solo Admin/Moderador)
     * GET /api/moderacion/comentarios?status=pending|approved|all
     */
    public function moderationIndex(Request $request)
    {
        $status = $request->query('status', 'pending');

        $query = Comment::query()
            ->whereNull('parent_comment_id')
            ->with(['user:id,name,avatar_url', 'content:id,title,slug']);

        if ($status === 'pending') {
            $query->where('is_approved', false);
        } elseif ($status === 'approved') {
            $query->where('is_approved', true);
        }

        $comments = $query->latest()->paginate(20);

        return response()->json([
            'message' => 'Comentarios obtenidos exitosamente',
            'data' => $comments
        ]);
    }

    /**
     * Aprobar un comentario (Solo Admin/Moderador)
     * PATCH /api/comments/{comment}/approve
     */
    public function approve(Comment $comment)
    {
        $comment->update(['is_approved' => true]);

        return response()->json([
            'message' => 'Comentario aprobado exitosamente',
            'data' => $comment
        ]);
    }

    /**
     * Eliminar un comentario (Solo Admin/Moderador)
     * DELETE /api/comments/{comment}
     */
    public function destroy(Comment $comment)
    {
        $comment->delete();

        return response()->json([
            'message' => 'Comentario eliminado exitosamente'
        ]);
    }
}
