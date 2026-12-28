<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    // عرض جميع التصنيفات
    public function index()
    {
        return response()->json(Category::all(), 200);
    }

    // إضافة تصنيف جديد
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name',
        ]);

        $category = Category::create($validated);

        return response()->json([
            'message' => 'تم إضافة التصنيف بنجاح',
            'category' => $category,
        ], 201);
    }

    // عرض تصنيف محدد مع كتبه
    public function show(Category $category)
    {
        return response()->json($category->load('books'), 200);
    }

    // تعديل تصنيف
    public function update(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name,' . $category->id,
        ]);

        $category->update($validated);

        return response()->json([
            'message' => 'تم تحديث التصنيف بنجاح',
            'category' => $category,
        ], 200);
    }

    // حذف تصنيف
    public function destroy(Category $category)
    {
        $category->delete();

        return response()->json([
            'message' => 'تم حذف التصنيف بنجاح',
        ], 200);
    }
}