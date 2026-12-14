<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $resource = 'categories';
        $title = 'Category';
        $columns = ['name' => 'Name', 'slug' => 'Slug', 'menus_count' => 'Menu Items'];
        $fields = $this->formFields();
        $search = trim((string) $request->query('q', ''));
        $sort = (string) $request->query('sort', '');

        $records = Category::query()
            ->withCount('menus')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            }))
            ->when($sort === 'name_desc', fn ($query) => $query->orderByDesc('name'))
            ->when($sort === 'items_desc', fn ($query) => $query->orderByDesc('menus_count')->orderBy('name'))
            ->when($sort === 'latest', fn ($query) => $query->latest()->orderByDesc('id'))
            ->when(! in_array($sort, ['name_desc', 'items_desc', 'latest'], true), fn ($query) => $query->orderBy('name'))
            ->paginate(15)
            ->withQueryString();

        $filters = [
            'sort' => [
                'label' => 'Sort: Name (A–Z)',
                'value' => in_array($sort, ['name_desc', 'items_desc', 'latest'], true) ? $sort : '',
                'options' => [
                    'name_desc' => 'Name (Z–A)',
                    'items_desc' => 'Most Menu Items',
                    'latest' => 'Latest Created',
                ],
            ],
        ];

        return view('admin.crud.index', compact('resource', 'title', 'columns', 'fields', 'records', 'search', 'filters'));
    }

    public function create(): View
    {
        return $this->resourceForm(null);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:categories,name'],
        ]);

        $name = trim($data['name']);
        Category::create([
            'name' => $name,
            'slug' => $this->uniqueSlug($name),
        ]);

        return redirect()->route('admin.categories')->with('success', 'Category created successfully.');
    }

    public function edit(int $id): View
    {
        return $this->resourceForm(Category::findOrFail($id));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $category = Category::findOrFail($id);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('categories', 'name')->ignore($category->id)],
        ]);

        $oldName = $category->name;
        $newName = trim($data['name']);

        $category->update([
            'name' => $newName,
            'slug' => $this->uniqueSlug($newName, $category->id),
        ]);

        if ($oldName !== $newName) {
            Menu::where('category', $oldName)->update(['category' => $newName]);
        }

        return redirect()->route('admin.categories')->with('success', 'Category updated successfully.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $category = Category::findOrFail($id);
        Menu::where('category', $category->name)->update(['category' => null]);
        $category->delete();

        return redirect()->route('admin.categories')->with('success', 'Category deleted successfully.');
    }

    public function batchDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $categories = Category::whereIn('id', $data['ids'])->get();
        if ($categories->isNotEmpty()) {
            Menu::whereIn('category', $categories->pluck('name')->all())->update(['category' => null]);
            Category::whereIn('id', $categories->pluck('id')->all())->delete();
        }

        return redirect()->route('admin.categories')->with('success', $categories->count().' category(s) deleted successfully.');
    }

    private function resourceForm(?Category $record): View
    {
        $resource = 'categories';
        $title = 'Category';
        $fields = $this->formFields();

        return view('admin.crud.form', compact('resource', 'title', 'fields', 'record'));
    }

    private function formFields(): array
    {
        return [
            'name' => ['label' => 'Category Name', 'type' => 'text', 'required' => true],
        ];
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: Str::lower(preg_replace('/\s+/', '-', $name));
        $slug = $base;
        $counter = 2;

        while (
            Category::where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
