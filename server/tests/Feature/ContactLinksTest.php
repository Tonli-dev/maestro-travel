<?php

namespace Tests\Feature;

use App\Support\ContactLinks;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ContactLinksTest extends TestCase
{
    public function test_unconfigured_contacts_do_not_use_demo_numbers(): void
    {
        config(['contact.whatsapp_number' => null, 'contact.viber_number' => null]);

        $links = new ContactLinks;

        $this->assertNull($links->whatsapp('Ponuda'));
        $this->assertNull($links->viberNumber());
    }

    public function test_whatsapp_encodes_offer_text_and_viber_returns_copyable_number(): void
    {
        config(['contact.whatsapp_number' => '+387 60 000 0000', 'contact.viber_number' => '+387 60 000 0000']);

        $links = new ContactLinks;

        $this->assertSame('https://wa.me/387600000000?text=Hotel%20%26%20paket', $links->whatsapp('Hotel & paket'));
        $this->assertSame('+387600000000', $links->viberNumber());
    }

    public function test_invalid_phone_cannot_create_an_external_link(): void
    {
        config(['contact.whatsapp_number' => 'https://example.test', 'contact.viber_number' => '06123456']);

        $links = new ContactLinks;

        $this->assertNull($links->whatsapp('Ponuda'));
        $this->assertNull($links->viberNumber());
    }

    #[TestWith(['https://vb.me/abc123', 'https://vb.me/abc123'])]
    #[TestWith(['  https://vb.me/abc123  ', 'https://vb.me/abc123'])]
    #[TestWith(['https://invite.viber.com/?g=abc', 'https://invite.viber.com/?g=abc'])]
    #[TestWith(['https://viber.me/387600000000?draft=Upit', 'https://viber.me/387600000000?draft=Upit'])]
    #[TestWith(['https://viber.me.example.test/abc', null])]
    #[TestWith(['http://vb.me/abc123', null])]
    #[TestWith(['https://vb.me.example.test/abc', null])]
    #[TestWith(['https://example.test/vb.me', null])]
    #[TestWith(['javascript:alert(1)', null])]
    #[TestWith(['vb.me/abc123', null])]
    #[TestWith(['', null])]
    #[TestWith([null, null])]
    public function test_viber_chat_link_accepts_only_https_viber_links(?string $configured, ?string $expected): void
    {
        config(['contact.viber_chat_url' => $configured]);

        $this->assertSame($expected, (new ContactLinks)->viberChatUrl());
    }
}
