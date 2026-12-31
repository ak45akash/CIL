<?php

namespace Database\Seeders;

use App\Enums\BlogPostStatus;
use App\Models\Blog\BlogCategory;
use App\Models\Blog\BlogPost;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Three SEO draft articles for staff to review, edit and schedule from
 * Admin → Blog (Publish → Schedule for later). Drafts only: nothing goes
 * live until staff publish/schedule it. Idempotent — existing slugs are
 * left exactly as staff have them.
 */
class BlogDraftsSeeder extends Seeder
{
    public function run(): void
    {
        $author = User::query()->orderBy('id')->first();

        if (! $author) {
            return;
        }

        foreach (self::posts() as $post) {
            if (BlogPost::withTrashed()->where('slug', $post['slug'])->exists()) {
                continue;
            }

            $category = BlogCategory::firstOrCreate(
                ['slug' => $post['category_slug']],
                ['name' => $post['category']],
            );

            $created = new BlogPost;
            $created->forceFill([
                'title' => $post['title'],
                'slug' => $post['slug'],
                'excerpt' => $post['excerpt'],
                'body' => self::doc($post['body']),
                'author_id' => $author->id,
                'seo_title' => $post['seo_title'],
                'meta_description' => $post['meta_description'],
                'status' => BlogPostStatus::Draft,
                'published_at' => null,
            ])->save();

            $created->categories()->syncWithoutDetaching([$category->id]);
        }
    }

