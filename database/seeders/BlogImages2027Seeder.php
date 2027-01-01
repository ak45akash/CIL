<?php

namespace Database\Seeders;

use App\Actions\Media\StoreMediaFile;
use App\Models\Blog\BlogPost;
use App\Models\Media\MediaFile;
use App\Models\User;
use App\Support\Blog\BlogContent;
use Illuminate\Database\Seeder;

/**
 * Gives every blog post a hero (featured) image, one relevant in-article
 * image and a little extra SEO depth. Images are the licence-safe generated
 * diamond / gemstone / laboratory pictures already used on the site
 * (public/images/v4), imported into the media library as light WebP files
 * with proper alt text. Idempotent: posts that already have a featured
 * image, an in-article image or the extra section are left untouched, and
 * draft posts stay drafts.
 */
class BlogImages2027Seeder extends Seeder
{
    public function run(): void
    {
        $actor = User::query()->orderBy('id')->first();

        if (! $actor) {
            return;
        }

        foreach (self::plan() as $slug => $item) {
            $post = BlogPost::query()->where('slug', $slug)->first();

            if ($post) {
                $this->dress($actor, $post, $item);
            }
        }

        // Older sample posts: any post still without a hero image gets one,
        // rotating through the same licence-safe pictures.
        $rotation = array_values(self::plan());
        $index = 0;

        BlogPost::query()->whereNull('featured_media_id')->orderBy('id')->each(
            function (BlogPost $post) use ($actor, $rotation, &$index) {
                $this->dress($actor, $post, $rotation[$index++ % count($rotation)], extraSection: false);
            }
        );
    }

    /** @param array{hero: string, hero_alt: string, inline: string, inline_alt: string, caption: string, heading: string, paragraphs: list<string>} $item */
    private function dress(User $actor, BlogPost $post, array $item, bool $extraSection = true): void
    {
        if (! $post->featured_media_id) {
            $hero = $this->import($actor, $item['hero'], $post->title, $item['hero_alt']);
            $hero && $post->forceFill(['featured_media_id' => $hero->id])->save();
        }

        $body = $post->body ?? ['type' => 'doc', 'content' => []];
        $content = $body['content'] ?? [];
        $changed = false;

        if (BlogContent::mediaIds($body) === []) {
            $inline = $this->import($actor, $item['inline'], $item['caption'], $item['inline_alt']);

            if ($inline) {
                // Sit the picture after the second block so it breaks up the
                // opening text instead of crowding the hero image.
                $block = [
                    'type' => 'customBlock',
                    'attrs' => [
                        'id' => 'library-image',
                        'config' => [
                            'media_id' => $inline->id,
                            'alt' => $item['inline_alt'],
                            'caption' => $item['caption'],
                            'width' => 'wide',
                        ],
                    ],
                ];
                array_splice($content, min(2, count($content)), 0, [$block]);
                $changed = true;
            }
        }

        if ($extraSection && ! str_contains(json_encode($content) ?: '', $item['heading'])) {
            $content[] = ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [
                ['type' => 'text', 'text' => $item['heading']],
            ]];

            $paragraphs = [...$item['paragraphs'],
                'Whatever you are buying, the safest habit is the same: match the paper to the piece. Check that the code on the certificate or video card opens the correct record on this website, read the details recorded there, and ask about anything that does not match before you complete the purchase. That two-minute check is free, and it is exactly what the online verification on cilindia.in is for.',
                'CIL India examines diamonds, gemstones and jewellery in Chandigarh and records the result so it can be verified later by the customer, the jeweller or anyone the piece passes to. If you would like a piece checked, or you want an existing report explained line by line, call or WhatsApp +91 98787 88318 and the team will guide you.',
                'It also helps to keep every paper together from day one: the invoice, the certificate, any videography card and the payment receipt. Stored as one set, they answer almost every future question about the piece — what it is, what it weighed, what was recorded about the stone, and where that record can be checked online. Jewellers appreciate it too, because a complete set makes exchange, repair and resale conversations straightforward for everyone involved.',
            ];

            foreach ($paragraphs as $paragraph) {
                $content[] = ['type' => 'paragraph', 'content' => [
                    ['type' => 'text', 'text' => $paragraph],
                ]];
            }

            $changed = true;
        }

