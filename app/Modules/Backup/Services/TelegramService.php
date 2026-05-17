<?php

namespace App\Modules\Backup\Services;

use Exception;
use Illuminate\Support\Facades\Log;

class TelegramService
{
    /**
     * Send a document to Telegram.
     */
    public static function sendDocument(string $botToken, string $chatId, string $filePath, string $caption = '')
    {
        if (!file_exists($filePath)) {
            throw new Exception("File tidak ditemukan: $filePath");
        }

        $url = "https://api.telegram.org/bot{$botToken}/sendDocument";

        $cFile = new \CURLFile($filePath, mime_content_type($filePath), basename($filePath));

        $postFields = [
            'chat_id' => $chatId,
            'document' => $cFile,
            'caption' => $caption,
            'parse_mode' => 'Markdown'
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($httpCode !== 200) {
            $respData = json_decode($response, true);
            $msg = $respData['description'] ?? $error ?? 'Unknown error';
            throw new Exception("Telegram API Error ($httpCode): $msg");
        }

        return json_decode($response, true);
    }

    /**
     * Send a text message to Telegram.
     */
    public static function sendMessage(string $botToken, string $chatId, string $text)
    {
        $url = "https://api.telegram.org/bot{$botToken}/sendMessage";

        $postFields = [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'Markdown'
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postFields));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        curl_close($ch);

        return json_decode($response, true);
    }
}
