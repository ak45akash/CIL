@props(['post', 'headingLevel' => 2])
<article {{ $attributes->class('group relative flex flex-col') }}>
    <div class="aspect-[3/2] overflow-hidden rounded-sm bg-ivory">
        @if ($post->featuredMedia)
            <x-media.image :media="$post->featuredMedia" sizes="(min-width: 1024px) 24rem, (min-width: 640px) 50vw, 100vw"
                class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.02]" />
        @else
            <div class="flex h-full items-center justify-center">
                <img src="{{ asset('images/brand/cil-mark-512.png') }}" alt="" class="h-16 w-16 opacity-30">
            </div>
        @endif
    </div>
    <div class="mt-5 flex items-center gap-3 text-xs text-muted">
        <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('j M Y') }}</time>
        @if ($post->categories->isNotEmpty())
            <span aria-hidden="true" class="h-3 w-px bg-line"></span>
            <span class="font-semibold uppercase tracking-(--tracking-eyebrow) text-gold">{{ $post->categories->first()->name }}</span>
        @endif
    </div>
    <h{{ $headingLevel }} class="mt-2 text-xl leading-snug">
        <a href="{{ $post->url() }}" class="after:absolute after:inset-0 hover:text-gold-deep focus-visible:outline-none">{{ $post->title }}</a>
    </h{{ $headingLevel }}>
    <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-muted">{{ $post->summary() }}</p>
</article>
