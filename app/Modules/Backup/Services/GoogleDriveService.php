<?php

namespace App\Modules\Backup\Services;

use Exception;
use Illuminate\Support\Facades\Log;

class GoogleDriveService
{
    /**
     * Get Access Token using Service Account JSON
     */
    public static function getAccessToken(string $credentialsJson, array $scopes = ['https://www.googleapis.com/auth/drive.file'])
    {
        $creds = json_decode($credentialsJson, true);
        if (!$creds || !isset($creds['private_key']) || !isset($creds['client_email'])) {
            throw new Exception("Format JSON Service Account tidak valid.");
        }

        $private_key = $creds['private_key'];
        $client_email = $creds['client_email'];

        $header = json_encode(['alg' => 'RS256', 'typ' => 'JWT']);
        $now = time();
        $claim = json_encode([
            'iss' => $client_email,
            'scope' => implode(' ', $scopes),
            'aud' => 'https://oauth2.googleapis.com/token',
            'exp' => $now + 3600,
            'iat' => $now
        ]);

        $base64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
        $base64UrlClaim = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($claim));

        $signature = '';
        $success = openssl_sign(
            $base64UrlHeader . "." . $base64UrlClaim,
            $signature,
            $private_key,
            OPENSSL_ALGO_SHA256
        );

        if (!$success) {
            throw new Exception("Gagal menandatangani token JWT (pastikan modul OpenSSL aktif).");
        }

        $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
        $jwt = $base64UrlHeader . "." . $base64UrlClaim . "." . $base64UrlSignature;

        // HTTP Request to token endpoint
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://oauth2.googleapis.com/token');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt
        ]));
        $response = curl_exec($ch);
        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $data = json_decode($response, true);
        if ($statusCode !== 200 || !isset($data['access_token'])) {
            $errorMsg = isset($data['error_description']) ? $data['error_description'] : ($data['error'] ?? 'Autentikasi gagal');
            throw new Exception("Google Auth Error: " . $errorMsg);
        }

        return $data['access_token'];
    }

    /**
     * Upload File to Google Drive
     */
    public static function uploadFile(string $accessToken, string $filePath, string $fileName, ?string $folderId = null)
    {
        if (!file_exists($filePath)) {
            throw new Exception("File backup lokal tidak ditemukan untuk di-upload.");
        }

        $metadata = [
            'name' => $fileName
        ];
        
        if ($folderId) {
            $metadata['parents'] = [$folderId];
        }

        $boundary = 'subagent_backup_boundary_' . time();
        $delimiter = "\r\n--" . $boundary . "\r\n";
        $closeDelimiter = "\r\n--" . $boundary . "--";

        $fileContent = file_get_contents($filePath);
        $data = $delimiter .
                "Content-Type: application/json; charset=UTF-8\r\n\r\n" .
                json_encode($metadata) .
                $delimiter .
                "Content-Type: application/octet-stream\r\n" .
                "Content-Transfer-Encoding: base64\r\n\r\n" .
                base64_encode($fileContent) .
                $closeDelimiter;

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart&supportsAllDrives=true');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: multipart/related; boundary=' . $boundary,
            'Content-Length: ' . strlen($data)
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        $response = curl_exec($ch);
        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $resData = json_decode($response, true);
        if ($statusCode < 200 || $statusCode >= 300 || !isset($resData['id'])) {
            $errorMsg = $resData['error']['message'] ?? 'Kesalahan upload tidak diketahui';
            throw new Exception("Gagal mengupload file ke Google Drive (Status $statusCode): " . $errorMsg);
        }

        return $resData['id'];
    }
}