    /** @param list<array{0: string, 1: string}> $blocks [type, text] — h2 | p | li */
    private static function doc(array $blocks): array
    {
        $content = [];
        $list = [];

        $flushList = function () use (&$content, &$list) {
            if ($list) {
                $content[] = ['type' => 'bulletList', 'content' => array_map(
                    fn (string $item) => ['type' => 'listItem', 'content' => [
                        ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $item]]],
                    ]],
                    $list,
                )];
                $list = [];
            }
        };

        foreach ($blocks as [$type, $text]) {
            if ($type === 'li') {
                $list[] = $text;

                continue;
            }

            $flushList();
            $content[] = $type === 'h2'
                ? ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => $text]]]
                : ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $text]]];
        }

        $flushList();

        return ['type' => 'doc', 'content' => $content];
    }

    private static function posts(): array
    {
        return [
            [
                'title' => 'Natural vs CVD Lab-Grown Diamonds: Why Identification Matters',
                'slug' => 'natural-vs-cvd-lab-grown-diamonds-identification',
                'category' => 'Diamond Guide',
                'category_slug' => 'diamond-guide',
                'excerpt' => 'CVD lab-grown diamonds can look identical to natural diamonds. Here is how identification works, and why it protects both buyers and jewellers.',
                'seo_title' => 'Natural vs CVD Lab-Grown Diamonds: Identification Guide',
                'meta_description' => 'How CVD lab-grown diamonds differ from natural diamonds, why visual inspection is not enough, and how laboratory identification and certification protect buyers and jewellers.',
                'body' => [
                    ['p', 'A CVD diamond is a real diamond. It has the same chemistry, the same hardness and, to the naked eye, the same fire as a diamond formed deep inside the earth over billions of years. The difference is origin: a CVD (Chemical Vapour Deposition) diamond is grown in a laboratory in a matter of weeks. That difference in origin creates a large difference in value — and it is invisible in the showcase.'],
                    ['h2', 'Why the eye cannot decide'],
                    ['p', 'Because lab-grown and natural diamonds share the same material, traditional visual tests fail. A loupe, a thermal tester, or years of experience at the counter cannot reliably separate them. Stones can enter the supply chain mixed, mislabelled, or simply misunderstood, and the error is usually discovered only when the stone reaches a laboratory — or a disappointed customer.'],
                    ['h2', 'How laboratory identification works'],
                    ['p', 'Identification looks at how the diamond grew, not how it looks. Advanced screening instruments examine the stone’s growth patterns and trace characteristics under controlled conditions. Natural diamonds carry the signatures of geological growth; CVD diamonds carry the signatures of the chamber they grew in. At CIL, every article is screened under advanced technology machines to identify the diamond’s naturality before it is graded and certified.'],
                    ['h2', 'What this means for buyers'],
                    ['li', 'You pay a natural-diamond price only for a natural diamond.'],
                    ['li', 'Your certificate records what the stone is, and can be verified online at any time.'],
                    ['li', 'Resale, exchange and insurance conversations start from a documented fact.'],
                    ['h2', 'What this means for jewellers'],
                    ['li', 'Stock is protected: mixed parcels are caught before they reach the counter.'],
                    ['li', 'Pricing is justified by a report your customer can check, not by assurance alone.'],
                    ['li', 'Reputation is protected when a customer asks the hardest question in the trade today.'],
                    ['p', 'CIL began as North India’s first CVD identification lab for the diamond industry, precisely because the region’s jewellers needed a local, certain answer. If you are buying, selling or certifying diamonds in Chandigarh or anywhere in North India, identification is no longer optional — it is the foundation of trust.'],
                ],
            ],
            [
                'title' => 'The 4Cs Explained: Cut, Colour, Clarity and Carat',
                'slug' => 'the-4cs-explained-cut-colour-clarity-carat',
                'category' => 'Diamond Guide',
                'category_slug' => 'diamond-guide',
                'excerpt' => 'Cut, colour, clarity and carat decide a diamond’s beauty and price. A clear, practical guide to what each C means on your certificate.',
                'seo_title' => 'The 4Cs Explained: Cut, Colour, Clarity & Carat Guide',
                'meta_description' => 'Understand the 4Cs of diamond grading — cut, colour, clarity and carat — what each means, how graders measure them, and how they appear on a CIL certificate.',
                'body' => [
                    ['p', 'Every diamond certificate speaks the same language: the 4Cs. Cut, colour, clarity and carat are the four qualities that together decide how beautiful a diamond looks and what it is worth. Understanding them turns a certificate from a document you file away into a tool you can buy with.'],
                    ['h2', 'Cut — the sparkle'],
                    ['p', 'Cut is the only C created entirely by human hands. It describes the diamond’s proportions, symmetry and polish — how well its facets return light to your eye as brilliance and fire. A well-cut diamond looks alive in any light; a poorly cut stone can look dull even if it is large, colourless and clean. When two diamonds weigh the same, cut is often why one stops you in your tracks and the other does not.'],
                    ['h2', 'Colour — the whiteness'],
                    ['p', 'Diamond colour is graded on a scale that runs from colourless to light yellow. The less colour a diamond shows, the rarer and more valuable it is. Colour is judged under controlled lighting against master stones, because shop lighting flatters almost everything. On your report, the colour grade tells you exactly where your stone sits — no guesswork, no lighting tricks.'],
                    ['h2', 'Clarity — the cleanliness'],
                    ['p', 'Clarity records the natural inclusions inside the diamond and marks on its surface, formed as the stone grew. Graders examine the diamond under magnification and record how clean it is. Many inclusions are invisible to the naked eye and do not affect beauty at all — but they affect value, which is why they belong on the certificate rather than in a sales conversation.'],
                    ['h2', 'Carat — the weight'],
                    ['p', 'Carat is simply weight: one carat equals 0.20 grams. It is the easiest C to understand and the easiest to misunderstand, because a heavier diamond is not automatically a better diamond. A smaller stone with an excellent cut can out-sparkle and out-value a larger, poorly cut one. Weight is measured precisely and printed on the certificate, because even small differences change price.'],
                    ['h2', 'Reading your CIL report'],
                    ['p', 'At CIL, qualified graders assess each C under controlled conditions with calibrated instruments, and the results are recorded on a certificate that anyone can verify online. Before you buy, read the 4Cs together — beauty lives in the balance of all four, not in any single number.'],
                ],
            ],
            [
                'title' => 'Why Jewellery Videography Sells: GemView, JewelView and Online Trust',
                'slug' => 'why-jewellery-videography-sells-gemview-jewelview',
                'category' => 'Videography',
                'category_slug' => 'videography',
                'excerpt' => 'Photographs cannot show how jewellery moves and fires. How detailed videography helps jewellers sell online and on social media with trust.',
                'seo_title' => 'Jewellery Videography for E-commerce & Social Media',
                'meta_description' => 'Why jewellery videography outsells photographs online: GemView and JewelView show sparkle, craftsmanship and detail with a verifiable video record for every piece.',
                'body' => [
                    ['p', 'In a store, jewellery sells itself in motion. A customer turns a ring under the light, watches the stone answer, and the decision is half made. Online, that moment disappears. A still photograph freezes the one thing jewellery does best — move light — and asks the customer to imagine the rest. Most do not. They scroll.'],
                    ['h2', 'The problem with photographs'],
                    ['li', 'Sparkle, fire and lustre cannot be judged from a flat image.'],
                    ['li', 'Craftsmanship — settings, finishing, symmetry — is hard to verify.'],
                    ['li', 'Customers hesitate, ask more questions, and return more often.'],
                    ['h2', 'What videography changes'],
                    ['p', 'A detailed jewellery video shows the piece from all angles, exactly as the camera sees it. The customer watches the stone fire, sees how the setting is finished, and judges scale and detail almost as if the piece were in their hand. For e-commerce product pages and social media alike, video answers the questions that stop a purchase — before they are asked.'],
                    ['h2', 'GemView and JewelView at CIL'],
                    ['p', 'GemView lets you see into diamonds and gemstones in detail, presenting the inside of the stone so its character can be studied and shared. JewelView is an authentic, elegant and accurate video of the finished valuable — no filters, no exaggeration. Every video is published on its own page with a unique video number, beside the details recorded by our team. Share the link on WhatsApp, Instagram or your online store, and any customer can open the record and verify what they are watching.'],
                    ['h2', 'Trust is the real product'],
                    ['p', 'Jewellery is a trust purchase. Videography that is honest, detailed and verifiable does more than decorate a listing — it proves the piece. Jewellers who show their work clearly sell with fewer doubts, fewer returns and stronger prices. That is why videography is no longer a luxury for online jewellery; it is the showcase itself.'],
                ],
            ],
        ];
    }
}
