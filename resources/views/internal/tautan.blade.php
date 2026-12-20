<a href="{{ route($item[0], $item[3] ?? []) }}" title="{{ $item[2] }}" aria-label="{{ $item[2] }}"
    @if(request()->routeIs($item[0]) && ($admin || (request('status') === 'selesai') === isset($item[3]))) aria-current="page" @endif>
    <x-ikon :nama="$item[1]"/><span>{{ $item[2] }}</span>
</a>
