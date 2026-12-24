<?php

namespace Tests\Browser\Pages;

use Laravel\Dusk\Browser;

class Login extends Page
{
    public function url(): string
    {
        return '/login';
    }

    public function loginAs(Browser $browser, string $email, string $password): void
    {
        $browser->visit($this->url())
            ->waitFor('#email')
            ->type('#email', $email)
            ->type('#password', $password)
            ->click('button[type="submit"]')
            ->waitUntilMissing('#email')
            ->assertAuthenticated();
    }
}
