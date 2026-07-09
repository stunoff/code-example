<?php

namespace Components\Repositories\Seo;

class SerpOzonHistoryRepository
{
    protected $ch;
    protected $db;
    private $queryLimit = 10000;

    public function __construct()
    {
        $this->ch = getCHConnection();
        $this->db = getConnection();
    }

    public function getTotalsByWord(string $keyword, string $startDate, string $endDate): array
    {
        $keyword = $this->db->real_escape_string($keyword);
        $startDate = $this->db->real_escape_string($startDate);
        $endDate = $this->db->real_escape_string($endDate);
        $sql = "
               select data, 
                      argMax(totalfound, data) as total
               from ozsearchpositions
               where word = '$keyword'
                   and data between '$startDate' and '$endDate'
               group by data
            ";

        return $this->ch->getCachedRows($sql, 'seo.keywords.serphistory.totals.ozon') ?? [];
    }

    public function getSerpHistory(string $keyword, string $startDate, string $endDate): array
    {
        $keyword = $this->db->real_escape_string($keyword);
        $startDate = $this->db->real_escape_string($startDate);
        $endDate = $this->db->real_escape_string($endDate);
        $sql = "
                select id, groupArray(pp) as result
                from (
                    select id, 
                        (data, position, totalfound, advert) as pp
                    from ozsearchpositions
                    where word = '$keyword'
                        and data between '$startDate' and '$endDate'
                    order by data desc, position
                )
                group by id
                LIMIT {$this->queryLimit}
            ";

        return $this->ch->getCachedRows($sql, 'seo.keywords.serphistory.ozon') ?? [];
    }

    public function getDailyDataSerpHistory(string $keyword, string $count, string $sells, array $periods, int $days, string $startDate, string $endDate): array
    {
        $keyword = $this->db->real_escape_string($keyword);
        $startDate = $this->db->real_escape_string($startDate);
        $endDate = $this->db->real_escape_string($endDate);
        $sql = "
                    select id,
                       argMax(name, data) as name,
                       argMax(brand, data) as brand,
                       max(seller) as seller,
                       max(sellerid) as supplier_id,
                       argMax(pricefinal, data) as final_price,
                       argMax(price_ozoncard, data) as ozon_card_price,
                       sum(".$sells.") as sales,
                       countIf(distinct data, ($count) > 0) as days_in_stock,
                       sum((".$sells.") * pricefinal) as revenue,
                       if(days_in_stock > 0, round((revenue / days_in_stock) * ".$days.", 2), 0) as revenue_potential, 
                       if(revenue_potential > 0, round(revenue_potential - revenue, 2), 0) as lost_profit,
                       round(argMax(rating, data) / 100, 2) as rating,
                       argMax(commentscount, data) as comments,
                       argMax(".$count.", data) as balance,
                       if(sum(countfbs + sellsfbs) > 0, 1, 0) as is_fbs,
                       argMax(categoryid, data) as niche_id,
                       dictGet('".CH_DATABASE.".oz_categories_dict', 'name', niche_id) as niche,
                       argMax(photo, data) as thumb,
                       groupArray((data - toDate('$endDate') + ".count($periods).", (".$sells."), (".$sells.") * pricefinal)) as sells_graph,
                       format('https://ozon.ru/context/detail/id/{0}/', toString(id)) as url,
                       argMax(picscount, data) as thumb_count,
                       argMax(hasvideo, data) as is_video,
                       
                       
                       argMax(categoryid, data) as category_id,
                       dictGet('".CH_DATABASE.".oz_categories_dict', 'name', category_id) as category
                    from ".CH_DATABASE.".ozdailydata
                    where id in (
                            select id
                            from ".CH_DATABASE.".ozsearchpositions_sh w
                            where word = '$keyword'
                                and data between '$startDate' and '$endDate'
                            settings allow_experimental_projection_optimization = 1
                        )
                        and data between '$startDate' and '$endDate'
                    group by id 
                    settings distributed_group_by_no_merge = 1,
                             output_format_json_quote_64bit_integers = 0,
                             allow_experimental_projection_optimization = 0 
            ";
        return $this->ch->getShortCachedRows($sql, 'seo.keywords.serphistory.second.ozon') ?? [];
    }
}
