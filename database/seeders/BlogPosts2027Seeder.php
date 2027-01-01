<?php

namespace Database\Seeders;

use App\Enums\BlogPostStatus;
use App\Models\Blog\BlogCategory;
use App\Models\Blog\BlogPost;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Ten SEO articles for the CIL blog: five published, five kept as drafts for
 * staff to review and schedule (Admin → Blog → Publish → Schedule for later;
 * a future published_at becomes visible on its own, no cron needed).
 * Idempotent — existing slugs are left exactly as staff have them, and older
 * draft posts are never touched.
 */
class BlogPosts2027Seeder extends Seeder
{
    public function run(): void
    {
        $author = User::query()->orderBy('id')->first();

        if (! $author) {
            return;
        }

        foreach (self::posts() as $index => $post) {
            if (BlogPost::withTrashed()->where('slug', $post['slug'])->exists()) {
                continue;
            }

            $category = BlogCategory::firstOrCreate(
                ['slug' => $post['category_slug']],
                ['name' => $post['category']],
            );

            $published = $post['status'] === BlogPostStatus::Published;

            $created = new BlogPost;
            $created->forceFill([
                'title' => $post['title'],
                'slug' => $post['slug'],
                'excerpt' => $post['excerpt'],
                'body' => self::doc($post['body']),
                'author_id' => $author->id,
                'seo_title' => $post['seo_title'],
                'meta_description' => $post['meta_description'],
                'status' => $post['status'],
                // Stagger the published five over the last few days so the
                // blog index reads naturally instead of five posts at once.
                'published_at' => $published ? now()->subDays(4 - $index)->setTime(10, 0) : null,
            ])->save();

            $created->categories()->syncWithoutDetaching([$category->id]);
        }
    }

    /**
     * @param  list<array{0: string, 1: mixed}>  $blocks  [type, content]
     *         h2 | li take plain text; p takes plain text or a list of
     *         [text, href|null] segments for inline links.
     */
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

