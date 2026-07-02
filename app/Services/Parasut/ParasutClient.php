<?php

namespace App\Services\Parasut;

use App\Enums\ConnectionProvider;
use App\Models\OAuthConnection;
use App\Support\ParasutErrorParser;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ParasutClient
{
    public function __construct(
        private readonly ParasutAuthService $auth,
        private readonly ParasutErrorParser $errors,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function get(?string $companyId, string $path, array $query = []): array
    {
        if (config('invoice.fake_external_clients')) {
            return $this->fakeGet($path, $query);
        }

        return $this->request('get', $companyId, $path, ['query' => $query]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function postJsonApi(string $companyId, string $path, array $payload): array
    {
        if (config('invoice.fake_external_clients')) {
            return $this->fakePost($path, $payload);
        }

        return $this->request('post', $companyId, $path, ['json' => $payload]);
    }

    public function getRaw(string $companyId, string $path): Response
    {
        $this->throttle();
        $connection = $this->connection();

        return Http::withToken((string) $connection->access_token)
            ->accept('application/vnd.api+json, application/json')
            ->get($this->url($companyId, $path));
    }

    /**
     * @return array<string, mixed>
     */
    private function request(string $method, ?string $companyId, string $path, array $options): array
    {
        $this->throttle();
        $connection = $this->connection();

        if ($connection->expires_at?->isPast()) {
            $connection = $this->auth->refresh($connection);
        }

        $request = Http::withToken((string) $connection->access_token)
            ->accept('application/vnd.api+json, application/json');

        if ($method === 'post') {
            $request = $request->withHeaders(['Content-Type' => 'application/vnd.api+json']);
        }

        $url = $this->url($companyId, $path);
        $response = $method === 'get'
            ? $request->get($url, $options['query'] ?? [])
            : $request->post($url, $options['json'] ?? []);

        if ($response->status() === 401) {
            $connection = $this->auth->refresh($connection);
            $request = Http::withToken((string) $connection->access_token)
                ->accept('application/vnd.api+json, application/json');

            $response = $method === 'get'
                ? $request->get($url, $options['query'] ?? [])
                : $request->withHeaders(['Content-Type' => 'application/vnd.api+json'])->post($url, $options['json'] ?? []);
        }

        if ($response->failed()) {
            throw new RuntimeException($this->errors->parse($response->json() ?: []));
        }

        return $response->json() ?: [];
    }

    private function connection(): OAuthConnection
    {
        $connection = OAuthConnection::forProvider(ConnectionProvider::Parasut);

        if (! $connection->isConnected()) {
            throw new RuntimeException('Paraşüt OAuth bağlantısı hazır değil.');
        }

        return $connection;
    }

    private function throttle(): void
    {
        $limit = max(1, (int) config('invoice.parasut.request_limit'));
        $window = max(1, (int) config('invoice.parasut.request_window_seconds'));
        $key = 'parasut-throttle:'.now()->timestamp;

        while (Cache::add($key, 0, $window) === false && (int) Cache::get($key) >= $limit) {
            usleep(250_000);
        }

        Cache::increment($key);
    }

    private function url(?string $companyId, string $path): string
    {
        $path = '/'.ltrim($path, '/');
        $base = rtrim(config('invoice.parasut.api_base_url'), '/').'/v4';

        return $companyId ? $base.'/'.$companyId.$path : $base.$path;
    }

    /**
     * @return array<string, mixed>
     */
    private function fakeGet(string $path, array $query): array
    {
        if (str_contains($path, '/me')) {
            return [
                'data' => ['id' => 'owner', 'type' => 'users'],
                'included' => [[
                    'id' => 'company-1',
                    'type' => 'companies',
                    'attributes' => [
                        'name' => 'Demo Issuer',
                        'legal_name' => 'Demo Issuer Ltd.',
                        'tax_number' => '1234567890',
                        'app_url' => 'demo',
                        'accessible' => true,
                        'e_invoicing_activated_at' => now()->toISOString(),
                    ],
                ]],
            ];
        }

        if (str_contains($path, 'e_invoice_inboxes')) {
            return [
                'data' => filled(data_get($query, 'filter.vkn') ?? data_get($query, 'filter[vkn]'))
                    ? [['id' => 'inbox-1', 'type' => 'e_invoice_inboxes', 'attributes' => ['address' => 'urn:mail:default']]]
                    : [],
            ];
        }

        if (str_contains($path, 'trackable_jobs')) {
            return ['data' => ['id' => 'job-1', 'type' => 'trackable_jobs', 'attributes' => ['status' => 'done']]];
        }

        if (str_contains($path, 'sales_invoices')) {
            return [
                'data' => [
                    'id' => 'sales-invoice-1',
                    'type' => 'sales_invoices',
                    'relationships' => [
                        'active_e_document' => ['data' => ['id' => 'edoc-1', 'type' => 'e_invoices']],
                    ],
                ],
            ];
        }

        return ['data' => ['id' => 'fake', 'type' => 'fake']];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function fakePost(string $path, array $payload): array
    {
        if (str_contains($path, 'sales_invoices')) {
            return ['data' => ['id' => 'sales-invoice-1', 'type' => 'sales_invoices', 'attributes' => ['invoice_number' => 'FKE2026000001']]];
        }

        if (str_contains($path, 'e_invoices') || str_contains($path, 'e_archives')) {
            return ['data' => ['id' => 'edoc-1', 'type' => str_contains($path, 'e_invoices') ? 'e_invoices' : 'e_archives', 'relationships' => ['trackable_job' => ['data' => ['id' => 'job-1']]]]];
        }

        return ['data' => ['id' => 'fake', 'type' => 'fake', 'attributes' => $payload]];
    }
}
