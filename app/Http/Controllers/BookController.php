<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;

class BookController extends Controller
{
    // عرض جميع الكتب مع اسم التصنيف (مع دعم البحث والفلترة بالتصنيف)
    public function index(Request $request)
    {
        $query = Book::with('category');

        if ($request->has('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('author', 'like', "%{$search}%");
            });
        }

        return response()->json($query->get(), 200);
    }

    // إضافة كتاب جديد
    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'title' => 'required|string|max:255',
            'author' => 'required|string|max:255',
            'quantity' => 'required|integer|min:0',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        $book = Book::create($validated);

        return response()->json([
            'message' => 'تم إضافة الكتاب بنجاح',
            'book' => $book->load('category'),
        ], 201);
    }

    // عرض تفاصيل كتاب محدد
    public function show(Book $book)
    {
        return response()->json($book->load('category'), 200);
    }

    // تعديل بيانات كتاب
    public function update(Request $request, Book $book)
    {
        $validated = $request->validate([
            'category_id' => 'sometimes|exists:categories,id',
            'title' => 'sometimes|string|max:255',
            'author' => 'sometimes|string|max:255',
            'quantity' => 'sometimes|integer|min:0',
            'price' => 'sometimes|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        $book->update($validated);

        return response()->json([
            'message' => 'تم تحديث الكتاب بنجاح',
            'book' => $book->load('category'),
        ], 200);
    }

    // حذف كتاب
    public function destroy(Book $book)
    {
        $book->delete();

        return response()->json([
            'message' => 'تم حذف الكتاب بنجاح',
        ], 200);
    }
}