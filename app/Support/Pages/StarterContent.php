<?php

namespace App\Support\Pages;

/**
 * Approved starter content for the fixed website pages, based on the
 * surviving copy of the old CIL website (the /home/ page) and its
 * Wayback archive (hero slides, services, About copy, fee band). It
 * deliberately makes no factual claims CIL has not confirmed: no years,
 * counts, prices or accreditation numbers. Staff can edit everything
 * in the admin.
 */
final class StarterContent
{
    /** @return array<string, array<string, mixed>> page key => content */
    public static function pages(): array
    {
        return [
            'home' => [
                'seo_title' => 'CIL India — Diamond, Gemstone & Jewellery Certification in Chandigarh',
                'meta_description' => 'CIL India is a leading gemological laboratory in Chandigarh for diamond certification, gemstone identification, jewellery certification, GemView and JewelView videography. Verify your certificate or video online.',
                'title' => 'Home',
                'hero_eyebrow' => 'CIL India',
                'hero_title' => 'Core to Your Diamond, Gemstones & Jewellery.',
                'hero_intro' => config('cil.tagline').'. Every article is screened under advanced technology, graded by qualified graders, and issued a certificate that can be verified online.',
                'sections' => [
                    self::block('marquee', [
                        'items' => [
                            ['title' => 'Diamond Certification'],
                            ['title' => 'Gemstone Identification'],
                            ['title' => 'Jewellery Certification'],
                            ['title' => 'Videography'],
                            ['title' => 'GemView'],
                            ['title' => 'JewelView'],
                            ['title' => 'Online Verification'],
                            ['title' => 'Qualified Graders'],
                            ['title' => 'Mobile Lab Facilities'],
                        ],
                    ]),
                    self::block('media_text', [
                        'eyebrow' => 'About CIL',
                        'heading' => 'We Are Professional Diamond, Gemstone & Jewellery Certifiers',
                        'text' => "CIL is one of the leading gemological laboratories in India, providing diamond and jewellery certification services. The lab began as North India's first CVD identification lab for the diamond industry — built to tell natural diamonds from lab-grown CVD stones with certainty, at a time when the trade had no local answer.\n\nFounded to raise public awareness of gem identification and grading, CIL's qualified gemologists work to internationally recognized diamond grading standards, and our reports are considered a gold standard in the industry.",
                        'media_position' => 'right',
                        'image' => 'images/v4/lab-grading.webp',
                        'image_small' => 'images/v4/lab-grading-800.webp',
                        'image_alt' => 'A gemologist grading a diamond under laboratory instruments',
                        'button_label' => 'More about CIL',
                        'button_url' => '/about',
                    ]),
                    self::block('features', [
                        'eyebrow' => 'What we do',
                        'heading' => 'Our Services',
                        'intro' => 'Certification and visualisation services that help jewellers sell with confidence — and help their customers trust what they buy.',
                        'tone' => 'light',
                        'items' => self::services(),
                    ]),
                    self::block('media_text', [
                        'eyebrow' => 'Certificates',
                        'heading' => 'Why diamond certification matters',
                        'text' => "A diamond's value is decided by qualities the naked eye cannot judge — whether the stone is natural or lab-grown, how it is cut, its true colour and clarity, and its exact weight. Certification turns those invisible qualities into a documented, verifiable record that protects the buyer, the seller and the price.\n\nEvery CIL certificate is issued after screening under advanced technology and grading by qualified graders, and can be checked online by anyone, anywhere — so trust travels with the stone.",
                        'media_position' => 'left',
                        'image' => 'images/v4/gemstones.webp',
                        'image_small' => 'images/v4/gemstones-800.webp',
                        'image_alt' => 'Coloured gemstones arranged for identification',
                        'button_label' => 'Reports & Certifications',
                        'button_url' => '/reports-and-certifications',
                    ]),
                    self::block('features', [
                        'eyebrow' => 'The 4Cs',
                        'heading' => 'Cut, Colour, Clarity, Carat',
                        'intro' => 'The four qualities that decide a diamond’s beauty and value — each one measured and recorded on your CIL report.',
                        'tone' => 'dark',
                        'items' => self::fourCs(),
                    ]),
                    self::block('steps', [
                        'eyebrow' => 'How we work?',
                        'heading' => 'From submission to certificate',
                        'intro' => 'A clear, documented process for every article that comes to CIL.',
                        'items' => self::process(),
                    ]),
                    self::block('features', [
                        'eyebrow' => 'Why choose us',
                        'heading' => 'Why jewellers choose CIL',
                        'intro' => 'We strive to perform excellence in providing appropriate services to our customers, in terms of quality, accuracy and trust.',
                        'tone' => 'ivory',
                        'items' => self::whyChooseUs(),
                    ]),
                    self::block('stats', [
                        'eyebrow' => 'CIL in numbers',
                        'heading' => 'Trusted, report after report',
                    ]),
                    self::block('fee_cta', [
                        'eyebrow' => 'Fees',
                        'heading' => 'Our fee varies according to the services.',
                        'intro' => 'Call us or chat with us to know more.',
                        'whatsapp_label' => 'Chat with us on WhatsApp',
                        'call_label' => 'Call Us Now',
                    ]),
                    self::block('faq', [
                        'heading' => 'Common questions',
                        'items' => [
                            ['question' => 'How do I verify a CIL certificate or video?', 'answer' => 'Use the search at the top of this page or the Search button in the header. Enter the code printed on your report or card and the online record opens immediately — the certificate itself with its terms, or the product video with its details.'],
                            ['question' => 'Can CIL tell a natural diamond from a CVD lab-grown diamond?', 'answer' => 'Yes. CIL began as North India’s first CVD identification lab for the diamond industry. Every article is screened under advanced technology machines that identify the diamond’s naturality before grading and certification.'],
                            ['question' => 'Do you certify finished jewellery or only loose diamonds?', 'answer' => 'Both. Diamond Certification covers loose diamonds, Gemstone Identification covers precious and semi-precious gemstones, and Jewellery Certification examines the finished piece as a whole — metal, stones and craftsmanship.'],
                            ['question' => 'What is GemView and JewelView?', 'answer' => 'GemView lets you see into your diamonds and gemstones in detail. JewelView is an authentic, elegant and accurate video of your valuables, published on its own page with a searchable video number — ideal for e-commerce and social media.'],
                            ['question' => 'How much does certification cost?', 'answer' => 'Our fee varies according to the services and the article. Call us or chat with us on WhatsApp and we will guide you to the right service and package.'],
                        ],
                    ]),
                    self::block('cta', [
                        'heading' => 'Working with CIL',
                        'text' => 'Jewellers interested in certification, GemView or JewelView can send a quick service request.',
                        'button_label' => 'Quick Service Request',
                        'button_url' => '/contact',
                    ]),
                ],
            ],
            'about' => [
                'seo_title' => "About CIL India — North India's First CVD Identification Lab",
                'meta_description' => "CIL began as North India's first CVD identification lab for the diamond industry. Qualified gemologists, internationally recognized grading standards and reports considered a gold standard.",
                'title' => 'About us',
                'hero_eyebrow' => 'About',
                'hero_title' => 'About CIL India',
                'hero_intro' => config('cil.tagline').'.',
                'sections' => [
                    self::block('rich_text', [
                        'heading' => 'Who we are',
                        'body' => self::doc([
                            'CIL is one of the leading gemological laboratories in India, providing diamond and jewellery certification services. We are professional diamond, gemstone and jewellery certifiers, working at the core of your diamond, gemstones and jewellery.',
                            'CIL began as North India’s first CVD identification lab for the diamond industry. When lab-grown CVD diamonds entered the market, jewellers in the region had no local way to be certain what they were buying or selling. CIL was built to answer that question — screening every stone under advanced technology so natural and lab-grown diamonds are identified with confidence.',
                            'The lab was founded to raise public awareness of gem identification and grading. Our qualified gemologists work to internationally recognized diamond grading standards, and our reports are considered a gold standard in the industry.',
                            'Every article submitted to CIL is screened under advanced technology machines, graded by qualified graders, and issued a certificate or report with online verification facilities — so a customer can check the record any time, from anywhere. Alongside certification, GemView and JewelView visuals let customers see exactly what they are buying.',
                        ]),
                    ]),
                    self::block('media_text', [
                        'eyebrow' => 'Inside the lab',
                        'heading' => 'Identification first, opinion never',
                        'text' => "Every article that reaches CIL follows the same documented path: an in-take slip on submission, screening under advanced technology machines to identify the diamond’s naturality, grading by qualified graders, and finally a certificate or report with online verification facilities.\n\nReports are reviewed twice before they are issued, instruments are calibrated for traceable and repeatable measurement, and mobile lab facilities bring the same process to a jeweller’s own premises — with no shipment delays.",
                        'media_position' => 'left',
                        'image' => 'images/v4/lab-grading.webp',
                        'image_small' => 'images/v4/lab-grading-800.webp',
                        'image_alt' => 'A gemologist grading a diamond under laboratory instruments',
                    ]),
                    self::block('features', [
                        'eyebrow' => 'What we do',
                        'heading' => 'Our Services',
                        'tone' => 'ivory',
                        'items' => self::services(),
                    ]),
                    self::block('features', [
                        'eyebrow' => 'Why choose us',
                        'heading' => 'Why jewellers choose CIL',
                        'tone' => 'light',
                        'items' => self::whyChooseUs(),
                    ]),
                    self::block('cta', ['heading' => 'Questions about our work?', 'text' => 'Send a quick service request and our team will get back to you.', 'button_label' => 'Quick Service Request', 'button_url' => '/contact']),
                ],
            ],
            'reports' => [
                'seo_title' => 'Diamond, Gemstone & Jewellery Certification — CIL India',
                'meta_description' => 'Diamond certification, gemstone identification and jewellery certification by qualified graders. Understand the 4Cs — cut, colour, clarity, carat — and verify every CIL report online.',
                'title' => 'Reports & Certifications',
                'hero_eyebrow' => 'Reports & Certifications',
                'hero_title' => 'Diamond, Gemstone & Jewellery Certification',
                'hero_intro' => 'Certification that indicates the authenticity of loose diamonds, identifies gemstones, and confirms the originality of the diamond in jewellery — each report verifiable online.',
                'sections' => [
                    self::block('features', [
                        'eyebrow' => 'Certification',
                        'heading' => 'Three ways to certify',
                        'tone' => 'light',
                        'items' => [
                            ['title' => 'Diamond Certification', 'icon' => 'gem', 'text' => 'Indicates the authenticity of loose diamonds. Each diamond is individually examined by qualified gemologists using advanced technology, screened for naturality and graded before its report is issued.'],
                            ['title' => 'Gemstone Identification', 'icon' => 'stone', 'text' => 'Identification and certification of precious and semi-precious gemstones, determining the characteristics that affect their identity and value.'],
                            ['title' => 'Jewellery Certification', 'icon' => 'ring', 'text' => 'Indicates the originality of the diamond in jewellery. The finished piece is examined as a whole — metal, stones and craftsmanship — and issued a certificate describing the article.'],
                        ],
                    ]),
                    self::block('rich_text', [
                        'heading' => 'Why diamond certification is essential',
                        'body' => self::doc([
                            'Two diamonds can look identical in a showcase and differ enormously in value. One may be natural, the other lab-grown CVD. One may be colourless and clean, the other tinted with inclusions no unaided eye can see. Without certification, a buyer is asked to trust appearance alone — and appearance is exactly what a diamond is designed to perfect.',
                            'Certification replaces opinion with evidence. At CIL, each article is screened under advanced technology machines to identify the diamond’s naturality, then graded by qualified graders against internationally recognized standards. The certificate records what the stone is, what it weighs, and how it grades — and because every CIL report can be verified online, that evidence can be checked by the customer, the jeweller, or anyone the stone is sold to next.',
                            'For jewellers, a CIL certificate protects margin and reputation: the price is justified by a document, disputes have a reference, and customers buy with confidence. For customers, it is the difference between believing and knowing.',
                        ]),
                    ]),
                    self::block('features', [
                        'eyebrow' => 'The 4Cs',
                        'heading' => 'What your report records',
                        'intro' => 'Cut, Colour, Clarity and Carat — the four qualities that decide a diamond’s beauty and value.',
                        'tone' => 'dark',
                        'items' => self::fourCs(),
                    ]),
                    self::block('media_text', [
                        'eyebrow' => 'Gemstones',
                        'heading' => 'Identification beyond diamonds',
                        'text' => "Rubies, emeralds, sapphires and other precious and semi-precious gemstones carry their own questions of identity, treatment and value. CIL’s Gemstone Identification examines each stone and records the characteristics that matter, so coloured stones are bought and sold on facts, not assumptions.",
                        'media_position' => 'right',
                        'image' => 'images/v4/gemstones.webp',
                        'image_small' => 'images/v4/gemstones-800.webp',
                        'image_alt' => 'Coloured gemstones arranged for identification',
                    ]),
                    self::block('steps', [
                        'eyebrow' => 'How we work?',
                        'heading' => 'From submission to certificate',
                        'items' => self::process(),
                    ]),
                    self::block('verify_search', [
                        'eyebrow' => 'Verify',
                        'heading' => 'Search Certificate/Video',
                        'intro' => 'Enter the certificate number printed on your report to see it online, with its terms and conditions.',
                    ]),
                    self::block('faq', [
                        'heading' => 'Common questions',
                        'items' => [
                            ['question' => 'How do I check a certificate?', 'answer' => 'Enter the certificate number printed on the report in the search above, or scan its QR code, to open the online record. The certificate itself is shown with its terms and conditions.'],
                            ['question' => 'What happens when an article is submitted?', 'answer' => 'An in-take slip is issued to the client. The article is then screened under advanced technology machines to identify the diamond’s naturality, graded by qualified graders, and finally issued its certificate or report with online verification facilities.'],
                            ['question' => 'What if a number is not found?', 'answer' => 'Check the number for typing errors — certificate numbers follow the date-and-sequence format printed on the report. If it still is not found, contact us with the details of your report.'],
                        ],
                    ]),
                    self::block('cta', ['heading' => 'Need a certificate?', 'text' => 'Jewellers can send a quick service request for diamond, gemstone or jewellery certification.', 'button_label' => 'Quick Service Request', 'button_url' => '/contact']),
                ],
            ],
            'videography' => [
                'seo_title' => 'Jewellery Videography, GemView & JewelView — CIL India',
                'meta_description' => 'Authentic, elegant and accurate jewellery videography for e-commerce and social media. GemView shows inside your diamonds; JewelView films your valuables with a searchable video record.',
                'title' => 'Videography',
                'hero_eyebrow' => 'Videography',
                'hero_title' => 'GemView & JewelView',
                'hero_intro' => 'See into your diamonds and gemstones with GemView, and present your valuables with an authentic, elegant and accurate JewelView video.',
                'sections' => [
                    self::block('features', [
                        'eyebrow' => 'Visualisation',
                        'heading' => 'See every detail',
                        'tone' => 'light',
                        'items' => [
                            ['title' => 'Videography', 'icon' => 'video', 'text' => 'Jewellery videography for e-commerce and social media, showcasing each piece from all angles to highlight its craftsmanship and detail.'],
                            ['title' => 'GemView', 'icon' => 'eye', 'text' => 'See into your diamonds and gemstones. GemView presents the inside of the stone in detail, so inclusions and character can be studied and shared with confidence.'],
                            ['title' => 'JewelView', 'icon' => 'video', 'text' => 'Authentic, elegant and accurate video for your valuables. Each piece is filmed in detail and given its own page and video number that customers can open any time.'],
                        ],
                    ]),
                    self::block('rich_text', [
                        'heading' => 'Why jewellery videography matters',
                        'body' => self::doc([
                            'Jewellery is bought with the eyes first. In a store, a customer turns a ring under the light and watches it answer. Online, that moment is lost — a flat photograph cannot show how a stone fires, how a setting is finished, or how a piece moves. That is why good pieces go unsold on screens: not because they lack beauty, but because the customer cannot see it.',
                            'Videography restores the showcase. A detailed, honest video shows the article from all angles, highlights craftsmanship and detail, and lets a customer on a phone in another city judge the piece almost as if it were in their hand. For e-commerce and social media, it is the difference between scrolling past and asking the price.',
                        ]),
                    ]),
                    self::block('media_text', [
                        'eyebrow' => 'The solution',
                        'heading' => 'Show the piece as it truly is',
                        'text' => "CIL’s videography service films each article exactly as our cameras see it — no filters, no exaggeration — together with the details recorded by our team. GemView presents the inside of diamonds and gemstones in detail; JewelView presents the finished valuable as an authentic, elegant and accurate video.\n\nEvery video is published on its own page with a unique video number. Share the link on WhatsApp, Instagram or your online store, and any customer can open the record and watch the piece — with its recorded details beside it — at any time.",
                        'media_position' => 'right',
                        'image' => 'images/v4/jewellery-videography.webp',
                        'image_small' => 'images/v4/jewellery-videography-800.webp',
                        'image_alt' => 'Gold jewellery being filmed for an online showcase',
                    ]),
                    self::block('features', [
                        'eyebrow' => 'What it does for you',
                        'heading' => 'Built for selling with confidence',
                        'tone' => 'ivory',
                        'items' => [
                            ['title' => 'For e-commerce', 'icon' => 'video', 'text' => 'Product pages with real video answer the questions photographs cannot — sparkle, finish, scale and detail — reducing hesitation and returns.'],
                            ['title' => 'For social media', 'icon' => 'send', 'text' => 'Short, elegant jewellery videos made to be shared on Instagram, WhatsApp and beyond, each linked to its own verifiable record page.'],
                            ['title' => 'For trust', 'icon' => 'shield', 'text' => 'The video sits beside the details recorded by our team and can be searched by its video number, so what the customer sees is what they can verify.'],
                        ],
                    ]),
                    self::block('steps', [
                        'eyebrow' => 'Process',
                        'heading' => 'How it works',
                        'items' => [
                            ['title' => 'Submission', 'text' => 'While submitting the article, an in-take slip is issued to the client.'],
                            ['title' => 'Filming', 'text' => 'The piece is filmed for GemView or JewelView and its product details are recorded by our team.'],
                            ['title' => 'Video page', 'text' => 'The video is published on its own page with a unique video number, ready to share with customers.'],
                            ['title' => 'Verification', 'text' => 'Anyone can search the video number on this website and watch the record online.'],
                        ],
                    ]),
                    self::block('verify_search', [
                        'eyebrow' => 'Verify',
                        'heading' => 'Search Certificate/Video',
                        'intro' => 'Enter the video number printed on your card to watch the GemView or JewelView record online.',
                    ]),
                    self::block('cta', ['heading' => 'Interested in GemView or JewelView?', 'text' => 'Send a quick service request and our team will get back to you.', 'button_label' => 'Quick Service Request', 'button_url' => '/contact']),
                ],
            ],
            'contact' => [
                'seo_title' => 'Contact CIL India — Quick Service Request, Chandigarh',
                'meta_description' => 'Contact CIL India, SCO 54 Second Floor Sector 23C Chandigarh. Request diamond certification, gemstone identification, jewellery certification or videography.',
                'title' => 'Contact us',
                'hero_eyebrow' => 'Contact',
                'hero_title' => 'Quick Service Request',
                'hero_intro' => 'Request certification or videography, or ask about a report. Send a message and we will reply.',
                'sections' => [],
            ],
        ];
    }

