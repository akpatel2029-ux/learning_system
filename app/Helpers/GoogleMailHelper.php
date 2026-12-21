<?php

namespace App\Helpers;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * GoogleMailHelper — sends mail via:
 *   1. Primary: Brevo API (HTTPS, works on Render free tier)
 *   2. Fallback: SMTP (may fail on Render due to port blocking)
 *
 * Also has a webhook sender for simple HTML mails via Google Apps Script
 * (requires Code.gs to handle action=send_mail).
 */
class GoogleMailHelper
{
    // Google Apps Script webhook (also used for sheet sync)
    const WEBHOOK_URL = 'https://script.google.com/macros/s/AKfycbxRrifB6cv0kz4kgfpy5dSPoiJ7S7yMSfCgPgIO5XQ8gHQCOgaXONMM7sfthuzG7bkx/exec';

    /**
     * Send a Laravel Mailable via the configured mailer.
     * On Render, uses Brevo API if BREVO_API_KEY is set.
     * Falls back to log driver if all else fails.
     */
    public static function send(string $to, Mailable $mailable): bool
    {
        try {
            // Render HTML
            $rendered = '';
            try {
                $mailable->mailer('array');
                $rendered = $mailable->render();
            } catch (\Throwable $re) {
                $rendered = '<p>Mail from Learning Curve</p>';
                Log::warning("GoogleMail render failed for {$to}: " . $re->getMessage());
            }

            // Get subject
            $subject = config('app.name', 'Learning Curve');
            try {
                $subject = $mailable->envelope()->subject ?? $subject;
            } catch (\Throwable $se) {}

            // Try Brevo API first (works on Render free tier)
            if (config('mail.mailer') === 'brevo' || env('BREVO_API_KEY')) {
                $brevoKey = env('BREVO_API_KEY', '');
                if ($brevoKey) {
                    return self::sendViaBrevo($to, $subject, $rendered, $brevoKey);
                }
            }

            // Try standard Laravel mailer
            try {
                Mail::html($rendered, function ($message) use ($to, $subject) {
                    $message->to($to)->subject($subject);
                });
                return true;
            } catch (\Throwable $me) {
                Log::warning("GoogleMail mailer failed to {$to}: " . $me->getMessage());
            }

            // Last resort: Google Apps Script webhook
            return self::sendViaWebhook($to, $subject, $rendered);

        } catch (\Throwable $e) {
            Log::error("GoogleMail exception to {$to}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send raw HTML mail directly (no Mailable needed).
     */
    public static function sendRaw(string $to, string $subject, string $html): bool
    {
        // Try Brevo first
        $brevoKey = env('BREVO_API_KEY', '');
        if ($brevoKey) {
            $result = self::sendViaBrevo($to, $subject, $html, $brevoKey);
            if ($result) return true;
        }

        // Try standard mailer
        try {
            Mail::html($html, function ($message) use ($to, $subject) {
                $message->to($to)->subject($subject);
            });
            return true;
        } catch (\Throwable $me) {
            Log::warning("GoogleMail sendRaw mailer failed to {$to}: " . $me->getMessage());
        }

        // Fallback to webhook
        return self::sendViaWebhook($to, $subject, $html);
    }

    /**
     * Send via Brevo Transactional Email API v3 (HTTPS, Render-compatible).
     */
    private static function sendViaBrevo(string $to, string $subject, string $html, string $apiKey): bool
    {
        try {
            $fromAddress = config('mail.from.address', 'noreplychatzone@gmail.com');
            $fromName    = config('mail.from.name', 'Learning Curve');

            $response = Http::timeout(20)
                ->withHeaders([
                    'api-key'      => $apiKey,
                    'Content-Type' => 'application/json',
                    'Accept'       => 'application/json',
                ])
                ->post('https://api.brevo.com/v3/smtp/email', [
                    'sender'      => ['name' => $fromName, 'email' => $fromAddress],
                    'to'          => [['email' => $to]],
                    'subject'     => $subject,
                    'htmlContent' => $html,
                ]);

            if ($response->successful() && $response->json('messageId')) {
                return true;
            }

            Log::warning("Brevo API failed to {$to}: HTTP {$response->status()} — " . $response->body());
            return false;

        } catch (\Throwable $e) {
            Log::warning("Brevo API exception to {$to}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send via Google Apps Script webhook (action=send_mail).
     * Requires Code.gs to handle this action.
     */
    private static function sendViaWebhook(string $to, string $subject, string $html): bool
    {
        try {
            $response = Http::timeout(20)
                ->withoutRedirecting()
                ->post(self::WEBHOOK_URL, [
                    'action'    => 'send_mail',
                    'to'        => $to,
                    'subject'   => $subject,
                    'html'      => mb_substr($html, 0, 50000), // GAS has payload limits
                    'from_name' => config('mail.from.name', 'Learning Curve'),
                ]);

            $result = $response->json();
            if (!empty($result['ok'])) return true;

            Log::warning("GAS mail failed to {$to}: " . ($result['error'] ?? $response->body()));
            return false;

        } catch (\Throwable $e) {
            Log::error("GAS webhook exception to {$to}: " . $e->getMessage());
            return false;
        }
    }
}
