<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class MenuController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->routeIs('admin.menus')) {
            $resource = 'menus';
            $title = 'Menu';
            $columns = ['image_url' => 'Image', 'name' => 'Name', 'category' => 'Category', 'price' => 'Price', 'is_available' => 'Available'];
            $fields = $this->formFields();
            $search = trim((string) $request->query('q', ''));
            $records = Menu::query()
                ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                }))
                ->latest()
                ->paginate(15)
                ->withQueryString();

            return view('admin.crud.index', compact('resource', 'title', 'columns', 'fields', 'records', 'search'));
        }

        $validated = $request->validate([
            'category' => ['sometimes', 'string', 'max:255'],
        ]);
        $category = $validated['category'] ?? 'all';

        $menus = Menu::query()
            ->when($category !== 'all', fn ($query) => $query->where('category', $category))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $categories = Menu::query()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return view('pages.index', compact('menus', 'categories', 'category'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return $this->resourceForm(null);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'category' => ['nullable', 'string', 'max:255'],
            'is_available' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);
        $data['is_available'] = $request->boolean('is_available');
        if ($request->hasFile('image')) {
            $data['image_url'] = 'storage/'.$request->file('image')->store('menu-images', 'public');
        }
        unset($data['image']);
        $menu = Menu::create($data);

        return redirect()->route('admin.menus')->with('success', 'Menu item created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Menu $menu)
    {
        return response()->json($menu);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(int $id): View
    {
        return $this->resourceForm(Menu::findOrFail($id));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $menu = Menu::findOrFail($id);
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'category' => ['nullable', 'string', 'max:255'],
            'is_available' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);
        $data['is_available'] = $request->boolean('is_available');
        if ($request->hasFile('image')) {
            $this->deleteStoredImage($menu->image_url);
            $data['image_url'] = 'storage/'.$request->file('image')->store('menu-images', 'public');
        }
        unset($data['image']);
        $menu->update($data);

        return redirect()->route('admin.menus')->with('success', 'Menu item updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $id): RedirectResponse
    {
        $menu = Menu::findOrFail($id);
        $this->deleteStoredImage($menu->image_url);
        $menu->delete();

        return redirect()->route('admin.menus')->with('success', 'Menu item deleted successfully.');
    }

    private function resourceForm(?Menu $record): View
    {
        $resource = 'menus';
        $title = 'Menu';
        $fields = $this->formFields();

        return view('admin.crud.form', compact('resource', 'title', 'fields', 'record'));
    }

    private function formFields(): array
    {
        return [
            'name' => ['label' => 'Name', 'type' => 'text', 'required' => true],
            'description' => ['label' => 'Description', 'type' => 'textarea'],
            'price' => ['label' => 'Price', 'type' => 'number', 'required' => true, 'step' => '0.01', 'min' => '0'],
            'category' => ['label' => 'Category', 'type' => 'text'],
            'image' => ['label' => 'Menu image', 'type' => 'file', 'accept' => 'image/*'],
            'is_available' => ['label' => 'Available', 'type' => 'checkbox'],
        ];
    }

    private function deleteStoredImage(?string $imageUrl): void
    {
        if ($imageUrl && str_starts_with($imageUrl, 'storage/menu-images/')) {
            Storage::disk('public')->delete(substr($imageUrl, strlen('storage/')));
        }
    }
}
