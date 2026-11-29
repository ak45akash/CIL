@php
    $body = $data['body'] ?? null;
    $body = is_string($body) ? json_decode($body, true) : $body;
@endphp
<section class="container-site py-16 sm:py-20">
    <div class="mx-auto max-w-[46rem]">
        @if (filled($data['heading'] ?? null))
            <h2 class="mb-8 text-3xl leading-tight sm:text-4xl" data-reveal>{{ $data['heading'] }}</h2>
        @endif
        <div class="article-body" data-reveal>{!! \App\Support\Blog\BlogContent::html(is_array($body) ? $body : null) !!}</div>
    </div>
</section>
