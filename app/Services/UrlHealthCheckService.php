<?php

namespace App\Services;

use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Support\Facades\Http;

class UrlHealthCheckService
{
    /**
     * Check if a URL is reachable and returns HTTP 200.
     *
     * @param  string  $url
     * @param  int  $timeout
     * @return array
     */
    public function check(string $url, int $timeout = 10): array
    {
        try {
            $response = Http::timeout($timeout)
                ->withOptions(['verify' => false]) // Skip SSL verification for development
                ->get($url);

            $statusCode = $response->status();
            $isReachable = $statusCode === 200;

            return [
                'url' => $url,
                'reachable' => $isReachable,
                'status_code' => $statusCode,
                'response_time' => $response->handlerStats()['total_time'] ?? null,
                'checked_at' => now()->toISOString(),
            ];
        } catch (\Exception $e) {
            return [
                'url' => $url,
                'reachable' => false,
                'status_code' => null,
                'error' => $e->getMessage(),
                'checked_at' => now()->toISOString(),
            ];
        }
    }

    /**
     * Check multiple URLs.
     *
     * @param  array  $urls
     * @param  int  $timeout
     * @return array
     */
    public function checkMultiple(array $urls, int $timeout = 10): array
    {
        $results = [];

        foreach ($urls as $url) {
            $results[] = $this->check($url, $timeout);
        }

        return $results;
    }

    /**
     * Check WordPress admin login with credentials.
     *
     * @param  string  $adminUrl
     * @param  string  $username
     * @param  string  $password
     * @param  int  $timeout
     * @return array
     */
    public function checkWpLogin(string $adminUrl, string $username, string $password, int $timeout = 15): array
    {
        try {
            $startTime = microtime(true);

            $response = Http::timeout($timeout)
                ->withOptions([
                    'verify' => config('app.env') !== 'production',
                ])
                ->get($adminUrl);

            if ($response->status() !== 200) {
                return [
                    'url' => $adminUrl,
                    'reachable' => false,
                    'login_successful' => false,
                    'status_code' => $response->status(),
                    'error' => 'Admin URL returned non-200 status',
                    'checked_at' => now()->toISOString(),
                ];
            }

            $parsedUrl = parse_url($adminUrl);
            $scheme = $parsedUrl['scheme'] ?? 'https';
            $host   = $parsedUrl['host'] ?? '';
            $port   = isset($parsedUrl['port']) ? ':'.$parsedUrl['port'] : '';
            $loginUrl = "{$scheme}://{$host}{$port}/wp-login.php";

            $cookieJar = new CookieJar();

            $client = Http::withOptions([
                'verify' => config('app.env') !== 'production',
                'cookies' => $cookieJar,
            ]);

            $loginResponse = $client->asForm()
                ->post($loginUrl, [
                    'log'        => $username,
                    'pwd'        => $password,
                    'wp-submit'  => 'Log In',
                    'redirect_to'=> $adminUrl,
                    'testcookie' => '1',
                ]);


            $responseTime = round(microtime(true) - $startTime, 3);

            $responseTime = round(microtime(true) - $startTime, 3);

            $hasAuthCookie = false;
            foreach ($cookieJar->toArray() as $cookie) {
                if (str_contains($cookie['Name'], 'wordpress_logged_in')) {
                    $hasAuthCookie = true;
                    break;
                }
            }

            $body = $loginResponse->body();
            $hasError = str_contains($body, 'id="login_error"') ||
                str_contains($body, 'notice-error') ||
                str_contains($body, 'incorrect password') ||
                str_contains($body, 'Invalid username');
            $loginSuccessful = false;
            $loginMessage = 'Login failed';
            if ($hasAuthCookie) {
                $loginSuccessful = true;
                $loginMessage = 'Login successful - Valid credentials';
            } elseif ($hasError) {
                $loginMessage = 'Login failed - Invalid credentials';
            } elseif ($loginResponse->redirect()) {
                $loginSuccessful = true;
                $loginMessage = 'Login successful - Redirected';
            }

            return [
                'url' => $adminUrl,
                'login_url' => $loginUrl,
                'reachable' => true,
                'login_successful' => $loginSuccessful,
                'message' => $loginMessage,
                'status_code' => $loginResponse->status(),
                'has_auth_cookie' => $hasAuthCookie,
                'response_time' => $responseTime,
                'checked_at' => now()->toISOString(),
            ];

        } catch (\Exception $e) {
            return [
                'url' => $adminUrl,
                'reachable' => false,
                'login_successful' => false,
                'error' => $e->getMessage(),
                'checked_at' => now()->toISOString(),
            ];
        }
    }
}
