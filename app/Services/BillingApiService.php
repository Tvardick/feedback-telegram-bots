<?php

namespace App\Services;

use App\Contracts\BillingApiServiceInterface;
use App\Contracts\HttpClientInterface;

class BillingApiService implements BillingApiServiceInterface
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly BillingConfigService $configService,
        private readonly BillingResponseProcessor $responseProcessor,
        private readonly BillingErrorHandler $errorHandler,
        private readonly BillingParameterBuilder $parameterBuilder
    ) {}

    private function sendPostRequest(array $params)
    {
        try {
            return $this->httpClient->post($this->configService->getApiHost(), $params);
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function authUser(string $chat_id, string $authData): array
    {
        try {
            $params = $this->parameterBuilder->buildAuthParams($chat_id, $authData);
            $response = $this->sendPostRequest($params);

            return $this->responseProcessor->processSimpleResponse($response);
        } catch (\Exception $e) {
            return $this->errorHandler->handleApiError($e, 'authenticate user', ['chat_id' => $chat_id]);
        }
    }

    public function getBalance(string $chat_id): array
    {
        try {
            $params = $this->parameterBuilder->buildBalanceParams($chat_id);
            $response = $this->sendPostRequest($params);

            return $this->responseProcessor->processSimpleResponse($response);
        } catch (\Exception $e) {
            return $this->errorHandler->handleApiError($e, 'get balance', ['chat_id' => $chat_id]);
        }
    }

    public function logOut($chat_id): array
    {
        try {
            $params = $this->parameterBuilder->buildLogoutParams($chat_id);
            $response = $this->sendPostRequest($params);

            return $this->responseProcessor->processSimpleResponse($response);
        } catch (\Exception $e) {
            return $this->errorHandler->handleApiError($e, 'logout user', ['chat_id' => $chat_id]);
        }
    }

    public function checkAuth(string $chat_id): array
    {
        try {
            $params = $this->parameterBuilder->buildCheckAuthParams($chat_id);
            $response = $this->sendPostRequest($params);

            return $this->responseProcessor->processSimpleResponse($response);
        } catch (\Exception $e) {
            return $this->errorHandler->handleApiError($e, 'check authentication', ['chat_id' => $chat_id]);
        }
    }

    public function checkCredit(string $chat_id): array
    {
        try {
            $params = $this->parameterBuilder->buildCheckCreditParams($chat_id);
            $response = $this->sendPostRequest($params);

            return $this->responseProcessor->processSimpleResponse($response);
        } catch (\Exception $e) {
            return $this->errorHandler->handleApiError($e, 'check credit', ['chat_id' => $chat_id]);
        }
    }

    public function getCredit(string $chat_id): array
    {
        try {
            $params = $this->parameterBuilder->buildGetCreditParams($chat_id);
            $response = $this->sendPostRequest($params);

            return $this->responseProcessor->processCreditResponse($response);
        } catch (\Exception $e) {
            return $this->errorHandler->handleApiError($e, 'get credit', ['chat_id' => $chat_id]);
        }
    }

    public function getTariff(string $chat_id): array
    {
        try {
            $params = $this->parameterBuilder->buildGetTariffParams($chat_id);
            $response = $this->sendPostRequest($params);

            return $this->responseProcessor->processTariffResponse($response);
        } catch (\Exception $e) {
            return $this->errorHandler->handleApiError($e, 'get tariff', ['chat_id' => $chat_id]);
        }
    }

    public function getTariffDate(string $chat_id): array
    {
        try {
            $params = $this->parameterBuilder->buildGetTariffDateParams($chat_id);
            $response = $this->sendPostRequest($params);

            return $this->responseProcessor->processTariffDateResponse($response);
        } catch (\Exception $e) {
            return $this->errorHandler->handleApiError($e, 'get tariff date', ['chat_id' => $chat_id]);
        }
    }

    public function getUserInfo(string $chat_id): array
    {
        try {
            $inetTariff = $this->getTariff($chat_id);
            $userData = $this->getCusomerDataExceptTvTariffs($chat_id);

            return array_merge($inetTariff, $userData);
        } catch (\Exception $e) {
            return $this->errorHandler->handleApiError($e, 'get user info', ['chat_id' => $chat_id]);
        }
    }

    public function getTariffAdditionalService(string $chat_id): array
    {
        try {
            return collect($this->getCustormerData($chat_id))->only(['tariff_name', 'tariff_value'])->toArray();
        } catch (\Exception $e) {
            return $this->errorHandler->handleApiError($e, 'get TV tariff only', ['chat_id' => $chat_id]);
        }
    }

    private function getCusomerDataExceptTvTariffs(string $chat_id): array
    {
        try {
            return collect($this->getCustormerData($chat_id))->except(['tariff_name', 'tariff_value'])->toArray();
        } catch (\Exception $e) {
            return $this->errorHandler->handleApiError($e, 'get TV tariff only', ['chat_id' => $chat_id]);
        }

    }

    private function getCustormerData(string $chat_id): array
    {
        try {
            $params = $this->parameterBuilder->buildGetUserInfoParams($chat_id);
            $response = $this->sendPostRequest($params);

            return $this->responseProcessor->processUserInfoResponse($response);
        } catch (\Exception $e) {
            return $this->errorHandler->handleApiError($e, 'get TV tariff', ['chat_id' => $chat_id]);
        }
    }
}
