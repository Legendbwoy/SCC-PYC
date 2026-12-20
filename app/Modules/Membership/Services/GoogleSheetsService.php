<?php

declare(strict_types=1);

namespace App\Modules\Membership\Services;

use App\Modules\Integrations\Models\IntegrationConnection;
use App\Modules\Membership\Contracts\GoogleSheetsClientInterface;
use App\Modules\Notifications\Models\GatewayCredential;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Isolated Google Sheets v4 API client (with link-shared CSV export fallback) for linked Google Form responses
 * (Spec Section 5.3 & 5.4).
 */
class GoogleSheetsService implements GoogleSheetsClientInterface
{
    private const TOKEN_CACHE_KEY = 'pyc.integrations.google_sheets.access_token';

    /**
     * @return list<array<string, mixed>>
     */
    public function fetchResponses(?string $sinceCursor = null): array
    {
        $connection = IntegrationConnection::query()->where('provider', 'google_sheets')->first();

        $spreadsheetId = trim((string) ($connection?->spreadsheet_id ?: config('pyc.membership.google_sheets.spreadsheet_id', '')));
        $range = trim((string) ($connection?->sheet_range ?: config('pyc.membership.google_sheets.sheet_range', 'Form Responses 1!A1:AZ5000')));

        if ($spreadsheetId === '') {
            throw new RuntimeException('Google Sheets spreadsheet ID is not configured.');
        }

        $accessToken = $this->resolveServiceAccountAccessToken();
        $apiKey = trim((string) (config('pyc.membership.google_sheets.api_key') ?: GatewayCredential::getSecret('google_sheets.api_key')));

        if ($accessToken !== null || $apiKey !== '') {
            $encodedRange = rawurlencode($range);
            $url = "https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheetId}/values/{$encodedRange}";
            $request = Http::timeout(25)->retry(2, 300, throw: false)->acceptJson();

            if ($accessToken !== null) {
                $request = $request->withToken($accessToken);
            } else {
                $url .= '?key='.urlencode($apiKey);
            }

            $response = $request->get($url);

            if (! $response->successful()) {
                throw new RuntimeException(
                    'Google Sheets API request failed with HTTP '.$response->status().': '.mb_substr($response->body(), 0, 300)
                );
            }

            /** @var list<list<string>> $values */
            $values = (array) $response->json('values', []);

            return $this->parseMatrixRows($spreadsheetId, $values, $sinceCursor)['member_rows'];
        }

        if (app()->runningUnitTests()) {
            throw new RuntimeException('Google Sheets credentials (service account JSON or API key) are not configured.');
        }

        // Public link-shared spreadsheet CSV fallback when API credentials have not been supplied yet
        $csvUrl = "https://docs.google.com/spreadsheets/d/{$spreadsheetId}/gviz/tq?tqx=out:csv";
        $csvResponse = Http::timeout(25)->retry(2, 300, throw: false)->get($csvUrl);

        $body = $csvResponse->body();
        if (! $csvResponse->successful() || str_starts_with(ltrim($body), '<!DOCTYPE html') || str_starts_with(ltrim($body), '<html')) {
            throw new RuntimeException(
                'Google Sheets credentials (GOOGLE_SERVICE_ACCOUNT_JSON_PATH or GOOGLE_SHEETS_API_KEY) are required for private sheets, or upload the downloaded Google Form CSV directly.'
            );
        }

        $values = $this->parseCsvStringToMatrix($body);

        return $this->parseMatrixRows($spreadsheetId, $values, $sinceCursor)['member_rows'];
    }

    /**
     * Parses raw CSV content into a 2D array, preserving multi-line quoted cells accurately.
     *
     * @return list<list<string>>
     */
    public function parseCsvStringToMatrix(string $csvContent): array
    {
        $clean = preg_replace('/^\xEF\xBB\xBF/', '', $csvContent) ?? $csvContent;
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            return [];
        }

        fwrite($stream, $clean);
        rewind($stream);

        $matrix = [];
        while (($row = fgetcsv($stream, 0, ',', '"', '')) !== false) {
            if ($row === [null]) {
                continue;
            }
            $matrix[] = array_map(static fn ($cell): string => (string) ($cell ?? ''), $row);
        }

        fclose($stream);

