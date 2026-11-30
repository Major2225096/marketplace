<x-layouts.store title="Photo credits">
    <div class="mx-auto max-w-5xl px-4 py-14 sm:px-6">
        <h1 class="font-display text-4xl font-semibold">Photo credits</h1>
        <p class="mt-3 max-w-2xl text-stone-600">
            Product and studio photographs are public-domain (CC0) images found through
            <a href="https://openverse.org" class="link" target="_blank" rel="noopener">Openverse</a>,
            from StockSnap, Rawpixel and the WordPress Photo Directory. CC0 doesn't require attribution, but we credit the photographers anyway.
            The makers, products and orders on this site are fictional.
        </p>
        <div class="card mt-8 overflow-x-auto p-0">
            <table class="table">
                <thead><tr><th>Image</th><th>Title</th><th>Photographer</th><th>Source</th><th>License</th></tr></thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach ($credits as $c)
                        <tr>
                            <td><img src="{{ asset($c['file']) }}" alt="" class="size-12 rounded-lg object-cover" loading="lazy"></td>
                            <td class="max-w-xs truncate">{{ $c['title'] ?: 'Untitled' }}</td>
                            <td>{{ $c['creator'] ?: 'Unknown' }}</td>
                            <td><a href="{{ $c['landing'] }}" class="link" target="_blank" rel="noopener">{{ $c['source'] }}</a></td>
                            <td><a href="{{ $c['license_url'] }}" class="link" target="_blank" rel="noopener">{{ strtoupper($c['license']) }}</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.store>
