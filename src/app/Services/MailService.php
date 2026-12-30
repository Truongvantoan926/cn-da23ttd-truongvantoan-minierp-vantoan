<?php

declare(strict_types=1);

namespace App\Services;

use JsonException;

final class MailService
{
    private const API_URL = 'https://api.brevo.com/v3/smtp/email';
    private const API_KEY_PLACEHOLDER = 'DIEN_API_KEY_BREVO_CUA_BAN_VAO_DAY';

    public function sendEmail(
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlContent
    ): array {
        if (
            !defined('BREVO_API_KEY')
            || BREVO_API_KEY === ''
            || BREVO_API_KEY === self::API_KEY_PLACEHOLDER
        ) {
            return ['success' => false, 'message' => 'Chưa cấu hình Brevo API key.'];
        }

        if (!defined('MAIL_FROM_EMAIL') || filter_var(MAIL_FROM_EMAIL, FILTER_VALIDATE_EMAIL) === false) {
            return ['success' => false, 'message' => 'Email người gửi chưa được cấu hình hợp lệ.'];
        }

        if (filter_var($toEmail, FILTER_VALIDATE_EMAIL) === false) {
            return ['success' => false, 'message' => 'Địa chỉ email người nhận không hợp lệ.'];
        }

        if (!function_exists('curl_init')) {
            return ['success' => false, 'message' => 'Máy chủ chưa bật tiện ích cURL.'];
        }

        try {
            $payload = json_encode([
                'sender' => [
                    'name' => defined('MAIL_FROM_NAME') ? MAIL_FROM_NAME : 'Công ty TNHH Văn Toàn',
                    'email' => MAIL_FROM_EMAIL,
                ],
                'to' => [[
                    'email' => $toEmail,
                    'name' => $toName,
                ]],
                'subject' => $subject,
                'htmlContent' => $htmlContent,
            ], JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return ['success' => false, 'message' => 'Không thể tạo nội dung email hợp lệ.'];
        }

        $curl = curl_init(self::API_URL);
        if ($curl === false) {
            return ['success' => false, 'message' => 'Không thể khởi tạo kết nối tới Brevo.'];
        }

        $optionsSet = curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'accept: application/json',
                'api-key: ' . BREVO_API_KEY,
                'content-type: application/json',
            ],
            CURLOPT_PORT => 443,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 15,
        ]);
        if (!$optionsSet) {
            curl_close($curl);
            return ['success' => false, 'message' => 'Không thể cấu hình kết nối tới Brevo.'];
        }

        $responseBody = curl_exec($curl);
        $httpStatus = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = curl_error($curl);
        curl_close($curl);

        if ($responseBody === false) {
            return [
                'success' => false,
                'message' => $curlError !== ''
                    ? 'Không thể kết nối Brevo: ' . $curlError
                    : 'Không thể kết nối tới Brevo.',
            ];
        }

        if ($httpStatus === 201) {
            return ['success' => true, 'message' => 'Email đã được gửi thành công.'];
        }

        $response = json_decode($responseBody, true);
        $apiMessage = is_array($response) && isset($response['message']) && is_string($response['message'])
            ? trim($response['message'])
            : '';

        return [
            'success' => false,
            'message' => $apiMessage !== ''
                ? sprintf('Brevo từ chối yêu cầu (HTTP %d): %s', $httpStatus, $apiMessage)
                : sprintf('Brevo từ chối yêu cầu (HTTP %d).', $httpStatus),
        ];
    }
}