        return $matrix;
    }

    /**
     * Separates primary Google Form member rows from any embedded occasion/broadcast log section
     * (e.g. TITLE, MESSAGE, DATE, SEND EMAIL, SEND SMS, STATUS, SENT TIMESTAMP).
     *
     * @param  list<list<string>>  $values
     * @return array{member_rows: list<array<string, mixed>>, broadcast_rows: list<array<string, string>>}
     */
    public function parseMatrixRows(string $spreadsheetId, array $values, ?string $sinceCursor = null): array
    {
        if (count($values) <= 1) {
            return ['member_rows' => [], 'broadcast_rows' => []];
        }

        $headers = array_map(static fn ($h): string => trim((string) $h), $values[0]);
        $startRowNumber = $sinceCursor !== null && ctype_digit($sinceCursor) ? ((int) $sinceCursor) + 1 : 2;

        $memberRows = [];
        $broadcastRows = [];
        $inBroadcastSection = false;
        $broadcastHeaders = [];
        $totalRows = count($values);

        for ($i = max(1, $startRowNumber - 1); $i < $totalRows; $i++) {
            $rawCells = $values[$i];
            if ($this->isEmptyRow($rawCells)) {
                continue;
            }

            // Detect embedded broadcast/announcement table header (e.g. TITLE, MESSAGE, DATE, SEND EMAIL, SEND SMS...)
            $firstNonEmpty = strtoupper(trim((string) ($rawCells[0] ?? '')));
            $secondCell = strtoupper(trim((string) ($rawCells[1] ?? '')));
            if ($firstNonEmpty === 'TITLE' && $secondCell === 'MESSAGE') {
                $inBroadcastSection = true;
                $broadcastHeaders = array_map(static fn ($h): string => strtoupper(trim((string) $h)), $rawCells);

                continue;
            }

            if ($inBroadcastSection) {
                $bAssoc = [];
                foreach ($broadcastHeaders as $idx => $bh) {
                    if ($bh === '') {
                        continue;
                    }
                    $bAssoc[$bh] = isset($rawCells[$idx]) ? trim((string) $rawCells[$idx]) : '';
                }
                if (! empty($bAssoc['TITLE']) || ! empty($bAssoc['MESSAGE'])) {
                    $broadcastRows[] = $bAssoc;
                }

                continue;
            }

            $assoc = [];
            foreach ($headers as $colIdx => $headerName) {
                if ($headerName === '') {
                    continue;
                }
                $assoc[$headerName] = isset($rawCells[$colIdx]) ? trim((string) $rawCells[$colIdx]) : '';
            }

            $sheetRowNumber = $i + 1;
            $externalId = self::deriveExternalResponseId($spreadsheetId, $sheetRowNumber, $assoc);

            $memberRows[] = [
                'external_response_id' => $externalId,
                'row_number' => $sheetRowNumber,
                'payload' => $assoc,
            ];
        }

        return [
            'member_rows' => $memberRows,
            'broadcast_rows' => $broadcastRows,
        ];
    }

    /**
     * Generates a stable, deterministic external_response_id scoped to the spreadsheet or YOUTH ID.
     *
     * @param  array<string, mixed>  $assoc
     */
    public static function deriveExternalResponseId(string $spreadsheetId, int $rowNumber, array $assoc): string
    {
        foreach (['Response ID', 'response_id', 'Submission ID'] as $explicitKey) {
            if (! empty($assoc[$explicitKey])) {
                return trim((string) $assoc[$explicitKey]);
            }
        }

        foreach (['YOUTH ID', 'Youth ID', 'youth_id'] as $youthKey) {
            if (! empty($assoc[$youthKey])) {
                return 'youth-id:'.strtolower(trim((string) $assoc[$youthKey]));
            }
        }

        $timestamp = (string) ($assoc['Timestamp'] ?? $assoc['timestamp'] ?? '');
        $identity = strtolower((string) (
            $assoc['EMAIL ADDRESS']
            ?? $assoc['Email Address']
            ?? $assoc['Email']
            ?? $assoc['PHONE NUMBER']
            ?? $assoc['Phone Number']
            ?? $assoc['Phone']
            ?? ''
        ));

        $fingerprint = substr(hash('sha256', "{$spreadsheetId}|{$rowNumber}|{$timestamp}|{$identity}"), 0, 24);

        return "gsheet-r{$rowNumber}-{$fingerprint}";
    }

    /**
     * @param  list<mixed>  $cells
     */
    private function isEmptyRow(array $cells): bool
    {
        foreach ($cells as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    private function resolveServiceAccountAccessToken(): ?string
    {
        $jsonPath = trim((string) config('pyc.membership.google_sheets.service_account_json_path', ''));
        $envJson = trim((string) config('pyc.membership.google_sheets.service_account_json', ''));

        if ($jsonPath !== '' && is_file($jsonPath)) {
            $rawJson = (string) file_get_contents($jsonPath);
        } elseif ($envJson !== '') {
            $rawJson = $envJson;
        } else {
            $rawJson = GatewayCredential::getSecret('google_sheets.service_account_json');
        }

        if ($rawJson === '') {
            return null;
        }

        /** @var string|null $cached */
        $cached = Cache::get(self::TOKEN_CACHE_KEY);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $credentials = json_decode($rawJson, true);
        if (! is_array($credentials) || empty($credentials['client_email']) || empty($credentials['private_key'])) {
            throw new RuntimeException('Invalid Google service account JSON file structure.');
        }

        $now = time();
        $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']) ?: '');
        $claims = $this->base64UrlEncode(json_encode([
            'iss' => $credentials['client_email'],
            'scope' => 'https://www.googleapis.com/auth/spreadsheets.readonly',
            'aud' => $credentials['token_uri'] ?? 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ]) ?: '');

        $signingInput = "{$header}.{$claims}";
        $signature = '';

        if (! openssl_sign($signingInput, $signature, (string) $credentials['private_key'], OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Failed to sign Google service account JWT assertion.');
        }

        $jwt = $signingInput.'.'.$this->base64UrlEncode($signature);

        $tokenResponse = Http::asForm()->timeout(15)->post(
            (string) ($credentials['token_uri'] ?? 'https://oauth2.googleapis.com/token'),
            [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]
        );

        if (! $tokenResponse->successful()) {
            throw new RuntimeException('Failed to exchange Google service account JWT for access token.');
        }

        $accessToken = (string) $tokenResponse->json('access_token', '');
        if ($accessToken === '') {
            throw new RuntimeException('Empty access_token returned from Google OAuth endpoint.');
        }

        Cache::put(self::TOKEN_CACHE_KEY, $accessToken, now()->addMinutes(50));

        return $accessToken;
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
