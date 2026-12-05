<x-guest-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">
                    <h1 class="mb-6 text-2xl font-semibold">Menu</h1>

                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @forelse ($menus as $menu)
                            <article class="rounded-lg border p-4">
                                <h2 class="font-semibold">{{ $menu->name }}</h2>
                                @if ($menu->description)
                                    <p class="mt-1 text-sm text-gray-600">{{ $menu->description }}</p>
                                @endif
                                <p class="mt-3 font-medium">{{ number_format((float) $menu->price, 2) }}</p>
                            </article>
                        @empty
                            <p class="text-gray-600">No menu items are available.</p>
                        @endforelse
                    </div>

                    <div class="mt-6">{{ $menus->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</x-guest-layout>
