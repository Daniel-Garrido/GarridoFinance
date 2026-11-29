<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * La raíz manda al Dashboard, y un invitado termina en el login.
     */
    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/')->assertRedirect(route('dashboard.index'));
        $this->get(route('dashboard.index'))->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk();
    }
}
