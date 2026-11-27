<?php

namespace App\Support;

class ContactLinks
{
    public function whatsapp(string $message): ?string
    {
        $number = $this->normalizeNumber(config('contact.whatsapp_number'));

        return $number ? 'https://wa.me/'.$number.'?text='.rawurlencode($message) : null;
    }

    public function viberNumber(): ?string
    {
        $number = $this->normalizeNumber(config('contact.viber_number'));

        return $number ? '+'.$number : null;
    }

    /**
     * The Viber Business "Click to Chat" link, accepted only on official HTTPS hosts
     * so a mistyped value can never send visitors elsewhere.
     */
    public function viberChatUrl(): ?string
    {
        $url = trim((string) config('contact.viber_chat_url'));
        if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');
        $isViber = $host === 'vb.me' || $host === 'viber.me' || $host === 'viber.com' || str_ends_with($host, '.viber.com');

        return ($parts['scheme'] ?? '') === 'https' && $isViber ? $url : null;
    }

    private function normalizeNumber(?string $number): ?string
    {
        $number = preg_replace('/[\s()+-]/', '', $number ?? '');

        return preg_match('/^[1-9][0-9]{6,14}$/D', $number) ? $number : null;
    }
}