            if ($type === 'h2') {
                $content[] = ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => $text]]];

                continue;
            }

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
        }

        $flushList();

        return ['type' => 'doc', 'content' => $content];
    }

    private static function posts(): array
    {
        $certificates = '/reports-and-certifications';
        $videography = '/videography';
        $contact = '/contact';
        $phone = 'tel:+919878788318';
        $whatsapp = 'https://wa.me/919878788318';

        return [
            [
                'status' => BlogPostStatus::Published,
                'title' => 'Why Diamond Certification Matters Before You Buy',
                'slug' => 'why-diamond-certification-matters-before-you-buy',
                'category' => 'Diamond Guide',
                'category_slug' => 'diamond-guide',
                'excerpt' => 'A diamond certificate records identity, quality and origin in writing. Here is what certification protects, and what to check before you pay.',
                'seo_title' => 'Why Diamond Certification Matters | CIL India',
                'meta_description' => 'Why diamond certification matters before you buy: identity, grading, origin disclosure and online verification, explained by CIL, Chandigarh.',
                'body' => [
                    ['p', 'Diamonds are bought on trust, but trust works best when it is written down. A diamond certificate is that written record: it identifies the stone, grades its quality and states what the laboratory found. Before money changes hands, the certificate is the one document that turns a sales conversation into verifiable fact.'],
                    ['h2', 'What a certificate actually tells you'],
                    ['li', 'Identity: whether the stone is a natural diamond, a lab-grown diamond, or something else entirely.'],
                    ['li', 'Quality: the graded colour, clarity, cut and carat weight of the stone.'],
                    ['li', 'Measurements and details that tie the report to one specific article.'],
                    ['li', 'A unique certificate number that anyone can verify online.'],
                    ['h2', 'Why appearance is not enough'],
                    ['p', 'Two diamonds can look identical in a showcase and differ greatly in origin and value. Lab-grown diamonds are real diamonds, simulants imitate the look, and treatments can improve appearance. None of this is reliably visible to the eye, which is why identification belongs in a laboratory with screening instruments, not at the counter.'],
                    ['h2', 'Certification protects both sides'],
                    ['p', 'For the buyer, a certificate means the price paid matches the stone received, and future exchange, resale or insurance discussions start from a documented fact. For the jeweller, certification justifies pricing and answers the hardest customer questions with a report the customer can check independently.'],
                    ['p', [['You can read more about how CIL reports work on our ', null], ['Reports & Certifications', $certificates], [' page. Questions about a stone you are considering? Call or WhatsApp CIL on ', null], ['98787 88318', $phone], ['.', null]]],
                ],
            ],
            [
                'status' => BlogPostStatus::Published,
                'title' => 'How to Verify a CIL Certificate or Video Online',
                'slug' => 'how-to-verify-cil-certificate-or-video-online',
                'category' => 'Guides',
                'category_slug' => 'guides',
                'excerpt' => 'Every CIL certificate and video has a unique code. Enter it in the search box and the original record opens — here is how verification works.',
                'seo_title' => 'Verify a CIL Certificate or Video Online | CIL India',
                'meta_description' => 'Verify any CIL certificate, report or jewellery video online with its unique code. Step-by-step guide from CIL, Chandigarh.',
                'body' => [
                    ['p', 'A certificate is only useful if anyone can check it. That is why every CIL certificate, report and jewellery video carries a unique code, printed on the document and encoded in its QR code. Verification takes seconds and needs no account.'],
                    ['h2', 'Step by step'],
                    ['li', 'Find the code on your certificate, report or video card, or scan the printed QR code with your phone camera.'],
                    ['li', 'Open the CIL website and enter the code in the Certificate / Video code search box.'],
                    ['li', 'A certificate code opens the certificate itself, with the terms and conditions beside it.'],
                    ['li', 'A video code opens the video with the article details recorded by our team.'],
                    ['h2', 'What you should see'],
                    ['p', 'The record that opens is the laboratory record, not a copy supplied by a seller. If the code on your document opens a record that matches your article, the document is genuine. If no record is found, check the code for typing mistakes first — then contact the laboratory before completing a purchase.'],
                    ['h2', 'Why this matters'],
                    ['p', 'Paper can be copied and screenshots can be edited, but the online record is controlled by the laboratory. Verification protects buyers from altered documents and protects honest jewellers from doubt. It also means a certificate issued years ago can still be checked today, which is exactly how it should be.'],
                    ['p', [['Read about ', null], ['Reports & Certifications', $certificates], [' and ', null], ['jewellery videography', $videography], [', or ', null], ['contact CIL', $contact], [' on ', null], ['98787 88318', $whatsapp], [' if a code does not verify.', null]]],
                ],
            ],
            [
                'status' => BlogPostStatus::Published,
                'title' => 'Gemstone Identification: Telling Natural, Synthetic and Treated Stones Apart',
                'slug' => 'gemstone-identification-natural-synthetic-treated',
                'category' => 'Gemstones',
                'category_slug' => 'gemstones',
                'excerpt' => 'Natural, synthetic and treated gemstones can look alike but differ in value. How laboratory identification separates them, and why disclosure matters.',
                'seo_title' => 'Gemstone Identification: Natural vs Synthetic | CIL',
                'meta_description' => 'How gemstone identification separates natural, synthetic and treated stones, why it affects value, and what buyers should ask. CIL, Chandigarh.',
                'body' => [
                    ['p', 'A ruby, sapphire or emerald carries its value in its origin as much as its colour. Natural stones formed in the earth, synthetic stones grown in a laboratory, and natural stones improved by treatment can sit side by side in a tray looking remarkably similar — while their prices differ widely. Identification is how the trade tells them apart with certainty.'],
                    ['h2', 'Three questions every stone must answer'],
                    ['li', 'What is it? The gemstone species and variety must be identified first.'],
                    ['li', 'Where did it grow? Natural or synthetic origin changes value and must be disclosed.'],
                    ['li', 'Has it been treated? Heating, filling and other treatments affect durability and price.'],
                    ['h2', 'How the laboratory decides'],
                    ['p', 'Gemologists combine magnification, refractometry, spectroscopy and other instruments to read the internal evidence of how a stone grew. Growth patterns, inclusions and trace characteristics tell a story that surface appearance cannot. The findings are recorded on a report so the conclusion travels with the stone.'],
                    ['h2', 'What buyers and jewellers should do'],
                    ['p', 'Buyers should ask for a report on any significant coloured stone and verify it online. Jewellers should identify stock before pricing it, because a synthetic stone sold as natural — even by mistake — damages trust far beyond one transaction. Disclosure is not a weakness in selling; it is the foundation of a price both sides can defend.'],
                    ['p', [['CIL identifies diamonds, gemstones and jewellery in Chandigarh. See ', null], ['Reports & Certifications', $certificates], [' or call ', null], ['98787 88318', $phone], [' to discuss a stone.', null]]],
                ],
            ],
            [
                'status' => BlogPostStatus::Published,
                'title' => 'Buying Diamond Jewellery: Seven Checks Before You Pay',
                'slug' => 'buying-diamond-jewellery-seven-checks-before-you-pay',
                'category' => 'Buying Guide',
                'category_slug' => 'buying-guide',
                'excerpt' => 'Certificate, code verification, metal purity, weight and billing: seven practical checks that protect a diamond jewellery purchase.',
                'seo_title' => 'Buying Diamond Jewellery: 7 Checks | CIL India',
                'meta_description' => 'Seven checks before buying diamond jewellery: certification, online code verification, gold purity, weights, billing and exchange terms.',
                'body' => [
                    ['p', 'Diamond jewellery is usually bought for a celebration, which makes it easy to skip the paperwork. A few minutes of checking before you pay can prevent years of doubt afterwards. These seven checks apply whether you buy from a family jeweller or a large chain.'],
                    ['h2', 'The seven checks'],
                    ['li', 'Certificate: ask for a laboratory certificate or report for the diamond, not only a shop guarantee card.'],
                    ['li', 'Verify the code: enter the certificate code on the laboratory website yourself and match the record to your article.'],
                    ['li', 'Origin disclosure: confirm in writing whether the diamond is natural or lab-grown.'],
                    ['li', 'Metal purity: check the karat or hallmark of the gold and confirm it on the bill.'],
                    ['li', 'Weights: note the gross weight, metal weight and diamond weight separately.'],
                    ['li', 'Price breakup: ask how metal, diamond, making charges and taxes add up to the total.'],
                    ['li', 'Exchange terms: understand buy-back and exchange conditions before, not after, the purchase.'],
                    ['h2', 'If something does not match'],
                    ['p', 'If a code does not verify, a weight differs, or origin is unclear, pause the purchase and ask questions. A good jeweller welcomes verification; hesitation about paperwork is itself information. Independent identification is available before you commit.'],
                    ['p', [['Learn how ', null], ['CIL certification', $certificates], [' works, or ', null], ['contact us', $contact], [' on ', null], ['98787 88318', $whatsapp], [' for identification before you buy.', null]]],
                ],
            ],
            [
                'status' => BlogPostStatus::Published,
                'title' => 'Gold Purity Explained: Karat, Hallmarking and Weight',
                'slug' => 'gold-purity-explained-karat-hallmarking-weight',
                'category' => 'Buying Guide',
                'category_slug' => 'buying-guide',
                'excerpt' => 'Karat, hallmarking and weight decide what gold jewellery is worth. A clear explanation of purity marks and what to confirm on your bill.',
                'seo_title' => 'Gold Purity Explained: Karat & Hallmark | CIL India',
                'meta_description' => 'Gold purity explained: what karat means, how hallmarking works, and why gross and net weight matter when buying gold jewellery.',
                'body' => [
                    ['p', 'Gold jewellery is priced by purity and weight, so those two numbers deserve the same attention as design. Karat expresses purity, hallmarking certifies it, and the bill should record both clearly. Understanding the three protects you at purchase and at exchange.'],
                    ['h2', 'What karat means'],
                    ['p', 'Pure gold is 24 karat. Jewellery gold is alloyed with other metals for strength, so 22 karat, 18 karat and 14 karat describe the proportion of pure gold in the piece. Higher karat means more gold content; lower karat is often harder and better suited to settings that hold stones securely. Neither is automatically better — the right choice depends on the design and use.'],
                    ['h2', 'Hallmarking'],
                    ['p', 'A hallmark is an official stamp confirming that the metal purity was tested against a standard. Look for the hallmark on the article and make sure the purity on the bill matches it. For diamond and gemstone jewellery, remember that the hallmark covers the metal; the stones need their own identification and report.'],
                    ['h2', 'Weight: gross versus net'],
                    ['li', 'Gross weight is the full article, stones included.'],
                    ['li', 'Net metal weight excludes stones and is what metal value is calculated on.'],
                    ['li', 'Stone weight should be recorded separately, in carats for diamonds.'],
                    ['p', 'Ask for all three figures on the bill. At exchange or resale, the same breakup decides what you receive, so clarity today is money later.'],
                    ['p', [['For diamond and gemstone identification alongside your gold purchase, see ', null], ['Reports & Certifications', $certificates], [' or call CIL on ', null], ['98787 88318', $phone], ['.', null]]],
                ],
            ],
            [
                'status' => BlogPostStatus::Draft,
                'title' => 'The 4Cs in Practice: Balancing Cut, Colour, Clarity and Carat',
                'slug' => '4cs-in-practice-balancing-cut-colour-clarity-carat',
                'category' => 'Diamond Guide',
                'category_slug' => 'diamond-guide',
                'excerpt' => 'No single C makes a diamond beautiful. How cut, colour, clarity and carat trade against each other at a real budget.',
                'seo_title' => 'The 4Cs in Practice: Balancing Your Budget | CIL',
                'meta_description' => 'How to balance cut, colour, clarity and carat at a real budget, and which compromises the eye notices least. A practical diamond buying guide.',
                'body' => [
                    ['p', 'Most buyers meet the 4Cs as four separate grades, but a diamond is bought as one balance. At any fixed budget, raising one C means lowering another. The skill is knowing which trade-offs the eye notices and which it forgives.'],
                    ['h2', 'Cut first'],
                    ['p', 'Cut decides how much light returns to the eye, so it decides whether the diamond looks alive. Compromising cut to gain size usually disappoints: a larger dull stone draws less attention than a smaller brilliant one. If one grade deserves protection in the budget, it is cut.'],
                    ['h2', 'Colour and clarity: the forgiving grades'],
                    ['p', 'Small steps in colour are difficult to see once a diamond is set, especially in yellow gold. Likewise, many clarity inclusions are invisible without magnification. Buyers often pay for grades only a certificate can see, while the visible beauty was available for less. The report lets you choose knowingly instead of guessing.'],
                    ['h2', 'Carat and the magic sizes'],
                    ['p', 'Prices jump at round weights such as one carat, because demand concentrates there. A stone just below such a threshold can look the same size for noticeably less. Weight should be the last dial you turn, after the diamond already looks the way you want.'],
                    ['p', [['Compare the 4Cs on real reports through ', null], ['Reports & Certifications', $certificates], [', and verify any code before you decide. Questions: ', null], ['98787 88318', $whatsapp], ['.', null]]],
                ],
            ],
            [
                'status' => BlogPostStatus::Draft,
                'title' => 'Lab-Grown Diamonds and Disclosure: A Guide for Jewellers',
                'slug' => 'lab-grown-diamonds-disclosure-guide-for-jewellers',
                'category' => 'Trade',
                'category_slug' => 'trade',
                'excerpt' => 'Lab-grown diamonds are a legitimate product when disclosed clearly. How jewellers can sell both natural and lab-grown with confidence.',
                'seo_title' => 'Lab-Grown Diamond Disclosure Guide for Jewellers',
                'meta_description' => 'How jewellers can disclose lab-grown diamonds clearly, screen incoming stock, and protect trust while selling natural and lab-grown side by side.',
                'body' => [
                    ['p', 'Lab-grown diamonds have a legitimate place in the market. The problem is never the stone; it is unclear disclosure. Jewellers who separate, label and certify clearly can sell natural and lab-grown diamonds side by side without fear.'],
                    ['h2', 'Screen what comes in'],
                    ['li', 'Treat every parcel as unverified until screened, whatever the supplier says.'],
                    ['li', 'Keep natural and lab-grown stock physically and digitally separate.'],
                    ['li', 'Certify significant stones so origin is documented, not remembered.'],
                    ['h2', 'Say it plainly at the counter'],
                    ['p', 'Customers accept lab-grown diamonds readily when the difference is explained honestly: same material, different origin, different price. Trouble begins when origin is vague. Clear billing, clear tags and a verifiable report turn a difficult conversation into a selling point.'],
                    ['h2', 'Protect the business'],
                    ['p', 'One undisclosed stone can cost more in reputation than a year of margins. Screening and certification are inexpensive insurance, and they give staff a confident answer to the question every customer now asks.'],
                    ['p', [['CIL screens and certifies diamonds for the trade. See ', null], ['Reports & Certifications', $certificates], [' or ', null], ['contact us', $contact], [' on ', null], ['98787 88318', $phone], ['.', null]]],
                ],
            ],
            [
                'status' => BlogPostStatus::Draft,
                'title' => 'How to Read a Diamond Certificate, Line by Line',
                'slug' => 'how-to-read-a-diamond-certificate-line-by-line',
                'category' => 'Guides',
                'category_slug' => 'guides',
                'excerpt' => 'Certificate number, shape, measurements, grades and comments: what each line of a diamond report means and what to match with your stone.',
                'seo_title' => 'How to Read a Diamond Certificate | CIL India',
                'meta_description' => 'Read a diamond certificate line by line: number, shape, measurements, 4Cs, fluorescence and comments, and match the report to your stone.',
                'body' => [
                    ['p', 'A diamond certificate looks technical, but it follows a simple order: which stone, what shape, how big, how good, and what else the laboratory noticed. Reading it line by line takes two minutes and tells you whether the paper matches the diamond in your hand.'],
                    ['h2', 'Identity lines'],
                    ['li', 'Certificate number: the unique code; verify it online before anything else.'],
                    ['li', 'Shape and cutting style: round, oval, princess and so on.'],
                    ['li', 'Measurements: the stone dimensions in millimetres.'],
                    ['h2', 'Grading lines'],
                    ['li', 'Carat weight, colour grade, clarity grade and cut grade: the 4Cs.'],
                    ['li', 'Polish and symmetry: finishing quality of the facets.'],
                    ['li', 'Fluorescence: how the stone reacts under ultraviolet light.'],
                    ['h2', 'Comments and details'],
                    ['p', 'Comments record treatments, origin findings and other observations the grades alone do not capture. For jewellery reports, metal, gross weight and article details tie the report to the finished piece. If any line disagrees with the article — weight, shape or code — ask before you pay.'],
                    ['p', [['Every CIL report can be checked by its code. Start from ', null], ['Reports & Certifications', $certificates], [' or call ', null], ['98787 88318', $whatsapp], [' with your questions.', null]]],
                ],
            ],
            [
                'status' => BlogPostStatus::Draft,
                'title' => 'Gemstone Treatments: Why Disclosure Matters',
                'slug' => 'gemstone-treatments-why-disclosure-matters',
                'category' => 'Gemstones',
                'category_slug' => 'gemstones',
                'excerpt' => 'Heating, filling, coating and diffusion can improve a gemstone’s look. Why treatment disclosure affects price, care and trust.',
                'seo_title' => 'Gemstone Treatments and Disclosure | CIL India',
                'meta_description' => 'Common gemstone treatments, how they affect value and care, and why treatment disclosure on a laboratory report matters for buyers and jewellers.',
                'body' => [
                    ['p', 'Many gemstones are treated to improve colour or clarity. Treatment itself is a normal part of the trade; undisclosed treatment is the problem. A laboratory report records what was done to the stone so price and care can be judged honestly.'],
                    ['h2', 'Common treatments'],
                    ['li', 'Heating: widely used to improve colour in sapphires and rubies.'],
                    ['li', 'Filling: fractures filled to improve apparent clarity; affects durability.'],
                    ['li', 'Coating and diffusion: surface or near-surface colour changes.'],
                    ['li', 'Irradiation and dyeing: used on some stones to change colour.'],
                    ['h2', 'Why it changes value and care'],
                    ['p', 'An untreated stone of fine colour is rarer than a treated equivalent, so prices differ. Some treatments also limit cleaning methods and repair work: heat or chemicals that a natural stone tolerates can damage a filled one. Disclosure protects the stone as well as the buyer.'],
                    ['h2', 'Ask for it in writing'],
                    ['p', 'Whether you buy or sell, treatment status belongs on the report and the bill. Jewellers who disclose clearly price with confidence; buyers who insist on disclosure avoid paying untreated prices for treated goods.'],
                    ['p', [['CIL reports record identification and treatment findings. See ', null], ['Reports & Certifications', $certificates], [' or ', null], ['contact CIL', $contact], [' on ', null], ['98787 88318', $phone], ['.', null]]],
                ],
            ],
            [
                'status' => BlogPostStatus::Draft,
                'title' => 'Preparing Jewellery for Certification and Videography',
                'slug' => 'preparing-jewellery-for-certification-and-videography',
                'category' => 'Trade',
                'category_slug' => 'trade',
                'excerpt' => 'Clean articles, correct details and clear codes make certification and videography faster. A practical checklist for jewellers sending pieces to CIL.',
                'seo_title' => 'Preparing Jewellery for Certification & Video | CIL',
                'meta_description' => 'A jeweller checklist for sending articles for certification and videography: cleaning, details, weights, codes and what happens next at CIL.',
                'body' => [
                    ['p', 'Certification and videography go faster when articles arrive prepared. A few minutes of checking at the shop prevents delays, mismatched details and repeat visits. This checklist is what our team wishes every parcel included.'],
                    ['h2', 'Before you send'],
                    ['li', 'Clean each article gently so grading and video show the piece at its best.'],
                    ['li', 'List every article with its metal, karat, gross weight and stone details as known.'],
                    ['li', 'Mark any known treatment, repair or loose stone honestly.'],
                    ['li', 'Keep each article separately packed and labelled to match your list.'],
                    ['h2', 'Codes and records'],
                    ['p', 'Each certificate and video receives a unique code that customers can verify online. Keeping your own list of which code belongs to which article makes billing, tagging and after-sales service simple. Share the video link and certificate code with the customer at sale; verification builds confidence long after the purchase.'],
                    ['h2', 'After the report'],
                    ['p', 'Check the report and video against your list when they return, and raise any mismatch immediately. The online record is the reference your customer will trust, so accuracy at this stage protects every later conversation.'],
                    ['p', [['Explore ', null], ['certification', $certificates], [' and ', null], ['videography', $videography], [', or call CIL on ', null], ['98787 88318', $whatsapp], [' to plan a parcel.', null]]],
                ],
            ],
        ];
    }
}