    /**
     * Homepage hero slides, from the archived site's hero slider. The first
     * slide's title/intro come from the page's editable hero fields.
     *
     * @return list<array{title: string, intro: string}>
     */
    public static function heroSlides(): array
    {
        $settings = app(\App\Support\SiteSettings::class);
        $slides = [
            ['title' => 'Core to Your Diamond, Gemstones & Jewellery.',
                'intro' => 'We provide diamond and jewellery certification — every article screened under advanced technology, graded by qualified graders, and issued a certificate that can be verified online.'],
            ['title' => 'A Trusted Partner for Diamonds & Jewellery Certification',
                'intro' => 'One of the leading gemological laboratories in India, with qualified gemologists and reports considered a gold standard in the industry.'],
            ['title' => 'Precision & Accuracy in Diamond & Jewellery Certification',
                'intro' => 'Internationally recognized grading standards, calibrated instruments and an audited workflow — accurate, consistent and trusted results.'],
        ];

        // Slides 2-3 are editable in Admin → Site settings; blank = archived copy.
        foreach ([2, 3] as $n) {
            if (filled($settings->get("hero_slide_{$n}_title"))) {
                $slides[$n - 1]['title'] = $settings->get("hero_slide_{$n}_title");
            }
            if (filled($settings->get("hero_slide_{$n}_intro"))) {
                $slides[$n - 1]['intro'] = $settings->get("hero_slide_{$n}_intro");
            }
        }

        return $slides;
    }

