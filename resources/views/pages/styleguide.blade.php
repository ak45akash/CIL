<x-layouts.site title="Style guide" :noindex="true">
    <div class="container-site space-y-20 py-16">
        <x-ui.section-heading eyebrow="Design system" title="CIL India style guide" :level="1">
            Tokens and components for the public site. Local/staging only.
        </x-ui.section-heading>

        <section aria-labelledby="sg-colour" class="space-y-6">
            <h2 id="sg-colour" class="text-2xl">Colour</h2>
            <ul class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                @foreach ([
                    ['Primary Gold', 'bg-gold', '#8B6105', 'Accents, CTA fill, gold text on white'],
                    ['Gold Highlight', 'bg-gold-highlight', '#C49A3A', 'Hairlines; gold text on dark only'],
                    ['Deep Gold', 'bg-gold-deep', '#6F4D04', 'Small gold text, hover'],
                    ['Pure Black', 'bg-ink', '#000000', 'Headings, logo'],
                    ['Charcoal', 'bg-charcoal', '#171717', 'Dark sections, footer'],
                    ['White', 'bg-paper', '#FFFFFF', 'Page background'],
                    ['Warm Off-white', 'bg-ivory', '#F7F6F2', 'Alternate sections'],
                    ['Light Border', 'bg-line', '#E5E1D8', 'Dividers, inputs'],
                ] as [$name, $class, $hex, $use])
                    <li class="overflow-hidden rounded-sm border border-line">
                        <div class="{{ $class }} h-20"></div>
                        <div class="p-3 text-sm">
                            <p class="font-medium text-ink">{{ $name }}</p>
                            <p class="font-mono text-xs text-muted">{{ $hex }}</p>
                            <p class="mt-1 text-xs text-muted">{{ $use }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>

        <section aria-labelledby="sg-type" class="space-y-4">
            <h2 id="sg-type" class="text-2xl">Typography</h2>
            <p class="font-display text-5xl text-ink">Playfair Display — headings</p>
            <p class="text-lg">Inter — body copy. Reports and certifications are issued after careful examination of each stone and piece of jewellery.</p>
            <p class="text-sm text-muted">Muted supporting text, 7.4:1 on white.</p>
            <p><a href="#" class="link">Inline link with gold underline</a></p>
        </section>

        <section aria-labelledby="sg-buttons" class="space-y-6">
            <h2 id="sg-buttons" class="text-2xl">Buttons</h2>
            <div class="flex flex-wrap items-center gap-3">
                <x-ui.button>Primary</x-ui.button>
                <x-ui.button variant="secondary">Secondary</x-ui.button>
                <x-ui.button variant="ghost">Ghost</x-ui.button>
                <x-ui.button disabled>Disabled</x-ui.button>
                <x-ui.button size="sm">Small</x-ui.button>
                <x-ui.button size="lg">Large</x-ui.button>
            </div>
            <div class="surface-dark flex flex-wrap items-center gap-3 rounded-sm bg-charcoal p-6">
                <x-ui.button>Primary on dark</x-ui.button>
                <x-ui.button variant="inverse">Inverse</x-ui.button>
                <a href="#" class="link text-sm">Link on dark</a>
            </div>
        </section>

        <section aria-labelledby="sg-forms" class="space-y-6">
            <h2 id="sg-forms" class="text-2xl">Forms</h2>
            <div class="grid max-w-3xl gap-6 sm:grid-cols-2">
                <x-ui.field label="Full name" for="sg-name" required hint="As you'd like us to address you.">
                    <x-ui.input name="sg-name" autocomplete="name" />
                </x-ui.field>
                <x-ui.field label="Email" for="sg-email" required error="Enter a valid email address.">
                    <x-ui.input name="sg-email" type="email" value="not-an-email" :has-error="true" />
                </x-ui.field>
                <x-ui.field label="Disabled" for="sg-disabled">
                    <x-ui.input name="sg-disabled" value="Read only" disabled />
                </x-ui.field>
                <x-ui.field label="Message" for="sg-message" class="sm:col-span-2">
                    <x-ui.textarea name="sg-message" rows="3" />
                </x-ui.field>
            </div>
        </section>

        <section aria-labelledby="sg-status" class="space-y-6">
            <h2 id="sg-status" class="text-2xl">Status</h2>
            <div class="flex flex-wrap gap-2">
                <x-ui.badge>Draft</x-ui.badge>
                <x-ui.badge tone="gold">Featured</x-ui.badge>
                <x-ui.badge tone="success">Published</x-ui.badge>
                <x-ui.badge tone="warning">Scheduled</x-ui.badge>
                <x-ui.badge tone="danger">Failed</x-ui.badge>
                <x-ui.badge tone="dark">Archived</x-ui.badge>
            </div>
            <div class="grid max-w-3xl gap-3">
                <x-ui.alert title="No matching public record found">Check the code and try again, or contact CIL India.</x-ui.alert>
                <x-ui.alert tone="success">Your enquiry has been sent.</x-ui.alert>
                <x-ui.alert tone="danger" title="Please fix 2 errors below." />
            </div>
        </section>

        <section aria-labelledby="sg-table" class="space-y-6">
            <h2 id="sg-table" class="text-2xl">Record details table</h2>
            <p class="text-sm text-muted">Sample values from the reference screenshot. Empty fields are hidden.</p>
            <x-ui.details-table class="max-w-xl" caption="Product Details" :rows="[
                ['label' => 'Article', 'value' => 'Ring'],
                ['label' => 'Certification ID', 'value' => '2022072501', 'highlight' => true],
                ['label' => 'Certification Lab', 'value' => 'CIL INDIA'],
                ['label' => 'Metal', 'value' => 'Gold'],
                ['label' => 'Gross Weight', 'value' => '4.300 g'],
                ['label' => 'Carat Weight', 'value' => '0.85'],
                ['label' => 'Karat', 'value' => '14'],
                ['label' => 'Color', 'value' => 'I – J'],
                ['label' => 'Clarity', 'value' => 'SI'],
                ['label' => 'Shape', 'value' => 'Round'],
                ['label' => 'Polish', 'value' => null],
            ]" />
        </section>

        <section aria-labelledby="sg-cards" class="space-y-6">
            <h2 id="sg-cards" class="text-2xl">Cards</h2>
            <div class="grid gap-4 md:grid-cols-3">
                <x-ui.card><p class="eyebrow">Light</p><h3 class="mt-3 text-xl">Diamond reports</h3><p class="mt-2 text-sm text-muted">Card on white.</p></x-ui.card>
                <x-ui.card tone="ivory"><p class="eyebrow">Ivory</p><h3 class="mt-3 text-xl">Jewellery identification</h3><p class="mt-2 text-sm text-muted">Card on off-white.</p></x-ui.card>
                <x-ui.card tone="dark"><p class="eyebrow">Dark</p><h3 class="mt-3 text-xl text-paper">Videography</h3><p class="mt-2 text-sm">Card on charcoal.</p></x-ui.card>
            </div>
        </section>
    </div>
</x-layouts.site>
