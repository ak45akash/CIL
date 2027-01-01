<?php

namespace Database\Seeders;

use App\Actions\Media\StoreMediaFile;
use App\Enums\BlogPostStatus;
use App\Models\Blog\BlogCategory;
use App\Models\Blog\BlogPost;
use App\Models\Media\MediaFile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Fifty SEO articles scheduled one per week: every Wednesday at 14:00
 * Asia/Kolkata from 6 January 2027 (the first Wednesday after 1 January
 * 2027), so the fiftieth lands on 15 December 2027. "Scheduled" is the
 * existing system — status published with a future published_at, visible
 * in Admin → Blog with the Status filter set to Scheduled and its publish
 * date; each post goes live on its own when the date arrives.
 *
 * Every post has a hero image and one relevant in-article image (the
 * licence-safe generated diamond / gemstone / laboratory pictures already
 * used on the site, reused from the media library instead of duplicated),
 * proper English SEO copy with internal links, and real length.
 * Idempotent: existing slugs are left exactly as staff have them, and the
 * five published / five draft posts from BlogPosts2027Seeder are untouched.
 */
class BlogScheduled2027Seeder extends Seeder
{
    public function run(): void
    {
        $author = User::query()->orderBy('id')->first();

        if (! $author) {
            return;
        }

        $first = Carbon::create(2027, 1, 6, 14, 0, 0, 'Asia/Kolkata');
        $media = [];

        foreach (self::posts() as $index => $post) {
            if (BlogPost::withTrashed()->where('slug', $post['slug'])->exists()) {
                continue;
            }

            $category = BlogCategory::firstOrCreate(
                ['slug' => $post['category_slug']],
                ['name' => $post['category']],
            );

            $hero = $media[$post['hero']] ??= $this->image($author, $post['hero'], $post['hero_alt']);
            $inline = $media[$post['inline']] ??= $this->image($author, $post['inline'], $post['inline_alt']);

            $created = new BlogPost;
            $created->forceFill([
                'title' => $post['title'],
                'slug' => $post['slug'],
                'excerpt' => $post['excerpt'],
                'body' => self::doc($post, $inline),
                'author_id' => $author->id,
                'featured_media_id' => $hero?->id,
                'seo_title' => $post['seo_title'],
                'meta_description' => $post['meta_description'],
                'status' => BlogPostStatus::Published,
                'published_at' => $first->copy()->addWeeks($index),
            ])->save();

            $created->categories()->syncWithoutDetaching([$category->id]);
        }
    }

    /** Reuse the library copy of a site picture; import it once if absent. */
    private function image(User $actor, string $file, string $alt): ?MediaFile
    {
        $existing = MediaFile::query()
            ->where('original_filename', $file)
            ->where('is_public', true)
            ->orderBy('id')
            ->first();

        if ($existing) {
            return $existing;
        }

        $path = public_path('images/v4/'.$file);

        if (! is_file($path)) {
            return null;
        }

        return app(StoreMediaFile::class)->handle($actor, $path, $file, [
            'title' => $alt,
            'alt_text' => $alt,
            'is_public' => true,
        ], allowDuplicate: true);
    }

    /** Build the TipTap document: intro, sections, inline image, checklist, closing with internal links. */
    private static function doc(array $post, ?MediaFile $inline): array
    {
        $content = [];
        $para = function (mixed $text) use (&$content) {
            $segments = is_array($text) ? $text : [[$text, null]];
            $content[] = ['type' => 'paragraph', 'content' => array_map(
                fn (array $segment) => array_filter([
                    'type' => 'text',
                    'text' => $segment[0],
                    'marks' => ($segment[1] ?? null)
                        ? [['type' => 'link', 'attrs' => ['href' => $segment[1]]]]
                        : null,
                ], fn ($value) => $value !== null),
                $segments,
            )];
        };
        $heading = function (string $text) use (&$content) {
            $content[] = ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => $text]]];
        };

        foreach ($post['intro'] as $text) {
            $para($text);
        }

        foreach ($post['sections'] as $i => [$title, $detail, $extra]) {
            $heading($title);
            $para($detail);
            $para($extra);
            if ($i === 0 && $inline) {
                $content[] = [
                    'type' => 'customBlock',
                    'attrs' => [
                        'id' => 'library-image',
                        'config' => [
                            'media_id' => $inline->id,
                            'alt' => $post['inline_alt'],
                            'caption' => $post['caption'],
                            'width' => 'wide',
                        ],
                    ],
                ];
            }
        }

        $heading('A short checklist before you decide');
        $content[] = ['type' => 'bulletList', 'content' => array_map(
            fn (string $item) => ['type' => 'listItem', 'content' => [
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $item]]],
            ]],
            $post['checks'],
        )];

        $heading('Where CIL India fits in');
        foreach ($post['closing'] as $text) {
            $para($text);
        }

        return ['type' => 'doc', 'content' => $content];
    }

    private static function posts(): array
    {
        return json_decode(self::DATA, true, flags: JSON_THROW_ON_ERROR);
    }

    private const DATA = <<<'JSON'