    /** The six CIL services/products from the old website, linked to real pages. */
    private static function services(): array
    {
        return [
            ['title' => 'Diamond Certification', 'icon' => 'gem', 'link_label' => 'Learn more', 'link_url' => '/reports-and-certifications',
                'text' => 'Indicates the authenticity of loose diamonds — each one individually examined by qualified gemologists using advanced technology and issued a report.'],
            ['title' => 'Gemstone Identification', 'icon' => 'stone', 'link_label' => 'Learn more', 'link_url' => '/reports-and-certifications',
                'text' => 'Identification and certification of precious and semi-precious gemstones, determining the characteristics that affect their identity and value.'],
            ['title' => 'Jewellery Certification', 'icon' => 'ring', 'link_label' => 'Learn more', 'link_url' => '/reports-and-certifications',
                'text' => 'Indicates the originality of the diamond in jewellery, examining metal, stones and craftsmanship, with a certificate your customer can verify online.'],
            ['title' => 'Videography', 'icon' => 'video', 'link_label' => 'Learn more', 'link_url' => '/videography',
                'text' => 'Jewellery videography for e-commerce and social media, showcasing each piece from all angles to highlight craftsmanship and detail.'],
            ['title' => 'GemView', 'icon' => 'eye', 'link_label' => 'Learn more', 'link_url' => '/videography',
                'text' => 'See into your diamonds and gemstones, in detail that builds complete confidence.'],
            ['title' => 'JewelView', 'icon' => 'video', 'link_label' => 'Learn more', 'link_url' => '/videography',
                'text' => 'Authentic, elegant and accurate video for your valuables, each with its own searchable video number.'],
        ];
    }

