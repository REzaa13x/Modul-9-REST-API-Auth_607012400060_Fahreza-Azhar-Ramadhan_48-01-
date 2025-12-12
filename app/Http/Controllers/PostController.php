<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class PostController extends Controller
{
    // Menampilkan semua post
    public function index()
    {
        $posts = Post::all();
        return response()->json($posts);
    }

    // Membuat post baru
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string',
            'content' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $post = Post::create([
            'title' => $request->title,
            'content' => $request->content,
            'user_id' => Auth::id(), // Otomatis ambil ID user yang sedang login
        ]);

        return response()->json(['data' => $post], 201);
    }

    // Update post (Hanya Pemilik)
    public function update(Request $request, $id)
    {
        $post = Post::find($id);

        if (!$post) {
            return response()->json(['message' => 'Post not found'], 404);
        }

        // CEK OTORISASI: Apakah ID user yang login SAMA dengan user_id di post?
        if (Auth::id() !== $post->user_id) {
            return response()->json(['message' => 'You are not authorized to update this post'], 403);
        }

        $post->update($request->only('title', 'content'));

        return response()->json(['data' => $post, 'message' => 'Post updated successfully']);
    }

    // Hapus post (Pemilik ATAU Admin)
    public function destroy($id)
    {
        $post = Post::find($id);

        if (!$post) {
            return response()->json(['message' => 'Post not found'], 404);
        }

        // CEK OTORISASI: Boleh hapus jika (Dia Admin) ATAU (Dia Pemilik Post)
        // Pastikan kolom 'role' ada di tabel users sesuai langkah Jurnal sebelumnya
        if (Auth::user()->role !== 'admin' && Auth::id() !== $post->user_id) {
            return response()->json(['message' => 'You are not authorized to delete this post'], 403);
        }

        $post->delete();

        return response()->json(['message' => 'Post deleted successfully']);
    }
}