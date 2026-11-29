<?php

namespace Tests\Feature\Site;

use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    public function test_home_renders_with_brand_and_accessibility_basics(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('alt="CIL India"', false)
            ->assertSee('Skip to content')
            ->assertSee('<link rel="canonical"', false);
    }

    public function test_unapproved_contact_details_are_not_shown(): void
    {
        config(['cil.contact' => ['email' => null, 'phone' => null, 'address' => null]]);

        $this->get('/')->assertOk()->assertDontSee('mailto:');
    }

    public function test_styleguide_is_not_exposed_when_disabled(): void
    {
        $this->get('/styleguide')->assertNotFound();
    }
}