    /** The 4Cs of diamond grading, explained for customers. */
    private static function fourCs(): array
    {
        return [
            ['title' => 'Cut', 'icon' => 'gem', 'link_label' => 'Learn more', 'link_url' => '/reports-and-certifications',
                'text' => 'Cut is the only C shaped entirely by human hands. Proportions, symmetry and polish decide how brilliantly a diamond returns light — its fire, sparkle and life.'],
            ['title' => 'Colour', 'icon' => 'eye', 'link_label' => 'Learn more', 'link_url' => '/reports-and-certifications',
                'text' => 'Diamond colour is graded on a scale from colourless to light yellow. The less colour, the rarer and more valuable the stone — measured under controlled light, never by guesswork.'],
            ['title' => 'Clarity', 'icon' => 'search', 'link_label' => 'Learn more', 'link_url' => '/reports-and-certifications',
                'text' => 'Clarity records the natural inclusions and surface marks formed as the diamond grew. Graded under magnification, it tells you exactly how clean the stone truly is.'],
            ['title' => 'Carat', 'icon' => 'tag', 'link_label' => 'Learn more', 'link_url' => '/reports-and-certifications',
                'text' => 'Carat is the diamond’s weight — one carat equals 0.20 grams. Weight is measured precisely and recorded on the certificate, because even small differences change value.'],
        ];
    }

