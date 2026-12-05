@props(['category'])
<aside>
    <div class="">logo</div>
    <div class="">X</div>

    <div class="">
        <ul>
            @foreach ($category as $item)
                <li>
                    <a href="{{ route('category.show', $item->id) }}">{{ $item->name }}</a>
                </li>
            @endforeach
        </ul>
    </div>
</aside>