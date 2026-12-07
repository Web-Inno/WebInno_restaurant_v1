@props([
    'menu',
    'placeholderImage' => '',
])

@include('client.partials.menu-card', [
    'menu' => $menu,
    'placeholderImage' => $placeholderImage,
])
