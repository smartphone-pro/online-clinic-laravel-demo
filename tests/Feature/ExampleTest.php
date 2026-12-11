<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_top_page_leads_to_the_dashboard(): void
    {
        $this->get(route('home'))->assertRedirect('/dashboard');
    }
}
