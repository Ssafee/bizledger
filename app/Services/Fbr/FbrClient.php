<?php

namespace App\Services\Fbr;

use App\Models\FbrConnection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** Talks to the PRAL gateway. Never retries by itself: a repeat could register an invoice twice. */
class FbrClient
{
    public const VALID = 'valid';

    public const INVALID = 'invalid';

    /** The call may or may not have reached FBR. */
    public const UNKNOWN = 'unknown';

    /**
     * @param  'post'|'validate'  $action
     * @return array{outcome: string, number: ?string, error: ?string, http: ?int, body: ?string}
     */
    public function invoice(FbrConnection $connection, string $environment, string $action, array $payload): array
    {
        $path = '/di_data/v1/di/'.$action.'invoicedata'.($environment === FbrConnection::PRODUCTION ? '' : '_sb');

        try {
            $response = $this->http($connection->token($environment))->post($path, $payload);
        } catch (ConnectionException $e) {
            // Errors 6 and 7 mean no connection was made, so nothing was sent.
            return preg_match('/cURL error [67]:/', $e->getMessage())
                ? $this->result(self::INVALID, 'Could not connect to FBR. Nothing was sent. Please try again.')
                : $this->result(self::UNKNOWN, 'The connection to FBR was lost before it answered.');
        }

        $status = $response->status();
        $body = $response->body();
        if ($status === 401 || $status === 403) {
            return $this->result(self::INVALID, 'FBR refused the security token. Check that the token is correct and that the server IP is whitelisted in IRIS.', $status, $body);
        }
        if ($response->clientError() && $status !== 408) {
            return $this->result(self::INVALID, "FBR did not accept the request (HTTP $status).", $status, $body);
        }

        $data = $response->json();
        $check = is_array($data) ? ($data['validationResponse'] ?? null) : null;
        if (! $response->successful() || ! is_array($check)) {
            return $this->result(self::UNKNOWN, "FBR sent an answer that could not be read (HTTP $status).", $status, $body);
        }

        $number = trim((string) ($data['invoiceNumber'] ?? '')) ?: null;
        if (strcasecmp((string) ($check['status'] ?? ''), 'valid') === 0 && ($action === 'validate' || $number)) {
            return $this->result(self::VALID, null, $status, $body, $number);
        }
        // A number together with a rejection is contradictory: let a person check it in IRIS.
        if ($number) {
            return $this->result(self::UNKNOWN, "FBR returned number $number but did not mark the invoice valid. ".$this->errors($check), $status, $body);
        }

        return $this->result(self::INVALID, $this->errors($check), $status, $body);
    }

    /** Try the token against a harmless read-only list. */
    public function test(FbrConnection $connection, string $environment): array
    {
        try {
            $response = $this->http($connection->token($environment))->get('/pdi/v1/provinces');
        } catch (ConnectionException) {
            return [false, 'Could not connect to FBR. Check the server internet connection and try again.'];
        }

        return match (true) {
            $response->successful() && is_array($response->json()) => [true, 'Connected. FBR accepted the '.$environment.' token.'],
            in_array($response->status(), [401, 403], true) => [false, 'FBR refused the '.$environment.' token. Check the token, and that the server IP is whitelisted in IRIS.'],
            default => [false, 'FBR answered with HTTP '.$response->status().'. Please try again later.'],
        };
    }

    /** A public reference list, cached for a day. Null when it cannot be read. */
    public function reference(FbrConnection $connection, string $path, array $query = []): ?array
    {
        $key = 'fbr:'.md5($path.json_encode($query));
        if (($cached = Cache::get($key)) !== null) {
            return $cached ?: null; // false: failed a moment ago, so do not wait for it again
        }
        if (blank($connection->token())) {
            return null;
        }
        try {
            $response = $this->http($connection->token())->connectTimeout(3)->timeout(5)->get($path, $query);
            $data = $response->successful() ? $response->json() : null;
        } catch (ConnectionException) {
            $data = null;
        }
        if (! is_array($data) || ! array_is_list($data) || $data === []) {
            Cache::put($key, false, now()->addMinutes(2));

            return null;
        }
        Cache::put($key, $data, now()->addDay());

        return $data;
    }

    private function http(?string $token)
    {
        return Http::baseUrl(config('fbr.base_url'))->withToken((string) $token)->acceptJson()->asJson()
            ->connectTimeout(10)->timeout(config('fbr.timeout'));
    }

    private function errors(array $check): string
    {
        $errors = [];
        if (filled($check['error'] ?? null)) {
            $errors[] = trim(($check['errorCode'] ?? '').' '.$check['error']);
        }
        foreach ($check['invoiceStatuses'] ?? [] as $item) {
            if (filled($item['error'] ?? null)) {
                $errors[] = 'Line '.($item['itemSNo'] ?? '?').': '.trim(($item['errorCode'] ?? '').' '.$item['error']);
            }
        }

        return implode(' ', $errors) ?: 'FBR rejected the invoice without giving a reason.';
    }

    private function result(string $outcome, ?string $error, ?int $http = null, ?string $body = null, ?string $number = null): array
    {
        return compact('outcome', 'number', 'error', 'http', 'body');
    }
}
