<?php

namespace Controllers\seo\tools;

use Components\Repositories\Wb\Seo\WbTrendsRepository;
use Controllers\RestController;
use DateTime;
use Exception;
use MpStatsModules\Services\MemcachedCacheService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class WbTrends extends RestController
{
    const CACHE_KEYS = 'TRENDS_LANDING';

    public function getTrendsLanding(Request $request, Response $response, $args)
    {
        $offset = 9;

        try {
            $rows = (new MemcachedCacheService())->getData(
                static fn() => (new WbTrendsRepository())->getShortTrends(
                    5,
                    $offset,
                    (new DateTime('today'))->modify('-30 days'),
                    (new DateTime('today'))->modify('-1 days'),
                    true
                ),
                $this::CACHE_KEYS,
                strtotime('tomorrow') - time()
            );

            $i = $offset + 1;
            foreach ($rows as &$row) {
                $row['position'] = $i;
                $i++;
            }
            unset($row);
            return $this->responseJSON($response, $rows);
        } catch (Exception $e) {
            return $this->responseErrorJSON($response, $e, $request);
        }
    }
}