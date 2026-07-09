<?php

namespace Components\Services;

use Components\Marketplaces;
use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\BadResponseException;
use Components\Interfaces\Services\BigDataServiceInterface;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\TransferException;
use RuntimeException;

/**
 * Работы с сервисами биг даты
 */
class BigDataService implements BigDataServiceInterface
{

    protected $client;
    protected int $connectTries = 0;
    protected int $requestTries = 0;
    protected int $maxTries = 3;
    protected const TIME_CACHE_SIMILAR_PRODUCTS = 60 * 30;

    public function __construct()
    {
        $this->client = new Client();
    }

    public function generateProductSeoDescription(array $input): array
    {
        $options = [
            'multipart' => [
                [
                    'name' => 'prod',
                    'contents' => '1'
                ],
                [
                    'name' => 'product_name',
                    'contents' => $input['product_name'],
                ],
                [
                    'name' => 'length',
                    'contents' => $input['length'],
                ],
                [
                    'name' => 'tone_of_voice',
                    'contents' => $input['tone_of_voice'],
                ],
                [
                    'name' => 'key_words',
                    'contents' => $input['key_words'],
                ],
                [
                    'name' => 'minus_words',
                    'contents' => $input['minus_words'],
                ],
                [
                    'name' => 'advantages',
                    'contents' => $input['advantages'],
                ],
                [
                    'name' => 'marketplace_desc',
                    'contents' => Marketplaces::getMPNameById($input['mp']),
                ],
            ],
        ];

        if (!empty($input['product_photos'])) {
            $urls = array_map(fn($photo) => $photo['url'], $input['product_photos']);
            foreach ($urls as $url) {
                $imageData = file_get_contents($url);
                $options['multipart'][] = [
                    'name' => 'product_photos',
                    'contents' => base64_encode($imageData),
                ];
            }
        }

        return $this->sendRequest('POST',
            API_DESCRIPTION_GENERATOR . '/get_product_description',
            [],
            [],
            false,
            $options,
        );
    }

    /**
     * @param string $method
     * @param string $url
     * @param array $queryParams
     * @param array $body
     * @param bool $withInput
     * @param array $extraOptions
     * @return array
     * @throws GuzzleException
     */
    public function sendRequest(string $method, string $url, array $queryParams = [], array $body = [], bool $withInput = false, array $extraOptions = []): array
    {
        try {
            if($withInput) {
                printLn(date('Y-d-m H:i:s') . ' start ' . $url);
            }

            $options = [
                'auth' => [
                    API_AI_LOGIN,
                    API_AI_PASSWORD,
                ],
            ];
            if (!empty($queryParams)) {
                $options['query'] = $queryParams;
            }
            if (!empty($body)) {
                $options['json'] = $body;
            }

            $response = $this->client->request($method, $url, $options + $extraOptions);
            if($withInput) {
                printLn(date('Y-d-m H:i:s') . ' end ' . $url);
            }
            return json_decode($response->getBody()->getContents() ?? '{}', true) ?? [];
        } catch (BadResponseException $exception) {
            $response = $exception->getResponse();
            throw new RuntimeException($response->getBody()->getContents() ?? '', $response->getStatusCode());
        } catch (ConnectException $exception) {
            if ($this->connectTries++ < $this->maxTries) {
                if ($withInput) {
                    printLn(date('Y-d-m H:i:s') . ' connect timeout ' . $this->connectTries);
                }
                $this->sendRequest($method, $url, $queryParams, $body, $withInput, $extraOptions);
            } else {
                throw new RuntimeException($exception->getMessage());
            }
        } catch (TransferException $exception) {
            if ($this->requestTries++ < $this->maxTries) {
                if ($withInput) {
                    printLn(date('Y-d-m H:i:s') . ' request timeout ' . $this->requestTries);
                }
                $this->sendRequest($method, $url, $queryParams, $body, $withInput, $extraOptions);
            } else {
                throw new RuntimeException($exception->getMessage());
            }
        } catch (\Exception $exception) {
            throw new Exception($exception->getMessage());
        }

        return [];
    }
}