    /** How We Work — the four steps from the old website. */
    private static function process(): array
    {
        return [
            ['title' => 'Submission', 'text' => 'While submitting the article, an in-take slip is issued to the client.'],
            ['title' => 'Identification', 'text' => 'The article is screened under advanced technology machines, identifying the diamond’s naturality.'],
            ['title' => 'Grading', 'text' => 'The article is graded by qualified graders, with accurate, consistent and trusted results.'],
            ['title' => 'Certificate Issuance', 'text' => 'The certificate or report is issued with online verification facilities, searchable on this website.'],
        ];
    }

    /** Why Choose Us — the six features from the old website. */
    private static function whyChooseUs(): array
    {
        return [
            ['title' => 'Qualified Graders', 'icon' => 'shield', 'text' => 'Certified graders deliver accurate, consistent and trusted results on every article.'],
            ['title' => 'Affordable Packages', 'icon' => 'tag', 'text' => 'Transparent, fair pricing for certification and videography — no surprises.'],
            ['title' => 'Advanced Tools', 'icon' => 'tool', 'text' => 'Calibrated instruments give traceable, repeatable measurement of every stone.'],
            ['title' => 'Mobile Lab Facilities', 'icon' => 'lab', 'text' => 'On-site mobile labs bring CIL to your premises, with no shipment delays.'],
            ['title' => 'Quality Services', 'icon' => 'check', 'text' => 'An audited workflow where reports are reviewed twice before they are issued.'],
            ['title' => 'ISO Certified', 'icon' => 'award', 'text' => 'Working to ISO standards, with documented and renewed compliance.'],
        ];
    }

    private static function block(string $type, array $data): array
    {
        return ['type' => $type, 'data' => $data];
    }

    private static function doc(array $paragraphs): array
    {
        return [
            'type' => 'doc',
            'content' => array_map(fn (string $text) => ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $text]]], $paragraphs),
        ];
    }
}
