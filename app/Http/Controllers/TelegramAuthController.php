<?php

namespace App\Http\Controllers;

use App\Http\Requests\TelegramAuthRequest;
use App\Repositories\Contracts\AuthTokenRepositoryInterface;
use App\Services\NotificationService;
use App\Services\TelegramAuthService;
use App\Services\TelegramAuthValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class TelegramAuthController extends Controller
{
    public function __construct(
        private TelegramAuthService $authService,
        private TelegramAuthValidator $validator,
        private NotificationService $notificationService,
        private AuthTokenRepositoryInterface $authTokenRepository,
    ) {}

    public function showAuthForm(Request $request): View
    {
        Log::debug('request in ShowAuthForm', [
            'all_data' => $request->all(),
            'headers' => $request->headers->all(),
            'query' => $request->query(),
            'url' => $request->fullUrl()
        ]);
        
        $token = $request->query('token');
        
        // If no token provided, check if this is from Telegram Mini App
        if (! $token) {
            // Try to get chat_id from Telegram WebApp initData
            $initData = $request->header('X-Telegram-Init-Data') ?? $request->query('tgWebAppData');
            
            Log::debug('Mini App data check', [
                'initData_from_header' => $request->header('X-Telegram-Init-Data'),
                'initData_from_query' => $request->query('tgWebAppData'),
                'final_initData' => $initData
            ]);
            
            if ($initData) {
                // Parse Telegram WebApp data to get chat_id
                $chatId = $this->parseTelegramInitData($initData);
                Log::debug('Parsed chat_id', ['chatId' => $chatId]);
                
                if ($chatId) {
                    // Generate new auth token for this chat_id
                    $authToken = $this->authTokenRepository->generateForChatId($chatId);
                    $token = $authToken->token;
                    Log::debug('Generated token', ['token' => substr($token, 0, 8).'...']);
                } else {
                    abort(400, 'Unable to identify Telegram user from Mini App data.');
                }
            } else {
                // Show debug page instead of immediate abort for troubleshooting
                return view('telegram-auth.debug', [
                    'request_data' => $request->all(),
                    'headers' => $request->headers->all(),
                    'is_telegram_webapp' => $request->header('User-Agent') && str_contains($request->header('User-Agent'), 'Telegram'),
                ]);
            }
        }
        
        if ($token) {
            $authToken = $this->validator->validateToken($token);
            if (! $authToken) {
                abort(400, 'Invalid or expired authentication token.');
            }
        }

        return view('telegram-auth.form', [
            'token' => $authToken->token,
            'chat_id' => $authToken->telegram_chat_id,
        ]);
    }

    public function authenticate(TelegramAuthRequest $request): JsonResponse
    {
        Log::debug('POST request in authenticate()', ['data' => $request->all()]);
        $data = $request->validated();
        Log::debug('Validated data', ['data' => $data]);
        
        // Check if token is still valid before processing
        try {
            $authToken = $this->validator->validateToken($data['token']);
            Log::debug('Token validation successful', [
                'token' => substr($data['token'], 0, 8).'...',
                'chat_id' => $authToken->telegram_chat_id,
                'expires_at' => $authToken->expires_at->toDateTimeString(),
                'status' => $authToken->status->value
            ]);
        } catch (\Exception $e) {
            Log::warning('Token validation failed during authentication', [
                'token' => substr($data['token'], 0, 8).'...',
                'ip' => $request->ip(),
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired authentication token.',
            ], 400);
        }

        $token = $data['token'];
        $login = $data['login'];
        $password = $data['password'];

        $result = $this->authService->authenticateUser($token, $login, $password);
        Log::debug('Authentication result', [
            'result_keys' => array_keys($result),
            'success' => $result['success'] ?? false,
            'has_error' => isset($result['error']),
            'error_preview' => isset($result['error']) ? substr($result['error'], 0, 50).'...' : 'none'
        ]);
        
        // Надсилаємо повідомлення незалежно від результату
        Log::debug('Sending auth notification', [
            'token' => substr($token, 0, 8).'...',
            'success' => $result['success'],
            'notification_type' => $result['success'] ? 'success' : 'failure',
            'timestamp' => now()->toISOString()
        ]);

        try {
            if ($result['success']) {
                // Успішна автентифікація - надсилаємо дані користувача
                $this->notificationService->sendAuthSuccessNotification($token, $result['user_info'] ?? []);
            } else {
                // Неуспішна автентифікація - надсилаємо повідомлення про помилку
                // Add small delay to prevent potential Telegram message deduplication issues
                usleep(100000); // 100ms delay
                $this->notificationService->sendAuthFailureNotification($token, $result['error'] ?? 'Помилка автентифікації');
            }
            Log::debug('Notification sent successfully', [
                'type' => $result['success'] ? 'success' : 'failure',
                'timestamp' => now()->toISOString()
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to send notification', [
                'notification_type' => $result['success'] ? 'success' : 'failure',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Authentication request processed.',
        ]);
    }

    /**
     * Parse Telegram WebApp initData to extract chat_id
     */
    private function parseTelegramInitData(string $initData): ?string
    {
        Log::debug('Parsing initData', ['initData' => $initData]);
        
        // Parse URL-encoded data
        parse_str($initData, $data);
        Log::debug('Parsed data', ['data' => $data]);
        
        // Get user data from initData
        if (isset($data['user'])) {
            $user = json_decode($data['user'], true);
            Log::debug('Decoded user', ['user' => $user]);
            
            if (isset($user['id'])) {
                return (string) $user['id'];
            }
        }
        
        // Alternative: try to extract from raw initData if JSON parsing fails
        if (preg_match('/"id":(\d+)/', $initData, $matches)) {
            Log::debug('Found user ID via regex', ['id' => $matches[1]]);
            return $matches[1];
        }
        
        return null;
    }
}