[
    {
        "title": "Diamond Cut Explained: Why Sparkle Starts With Proportions",
        "slug": "diamond-cut-explained-why-sparkle-starts-with-proportions",
        "category": "Diamond Guide",
        "category_slug": "diamond-guide",
        "focus": "diamond cut and light performance",
        "hero": "hero-diamond.webp",
        "inline": "lab-grading.webp",
        "hero_alt": "A loose diamond held in tweezers under laboratory light",
        "inline_alt": "A gemologist examining a diamond with a loupe in the laboratory",
        "caption": "Independent laboratory checking turns claims about diamond cut and light performance into a record you can verify.",
        "sections": [
            [
                "Cut is not the shape",
                "Shape describes the outline you see from above, while cut describes how well the facets are arranged to return light to your eye. Two round diamonds of the same weight can look very different if one is cut too deep or too shallow.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "What good light return looks like",
                "A well-cut diamond shows bright flashes across the face when it moves, rather than a dark centre or a glassy window. Shop lighting can flatter almost any stone, so judge sparkle in softer light as well before deciding.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Reading cut on a report",
                "The cut grade summarises proportions, polish and symmetry together. Read it alongside the measurements, because a grade alone does not tell you whether the stone faces up large or small for its weight.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Balancing cut with budget",
                "Protecting cut usually gives more visible beauty than chasing extra carat weight. A slightly smaller, lively stone often looks better on the hand than a heavier stone that returns little light.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ]
        ],
        "checks": [
            "Compare stones away from spotlights",
            "Read cut grade with measurements",
            "Check face-up size, not weight alone",
            "Match the report number to the stone"
        ],
        "intro": [
            "Buying jewellery is easier when diamond cut and light performance is understood in plain words rather than sales language. This guide explains what to look at, what to ask, and how a laboratory record helps you decide with confidence.",
            "This article focuses on diamond cut and light performance, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to diamond cut and light performance: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to diamond cut and light performance: what to check, what to ask, and how laboratory certification and online verification protect…",
        "seo_title": "Diamond Cut Explained: Why Sparkle Starts With Proportions | CIL India"
    },
    {
        "title": "Diamond Colour Grades: How White Is White Enough?",
        "slug": "diamond-colour-grades-how-white-is-white-enough",
        "category": "Diamond Guide",
        "category_slug": "diamond-guide",
        "focus": "diamond colour grading",
        "hero": "hero-diamond.webp",
        "inline": "lab-grading.webp",
        "hero_alt": "A loose diamond held in tweezers under laboratory light",
        "inline_alt": "A gemologist examining a diamond with a loupe in the laboratory",
        "caption": "Independent laboratory checking turns claims about diamond colour grading into a record you can verify.",
        "sections": [
            [
                "What the colour scale measures",
                "Colour grading looks for the absence of body colour in a white diamond, judged against master stones under controlled light. The differences between neighbouring grades are subtle and are hardest to see once a stone is set.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Metal colour changes the answer",
                "A warm yellow gold setting hides slight warmth in a diamond, while white gold and platinum show it more. Choose the colour grade with the final metal in mind rather than treating every setting the same.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Size makes colour easier to see",
                "Larger diamonds show body colour more readily than small ones, especially from the side. If you are buying a bigger centre stone, view it from the side profile as well as from the top.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Paying for what you can see",
                "The best value is often the grade that looks white in the chosen setting, not the highest grade on paper. A report lets you make that choice deliberately instead of paying for differences nobody can see.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ]
        ],
        "checks": [
            "View the stone from the side",
            "Consider the setting metal",
            "Compare neighbouring grades together",
            "Keep the report with the invoice"
        ],
        "intro": [
            "Most confusion around diamond colour grading disappears once the basics are separated from marketing. Below is a practical explanation for buyers and jewellers, written so it can be used at the counter.",
            "This article focuses on diamond colour grading, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to diamond colour grading: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to diamond colour grading: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "Diamond Colour Grades: How White Is White Enough? | CIL India"
    },
    {
        "title": "Diamond Clarity: Inclusions, Blemishes and Eye-Clean Stones",
        "slug": "diamond-clarity-inclusions-blemishes-and-eye-clean-stones",
        "category": "Diamond Guide",
        "category_slug": "diamond-guide",
        "focus": "diamond clarity and inclusions",
        "hero": "hero-diamond.webp",
        "inline": "lab-grading.webp",
        "hero_alt": "A diamond checked closely under laboratory light",
        "inline_alt": "A gemologist grading a stone in the CIL India laboratory",
        "caption": "Independent laboratory checking turns claims about diamond clarity and inclusions into a record you can verify.",
        "sections": [
            [
                "Inclusions live inside the stone",
                "Inclusions are internal features such as crystals, feathers or clouds that formed as the diamond grew. Their size, position and visibility matter more than their mere presence, which is why grading looks at the whole picture.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Blemishes sit on the surface",
                "Blemishes are surface marks such as scratches or extra facets. Most are minor, but a report records them so the stone you receive is the stone that was examined.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Eye-clean is a practical test",
                "Many buyers simply want no inclusion visible to the unaided eye at normal viewing distance. That point arrives at different grades depending on the stone, so look at the actual diamond, not only the grade letter.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Position can matter more than size",
                "A small dark inclusion under the table can be more noticeable than a larger pale one near the edge, where a claw may cover it. A clarity plot on the report shows where features sit.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ]
        ],
        "checks": [
            "Ask whether the stone is eye-clean",
            "Check inclusion position on the plot",
            "View without magnification too",
            "Confirm the report matches the stone"
        ],
        "intro": [
            "Whether you are buying your first piece or checking family jewellery, diamond clarity and inclusions deserves a calm look before money changes hands. Here is what matters, and what can safely be ignored.",
            "This article focuses on diamond clarity and inclusions, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to diamond clarity and inclusions: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to diamond clarity and inclusions: what to check, what to ask, and how laboratory certification and online verification protect your…",
        "seo_title": "Diamond Clarity: Inclusions, Blemishes and Eye-Clean Stones"
    },
    {
        "title": "Carat Weight vs Face-Up Size: Why Heavier Is Not Always Bigger",
        "slug": "carat-weight-vs-face-up-size-why-heavier-is-not-always-bigger",
        "category": "Diamond Guide",
        "category_slug": "diamond-guide",
        "focus": "carat weight and face-up size",
        "hero": "hero-diamond.webp",
        "inline": "lab-grading.webp",
        "hero_alt": "A loose diamond held in tweezers under laboratory light",
        "inline_alt": "A gemologist examining a diamond with a loupe in the laboratory",
        "caption": "Independent laboratory checking turns claims about carat weight and face-up size into a record you can verify.",
        "sections": [
            [
                "Carat is weight, not width",
                "One carat is a unit of weight, so two diamonds of equal carat can spread differently across the finger. Depth hidden below the girdle adds weight without adding visible size.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Measurements tell the real story",
                "The millimetre measurements on a report show how large a stone will actually look. Compare those numbers, not just the carat figure, when choosing between stones.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Shape changes spread",
                "Elongated shapes such as oval, marquise and pear often face up larger for their weight than a round of the same carat. That can be good value if you like the outline.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Magic sizes and price jumps",
                "Prices often jump at round weights such as half a carat or one carat. A stone just below those points can look nearly identical while costing noticeably less.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ]
        ],
        "checks": [
            "Compare millimetre measurements",
            "Check depth percentage",
            "Consider elongated shapes",
            "Look just below magic sizes"
        ],
        "intro": [
            "Buying jewellery is easier when carat weight and face-up size is understood in plain words rather than sales language. This guide explains what to look at, what to ask, and how a laboratory record helps you decide with confidence.",
            "This article focuses on carat weight and face-up size, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to carat weight and face-up size: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to carat weight and face-up size: what to check, what to ask, and how laboratory certification and online verification protect your…",
        "seo_title": "Carat Weight vs Face-Up Size: Why Heavier Is Not Always Bigger"
    },
    {
        "title": "Choosing a Diamond Shape: Round, Oval, Cushion and More",
        "slug": "choosing-a-diamond-shape-round-oval-cushion-and-more",
        "category": "Diamond Guide",
        "category_slug": "diamond-guide",
        "focus": "diamond shapes",
        "hero": "hero-diamond.webp",
        "inline": "lab-grading.webp",
        "hero_alt": "A loose diamond held in tweezers under laboratory light",
        "inline_alt": "A gemologist examining a diamond with a loupe in the laboratory",
        "caption": "Independent laboratory checking turns claims about diamond shapes into a record you can verify.",
        "sections": [
            [
                "Start with the hand and the setting",
                "Shape is personal: elongated outlines lengthen the finger, while round and cushion shapes give a classic, balanced look. Try shapes on the hand where possible, because photographs distort scale.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Sparkle differs by shape",
                "Round brilliants are cut for maximum light return, while step cuts such as emerald and asscher show calm, mirror-like flashes. Neither is better; they simply suit different tastes.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Bow-tie and windowing",
                "Oval, pear and marquise stones can show a dark bow-tie across the centre, and shallow stones can show a window where light passes straight through. Move the stone and watch for dead areas.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Certification still matters",
                "Whatever the shape, the report records measurements, grades and any treatment or origin findings. Shape choice should never replace checking the paperwork.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ]
        ],
        "checks": [
            "Try shapes on the hand",
            "Move the stone to check sparkle",
            "Watch for bow-tie effects",
            "Verify the report code online"
        ],
        "intro": [
            "Most confusion around diamond shapes disappears once the basics are separated from marketing. Below is a practical explanation for buyers and jewellers, written so it can be used at the counter.",
            "This article focuses on diamond shapes, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to diamond shapes: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to diamond shapes: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "Choosing a Diamond Shape: Round, Oval, Cushion and More | CIL India"
    },
    {
        "title": "Round vs Oval Diamonds: A Practical Comparison",
        "slug": "round-vs-oval-diamonds-a-practical-comparison",
        "category": "Diamond Guide",
        "category_slug": "diamond-guide",
        "focus": "round and oval diamonds",
        "hero": "lab-grading.webp",
        "inline": "hero-diamond.webp",
        "hero_alt": "A gemologist examining a diamond with a loupe in the laboratory",
        "inline_alt": "A loose diamond held in tweezers under laboratory light",
        "caption": "Independent laboratory checking turns claims about round and oval diamonds into a record you can verify.",
        "sections": [
            [
                "Light performance",
                "A well-cut round diamond is the benchmark for brilliance and fire. An oval can sparkle beautifully too, but its quality depends heavily on how the cutter handled the elongated outline.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Face-up size",
                "Ovals usually look larger than rounds of the same carat weight because their length spreads across the finger. Buyers who want presence often get it more cheaply with an oval.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Colour and clarity visibility",
                "Ovals can show colour more at the ends and inclusions more across the open centre. Choosing colour and clarity with that in mind avoids surprises after setting.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Setting and wear",
                "Oval stones need claws that protect the pointed ends, and the ring should sit so the length follows the finger. Discuss setting design before the stone is finalised.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ]
        ],
        "checks": [
            "Check the oval for bow-tie",
            "Protect the pointed ends",
            "Compare face-up measurements",
            "Match report to stone"
        ],
        "intro": [
            "Whether you are buying your first piece or checking family jewellery, round and oval diamonds deserves a calm look before money changes hands. Here is what matters, and what can safely be ignored.",
            "This article focuses on round and oval diamonds, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to round and oval diamonds: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to round and oval diamonds: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "Round vs Oval Diamonds: A Practical Comparison | CIL India"
    },
    {
        "title": "Diamond Fluorescence: Friend, Foe or Neither?",
        "slug": "diamond-fluorescence-friend-foe-or-neither",
        "category": "Diamond Guide",
        "category_slug": "diamond-guide",
        "focus": "diamond fluorescence",
        "hero": "lab-grading.webp",
        "inline": "hero-diamond.webp",
        "hero_alt": "A gemologist grading a stone in the CIL India laboratory",
        "inline_alt": "A diamond checked closely under laboratory light",
        "caption": "Independent laboratory checking turns claims about diamond fluorescence into a record you can verify.",
        "sections": [
            [
                "What fluorescence means",
                "Some diamonds glow, usually blue, under ultraviolet light. It is a natural property recorded on many reports, and it has no effect on how the stone behaves in ordinary indoor light for most buyers.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "When it can help",
                "In a slightly warm diamond, blue fluorescence can make the stone appear whiter in daylight. That can be a quiet advantage if the price reflects the fluorescence grade.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "When to look closer",
                "Very strong fluorescence occasionally makes a stone look hazy in bright sunlight. The answer is simple: view the actual diamond outdoors or near a window before buying.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Price and paperwork",
                "Fluorescence sometimes lowers price even when appearance is unaffected. The report records the strength, so you can judge value with full information.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ]
        ],
        "checks": [
            "Read fluorescence on the report",
            "View the stone in daylight",
            "Check for any haziness",
            "Compare price with similar stones"
        ],
        "intro": [
            "Buying jewellery is easier when diamond fluorescence is understood in plain words rather than sales language. This guide explains what to look at, what to ask, and how a laboratory record helps you decide with confidence.",
            "This article focuses on diamond fluorescence, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to diamond fluorescence: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to diamond fluorescence: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "Diamond Fluorescence: Friend, Foe or Neither? | CIL India"
    },
    {
        "title": "Polish and Symmetry: The Finishing Grades Explained",
        "slug": "polish-and-symmetry-the-finishing-grades-explained",
        "category": "Diamond Guide",
        "category_slug": "diamond-guide",
        "focus": "diamond polish and symmetry",
        "hero": "lab-grading.webp",
        "inline": "hero-diamond.webp",
        "hero_alt": "A gemologist grading a stone in the CIL India laboratory",
        "inline_alt": "A diamond checked closely under laboratory light",
        "caption": "Independent laboratory checking turns claims about diamond polish and symmetry into a record you can verify.",
        "sections": [
            [
                "Polish is surface finish",
                "Polish describes how smoothly the facets were finished. Poor polish can dull the surface and scatter light that should return sharply to the eye.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Symmetry is facet alignment",
                "Symmetry covers how precisely facets meet and mirror each other. Misalignment can disturb the pattern of light and dark areas that gives a diamond its character.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Small grades, visible effects",
                "The difference between excellent and very good finishing is usually subtle, but dropping further can affect sparkle. These grades are part of why two similar-looking reports price differently.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Read them with cut",
                "Cut, polish and symmetry together describe craftsmanship. Judging all three gives a fairer picture than any single grade on its own.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ]
        ],
        "checks": [
            "Check all three finishing grades",
            "Look for crisp facet patterns",
            "Compare stones side by side",
            "Keep the full report"
        ],
        "intro": [
            "Most confusion around diamond polish and symmetry disappears once the basics are separated from marketing. Below is a practical explanation for buyers and jewellers, written so it can be used at the counter.",
            "This article focuses on diamond polish and symmetry, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to diamond polish and symmetry: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to diamond polish and symmetry: what to check, what to ask, and how laboratory certification and online verification protect your…",
        "seo_title": "Polish and Symmetry: The Finishing Grades Explained | CIL India"
    },
    {
        "title": "Diamond Proportions: Table, Depth and Girdle in Plain Words",
        "slug": "diamond-proportions-table-depth-and-girdle-in-plain-words",
        "category": "Diamond Guide",
        "category_slug": "diamond-guide",
        "focus": "diamond proportions",
        "hero": "lab-grading.webp",
        "inline": "hero-diamond.webp",
        "hero_alt": "A gemologist examining a diamond with a loupe in the laboratory",
        "inline_alt": "A loose diamond held in tweezers under laboratory light",
        "caption": "Independent laboratory checking turns claims about diamond proportions into a record you can verify.",
        "sections": [
            [
                "Table percentage",
                "The table is the flat facet on top of the diamond. Its size relative to the whole stone influences the balance between brilliance and fire you see from above.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Total depth",
                "Depth measures how tall the stone is compared with its width. Excess depth hides weight below the setting, while too little depth can let light leak through the bottom.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "The girdle edge",
                "The girdle is the rim where top and bottom meet. A girdle that is too thin can chip more easily, while a very thick girdle adds weight without beauty.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Numbers need eyes too",
                "Proportions guide the search, but the final test is looking at the stone moving in normal light. Use the report to shortlist, then trust a careful visual check.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ]
        ],
        "checks": [
            "Read table and depth together",
            "Avoid extremes at both ends",
            "Check girdle thickness",
            "View the stone in motion"
        ],
        "intro": [
            "Whether you are buying your first piece or checking family jewellery, diamond proportions deserves a calm look before money changes hands. Here is what matters, and what can safely be ignored.",
            "This article focuses on diamond proportions, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to diamond proportions: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to diamond proportions: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "Diamond Proportions: Table, Depth and Girdle in Plain Words"
    },
    {
        "title": "Types of Diamond Inclusions and What They Mean",
        "slug": "types-of-diamond-inclusions-and-what-they-mean",
        "category": "Diamond Guide",
        "category_slug": "diamond-guide",
        "focus": "diamond inclusion types",
        "hero": "lab-grading.webp",
        "inline": "hero-diamond.webp",
        "hero_alt": "A gemologist grading a stone in the CIL India laboratory",
        "inline_alt": "A diamond checked closely under laboratory light",
        "caption": "Independent laboratory checking turns claims about diamond inclusion types into a record you can verify.",
        "sections": [
            [
                "Crystals and pinpoints",
                "Tiny crystals and pinpoints are among the most common inclusions. A few pale pinpoints rarely affect appearance, while a dark crystal near the centre can be visible.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Feathers and fractures",
                "Feathers are internal fractures that can look like tiny cracks. Most are stable, but a large feather reaching the surface deserves a professional opinion before setting.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Clouds and graining",
                "Clouds are clusters of pinpoints that can soften transparency when dense. Graining lines follow the crystal growth and are usually only visible under magnification.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Why the plot matters",
                "The clarity plot maps these features so the stone can be identified later. It is both a grading record and a fingerprint for your diamond.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ]
        ],
        "checks": [
            "Ask about surface-reaching feathers",
            "Check transparency, not just grade",
            "Keep the clarity plot",
            "Verify the code online"
        ],
        "intro": [
            "Buying jewellery is easier when diamond inclusion types is understood in plain words rather than sales language. This guide explains what to look at, what to ask, and how a laboratory record helps you decide with confidence.",
            "This article focuses on diamond inclusion types, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to diamond inclusion types: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to diamond inclusion types: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "Types of Diamond Inclusions and What They Mean | CIL India"
    },
    {
        "title": "Natural vs Lab-Grown Diamonds: How to Tell and Why It Matters",
        "slug": "natural-vs-lab-grown-diamonds-how-to-tell-and-why-it-matters",
        "category": "Diamond Guide",
        "category_slug": "diamond-guide",
        "focus": "natural and lab-grown diamonds",
        "hero": "lab-grading.webp",
        "inline": "hero-diamond.webp",
        "hero_alt": "A gemologist grading a stone in the CIL India laboratory",
        "inline_alt": "A diamond checked closely under laboratory light",
        "caption": "Independent laboratory checking turns claims about natural and lab-grown diamonds into a record you can verify.",
        "sections": [
            [
                "Same material, different origin",
                "Lab-grown diamonds are real diamonds grown in controlled conditions, while natural diamonds formed in the earth. Because the material is the same, origin cannot be judged by eye or by a simple sparkle test.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Screening and laboratory tests",
                "Professional screening looks for growth features and trace characteristics that separate the two. Parcels of small stones especially need screening, because mixing is easy and hard to spot.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Disclosure is the real issue",
                "Lab-grown stones are a legitimate choice when sold honestly. Problems arise when origin is hidden, because price and resale expectations differ greatly.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Paperwork protects everyone",
                "A report that states origin clearly protects buyer and jeweller alike. Always ask for that statement in writing on the invoice and certificate.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ]
        ],
        "checks": [
            "Ask for origin in writing",
            "Screen parcels of small stones",
            "Compare prices like for like",
            "Verify the report online"
        ],
        "intro": [
            "Most confusion around natural and lab-grown diamonds disappears once the basics are separated from marketing. Below is a practical explanation for buyers and jewellers, written so it can be used at the counter.",
            "This article focuses on natural and lab-grown diamonds, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to natural and lab-grown diamonds: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to natural and lab-grown diamonds: what to check, what to ask, and how laboratory certification and online verification protect your…",
        "seo_title": "Natural vs Lab-Grown Diamonds: How to Tell and Why It Matters"
    },
    {
        "title": "CVD Diamonds Explained for Buyers and Jewellers",
        "slug": "cvd-diamonds-explained-for-buyers-and-jewellers",
        "category": "Diamond Guide",
        "category_slug": "diamond-guide",
        "focus": "CVD lab-grown diamonds",
        "hero": "hero-diamond.webp",
        "inline": "lab-grading.webp",
        "hero_alt": "A diamond checked closely under laboratory light",
        "inline_alt": "A gemologist grading a stone in the CIL India laboratory",
        "caption": "Independent laboratory checking turns claims about CVD lab-grown diamonds into a record you can verify.",
        "sections": [
            [
                "How CVD growth works",
                "Chemical vapour deposition grows diamond layer by layer from a carbon-rich gas onto a seed crystal. The result is diamond material whose growth history differs from a mined stone.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Why treatment may follow",
                "Some CVD stones are treated after growth to improve colour. That treatment, like origin itself, should be disclosed and can be investigated in a laboratory.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Identification needs instruments",
                "CVD diamonds can look identical to natural stones in the hand. Laboratory examination looks at growth patterns and spectroscopic features that the eye cannot see.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Buying with confidence",
                "If you choose a CVD diamond, choose it knowingly: confirm origin and any treatment on the report, and price it against other lab-grown stones, not natural ones.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ]
        ],
        "checks": [
            "Confirm CVD origin on paper",
            "Ask about post-growth treatment",
            "Price against lab-grown stones",
            "Keep the verification code"
        ],
        "intro": [
            "Whether you are buying your first piece or checking family jewellery, CVD lab-grown diamonds deserves a calm look before money changes hands. Here is what matters, and what can safely be ignored.",
            "This article focuses on CVD lab-grown diamonds, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to CVD lab-grown diamonds: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to CVD lab-grown diamonds: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "CVD Diamonds Explained for Buyers and Jewellers | CIL India"
    },
    {
        "title": "HPHT Diamonds: Growth, Treatment and Disclosure",
        "slug": "hpht-diamonds-growth-treatment-and-disclosure",
        "category": "Diamond Guide",
        "category_slug": "diamond-guide",
        "focus": "HPHT diamonds",
        "hero": "lab-grading.webp",
        "inline": "hero-diamond.webp",
        "hero_alt": "A gemologist grading a stone in the CIL India laboratory",
        "inline_alt": "A diamond checked closely under laboratory light",
        "caption": "Independent laboratory checking turns claims about HPHT diamonds into a record you can verify.",
        "sections": [
            [
                "High pressure, high temperature",
                "HPHT methods recreate conditions deep in the earth to grow diamond from carbon, and the same process can also be used to treat colour in existing stones.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Growth versus treatment",
                "An HPHT-grown diamond and an HPHT-treated natural diamond are different things. Reports and invoices should say which one is being sold, in plain words.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Why detection is specialist work",
                "HPHT features are subtle and require laboratory instruments and experience. A jeweller's loupe alone cannot settle the question reliably.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Questions to ask",
                "Ask whether the stone is natural or lab-grown, whether any treatment was applied, and whether a laboratory report confirms both answers.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ]
        ],
        "checks": [
            "Separate growth from treatment",
            "Ask for laboratory confirmation",
            "Read comments on the report",
            "Verify the code online"
        ],
        "intro": [
            "Buying jewellery is easier when HPHT diamonds is understood in plain words rather than sales language. This guide explains what to look at, what to ask, and how a laboratory record helps you decide with confidence.",
            "This article focuses on HPHT diamonds, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to HPHT diamonds: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to HPHT diamonds: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "HPHT Diamonds: Growth, Treatment and Disclosure | CIL India"
    },
    {
        "title": "Screening Diamond Parcels: Protecting Small-Stone Jewellery",
        "slug": "screening-diamond-parcels-protecting-small-stone-jewellery",
        "category": "Trade",
        "category_slug": "trade",
        "focus": "diamond parcel screening",
        "hero": "lab-grading.webp",
        "inline": "hero-diamond.webp",
        "hero_alt": "A gemologist grading a stone in the CIL India laboratory",
        "inline_alt": "A diamond checked closely under laboratory light",
        "caption": "Independent laboratory checking turns claims about diamond parcel screening into a record you can verify.",
        "sections": [
            [
                "Why small stones are risky",
                "Melee and small accent diamonds are traded in parcels, where a few lab-grown or treated stones can hide among natural ones. Checking them one by one by eye is not realistic.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "How screening helps",
                "Screening instruments sort stones that need closer laboratory examination from those that pass initial tests. It is a fast first line of defence for jewellers and manufacturers.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Trust through process",
                "A jeweller who screens parcels can speak confidently about finished jewellery. That process protects reputation far beyond the cost of testing.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Records matter",
                "Keeping screening and certification records with stock numbers lets a business answer customer questions months later without guesswork.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ]
        ],
        "checks": [
            "Screen before setting",
            "Keep parcel records",
            "Investigate flagged stones",
            "Disclose origin clearly"
        ],
        "intro": [
            "Most confusion around diamond parcel screening disappears once the basics are separated from marketing. Below is a practical explanation for buyers and jewellers, written so it can be used at the counter.",
            "This article focuses on diamond parcel screening, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to diamond parcel screening: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to diamond parcel screening: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "Screening Diamond Parcels: Protecting Small-Stone Jewellery"
    },
    {
        "title": "Melee Diamonds: Quality Checks for Tiny Stones",
        "slug": "melee-diamonds-quality-checks-for-tiny-stones",
        "category": "Trade",
        "category_slug": "trade",
        "focus": "melee diamond quality",
        "hero": "lab-grading.webp",
        "inline": "hero-diamond.webp",
        "hero_alt": "A gemologist examining a diamond with a loupe in the laboratory",
        "inline_alt": "A loose diamond held in tweezers under laboratory light",
        "caption": "Independent laboratory checking turns claims about melee diamond quality into a record you can verify.",
        "sections": [
            [
                "Small stones set the tone",
                "Accent diamonds frame the centre stone, so dull or mismatched melee can spoil an otherwise fine piece. Consistency of colour and cut matters as much as individual quality.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Matching across a piece",
                "Stones in a halo or band should match each other closely. Sorting by size, colour and appearance before setting prevents a patchy result.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Origin in small sizes",
                "Lab-grown melee mixed into natural parcels is a known trade concern. Screening protects both the jeweller and the final customer.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Checking finished jewellery",
                "Under magnification, look for missing, tilted or lifeless stones. A videography record of the finished piece also documents its condition at sale.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ]
        ],
        "checks": [
            "Match colour across the piece",
            "Screen for lab-grown mixing",
            "Inspect under magnification",
            "Record the finished piece"
        ],
        "intro": [
            "Whether you are buying your first piece or checking family jewellery, melee diamond quality deserves a calm look before money changes hands. Here is what matters, and what can safely be ignored.",
            "This article focuses on melee diamond quality, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to melee diamond quality: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to melee diamond quality: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "Melee Diamonds: Quality Checks for Tiny Stones | CIL India"
    },
    {
        "title": "Buying a Solitaire: A Calm Checklist Before You Pay",
        "slug": "buying-a-solitaire-a-calm-checklist-before-you-pay",
        "category": "Buying Guide",
        "category_slug": "buying-guide",
        "focus": "solitaire diamond buying",
        "hero": "hero-diamond.webp",
        "inline": "lab-grading.webp",
        "hero_alt": "A loose diamond held in tweezers under laboratory light",
        "inline_alt": "A gemologist examining a diamond with a loupe in the laboratory",
        "caption": "Independent laboratory checking turns claims about solitaire diamond buying into a record you can verify.",
        "sections": [
            [
                "Decide the balance first",
                "Set a budget and decide what matters most: size, sparkle, colour or clarity. A solitaire shows everything, so balance beats maximising a single grade.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "See the stone loose if possible",
                "A loose stone can be viewed from all sides and matched to its report measurements. Once set, some checks become harder, so paperwork matters even more.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Setting security",
                "Claws should hold the stone firmly without covering more than needed. Ask how the setting protects the girdle and how often it should be checked.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Final verification",
                "Before payment, match the report number, verify the code online, and confirm metal purity and weights on the invoice.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ]
        ],
        "checks": [
            "Set a grade balance",
            "View the stone loose",
            "Check claw security",
            "Verify code and invoice"
        ],
        "intro": [
            "Buying jewellery is easier when solitaire diamond buying is understood in plain words rather than sales language. This guide explains what to look at, what to ask, and how a laboratory record helps you decide with confidence.",
            "This article focuses on solitaire diamond buying, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to solitaire diamond buying: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to solitaire diamond buying: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "Buying a Solitaire: A Calm Checklist Before You Pay | CIL India"
    },
    {
        "title": "Engagement Ring Certificate Checks That Take Two Minutes",
        "slug": "engagement-ring-certificate-checks-that-take-two-minutes",
        "category": "Buying Guide",
        "category_slug": "buying-guide",
        "focus": "engagement ring certificate checks",
        "hero": "jewellery-videography.webp",
        "inline": "gemstones.webp",
        "hero_alt": "Jewellery being examined and recorded in the laboratory",
        "inline_alt": "Jewellery pieces prepared for checking and recording",
        "caption": "Independent laboratory checking turns claims about engagement ring certificate checks into a record you can verify.",
        "sections": [
            [
                "Match the number",
                "The report number on the certificate should match the ring's paperwork and, where present, any laser inscription on the stone. A mismatch is a reason to pause.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Verify online",
                "Enter the code on the laboratory website or scan the QR card. The record that opens should describe the same stone you are buying.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Read the comments",
                "Treatment, origin and fluorescence notes often sit in comments. Read them before comparing the ring with alternatives.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Keep the set together",
                "Invoice, certificate and any videography card belong in one envelope. That set answers future questions about resizing, repair, insurance or exchange.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ]
        ],
        "checks": [
            "Match report number",
            "Scan the QR code",
            "Read report comments",
            "Store papers together"
        ],
        "intro": [
            "Most confusion around engagement ring certificate checks disappears once the basics are separated from marketing. Below is a practical explanation for buyers and jewellers, written so it can be used at the counter.",
            "This article focuses on engagement ring certificate checks, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to engagement ring certificate checks: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to engagement ring certificate checks: what to check, what to ask, and how laboratory certification and online verification protect…",
        "seo_title": "Engagement Ring Certificate Checks That Take Two Minutes | CIL India"
    },
    {
        "title": "Diamond Stud Earrings: Matching a Pair Properly",
        "slug": "diamond-stud-earrings-matching-a-pair-properly",
        "category": "Buying Guide",
        "category_slug": "buying-guide",
        "focus": "diamond stud earrings",
        "hero": "lab-grading.webp",
        "inline": "hero-diamond.webp",
        "hero_alt": "A gemologist examining a diamond with a loupe in the laboratory",
        "inline_alt": "A loose diamond held in tweezers under laboratory light",
        "caption": "Independent laboratory checking turns claims about diamond stud earrings into a record you can verify.",
        "sections": [
            [
                "Pairs must match each other",
                "Two studs should agree in size, colour, clarity and cut style so neither ear looks brighter or warmer. Matching matters more than squeezing out extra weight.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Face-up measurements",
                "Compare millimetre sizes, not only total carat weight. A pair with equal weight but different spread will look uneven when worn.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Settings and backs",
                "Secure backs and well-finished claws keep studs safe and comfortable. Ask about screw backs versus push backs for daily wear.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Certification for pairs",
                "Reports for each stone, or a pair report, record what was sold. Verify both codes and keep them with the invoice.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ]
        ],
        "checks": [
            "Compare millimetre sizes",
            "Match colour and cut",
            "Choose secure backs",
            "Verify both reports"
        ],
        "intro": [
            "Whether you are buying your first piece or checking family jewellery, diamond stud earrings deserves a calm look before money changes hands. Here is what matters, and what can safely be ignored.",
            "This article focuses on diamond stud earrings, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to diamond stud earrings: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to diamond stud earrings: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "Diamond Stud Earrings: Matching a Pair Properly | CIL India"
    },
    {
        "title": "Diamond Bangles and Bracelets: Checks Before Buying",
        "slug": "diamond-bangles-and-bracelets-checks-before-buying",
        "category": "Buying Guide",
        "category_slug": "buying-guide",
        "focus": "diamond bangles and bracelets",
        "hero": "jewellery-videography.webp",
        "inline": "gemstones.webp",
        "hero_alt": "Jewellery being examined and recorded in the laboratory",
        "inline_alt": "Jewellery pieces prepared for checking and recording",
        "caption": "Independent laboratory checking turns claims about diamond bangles and bracelets into a record you can verify.",
        "sections": [
            [
                "Stones all the way round",
                "In a full bangle, stones on the underside take the most knocks. Check setting height and claw finish so the piece can handle daily wear.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Flexibility and clasps",
                "Bracelets should move smoothly without twisting stones out of line, and clasps should close with a positive click. Test the clasp several times in the shop.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Total weight honesty",
                "Ask for the total diamond weight, number of stones, metal weight and purity in writing. Those figures decide value and future exchange.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Videography as a record",
                "A video record shows every stone in place at purchase. If a stone is ever lost or replaced, that record helps everyone agree what was there.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ]
        ],
        "checks": [
            "Test the clasp repeatedly",
            "Check underside settings",
            "Get weights in writing",
            "Ask for a video record"
        ],
        "intro": [
            "Buying jewellery is easier when diamond bangles and bracelets is understood in plain words rather than sales language. This guide explains what to look at, what to ask, and how a laboratory record helps you decide with confidence.",
            "This article focuses on diamond bangles and bracelets, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to diamond bangles and bracelets: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to diamond bangles and bracelets: what to check, what to ask, and how laboratory certification and online verification protect your…",
        "seo_title": "Diamond Bangles and Bracelets: Checks Before Buying | CIL India"
    },
    {
        "title": "Diamond Pendants and Necklaces: What to Inspect",
        "slug": "diamond-pendants-and-necklaces-what-to-inspect",
        "category": "Buying Guide",
        "category_slug": "buying-guide",
        "focus": "diamond pendants and necklaces",
        "hero": "jewellery-videography.webp",
        "inline": "gemstones.webp",
        "hero_alt": "Jewellery being examined and recorded in the laboratory",
        "inline_alt": "Jewellery pieces prepared for checking and recording",
        "caption": "Independent laboratory checking turns claims about diamond pendants and necklaces into a record you can verify.",
        "sections": [
            [
                "The centre stone first",
                "Pendants sit at eye level, so cut and clarity show clearly. Prioritise a lively stone and a setting that lets light reach it.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Chain quality counts",
                "A fine pendant on a weak chain is a risk. Check chain weight, clasp type and whether the pendant bail fits the chain properly.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Length and fall",
                "Try the necklace at the intended length with similar necklines. Small length changes alter where the pendant rests and how large it appears.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Paperwork as usual",
                "Certificate, invoice weights and metal purity should all agree. Verify the code online before leaving the counter.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ]
        ],
        "checks": [
            "Prioritise centre-stone cut",
            "Check chain and clasp",
            "Try the intended length",
            "Verify the certificate"
        ],
        "intro": [
            "Most confusion around diamond pendants and necklaces disappears once the basics are separated from marketing. Below is a practical explanation for buyers and jewellers, written so it can be used at the counter.",
            "This article focuses on diamond pendants and necklaces, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to diamond pendants and necklaces: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to diamond pendants and necklaces: what to check, what to ask, and how laboratory certification and online verification protect your…",
        "seo_title": "Diamond Pendants and Necklaces: What to Inspect | CIL India"
    },
    {
        "title": "Rechecking Old Diamond Jewellery: When and Why",
        "slug": "rechecking-old-diamond-jewellery-when-and-why",
        "category": "Guides",
        "category_slug": "guides",
        "focus": "rechecking old diamond jewellery",
        "hero": "hero-diamond.webp",
        "inline": "lab-grading.webp",
        "hero_alt": "A diamond checked closely under laboratory light",
        "inline_alt": "A gemologist grading a stone in the CIL India laboratory",
        "caption": "Independent laboratory checking turns claims about rechecking old diamond jewellery into a record you can verify.",
        "sections": [
            [
                "Paperwork gets lost",
                "Family jewellery often arrives without reports, or with reports nobody can match to the piece. A fresh examination creates a clear, current record.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Stones can change hands",
                "Repairs and resizing over the years may have replaced stones or altered settings. Rechecking confirms what is actually in the piece today.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Before selling or dividing",
                "When jewellery is sold, exchanged or shared among family, an independent record prevents disputes about quality and identity.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "What the lab records",
                "Identification, grades where possible, weights and photographs or video give the piece a documented identity for the future.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ]
        ],
        "checks": [
            "Bring any old paperwork",
            "Note past repairs",
            "Record before selling",
            "Keep the new report safe"
        ],
        "intro": [
            "Whether you are buying your first piece or checking family jewellery, rechecking old diamond jewellery deserves a calm look before money changes hands. Here is what matters, and what can safely be ignored.",
            "This article focuses on rechecking old diamond jewellery, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to rechecking old diamond jewellery: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to rechecking old diamond jewellery: what to check, what to ask, and how laboratory certification and online verification protect…",
        "seo_title": "Rechecking Old Diamond Jewellery: When and Why | CIL India"
    },
    {
        "title": "Inherited Jewellery: Building a Clear Record",
        "slug": "inherited-jewellery-building-a-clear-record",
        "category": "Guides",
        "category_slug": "guides",
        "focus": "inherited jewellery records",
        "hero": "jewellery-videography.webp",
        "inline": "gemstones.webp",
        "hero_alt": "Jewellery being examined and recorded in the laboratory",
        "inline_alt": "Jewellery pieces prepared for checking and recording",
        "caption": "Independent laboratory checking turns claims about inherited jewellery records into a record you can verify.",
        "sections": [
            [
                "Start with an inventory",
                "Photograph each piece, note where it came from, and keep any old bills or certificates with it. Even simple notes help later identification.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Identify before valuing",
                "Knowing whether stones are natural, synthetic or treated comes before any discussion of worth. Identification protects family members from honest mistakes.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Sharing fairly",
                "When pieces are divided, written records of identity and quality make the process calmer and more transparent for everyone involved.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Store documents safely",
                "Keep digital copies of reports and invoices away from the jewellery itself, so one loss does not erase the record.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ]
        ],
        "checks": [
            "Photograph every piece",
            "Identify stones first",
            "Share records with family",
            "Back up documents digitally"
        ],
        "intro": [
            "Buying jewellery is easier when inherited jewellery records is understood in plain words rather than sales language. This guide explains what to look at, what to ask, and how a laboratory record helps you decide with confidence.",
            "This article focuses on inherited jewellery records, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to inherited jewellery records: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to inherited jewellery records: what to check, what to ask, and how laboratory certification and online verification protect your…",
        "seo_title": "Inherited Jewellery: Building a Clear Record | CIL India"
    },
    {
        "title": "Jewellery Insurance Documentation: Papers That Help Claims",
        "slug": "jewellery-insurance-documentation-papers-that-help-claims",
        "category": "Guides",
        "category_slug": "guides",
        "focus": "jewellery insurance documents",
        "hero": "jewellery-videography.webp",
        "inline": "gemstones.webp",
        "hero_alt": "Jewellery being examined and recorded in the laboratory",
        "inline_alt": "Jewellery pieces prepared for checking and recording",
        "caption": "Independent laboratory checking turns claims about jewellery insurance documents into a record you can verify.",
        "sections": [
            [
                "What insurers ask for",
                "A claim is easier when the piece is described precisely: metal, weights, stone details, photographs and purchase invoice. Vague descriptions slow everything down.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Certificates support identity",
                "A laboratory report ties a specific stone to its grades and measurements. That identity is difficult to argue with after a loss.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Videography shows condition",
                "A dated video record shows the piece complete and undamaged. It complements still photographs, especially for intricate designs.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Update after changes",
                "Resizing, repair or stone replacement should be noted and, where significant, re-documented so the record still matches the piece.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ]
        ],
        "checks": [
            "Keep invoice and certificate",
            "Add clear photographs",
            "Record condition on video",
            "Update after repairs"
        ],
        "intro": [
            "Most confusion around jewellery insurance documents disappears once the basics are separated from marketing. Below is a practical explanation for buyers and jewellers, written so it can be used at the counter.",
            "This article focuses on jewellery insurance documents, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to jewellery insurance documents: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to jewellery insurance documents: what to check, what to ask, and how laboratory certification and online verification protect your…",
        "seo_title": "Jewellery Insurance Documentation: Papers That Help Claims | CIL India"
    },
    {
        "title": "Selling or Exchanging Diamond Jewellery: Documents That Help",
        "slug": "selling-or-exchanging-diamond-jewellery-documents-that-help",
        "category": "Buying Guide",
        "category_slug": "buying-guide",
        "focus": "selling diamond jewellery documents",
        "hero": "gemstones.webp",
        "inline": "jewellery-videography.webp",
        "hero_alt": "Jewellery pieces prepared for checking and recording",
        "inline_alt": "Jewellery being examined and recorded in the laboratory",
        "caption": "Independent laboratory checking turns claims about selling diamond jewellery documents into a record you can verify.",
        "sections": [
            [
                "Buyers pay for certainty",
                "A verifiable certificate removes doubt about what the stone is. That certainty usually supports a better exchange discussion than an undocumented piece.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Weights and purity",
                "Metal weight, purity and stone weight decide much of the value. Clear figures on paper prevent arguments at the counter.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Condition matters",
                "Loose stones, worn claws or damage reduce offers. A recent check and honest disclosure keep negotiations straightforward.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Verify before you visit",
                "Check your report code online first so you know the record opens correctly before showing it to a buyer.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ]
        ],
        "checks": [
            "Verify your code first",
            "Bring weight details",
            "Disclose condition honestly",
            "Keep copies of everything"
        ],
        "intro": [
            "Whether you are buying your first piece or checking family jewellery, selling diamond jewellery documents deserves a calm look before money changes hands. Here is what matters, and what can safely be ignored.",
            "This article focuses on selling diamond jewellery documents, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to selling diamond jewellery documents: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to selling diamond jewellery documents: what to check, what to ask, and how laboratory certification and online verification protect…",
        "seo_title": "Selling or Exchanging Diamond Jewellery: Documents That Help"
    },
    {
        "title": "Ruby Identification: Natural, Synthetic and Treated",
        "slug": "ruby-identification-natural-synthetic-and-treated",
        "category": "Gemstones",
        "category_slug": "gemstones",
        "focus": "ruby identification",
        "hero": "gemstones.webp",
        "inline": "lab-grading.webp",
        "hero_alt": "Coloured gemstones arranged for laboratory identification",
        "inline_alt": "A coloured gemstone examined under magnification",
        "caption": "Independent laboratory checking turns claims about ruby identification into a record you can verify.",
        "sections": [
            [
                "Colour alone cannot decide",
                "Fine natural ruby, synthetic ruby and treated material can share a similar red. Identification looks at internal features and spectroscopic behaviour, not just colour.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Glass filling and clarity",
                "Some rubies are filled to improve apparent clarity. Filling affects value, care and durability, so it must be identified and disclosed.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Origin claims need care",
                "Geographic origin is a specialist opinion based on inclusion and chemical evidence. Treat casual origin claims with caution and ask what supports them.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Report before purchase",
                "For a significant ruby, a laboratory report stating identity and treatment is the safest basis for price.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ]
        ],
        "checks": [
            "Ask about filling",
            "Question origin claims",
            "Get identity in writing",
            "Verify the report code"
        ],
        "intro": [
            "Buying jewellery is easier when ruby identification is understood in plain words rather than sales language. This guide explains what to look at, what to ask, and how a laboratory record helps you decide with confidence.",
            "This article focuses on ruby identification, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to ruby identification: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to ruby identification: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "Ruby Identification: Natural, Synthetic and Treated | CIL India"
    },
    {
        "title": "Emerald Identification: Oil, Resin and Honest Disclosure",
        "slug": "emerald-identification-oil-resin-and-honest-disclosure",
        "category": "Gemstones",
        "category_slug": "gemstones",
        "focus": "emerald identification and treatment",
        "hero": "gemstones.webp",
        "inline": "lab-grading.webp",
        "hero_alt": "Coloured gemstones arranged for laboratory identification",
        "inline_alt": "A coloured gemstone examined under magnification",
        "caption": "Independent laboratory checking turns claims about emerald identification and treatment into a record you can verify.",
        "sections": [
            [
                "Emeralds are naturally included",
                "Most emeralds contain inclusions, often called the garden. Judging an emerald by diamond clarity standards misses the point; colour and transparency matter greatly.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Clarity enhancement is common",
                "Oils and resins are widely used to improve apparent clarity. The type and degree of enhancement affect value and should be disclosed.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Care follows treatment",
                "Enhanced emeralds need gentle cleaning; harsh chemicals and ultrasonic cleaners can damage filler and stone alike.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Laboratory confirmation",
                "Identification separates natural emerald from synthetic material and assesses treatment, giving buyer and seller a shared fact base.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ]
        ],
        "checks": [
            "Ask about enhancement degree",
            "Clean emeralds gently",
            "Judge colour and transparency",
            "Confirm identity by report"
        ],
        "intro": [
            "Most confusion around emerald identification and treatment disappears once the basics are separated from marketing. Below is a practical explanation for buyers and jewellers, written so it can be used at the counter.",
            "This article focuses on emerald identification and treatment, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to emerald identification and treatment: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to emerald identification and treatment: what to check, what to ask, and how laboratory certification and online verification protect…",
        "seo_title": "Emerald Identification: Oil, Resin and Honest Disclosure | CIL India"
    },
    {
        "title": "Sapphire Identification: Heat Treatment and Colour",
        "slug": "sapphire-identification-heat-treatment-and-colour",
        "category": "Gemstones",
        "category_slug": "gemstones",
        "focus": "sapphire identification",
        "hero": "lab-grading.webp",
        "inline": "gemstones.webp",
        "hero_alt": "A coloured gemstone examined under magnification",
        "inline_alt": "Coloured gemstones arranged for laboratory identification",
        "caption": "Independent laboratory checking turns claims about sapphire identification into a record you can verify.",
        "sections": [
            [
                "Heat treatment is widespread",
                "Many sapphires are heated to improve colour and clarity. Heated stones are legitimate when disclosed, and they price differently from unheated material.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Synthetic sapphire",
                "Laboratory-grown sapphire has the same chemistry as natural corundum. Identification relies on growth features and trace evidence examined professionally.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Colour quality",
                "Fine sapphire colour is vivid without being too dark. View the stone in daylight and indoor light, because sapphires can shift appearance between them.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Paperwork for important stones",
                "A report stating identity and treatment helps price discussions and future resale or insurance.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ]
        ],
        "checks": [
            "Ask if the stone is heated",
            "View colour in two lights",
            "Confirm natural or synthetic",
            "Keep the report"
        ],
        "intro": [
            "Whether you are buying your first piece or checking family jewellery, sapphire identification deserves a calm look before money changes hands. Here is what matters, and what can safely be ignored.",
            "This article focuses on sapphire identification, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to sapphire identification: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to sapphire identification: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "Sapphire Identification: Heat Treatment and Colour | CIL India"
    },
    {
        "title": "Pearls: Identification, Quality and Gentle Care",
        "slug": "pearls-identification-quality-and-gentle-care",
        "category": "Gemstones",
        "category_slug": "gemstones",
        "focus": "pearl identification and care",
        "hero": "gemstones.webp",
        "inline": "lab-grading.webp",
        "hero_alt": "Coloured gemstones arranged for laboratory identification",
        "inline_alt": "A coloured gemstone examined under magnification",
        "caption": "Independent laboratory checking turns claims about pearl identification and care into a record you can verify.",
        "sections": [
            [
                "Natural, cultured and imitation",
                "Most pearls sold today are cultured, grown with human help inside a mollusc. Imitation pearls are coated beads, and laboratory checks can separate the categories.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Lustre is the headline",
                "Sharp, bright lustre matters more than perfect roundness for many buyers. Surface quality, shape and matching complete the picture in a strand.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Pearls dislike chemicals",
                "Perfume, hairspray and harsh cleaners damage pearl surfaces. Put pearls on last, wipe them after wear, and store them away from harder jewellery.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Restringing matters",
                "Silk thread stretches and weakens with time. Restringing a worn strand is cheaper than losing pearls when it breaks.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ]
        ],
        "checks": [
            "Ask cultured or imitation",
            "Judge lustre first",
            "Avoid perfume on pearls",
            "Restring worn strands"
        ],
        "intro": [
            "Buying jewellery is easier when pearl identification and care is understood in plain words rather than sales language. This guide explains what to look at, what to ask, and how a laboratory record helps you decide with confidence.",
            "This article focuses on pearl identification and care, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to pearl identification and care: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to pearl identification and care: what to check, what to ask, and how laboratory certification and online verification protect your…",
        "seo_title": "Pearls: Identification, Quality and Gentle Care | CIL India"
    },
    {
        "title": "Opal Buying Guide: Colour Play, Care and Identification",
        "slug": "opal-buying-guide-colour-play-care-and-identification",
        "category": "Gemstones",
        "category_slug": "gemstones",
        "focus": "opal buying and care",
        "hero": "gemstones.webp",
        "inline": "lab-grading.webp",
        "hero_alt": "Coloured gemstones arranged for laboratory identification",
        "inline_alt": "A coloured gemstone examined under magnification",
        "caption": "Independent laboratory checking turns claims about opal buying and care into a record you can verify.",
        "sections": [
            [
                "Play of colour",
                "Opal's shifting colours come from its internal structure. Judge the brightness and pattern of that play in moving light, not under a single spotlight.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Solid, doublet and triplet",
                "Some opals are assembled in layers to improve appearance and strength. Assembled stones must be disclosed, because value and care differ from solid opal.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Water and knocks",
                "Opals contain water and can crack with sudden drying or impact. Avoid harsh heat, ultrasonic cleaning and hard knocks.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Identification before price",
                "Laboratory identification confirms what the material is and whether it is assembled, which is the foundation of a fair price.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ]
        ],
        "checks": [
            "Move the stone in light",
            "Ask solid or assembled",
            "Avoid ultrasonic cleaning",
            "Confirm identity first"
        ],
        "intro": [
            "Most confusion around opal buying and care disappears once the basics are separated from marketing. Below is a practical explanation for buyers and jewellers, written so it can be used at the counter.",
            "This article focuses on opal buying and care, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to opal buying and care: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to opal buying and care: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "Opal Buying Guide: Colour Play, Care and Identification | CIL India"
    },
    {
        "title": "Semi-Precious Gemstones: Buying Colour With Confidence",
        "slug": "semi-precious-gemstones-buying-colour-with-confidence",
        "category": "Gemstones",
        "category_slug": "gemstones",
        "focus": "semi-precious gemstone buying",
        "hero": "lab-grading.webp",
        "inline": "gemstones.webp",
        "hero_alt": "A coloured gemstone examined under magnification",
        "inline_alt": "Coloured gemstones arranged for laboratory identification",
        "caption": "Independent laboratory checking turns claims about semi-precious gemstone buying into a record you can verify.",
        "sections": [
            [
                "The label misleads",
                "Semi-precious is a trade label, not a quality grade. A fine garnet, tourmaline or aquamarine can be beautiful and valuable in its own right.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Colour and cut decide beauty",
                "For coloured stones, vivid even colour and a cut that avoids dark windows matter more than chasing carat weight alone.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Treatments still apply",
                "Heating, irradiation and coating are used across many gemstone types. Ask what was done to the stone you are buying.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Reports for bigger purchases",
                "As price rises, identification becomes worthwhile. A report records identity and treatment for future reference.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ]
        ],
        "checks": [
            "Judge colour and cut",
            "Ask about treatment",
            "Avoid dark windows",
            "Document bigger purchases"
        ],
        "intro": [
            "Whether you are buying your first piece or checking family jewellery, semi-precious gemstone buying deserves a calm look before money changes hands. Here is what matters, and what can safely be ignored.",
            "This article focuses on semi-precious gemstone buying, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to semi-precious gemstone buying: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to semi-precious gemstone buying: what to check, what to ask, and how laboratory certification and online verification protect your…",
        "seo_title": "Semi-Precious Gemstones: Buying Colour With Confidence | CIL India"
    },
    {
        "title": "Birthstone Jewellery: Choosing Stones Without the Myths",
        "slug": "birthstone-jewellery-choosing-stones-without-the-myths",
        "category": "Gemstones",
        "category_slug": "gemstones",
        "focus": "birthstone jewellery",
        "hero": "gemstones.webp",
        "inline": "lab-grading.webp",
        "hero_alt": "Coloured gemstones arranged for laboratory identification",
        "inline_alt": "A coloured gemstone examined under magnification",
        "caption": "Independent laboratory checking turns claims about birthstone jewellery into a record you can verify.",
        "sections": [
            [
                "Tradition is a starting point",
                "Birthstone lists are tradition, not science, and they vary by culture. Use them as inspiration, then choose a stone you genuinely like wearing.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Durability for daily wear",
                "Some birthstones are softer or more fragile than others. Rings worn daily need harder stones or protective settings.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Natural or synthetic",
                "Many birthstones are available as synthetic material at lower prices. Either choice is fine when it is disclosed honestly.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Certify the important ones",
                "For ruby, emerald, sapphire and diamond birthstones, identification and treatment disclosure protect the purchase.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ]
        ],
        "checks": [
            "Check stone hardness",
            "Choose protective settings",
            "Ask natural or synthetic",
            "Certify valuable stones"
        ],
        "intro": [
            "Buying jewellery is easier when birthstone jewellery is understood in plain words rather than sales language. This guide explains what to look at, what to ask, and how a laboratory record helps you decide with confidence.",
            "This article focuses on birthstone jewellery, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to birthstone jewellery: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to birthstone jewellery: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "Birthstone Jewellery: Choosing Stones Without the Myths | CIL India"
    },
    {
        "title": "Gemstone Colour Zoning and Windows: What to Look For",
        "slug": "gemstone-colour-zoning-and-windows-what-to-look-for",
        "category": "Gemstones",
        "category_slug": "gemstones",
        "focus": "gemstone colour zoning",
        "hero": "gemstones.webp",
        "inline": "lab-grading.webp",
        "hero_alt": "Coloured gemstones arranged for laboratory identification",
        "inline_alt": "A coloured gemstone examined under magnification",
        "caption": "Independent laboratory checking turns claims about gemstone colour zoning into a record you can verify.",
        "sections": [
            [
                "Uneven colour",
                "Colour zoning means bands or patches of different colour inside a stone. Skilful cutting can hide it face-up, but side views may reveal it.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Windows leak light",
                "A window is a pale, see-through area in the centre where light passes through instead of reflecting back. It makes the stone look washed out.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Extinction darkens areas",
                "Dark patches that stay black as the stone moves are called extinction. A little contrast is lively; large dead areas are not.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Judge face-up first",
                "Buyers wear the face-up view, so that is where colour should perform. Then check the side for honesty about zoning and depth.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ]
        ],
        "checks": [
            "View face-up and sideways",
            "Look for pale windows",
            "Watch dark dead areas",
            "Compare in daylight"
        ],
        "intro": [
            "Most confusion around gemstone colour zoning disappears once the basics are separated from marketing. Below is a practical explanation for buyers and jewellers, written so it can be used at the counter.",
            "This article focuses on gemstone colour zoning, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to gemstone colour zoning: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to gemstone colour zoning: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "Gemstone Colour Zoning and Windows: What to Look For | CIL India"
    },
    {
        "title": "Cabochon vs Faceted Gemstones: Two Ways to Show Colour",
        "slug": "cabochon-vs-faceted-gemstones-two-ways-to-show-colour",
        "category": "Gemstones",
        "category_slug": "gemstones",
        "focus": "cabochon and faceted gemstones",
        "hero": "lab-grading.webp",
        "inline": "gemstones.webp",
        "hero_alt": "A coloured gemstone examined under magnification",
        "inline_alt": "Coloured gemstones arranged for laboratory identification",
        "caption": "Independent laboratory checking turns claims about cabochon and faceted gemstones into a record you can verify.",
        "sections": [
            [
                "Facets create sparkle",
                "Faceted cuts use flat polished faces to reflect light. They suit transparent stones where brilliance and colour can work together.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Cabochons show body colour",
                "A smooth domed cabochon suits translucent or included material, and it is essential for effects such as the star in star sapphire or the glow of moonstone.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Durability and setting",
                "Cabochons have no sharp facet edges to chip, but their domes need settings that protect the sides. Faceted stones need claw care at corners.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Value follows quality",
                "Neither style is automatically worth more. Material quality, colour and craftsmanship decide, supported by identification for important stones.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ]
        ],
        "checks": [
            "Match cut to material",
            "Protect domes and corners",
            "Look for optical effects",
            "Identify valuable stones"
        ],
        "intro": [
            "Whether you are buying your first piece or checking family jewellery, cabochon and faceted gemstones deserves a calm look before money changes hands. Here is what matters, and what can safely be ignored.",
            "This article focuses on cabochon and faceted gemstones, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to cabochon and faceted gemstones: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to cabochon and faceted gemstones: what to check, what to ask, and how laboratory certification and online verification protect your…",
        "seo_title": "Cabochon vs Faceted Gemstones: Two Ways to Show Colour | CIL India"
    },
    {
        "title": "14K, 18K and 22K Gold: Choosing the Right Karat",
        "slug": "14k-18k-and-22k-gold-choosing-the-right-karat",
        "category": "Buying Guide",
        "category_slug": "buying-guide",
        "focus": "gold karat choices",
        "hero": "jewellery-videography.webp",
        "inline": "gemstones.webp",
        "hero_alt": "Jewellery being examined and recorded in the laboratory",
        "inline_alt": "Jewellery pieces prepared for checking and recording",
        "caption": "Independent laboratory checking turns claims about gold karat choices into a record you can verify.",
        "sections": [
            [
                "Karat measures purity",
                "Karat expresses how much of the alloy is pure gold. Higher karat means richer colour and more gold content, but also a softer metal.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "22K for traditional jewellery",
                "22K is common for plain gold jewellery where colour and gold value matter most. It is less suited to holding diamonds securely in fine claws.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "18K and 14K for stone settings",
                "Lower karat alloys are harder, which helps claws grip stones. Many diamond rings use 18K or 14K for that balance of colour and strength.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Price follows content",
                "Compare prices using net gold weight and karat, not total piece weight. The invoice should make that breakup clear.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ]
        ],
        "checks": [
            "Match karat to design",
            "Check net gold weight",
            "Ask about claw strength",
            "Read the invoice breakup"
        ],
        "intro": [
            "Buying jewellery is easier when gold karat choices is understood in plain words rather than sales language. This guide explains what to look at, what to ask, and how a laboratory record helps you decide with confidence.",
            "This article focuses on gold karat choices, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to gold karat choices: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to gold karat choices: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "14K, 18K and 22K Gold: Choosing the Right Karat | CIL India"
    },
    {
        "title": "Reading a Gold Hallmark: Marks, Purity and HUID",
        "slug": "reading-a-gold-hallmark-marks-purity-and-huid",
        "category": "Buying Guide",
        "category_slug": "buying-guide",
        "focus": "gold hallmark reading",
        "hero": "jewellery-videography.webp",
        "inline": "gemstones.webp",
        "hero_alt": "Jewellery being examined and recorded in the laboratory",
        "inline_alt": "Jewellery pieces prepared for checking and recording",
        "caption": "Independent laboratory checking turns claims about gold hallmark reading into a record you can verify.",
        "sections": [
            [
                "What hallmarking confirms",
                "Hallmarking is an independent check that gold meets the purity it claims. The marks on the piece connect it to that testing process.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Purity marks in numbers",
                "Marks such as 916, 750 and 585 correspond to common karat levels. Learn the number for the purity you are paying for and check it on the piece.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "HUID identification",
                "The HUID is a unique code for the hallmarked article in India's system. It helps trace the piece back to its hallmarking record.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Hallmark plus invoice",
                "A hallmark confirms metal purity, not stone quality. Diamond and gemstone claims still need their own reports and invoice details.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ]
        ],
        "checks": [
            "Find the purity number",
            "Note the HUID",
            "Match invoice karat",
            "Certify stones separately"
        ],
        "intro": [
            "Most confusion around gold hallmark reading disappears once the basics are separated from marketing. Below is a practical explanation for buyers and jewellers, written so it can be used at the counter.",
            "This article focuses on gold hallmark reading, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to gold hallmark reading: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to gold hallmark reading: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "Reading a Gold Hallmark: Marks, Purity and HUID | CIL India"
    },
    {
        "title": "White Gold vs Platinum: Colour, Care and Cost",
        "slug": "white-gold-vs-platinum-colour-care-and-cost",
        "category": "Buying Guide",
        "category_slug": "buying-guide",
        "focus": "white gold and platinum",
        "hero": "gemstones.webp",
        "inline": "jewellery-videography.webp",
        "hero_alt": "Jewellery pieces prepared for checking and recording",
        "inline_alt": "Jewellery being examined and recorded in the laboratory",
        "caption": "Independent laboratory checking turns claims about white gold and platinum into a record you can verify.",
        "sections": [
            [
                "Different metals, similar look",
                "White gold is gold alloyed and usually rhodium plated for a bright white finish. Platinum is naturally white and denser, so pieces feel heavier.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Maintenance differs",
                "Rhodium plating on white gold wears and needs renewal to keep the bright colour. Platinum develops a soft patina that can be polished back.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Holding stones",
                "Both metals can hold diamonds well when crafted properly. Platinum claws are prized for strength in fine settings.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Price the whole piece",
                "Compare metal weight, purity, making charges and stone quality together. Metal choice alone rarely explains a price gap.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ]
        ],
        "checks": [
            "Ask about rhodium renewal",
            "Compare piece weight",
            "Check claw craftsmanship",
            "Read full price breakup"
        ],
        "intro": [
            "Whether you are buying your first piece or checking family jewellery, white gold and platinum deserves a calm look before money changes hands. Here is what matters, and what can safely be ignored.",
            "This article focuses on white gold and platinum, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to white gold and platinum: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to white gold and platinum: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "White Gold vs Platinum: Colour, Care and Cost | CIL India"
    },
    {
        "title": "Rose Gold Jewellery: Alloy, Colour and Care",
        "slug": "rose-gold-jewellery-alloy-colour-and-care",
        "category": "Buying Guide",
        "category_slug": "buying-guide",
        "focus": "rose gold jewellery",
        "hero": "jewellery-videography.webp",
        "inline": "gemstones.webp",
        "hero_alt": "Jewellery being examined and recorded in the laboratory",
        "inline_alt": "Jewellery pieces prepared for checking and recording",
        "caption": "Independent laboratory checking turns claims about rose gold jewellery into a record you can verify.",
        "sections": [
            [
                "Copper gives the blush",
                "Rose gold gets its warm pink colour from copper in the alloy. Higher karat rose gold is softer in colour; lower karat can look deeper pink.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Skin tone and stones",
                "Rose gold flatters many skin tones and warms diamonds and coloured stones. View the actual piece on skin before deciding.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Care is simple",
                "Clean with mild soap and a soft brush, and store pieces separately to avoid scratches. Professional polishing restores shine when needed.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Purity still matters",
                "Colour does not change the need to check karat, hallmark and net weight on the invoice.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ]
        ],
        "checks": [
            "Try colour on skin",
            "Check karat and hallmark",
            "Clean gently at home",
            "Store pieces separately"
        ],
        "intro": [
            "Buying jewellery is easier when rose gold jewellery is understood in plain words rather than sales language. This guide explains what to look at, what to ask, and how a laboratory record helps you decide with confidence.",
            "This article focuses on rose gold jewellery, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to rose gold jewellery: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to rose gold jewellery: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "Rose Gold Jewellery: Alloy, Colour and Care | CIL India"
    },
    {
        "title": "Gross Weight, Net Weight and Stone Weight on an Invoice",
        "slug": "gross-weight-net-weight-and-stone-weight-on-an-invoice",
        "category": "Buying Guide",
        "category_slug": "buying-guide",
        "focus": "jewellery invoice weights",
        "hero": "jewellery-videography.webp",
        "inline": "gemstones.webp",
        "hero_alt": "Jewellery being examined and recorded in the laboratory",
        "inline_alt": "Jewellery pieces prepared for checking and recording",
        "caption": "Independent laboratory checking turns claims about jewellery invoice weights into a record you can verify.",
        "sections": [
            [
                "Gross weight is everything",
                "Gross weight is the whole piece on the scale: metal, stones and findings together. It is useful, but it is not the gold weight.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Net gold weight decides metal value",
                "Net weight is the gold portion after stone weight is removed. Gold price calculations should follow net weight and karat.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Stone weight in carats",
                "Diamond and gemstone weights are usually stated in carats, with one carat equal to 0.2 grams. Ask for total and per-stone figures where relevant.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Insist on the breakup",
                "A clear invoice lists gross weight, stone weight, net metal weight, purity, rates and making charges. That breakup protects exchange and resale later.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ]
        ],
        "checks": [
            "Ask for net gold weight",
            "Separate stone weight",
            "Check karat and rate",
            "Keep the breakup invoice"
        ],
        "intro": [
            "Most confusion around jewellery invoice weights disappears once the basics are separated from marketing. Below is a practical explanation for buyers and jewellers, written so it can be used at the counter.",
            "This article focuses on jewellery invoice weights, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to jewellery invoice weights: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to jewellery invoice weights: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "Gross Weight, Net Weight and Stone Weight on an Invoice | CIL India"
    },
    {
        "title": "Making Charges Explained: Reading a Jewellery Bill",
        "slug": "making-charges-explained-reading-a-jewellery-bill",
        "category": "Buying Guide",
        "category_slug": "buying-guide",
        "focus": "jewellery making charges",
        "hero": "gemstones.webp",
        "inline": "jewellery-videography.webp",
        "hero_alt": "Jewellery pieces prepared for checking and recording",
        "inline_alt": "Jewellery being examined and recorded in the laboratory",
        "caption": "Independent laboratory checking turns claims about jewellery making charges into a record you can verify.",
        "sections": [
            [
                "What making charges cover",
                "Making charges pay for design, craftsmanship, finishing and the jeweller's overheads. Intricate handmade work legitimately costs more than simple machine-made pieces.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Percentage or per gram",
                "Charges may be quoted as a percentage of gold value or a rate per gram. Convert both to a total figure before comparing shops.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Wastage claims",
                "Some bills include wastage allowances. Ask exactly what each line means and whether it applies again at exchange time.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Compare the final total",
                "Two bills with different charge structures can end at similar totals. Judge the complete price, quality and after-sales terms together.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ]
        ],
        "checks": [
            "Convert charges to totals",
            "Question wastage lines",
            "Ask exchange terms",
            "Compare final prices"
        ],
        "intro": [
            "Whether you are buying your first piece or checking family jewellery, jewellery making charges deserves a calm look before money changes hands. Here is what matters, and what can safely be ignored.",
            "This article focuses on jewellery making charges, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to jewellery making charges: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to jewellery making charges: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "Making Charges Explained: Reading a Jewellery Bill | CIL India"
    },
    {
        "title": "Old Gold Exchange: Checks That Protect Your Value",
        "slug": "old-gold-exchange-checks-that-protect-your-value",
        "category": "Buying Guide",
        "category_slug": "buying-guide",
        "focus": "old gold exchange",
        "hero": "jewellery-videography.webp",
        "inline": "gemstones.webp",
        "hero_alt": "Jewellery being examined and recorded in the laboratory",
        "inline_alt": "Jewellery pieces prepared for checking and recording",
        "caption": "Independent laboratory checking turns claims about old gold exchange into a record you can verify.",
        "sections": [
            [
                "Purity testing first",
                "Exchange value follows tested purity and net weight. Ask how purity was tested and watch weighing happen in front of you.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Stones and fittings removed",
                "Stones, enamel and non-gold parts do not count as gold weight. A clear deduction list prevents misunderstanding.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Rate applied",
                "Confirm which day's rate and which karat rate is being applied to your old gold, and how it compares with the new purchase rate.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Paper trail",
                "Keep the exchange calculation in writing with the new invoice. It answers questions if figures are queried later.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ]
        ],
        "checks": [
            "Watch weighing and testing",
            "List all deductions",
            "Confirm rate applied",
            "Keep written calculation"
        ],
        "intro": [
            "Buying jewellery is easier when old gold exchange is understood in plain words rather than sales language. This guide explains what to look at, what to ask, and how a laboratory record helps you decide with confidence.",
            "This article focuses on old gold exchange, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to old gold exchange: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to old gold exchange: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "Old Gold Exchange: Checks That Protect Your Value | CIL India"
    },
    {
        "title": "Silver Jewellery: Purity, Tarnish and Everyday Care",
        "slug": "silver-jewellery-purity-tarnish-and-everyday-care",
        "category": "Guides",
        "category_slug": "guides",
        "focus": "silver jewellery care",
        "hero": "jewellery-videography.webp",
        "inline": "gemstones.webp",
        "hero_alt": "Jewellery being examined and recorded in the laboratory",
        "inline_alt": "Jewellery pieces prepared for checking and recording",
        "caption": "Independent laboratory checking turns claims about silver jewellery care into a record you can verify.",
        "sections": [
            [
                "Sterling silver standard",
                "Sterling silver is 92.5 percent pure silver, often marked 925. Lower purity alloys exist and should be priced accordingly.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Why silver tarnishes",
                "Silver reacts with sulphur in air and on skin, forming a dark surface layer. Tarnish is normal and usually removable with gentle polishing.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Stones in silver",
                "Silver settings suit many gemstones, but soft metal needs sound craftsmanship to hold stones securely over time.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Buying checks",
                "Look for purity marks, clear weight and honest stone disclosure, just as with gold, scaled to the price of the piece.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ]
        ],
        "checks": [
            "Look for 925 mark",
            "Polish tarnish gently",
            "Check stone settings",
            "Ask stone disclosure"
        ],
        "intro": [
            "Most confusion around silver jewellery care disappears once the basics are separated from marketing. Below is a practical explanation for buyers and jewellers, written so it can be used at the counter.",
            "This article focuses on silver jewellery care, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to silver jewellery care: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to silver jewellery care: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "Silver Jewellery: Purity, Tarnish and Everyday Care | CIL India"
    },
    {
        "title": "Jewellery Videography: What a Video Record Shows",
        "slug": "jewellery-videography-what-a-video-record-shows",
        "category": "Guides",
        "category_slug": "guides",
        "focus": "jewellery videography records",
        "hero": "gemstones.webp",
        "inline": "jewellery-videography.webp",
        "hero_alt": "Jewellery pieces prepared for checking and recording",
        "inline_alt": "Jewellery being examined and recorded in the laboratory",
        "caption": "Independent laboratory checking turns claims about jewellery videography records into a record you can verify.",
        "sections": [
            [
                "Movement reveals condition",
                "Video shows a piece turning in light, revealing stones, settings and finish from several angles. Still photos can hide loose stones or dull areas.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Details recorded with it",
                "A videography record can carry article details, weights, metal, stone information and certification reference, so the visual and written records support each other.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Useful at sale and repair",
                "Customers can view the exact piece before or after purchase, and repair discussions start from an agreed record of condition.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Verify by code",
                "Each video has a code that opens its page online. Share that code with the customer so the record is always reachable.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ]
        ],
        "checks": [
            "Watch the full rotation",
            "Read recorded details",
            "Share the video code",
            "Link certificate reference"
        ],
        "intro": [
            "Whether you are buying your first piece or checking family jewellery, jewellery videography records deserves a calm look before money changes hands. Here is what matters, and what can safely be ignored.",
            "This article focuses on jewellery videography records, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to jewellery videography records: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to jewellery videography records: what to check, what to ask, and how laboratory certification and online verification protect your…",
        "seo_title": "Jewellery Videography: What a Video Record Shows | CIL India"
    },
    {
        "title": "Video Codes Explained: Opening Your Jewellery Record Online",
        "slug": "video-codes-explained-opening-your-jewellery-record-online",
        "category": "Guides",
        "category_slug": "guides",
        "focus": "jewellery video codes",
        "hero": "jewellery-videography.webp",
        "inline": "gemstones.webp",
        "hero_alt": "Jewellery being examined and recorded in the laboratory",
        "inline_alt": "Jewellery pieces prepared for checking and recording",
        "caption": "Independent laboratory checking turns claims about jewellery video codes into a record you can verify.",
        "sections": [
            [
                "The code is the key",
                "The video code printed on your card opens the videography page for that exact piece. Type it exactly, including the starting letter.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "What the page shows",
                "The page plays the video and lists recorded details such as article, metal, weights and certification reference where available.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "If a code fails",
                "Check each character once more, or scan the QR code if provided. Persistent failure is worth a call to the laboratory with the card in hand.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Keep codes with invoices",
                "Store the video card with the bill and certificate. Together they form the complete identity set for the piece.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ]
        ],
        "checks": [
            "Type the full code",
            "Scan QR where available",
            "Check recorded details",
            "File card with invoice"
        ],
        "intro": [
            "Buying jewellery is easier when jewellery video codes is understood in plain words rather than sales language. This guide explains what to look at, what to ask, and how a laboratory record helps you decide with confidence.",
            "This article focuses on jewellery video codes, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to jewellery video codes: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to jewellery video codes: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "Video Codes Explained: Opening Your Jewellery Record Online"
    },
    {
        "title": "QR Codes on Certificates: Verifying Safely",
        "slug": "qr-codes-on-certificates-verifying-safely",
        "category": "Guides",
        "category_slug": "guides",
        "focus": "certificate QR verification",
        "hero": "lab-grading.webp",
        "inline": "hero-diamond.webp",
        "hero_alt": "A gemologist grading a stone in the CIL India laboratory",
        "inline_alt": "A diamond checked closely under laboratory light",
        "caption": "Independent laboratory checking turns claims about certificate QR verification into a record you can verify.",
        "sections": [
            [
                "Scan, then read the address",
                "A genuine QR code should open the laboratory's own website. Check the domain name before trusting the page that loads.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Match the record",
                "The opened record should carry the same code and describe the same piece. A generic page or mismatched details are warning signs.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Typed codes work too",
                "If scanning is difficult, type the code into the search box on the official site. Both routes should reach the same record.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Report suspicious cards",
                "If a card opens an unfamiliar site or asks for payment to view a report, stop and contact the laboratory directly on its published number.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ]
        ],
        "checks": [
            "Check the domain name",
            "Match code and details",
            "Use official search too",
            "Never pay to view reports"
        ],
        "intro": [
            "Most confusion around certificate QR verification disappears once the basics are separated from marketing. Below is a practical explanation for buyers and jewellers, written so it can be used at the counter.",
            "This article focuses on certificate QR verification, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to certificate QR verification: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to certificate QR verification: what to check, what to ask, and how laboratory certification and online verification protect your…",
        "seo_title": "QR Codes on Certificates: Verifying Safely | CIL India"
    },
    {
        "title": "Report Number Mismatch: What to Do Before Paying",
        "slug": "report-number-mismatch-what-to-do-before-paying",
        "category": "Buying Guide",
        "category_slug": "buying-guide",
        "focus": "certificate number mismatch",
        "hero": "hero-diamond.webp",
        "inline": "lab-grading.webp",
        "hero_alt": "A diamond checked closely under laboratory light",
        "inline_alt": "A gemologist grading a stone in the CIL India laboratory",
        "caption": "Independent laboratory checking turns claims about certificate number mismatch into a record you can verify.",
        "sections": [
            [
                "Stop and compare",
                "If the certificate number, invoice and piece do not agree, pause the purchase. Most mismatches are clerical, but they must be corrected before money changes hands.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Check measurements",
                "Stone measurements and weights on the report should fit the piece in front of you. Large differences suggest the wrong report entirely.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Ask for correction in writing",
                "Corrected invoices or reissued paperwork should be provided before completion, not promised for later.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Independent confirmation",
                "When doubt remains, an independent laboratory check settles identity. That small cost is minor beside a major purchase.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ]
        ],
        "checks": [
            "Pause on any mismatch",
            "Compare measurements",
            "Get corrections in writing",
            "Seek independent checks"
        ],
        "intro": [
            "Whether you are buying your first piece or checking family jewellery, certificate number mismatch deserves a calm look before money changes hands. Here is what matters, and what can safely be ignored.",
            "This article focuses on certificate number mismatch, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to certificate number mismatch: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to certificate number mismatch: what to check, what to ask, and how laboratory certification and online verification protect your…",
        "seo_title": "Report Number Mismatch: What to Do Before Paying | CIL India"
    },
    {
        "title": "A Jeweller's Guide to Sending Stones for Certification",
        "slug": "a-jewellers-guide-to-sending-stones-for-certification",
        "category": "Trade",
        "category_slug": "trade",
        "focus": "sending stones for certification",
        "hero": "lab-grading.webp",
        "inline": "hero-diamond.webp",
        "hero_alt": "A gemologist grading a stone in the CIL India laboratory",
        "inline_alt": "A diamond checked closely under laboratory light",
        "caption": "Independent laboratory checking turns claims about sending stones for certification into a record you can verify.",
        "sections": [
            [
                "Prepare clear instructions",
                "State what examination is needed: identification, grading, treatment detection or videography. Clear instructions prevent delays and wrong reports.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Label every parcel",
                "Each stone or piece should carry a reference that matches your stock system. Laboratory codes then map cleanly back to your inventory.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Share relevant history",
                "Known treatments, previous reports and customer concerns help the laboratory focus its examination and wording.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Use reports at the counter",
                "Train staff to explain reports in plain language. A certificate only builds trust when the customer understands it.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ]
        ],
        "checks": [
            "State examination needed",
            "Label parcels clearly",
            "Share stone history",
            "Train counter staff"
        ],
        "intro": [
            "Buying jewellery is easier when sending stones for certification is understood in plain words rather than sales language. This guide explains what to look at, what to ask, and how a laboratory record helps you decide with confidence.",
            "This article focuses on sending stones for certification, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to sending stones for certification: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to sending stones for certification: what to check, what to ask, and how laboratory certification and online verification protect…",
        "seo_title": "A Jeweller's Guide to Sending Stones for Certification | CIL India"
    },
    {
        "title": "Training Counter Staff on Disclosure: Lab-Grown and Treated Stones",
        "slug": "training-counter-staff-on-disclosure-lab-grown-and-treated-stones",
        "category": "Trade",
        "category_slug": "trade",
        "focus": "staff disclosure training",
        "hero": "lab-grading.webp",
        "inline": "hero-diamond.webp",
        "hero_alt": "A gemologist grading a stone in the CIL India laboratory",
        "inline_alt": "A diamond checked closely under laboratory light",
        "caption": "Independent laboratory checking turns claims about staff disclosure training into a record you can verify.",
        "sections": [
            [
                "Plain words win trust",
                "Staff should be able to say natural, lab-grown, heated, filled or synthetic without hesitation. Vague language creates suspicion even when nothing is wrong.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Know the paperwork",
                "Every claim made at the counter should match the invoice and report. Training should include reading reports line by line.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Handle price questions",
                "Customers ask why similar-looking stones price differently. Origin and treatment disclosure is usually the honest answer.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Escalate doubt",
                "When staff cannot answer, the correct move is laboratory confirmation, not a confident guess.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ]
        ],
        "checks": [
            "Use plain disclosure words",
            "Match claims to paperwork",
            "Explain price differences",
            "Escalate uncertain cases"
        ],
        "intro": [
            "Most confusion around staff disclosure training disappears once the basics are separated from marketing. Below is a practical explanation for buyers and jewellers, written so it can be used at the counter.",
            "This article focuses on staff disclosure training, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to staff disclosure training: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to staff disclosure training: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "Training Counter Staff on Disclosure: Lab-Grown and Treated Stones"
    },
    {
        "title": "Cleaning Diamond Jewellery at Home Without Damage",
        "slug": "cleaning-diamond-jewellery-at-home-without-damage",
        "category": "Guides",
        "category_slug": "guides",
        "focus": "cleaning diamond jewellery",
        "hero": "gemstones.webp",
        "inline": "jewellery-videography.webp",
        "hero_alt": "Jewellery pieces prepared for checking and recording",
        "inline_alt": "Jewellery being examined and recorded in the laboratory",
        "caption": "Independent laboratory checking turns claims about cleaning diamond jewellery into a record you can verify.",
        "sections": [
            [
                "Warm water and mild soap",
                "Most diamond jewellery cleans safely in warm water with a drop of mild soap and a soft brush. Rinse well and dry with a lint-free cloth.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "What to avoid",
                "Harsh chemicals, abrasive powders and ultrasonic cleaners can harm some gemstones, treatments and delicate settings. When in doubt, ask a professional.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Check settings while cleaning",
                "Cleaning time is inspection time: look for loose stones, bent claws and worn links before they become losses.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Professional servicing",
                "An annual professional clean and setting check keeps pieces bright and secure, especially rings worn daily.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ]
        ],
        "checks": [
            "Use mild soap only",
            "Avoid harsh chemicals",
            "Inspect claws monthly",
            "Service rings annually"
        ],
        "intro": [
            "Whether you are buying your first piece or checking family jewellery, cleaning diamond jewellery deserves a calm look before money changes hands. Here is what matters, and what can safely be ignored.",
            "This article focuses on cleaning diamond jewellery, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to cleaning diamond jewellery: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to cleaning diamond jewellery: what to check, what to ask, and how laboratory certification and online verification protect your…",
        "seo_title": "Cleaning Diamond Jewellery at Home Without Damage | CIL India"
    },
    {
        "title": "Storing Jewellery Safely: Records, Boxes and Annual Checks",
        "slug": "storing-jewellery-safely-records-boxes-and-annual-checks",
        "category": "Guides",
        "category_slug": "guides",
        "focus": "storing jewellery safely",
        "hero": "jewellery-videography.webp",
        "inline": "gemstones.webp",
        "hero_alt": "Jewellery being examined and recorded in the laboratory",
        "inline_alt": "Jewellery pieces prepared for checking and recording",
        "caption": "Independent laboratory checking turns claims about storing jewellery safely into a record you can verify.",
        "sections": [
            [
                "Separate pieces",
                "Diamonds can scratch softer stones and metal. Store pieces in separate pouches or compartments, with chains fastened to prevent tangles.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "Documents apart from jewellery",
                "Keep certificates, invoices and video cards in a document file, with digital copies elsewhere. Records should survive even if jewellery is lost.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Annual condition check",
                "Once a year, inspect claws, clasps and threads, and confirm report codes still open online. Small repairs early prevent expensive losses.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Update the record",
                "After repair, resizing or stone replacement, note the change with the paperwork so the file still describes the piece accurately.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ]
        ],
        "checks": [
            "Store pieces separately",
            "Back up documents digitally",
            "Check settings yearly",
            "Note every repair"
        ],
        "intro": [
            "Buying jewellery is easier when storing jewellery safely is understood in plain words rather than sales language. This guide explains what to look at, what to ask, and how a laboratory record helps you decide with confidence.",
            "This article focuses on storing jewellery safely, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to storing jewellery safely: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to storing jewellery safely: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "Storing Jewellery Safely: Records, Boxes and Annual Checks | CIL India"
    },
    {
        "title": "Laser Inscription on Diamonds: Matching Stone to Report",
        "slug": "laser-inscription-on-diamonds-matching-stone-to-report",
        "category": "Diamond Guide",
        "category_slug": "diamond-guide",
        "focus": "diamond laser inscription",
        "hero": "lab-grading.webp",
        "inline": "hero-diamond.webp",
        "hero_alt": "A gemologist grading a stone in the CIL India laboratory",
        "inline_alt": "A diamond checked closely under laboratory light",
        "caption": "Independent laboratory checking turns claims about diamond laser inscription into a record you can verify.",
        "sections": [
            [
                "What the inscription is",
                "Many certified diamonds carry the report number laser-inscribed on the girdle, invisible to the naked eye. Under magnification it links that exact stone to its paperwork.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ],
            [
                "Checking it at purchase",
                "Ask the jeweller to show the inscription under a microscope or loupe and compare it digit by digit with the certificate. It takes a minute and removes doubt.",
                "None of this requires specialist knowledge from the buyer. It requires asking for the facts in writing, matching them to the piece in hand, and verifying the code online before completing the purchase. That habit protects almost every jewellery decision."
            ],
            [
                "Inscription is not grading",
                "An inscription proves identity, not quality. Grades, origin and treatment findings still come from the laboratory examination recorded on the report.",
                "In practice, this is where an independent record earns its keep: the finding is written down, tied to a code, and can be checked again later by the customer, the jeweller or anyone the piece passes to. Opinions at a counter are useful, but a verifiable record is what settles questions months afterwards."
            ],
            [
                "After repair or repolishing",
                "Work on the girdle can remove or alter an inscription. If a stone is repaired, ask for the record to be updated so identity remains clear.",
                "It also pays to compare like with like. Two pieces can look similar under shop lighting yet differ in the details recorded on paper, and those details are usually what explain a price difference. Reading the record side by side with the piece keeps the comparison honest."
            ]
        ],
        "checks": [
            "View inscription under magnification",
            "Match digits to certificate",
            "Verify code online",
            "Update record after repairs"
        ],
        "intro": [
            "Most confusion around diamond laser inscription disappears once the basics are separated from marketing. Below is a practical explanation for buyers and jewellers, written so it can be used at the counter.",
            "This article focuses on diamond laser inscription, with the checks that matter in real purchases rather than theory alone. Keep it beside the invoice and certificate when you compare pieces, and use the checklist near the end before you pay."
        ],
        "closing": [
            [
                [
                    "CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later. Read more about ",
                    null
                ],
                [
                    "reports and certifications",
                    "/reports-and-certifications"
                ],
                [
                    " and ",
                    null
                ],
                [
                    "jewellery videography",
                    "/videography"
                ],
                [
                    ", or check an existing record from the search box on the home page.",
                    null
                ]
            ],
            [
                [
                    "If you would like a piece checked, or an existing report explained line by line, ",
                    null
                ],
                [
                    "contact CIL India",
                    "/contact"
                ],
                [
                    " or call and WhatsApp ",
                    null
                ],
                [
                    "+91 98787 88318",
                    "tel:+919878788318"
                ],
                [
                    ". Bring the invoice and any earlier paperwork with the piece.",
                    null
                ]
            ],
            "Keep every paper together from day one: invoice, certificate, videography card and payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded, and where that record can be checked online."
        ],
        "excerpt": "A practical guide to diamond laser inscription: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "meta_description": "A practical guide to diamond laser inscription: what to check, what to ask, and how laboratory certification and online verification protect your purchase.",
        "seo_title": "Laser Inscription on Diamonds: Matching Stone to Report | CIL India"
    }
]
JSON;
}
