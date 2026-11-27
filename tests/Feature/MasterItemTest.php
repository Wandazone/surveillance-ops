<?php

namespace Tests\Feature;

use Tests\TestCase;

class MasterItemTest extends TestCase
{
    /**
     * Unauthenticated guest is redirected to login from root.
     */
    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }
}
