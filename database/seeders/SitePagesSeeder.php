<?php

namespace Database\Seeders;

use App\Models\Site\SitePage;
use Illuminate\Database\Seeder;

/**
 * Creates the fixed website pages with neutral starter copy. Safe to run on
 * every deploy: existing pages are never touched.
 *
 * The starter text deliberately makes no factual claims (years, numbers,
 * accreditations). CIL must review and replace it before launch.
 */
class SitePagesSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->pages() as $key => $content) {
            if (SitePage::where('key', $key)->exists()) {
                continue;
            }

            (new SitePage)->forceFill(['key' => $key, ...$content])->save();
        }
    }

    private function pages(): array
    {
        $tagline = config('cil.tagline');

        return [
            'home' => [
                'title' => 'Home',
                'hero_eyebrow' => 'CIL India',
                'hero_title' => 'Diamonds, gemstones and jewellery, examined with care',
                'hero_intro' => $tagline.'.',
                'sections' => [
                    $this->block('features', [
                        'eyebrow' => 'What we do',
                        'heading' => 'Services',
                        'intro' => 'An overview of how CIL supports jewellers and their customers.',
                        'tone' => 'light',
                        'items' => [
                            ['title' => 'Diamond reports', 'text' => 'Documented examination of diamonds and diamond jewellery.'],
                            ['title' => 'Gemstone identification', 'text' => 'Identification of coloured gemstones and their characteristics.'],
                            ['title' => 'Jewellery reports', 'text' => 'Reports describing finished jewellery pieces.'],
                            ['title' => 'Product videography', 'text' => 'Detailed videos of jewellery for jewellers to share with their customers.'],
                        ],
                    ]),
                    $this->block('verify_search', [
                        'eyebrow' => 'Verify',
                        'heading' => 'Check a report or product video',
                        'intro' => 'Enter the code printed on your CIL report or card.',
                    ]),
                    $this->block('steps', [
                        'eyebrow' => 'How it works',
                        'heading' => 'From submission to report',
                        'items' => [
                            ['title' => 'Submission', 'text' => 'The jeweller submits the item to CIL.'],
                            ['title' => 'Examination', 'text' => 'The item is examined and its details recorded.'],
                            ['title' => 'Report', 'text' => 'A report is issued with a unique code.'],
                            ['title' => 'Verification', 'text' => 'Anyone can check the report online using that code.'],
                        ],
                    ]),
                    $this->block('cta', [
                        'heading' => 'Working with CIL',
                        'text' => 'Jewellers interested in reports or videography can get in touch.',
                        'button_label' => 'Contact us',
                        'button_url' => '/contact',
                    ]),
                ],
            ],
            'about' => [
                'title' => 'About us',
                'hero_eyebrow' => 'About',
                'hero_title' => 'About CIL India',
                'hero_intro' => $tagline.'.',
                'sections' => [
                    $this->block('rich_text', [
                        'heading' => 'Who we are',
                        'body' => $this->doc([
                            'This section is a placeholder for CIL’s company profile. Replace it with the approved text describing the company, its people and its approach.',
                            'Only approved facts and credentials should appear here.',
                        ]),
                    ]),
                    $this->block('features', [
                        'eyebrow' => 'Expertise',
                        'heading' => 'Areas of work',
                        'tone' => 'ivory',
                        'items' => [
                            ['title' => 'Diamonds', 'text' => 'Examination and documentation of diamonds.'],
                            ['title' => 'Gemstones', 'text' => 'Identification of coloured gemstones.'],
                            ['title' => 'Jewellery', 'text' => 'Reports on finished jewellery.'],
                            ['title' => 'Visualisation', 'text' => 'Photography and video of jewellery pieces.'],
                        ],
                    ]),
                    $this->block('cta', ['heading' => 'Questions about our work?', 'button_label' => 'Contact us', 'button_url' => '/contact']),
                ],
            ],
            'reports' => [
                'title' => 'Reports & Certifications',
                'hero_eyebrow' => 'Reports & Certifications',
                'hero_title' => 'How our reports work',
                'hero_intro' => 'What happens when an item is submitted, what a CIL report contains, and how to check one.',
                'sections' => [
                    $this->block('steps', [
                        'eyebrow' => 'Process',
                        'heading' => 'How we work',
                        'items' => [
                            ['title' => 'Receiving the item', 'text' => 'Items are received from the jeweller and logged.'],
                            ['title' => 'Examination', 'text' => 'The item is examined and its characteristics recorded.'],
                            ['title' => 'Documentation', 'text' => 'A report is prepared and given a unique code.'],
                            ['title' => 'Online verification', 'text' => 'The report can be checked online with its code or QR code.'],
                        ],
                    ]),
                    $this->block('faq', [
                        'heading' => 'Common questions',
                        'items' => [
                            ['question' => 'How do I check a report?', 'answer' => 'Enter the code printed on the report, or scan its QR code, to open the online record.'],
                            ['question' => 'What if a code is not found?', 'answer' => 'Check the code for typing errors. If it still is not found, contact us with the details of your report.'],
                        ],
                    ]),
                    $this->block('cta', ['heading' => 'Need a report?', 'text' => 'Jewellers can contact us about submitting items.', 'button_label' => 'Contact us', 'button_url' => '/contact']),
                ],
            ],
            'videography' => [
                'title' => 'Videography',
                'hero_eyebrow' => 'Videography',
                'hero_title' => 'Jewellery videography for jewellers',
                'hero_intro' => 'Clear, detailed videos of jewellery pieces that jewellers can share with their customers.',
                'sections' => [
                    $this->block('media_text', [
                        'eyebrow' => 'The service',
                        'heading' => 'Show every detail',
                        'text' => "This section is a placeholder describing CIL’s videography service for jewellers.\n\nReplace it with the approved description, and add a sample video from the media library.",
                        'media_position' => 'right',
                    ]),
                    $this->block('steps', [
                        'eyebrow' => 'Process',
                        'heading' => 'How it works',
                        'items' => [
                            ['title' => 'Send the piece', 'text' => 'The jeweller sends the item to CIL.'],
                            ['title' => 'Filming', 'text' => 'The piece is filmed and its product details recorded.'],
                            ['title' => 'Share', 'text' => 'The video gets its own page and code to share with customers.'],
                        ],
                    ]),
                    $this->block('cta', ['heading' => 'Interested in videography?', 'button_label' => 'Contact us', 'button_url' => '/contact']),
                ],
            ],
            'contact' => [
                'title' => 'Contact us',
                'hero_eyebrow' => 'Contact',
                'hero_title' => 'Contact CIL India',
                'hero_intro' => 'Questions about a report, videography or working with us. Send a message and we will reply.',
                'sections' => [],
            ],
        ];
    }

    private function block(string $type, array $data): array
    {
        return ['type' => $type, 'data' => $data];
    }

    private function doc(array $paragraphs): array
    {
        return [
            'type' => 'doc',
            'content' => array_map(fn (string $text) => ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $text]]], $paragraphs),
        ];
    }
}