        if ($changed) {
            $body['content'] = $content;
            $post->forceFill(['body' => $body])->save();
        }
    }

    private function import(User $actor, string $file, string $title, string $alt): ?MediaFile
    {
        $path = public_path('images/v4/'.$file);

        if (! is_file($path)) {
            return null;
        }

        return app(StoreMediaFile::class)->handle($actor, $path, $file, [
            'title' => $title,
            'alt_text' => $alt,
            'is_public' => true,
        ], allowDuplicate: true);
    }

    /** @return array<string, array{hero: string, hero_alt: string, inline: string, inline_alt: string, caption: string, heading: string, paragraphs: list<string>}> */
    private static function plan(): array
    {
        return [
            'why-diamond-certification-matters-before-you-buy' => [
                'hero' => 'hero-diamond.webp',
                'hero_alt' => 'A loose diamond held in tweezers under laboratory light during certification',
                'inline' => 'lab-grading.webp',
                'inline_alt' => 'A gemologist grading a diamond with a loupe in the CIL India laboratory',
                'caption' => 'Independent grading checks the stone itself, not the seller’s description.',
                'heading' => 'What a certificate does for you after the purchase',
                'paragraphs' => [
                    'A certificate keeps working long after you leave the shop. If the jewellery is ever repaired, exchanged, resold or insured, the report number lets anyone confirm exactly which stone was examined and what was recorded about it. Keep the printed report with your invoice, and note the code printed on it — that code is what you enter on this website to see the record again.',
                    'If you are comparing two stones that look similar, read both reports side by side rather than relying on price alone. Small differences in cut, clarity or treatment disclosure explain most price gaps, and a clear report makes those differences easy to see before you pay.',
                ],
            ],
            'how-to-verify-cil-certificate-or-video-online' => [
                'hero' => 'lab-grading.webp',
                'hero_alt' => 'Checking a diamond report against the stone in the laboratory',
                'inline' => 'hero-diamond.webp',
                'inline_alt' => 'Close view of a certified diamond showing its facets',
                'caption' => 'The code printed on your card opens the same record online.',
                'heading' => 'If the code does not open',
                'paragraphs' => [
                    'Type the code exactly as printed, including any letter at the start of a video code. Most failed searches are a single digit typed wrongly, so check the number once more before worrying. Scanning the QR code on the card avoids typing altogether and opens the same page.',
                    'If the record still does not appear, contact CIL India on +91 98787 88318 with the code and a photo of the card. Staff can confirm whether the report was issued and help you reach the correct record.',
                ],
            ],
            'gemstone-identification-natural-synthetic-treated' => [
                'hero' => 'gemstones.webp',
                'hero_alt' => 'Coloured gemstones arranged for identification in a gemological laboratory',
                'inline' => 'lab-grading.webp',
                'inline_alt' => 'A gemologist examining a coloured stone under magnification',
                'caption' => 'Natural, synthetic and treated stones can look alike to the eye.',
                'heading' => 'Why identification matters for coloured stones',
                'paragraphs' => [
                    'Two stones of the same colour can differ greatly in value depending on whether they are natural, synthetic or treated. Identification separates those possibilities with tests that look inside the stone, rather than judging by colour and shine alone.',
                    'When you buy a significant coloured stone, ask what identification was done and whether any treatment was found. A written report gives you that answer in a form you can keep, show and verify later.',
                ],
            ],
            'buying-diamond-jewellery-seven-checks-before-you-pay' => [
                'hero' => 'jewellery-videography.webp',
                'hero_alt' => 'Diamond jewellery being examined and recorded before purchase',
                'inline' => 'hero-diamond.webp',
                'inline_alt' => 'A diamond checked closely before it is set in jewellery',
                'caption' => 'A few calm checks before payment prevent most disappointments.',
                'heading' => 'Take your time at the counter',
                'paragraphs' => [
                    'Good jewellers expect questions. Ask to see the certificate, match its number with the piece, and confirm the metal purity and total weight on the invoice before you pay. None of this takes long, and it is far easier than resolving a mismatch afterwards.',
                    'If anything cannot be explained clearly — a missing report, a weight that does not match, a treatment nobody will confirm — pause the purchase and get the piece checked independently first.',
                ],
            ],
            'gold-purity-explained-karat-hallmarking-weight' => [
                'hero' => 'jewellery-videography.webp',
                'hero_alt' => 'Gold jewellery weighed and checked for purity',
                'inline' => 'gemstones.webp',
                'inline_alt' => 'Jewellery pieces prepared for purity and weight checking',
                'caption' => 'Karat, hallmark and weight together decide what the gold is worth.',
                'heading' => 'Reading the invoice like a checker',
                'paragraphs' => [
                    'On the invoice, look for the karat, the hallmark details, the gross weight, the stone weight if any, and the net gold weight. The price of the gold part should follow from the net weight and the day’s rate for that purity.',
                    'When old jewellery is exchanged, the same figures decide its value. A clear breakup protects both sides and makes any later question easy to answer.',
                ],
            ],
            '4cs-in-practice-balancing-cut-colour-clarity-carat' => [
                'hero' => 'hero-diamond.webp',
                'hero_alt' => 'A diamond showing cut, colour and clarity under laboratory light',
                'inline' => 'lab-grading.webp',
                'inline_alt' => 'Grading a diamond against the 4Cs in the laboratory',
                'caption' => 'Cut shapes the sparkle; the other Cs set the character.',
                'heading' => 'Choosing where to spend',
                'paragraphs' => [
                    'Most buyers get the best result by protecting cut first, then choosing colour and clarity that look clean to the eye, and only then stretching for carat weight. A slightly smaller stone with a lively cut usually looks better on the hand than a heavier, dull one.',
                    'A grading report lets you compare that balance honestly across stones, instead of judging each one under different shop lighting.',
                ],
            ],
            'lab-grown-diamonds-disclosure-guide-for-jewellers' => [
                'hero' => 'lab-grading.webp',
                'hero_alt' => 'Laboratory screening to separate natural and lab-grown diamonds',
                'inline' => 'hero-diamond.webp',
                'inline_alt' => 'A lab-grown diamond examined under magnification',
                'caption' => 'Clear disclosure protects the jeweller as much as the buyer.',
                'heading' => 'Disclosure that builds trust',
                'paragraphs' => [
                    'Lab-grown diamonds have a legitimate place in the market when they are sold as what they are. The problems begin when origin is left vague. Naming the stone clearly on the invoice and the certificate keeps the customer informed and the jeweller protected.',
                    'Screening and certification give that disclosure a firm basis, so the conversation at the counter is about choice and price, not doubt.',
                ],
            ],
            'how-to-read-a-diamond-certificate-line-by-line' => [
                'hero' => 'lab-grading.webp',
                'hero_alt' => 'Reading a diamond certificate beside the stone it describes',
                'inline' => 'hero-diamond.webp',
                'inline_alt' => 'The diamond described by the certificate, held in tweezers',
                'caption' => 'Every line on the report answers a specific question.',
                'heading' => 'The lines buyers skip',
                'paragraphs' => [
                    'Comments and treatment disclosures are often skipped, yet they can matter as much as the headline grades. Read them before comparing prices, and ask what any unfamiliar term means for the stone in front of you.',
                    'Finally, match the report number to the piece and keep both together. That simple habit makes verification instant whenever it is needed.',
                ],
            ],
            'gemstone-treatments-why-disclosure-matters' => [
                'hero' => 'gemstones.webp',
                'hero_alt' => 'Treated and untreated gemstones compared in the laboratory',
                'inline' => 'lab-grading.webp',
                'inline_alt' => 'Checking a gemstone for treatment under magnification',
                'caption' => 'Treatment is common; hiding it is the problem.',
                'heading' => 'Care after treatment',
                'paragraphs' => [
                    'Some treatments also change how a stone should be cleaned and worn. Knowing what was done helps you care for the jewellery properly and avoid methods that could damage the stone or undo the treatment.',
                    'That is another reason disclosure belongs on paper, not just in conversation — the next owner, repairer or insurer needs the same facts.',
                ],
            ],
            'preparing-jewellery-for-certification-and-videography' => [
                'hero' => 'jewellery-videography.webp',
                'hero_alt' => 'Jewellery being filmed for a videography record',
                'inline' => 'gemstones.webp',
                'inline_alt' => 'Jewellery pieces cleaned and prepared for certification',
                'caption' => 'Clean, complete pieces give the clearest record.',
                'heading' => 'What to bring with the piece',
                'paragraphs' => [
                    'Bring any existing report, invoice or previous certificate with the jewellery. Earlier paperwork helps the laboratory match records and note anything that has changed since the piece was last examined.',
                    'Tell the staff about repairs, resized parts or replaced stones. Honest history leads to an accurate report, and an accurate report is what protects the value of the piece.',
                ],
            ],
        ];
    }
}
