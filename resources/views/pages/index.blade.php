@include('client.menu-app', [
    'menus' => $menus,
    'categories' => $categories ?? null,
    'activeCategory' => $category ?? 'all',
])
