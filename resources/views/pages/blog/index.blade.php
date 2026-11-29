@php
    $page = $posts->currentPage();
    $pageTitle = $heading.($page > 1 ? " — page {$page}" : '');
@endphp
<x-layouts.site :title="$pageTitle" :description="$intro ?: 'News, guides and insights on diamonds, gemstones and jewellery from CIL India.'"
    :noindex="$noindex ?? false" :canonical="$posts->url($page)">
    <section class="border-b border-line bg-ivory">
        <div class="container-site py-14 sm:py-20">
            <x-ui.section-heading eyebrow="Journal" :title="$heading" :level="1">{{ $intro }}</x-ui.section-heading>

            @if ($categories->isNotEmpty())
                <nav aria-label="Blog categories" class="mt-8">
                    <ul class="flex flex-wrap gap-2 text-sm">
                        <li><a href="{{ route('blog.index') }}" @class(['inline-block rounded-full border px-4 py-1.5 transition-colors', 'border-gold bg-gold text-paper' => ! isset($activeCategory) && request()->routeIs('blog.index'), 'border-line bg-paper hover:border-gold' => isset($activeCategory) || ! request()->routeIs('blog.index')]) @if(! isset($activeCategory) && request()->routeIs('blog.index')) aria-current="page" @endif>All</a></li>
                        @foreach ($categories as $category)
                            @php $isActive = isset($activeCategory) && $activeCategory->is($category); @endphp
                            <li><a href="{{ route('blog.category', $category) }}" @class(['inline-block rounded-full border px-4 py-1.5 transition-colors', 'border-gold bg-gold text-paper' => $isActive, 'border-line bg-paper hover:border-gold' => ! $isActive]) @if($isActive) aria-current="page" @endif>{{ $category->name }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            @endif
        </div>
    </section>

    <section class="container-site py-14">
        @if ($posts->isEmpty())
            <x-ui.alert title="No articles yet">New articles will appear here soon.</x-ui.alert>
        @else
            <div class="grid gap-x-8 gap-y-14 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($posts as $post)
                    <x-blog.card :post="$post" />
                @endforeach
            </div>
            <x-ui.pagination :paginator="$posts" class="mt-16" />
        @endif
    </section>
</x-layouts.site>
