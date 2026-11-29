@php
    /** @var \App\Models\Blog\BlogPost $post */
    $schema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'BlogPosting',
        'headline' => $post->title,
        'description' => $post->metaDescription(),
        'datePublished' => $post->published_at?->toIso8601String(),
        'dateModified' => $post->updated_at?->toIso8601String(),
        'mainEntityOfPage' => $post->canonicalUrl(),
        'image' => $post->socialImage()?->publicUrl($post->socialImage()->bestDerivative(1200)?->variant ?? 'original'),
        'author' => $post->author ? ['@type' => 'Person', 'name' => $post->author->name] : null,
        'publisher' => ['@type' => 'Organization', 'name' => config('app.name'), 'logo' => ['@type' => 'ImageObject', 'url' => asset('images/brand/cil-logo.png')]],
    ]);
@endphp
<x-layouts.site :full-title="$post->metaTitle().' | '.config('app.name')" :description="$post->metaDescription()"
    :canonical="$post->canonicalUrl()" :noindex="$preview || $post->noindex" og-type="article" :og-image="$post->socialImage()">
    <x-slot:head>
        @if ($post->published_at)
            <meta property="article:published_time" content="{{ $post->published_at->toIso8601String() }}">
        @endif
        <meta property="article:modified_time" content="{{ $post->updated_at->toIso8601String() }}">
        @unless ($preview)
            <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
        @endunless
    </x-slot:head>

    @if ($preview)
        <div class="sticky top-18 z-30 border-b border-warning/30 bg-warning-soft">
            <p class="container-site py-2.5 text-sm font-medium text-warning">
                Preview: {{ $post->state()->label() }}{{ $post->trashed() ? ' (deleted)' : '' }}. Only signed-in staff can see this page.
            </p>
        </div>
    @endif

    <article>
        <header class="container-site pt-14 sm:pt-20">
            <div class="mx-auto max-w-3xl text-center">
                @if ($post->categories->isNotEmpty())
                    <p class="eyebrow">
                        @foreach ($post->categories as $category)
                            <a href="{{ route('blog.category', $category) }}" class="hover:text-gold-deep">{{ $category->name }}</a>@if (! $loop->last)<span aria-hidden="true"> · </span>@endif
                        @endforeach
                    </p>
                    <div class="hairline mx-auto mt-3"></div>
                @endif
                <h1 class="mt-6 text-4xl leading-tight sm:text-5xl">{{ $post->title }}</h1>
                <p class="mt-6 flex flex-wrap items-center justify-center gap-x-3 gap-y-1 text-sm text-muted">
                    @if ($post->author)<span>{{ $post->author->name }}</span><span aria-hidden="true" class="h-3 w-px bg-line"></span>@endif
                    @if ($post->published_at)<time datetime="{{ $post->published_at->toIso8601String() }}">{{ $post->published_at->format('j F Y') }}</time><span aria-hidden="true" class="h-3 w-px bg-line"></span>@endif
                    <span>{{ $post->reading_minutes }} min read</span>
                </p>
            </div>
        </header>

        @if ($post->featuredMedia)
            <figure class="container-site mt-12">
                <x-media.image :media="$post->featuredMedia" :eager="true" sizes="(min-width: 1216px) 72rem, 100vw"
                    class="mx-auto h-auto max-h-[38rem] w-full rounded-sm object-cover" />
                @if ($post->featuredMedia->caption)
                    <figcaption class="mt-3 text-center text-sm text-muted">{{ $post->featuredMedia->caption }}</figcaption>
                @endif
            </figure>
        @endif

        <div class="container-site py-14">
            <div class="article-body mx-auto max-w-[46rem]">
                {!! $post->html() !!}
            </div>

            @if ($post->tags->isNotEmpty())
                <div class="mx-auto mt-12 flex max-w-[46rem] flex-wrap items-center gap-2 border-t border-line pt-6">
                    <span class="text-sm text-muted">Tags:</span>
                    @foreach ($post->tags as $tag)
                        <a href="{{ route('blog.tag', $tag) }}" class="rounded-full border border-line px-3 py-1 text-xs hover:border-gold">{{ $tag->name }}</a>
                    @endforeach
                </div>
            @endif
        </div>
    </article>

    @if ($related->isNotEmpty())
        <section aria-labelledby="related-heading" class="border-t border-line bg-ivory">
            <div class="container-site py-16">
                <h2 id="related-heading" class="text-2xl">Related articles</h2>
                <div class="mt-8 grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($related as $item)
                        <x-blog.card :post="$item" :heading-level="3" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-layouts.site>
