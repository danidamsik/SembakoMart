<?php

namespace App\Http\Controllers;

use App\Http\Requests\MasterDataRequest;
use App\Models\Category;
use App\Support\ActivityLogger;
use App\Support\AppSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('MasterData/Index', [
            'resource' => $this->resource(),
            'items' => Category::query()->withCount('products')->latest()->paginate(AppSettings::tablePerPage()),
            'canManage' => request()->user()->can('manage-categories'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('MasterData/Form', ['resource' => $this->resource()]);
    }

    public function store(MasterDataRequest $request): RedirectResponse
    {
        $category = Category::create($request->validated());

        ActivityLogger::log($request, 'create_category', 'categories', 'Kategori dibuat.', 'categories', $category->id, [
            'name' => $category->name,
            'description' => $category->description,
        ]);

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil dibuat.');
    }

    public function edit(Category $category): Response
    {
        return Inertia::render('MasterData/Form', ['resource' => $this->resource(), 'item' => $category]);
    }

    public function update(MasterDataRequest $request, Category $category): RedirectResponse
    {
        $before = $category->only(['name', 'description']);

        $category->update($request->validated());

        ActivityLogger::log($request, 'update_category', 'categories', 'Kategori diperbarui.', 'categories', $category->id, [
            'before' => $before,
            'after' => $category->only(['name', 'description']),
        ]);

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            throw ValidationException::withMessages(['item' => 'Kategori yang sudah digunakan produk tidak dapat dihapus.']);
        }

        ActivityLogger::log(request(), 'delete_category', 'categories', 'Kategori dihapus.', 'categories', $category->id, [
            'name' => $category->name,
            'description' => $category->description,
        ]);

        $category->delete();

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil dihapus.');
    }

    private function resource(): array
    {
        return [
            'name' => 'categories',
            'label' => 'Kategori',
            'pluralLabel' => 'Kategori',
            'description' => 'Kelola pengelompokan produk sembako.',
            'columns' => [
                ['key' => 'name', 'label' => 'Nama'],
                ['key' => 'description', 'label' => 'Deskripsi'],
                ['key' => 'products_count', 'label' => 'Produk', 'align' => 'right'],
                ['key' => 'actions', 'label' => 'Aksi', 'align' => 'right'],
            ],
            'fields' => [
                ['key' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true],
                ['key' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea'],
            ],
        ];
    }
}
