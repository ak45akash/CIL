@php
    $settings = app(\App\Support\SiteSettings::class);
    $details = array_filter([
        'Email' => $settings->get('contact_email'),
        'Phone' => $settings->get('contact_phone'),
        'WhatsApp' => $settings->get('contact_whatsapp'),
        'Hours' => $settings->get('contact_hours'),
    ]);
    $address = $settings->get('contact_address');
    $mapUrl = $settings->get('map_url');
@endphp
<section id="enquiry" class="container-site scroll-mt-24 py-16 sm:py-24">
    <div class="grid gap-14 lg:grid-cols-5">
        <div class="lg:col-span-2" data-reveal>
            <p class="eyebrow">Get in touch</p>
            <div class="hairline mt-3"></div>
            <h2 class="mt-4 text-3xl">Send us a message</h2>
            <p class="mt-4 text-muted">We use your details only to reply to your enquiry.</p>

            @if ($details || $address)
                <dl class="mt-10 space-y-5 text-sm">
                    @foreach ($details as $label => $value)
                        <div>
                            <dt class="font-medium text-ink">{{ $label }}</dt>
                            <dd class="mt-1">
                                @switch($label)
                                    @case('Email') <a class="link" href="mailto:{{ $value }}">{{ $value }}</a> @break
                                    @case('Phone') <a class="link" href="tel:{{ preg_replace('/[^+\d]/', '', $value) }}">{{ $value }}</a> @break
                                    @case('WhatsApp') <a class="link" href="https://wa.me/{{ preg_replace('/\D/', '', $value) }}" target="_blank" rel="noopener noreferrer">{{ $value }}</a> @break
                                    @default <span class="text-muted">{{ $value }}</span>
                                @endswitch
                            </dd>
                        </div>
                    @endforeach
                    @if ($address)
                        <div>
                            <dt class="font-medium text-ink">Address</dt>
                            <dd class="mt-1 whitespace-pre-line text-muted">{{ $address }}</dd>
                            @if ($mapUrl && str_starts_with($mapUrl, 'https://'))
                                <dd class="mt-2"><a class="link" href="{{ $mapUrl }}" target="_blank" rel="noopener noreferrer">Open in Maps</a></dd>
                            @endif
                        </div>
                    @endif
                </dl>
            @else
                <x-ui.pending-content class="mt-8">contact details (add them in Site settings)</x-ui.pending-content>
            @endif
        </div>

        <div class="lg:col-span-3" data-reveal>
            @if (session('enquiry_sent'))
                <x-ui.alert tone="success" title="Thank you, your message has been sent.">We'll get back to you as soon as we can.</x-ui.alert>
            @else
                @if ($errors->any())
                    <x-ui.alert tone="danger" title="Please check the highlighted fields." class="mb-6" />
                @endif
                <form method="post" action="{{ route('contact.store') }}#enquiry" class="grid gap-6 sm:grid-cols-2" novalidate>
                    @csrf
                    <input type="hidden" name="form_token" value="{{ \App\Http\Controllers\ContactController::formToken() }}">
                    {{-- Honeypot: hidden from people, filled in by bots. --}}
                    <div class="absolute -left-[9999px]" aria-hidden="true">
                        <label for="website">Leave this field empty</label>
                        <input type="text" name="website" id="website" tabindex="-1" autocomplete="off">
                    </div>

                    <x-ui.field label="Your name" for="name" required>
                        <x-ui.input name="name" autocomplete="name" required maxlength="120" />
                    </x-ui.field>
                    <x-ui.field label="Email" for="email" required>
                        <x-ui.input name="email" type="email" autocomplete="email" required maxlength="191" />
                    </x-ui.field>
                    <x-ui.field label="Phone" for="phone" hint="Optional">
                        <x-ui.input name="phone" type="tel" autocomplete="tel" maxlength="40" />
                    </x-ui.field>
                    <x-ui.field label="Company / store" for="company" hint="Optional">
                        <x-ui.input name="company" autocomplete="organization" maxlength="150" />
                    </x-ui.field>
                    <x-ui.field label="Subject" for="topic" required class="sm:col-span-2">
                        <select name="topic" id="topic" required @if ($errors->has('topic')) aria-invalid="true" aria-describedby="topic-error" @endif
                            class="block h-11 w-full rounded-sm border bg-paper px-3 text-base text-ink focus:border-gold focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-0 focus-visible:outline-gold {{ $errors->has('topic') ? 'border-danger' : 'border-line' }}">
                            <option value="">Choose a subject…</option>
                            @foreach (\App\Models\Site\Enquiry::TOPICS as $value => $label)
                                <option value="{{ $value }}" @selected(old('topic') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </x-ui.field>
                    <x-ui.field label="Message" for="message" required class="sm:col-span-2">
                        <x-ui.textarea name="message" rows="6" required maxlength="5000" />
                    </x-ui.field>
                    <div class="sm:col-span-2">
                        <x-ui.button type="submit" size="lg">Send message</x-ui.button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</section>
