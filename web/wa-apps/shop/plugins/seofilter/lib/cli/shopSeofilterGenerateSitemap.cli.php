<?php

class shopSeofilterGenerateSitemapCli extends waCliController
{
    public function execute()
    {
        $logger = shopSeofilterLoggerFactory::getCatalogCacheLogger();

        $logger->warning('Команда "shop seofilterGenerateSitemap" больше не используется. Можно просто удалить ее из CRONTAB');
    }
}
