<?php

namespace App\Http\Controllers;

use App\Enums\ConnectionProvider;
use App\Enums\ConnectionStatus;
use App\Models\OAuthConnection;
use App\Services\Google\GmailSender;
use App\Services\Google\GoogleAuthService;
use App\Services\Parasut\ParasutAuthService;
use App\Services\Parasut\ParasutInvoiceService;
use App\Support\OAuthStateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OAuthController extends Controller
{
    public function parasutStart(Request $request, ParasutAuthService $auth): RedirectResponse
    {
        $missing = $auth->missingConfiguration();

        if ($missing !== []) {
            return $this->configurationError(
                ConnectionProvider::Parasut,
                'Paraşüt OAuth is not configured. Missing env values: '.implode(', ', $missing).'.'
            );
        }

        return redirect()->away($auth->authorizationUrl($request->user()));
    }

    public function parasutCallback(Request $request, OAuthStateService $states, ParasutAuthService $auth): RedirectResponse
    {
        $states->validate((string) $request->query('state'), 'parasut', $request->user());
        $auth->exchangeAuthorizationCode((string) $request->query('code'));

        return redirect('/admin/integrations')->with('status', 'Paraşüt connected.');
    }

    public function parasutDisconnect(): RedirectResponse
    {
        OAuthConnection::forProvider(ConnectionProvider::Parasut)->forceFill([
            'access_token' => null,
            'refresh_token' => null,
            'status' => ConnectionStatus::Disconnected,
            'last_error' => null,
        ])->save();

        return back()->with('status', 'Paraşüt disconnected.');
    }

    public function parasutTest(ParasutInvoiceService $service): RedirectResponse
    {
        $companies = $service->testConnectionAndStoreCompanies();

        return back()->with('status', 'Paraşüt test OK: '.count($companies).' company record(s).');
    }

    public function googleStart(Request $request, GoogleAuthService $auth): RedirectResponse
    {
        $missing = $auth->missingConfiguration();

        if ($missing !== []) {
            return $this->configurationError(
                ConnectionProvider::Google,
                'Google Gmail OAuth is not configured. Missing env values: '.implode(', ', $missing).'.'
            );
        }

        return redirect()->away($auth->authorizationUrl($request->user()));
    }

    public function googleCallback(Request $request, OAuthStateService $states, GoogleAuthService $auth): RedirectResponse
    {
        $states->validate((string) $request->query('state'), 'google', $request->user());
        $auth->exchangeAuthorizationCode((string) $request->query('code'));

        return redirect('/admin/integrations')->with('status', 'Google connected.');
    }

    public function googleDisconnect(): RedirectResponse
    {
        OAuthConnection::forProvider(ConnectionProvider::Google)->forceFill([
            'access_token' => null,
            'refresh_token' => null,
            'status' => ConnectionStatus::Disconnected,
            'last_error' => null,
        ])->save();

        return back()->with('status', 'Google disconnected.');
    }

    public function googleTestEmail(GmailSender $gmail): RedirectResponse
    {
        try {
            $messageId = $gmail->sendTestEmail();
        } catch (\RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', 'Gmail test email sent to '.config('invoice.google.gmail_sender_email').'. Message ID: '.$messageId.'.');
    }

    private function configurationError(ConnectionProvider $provider, string $message): RedirectResponse
    {
        OAuthConnection::forProvider($provider)->forceFill([
            'status' => ConnectionStatus::Disconnected,
            'last_error' => $message,
        ])->save();

        return redirect('/admin/integrations')->with('error', $message);
    }
}
