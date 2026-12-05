<?php

namespace Modules\Raonslab\Product\Services;

use Illuminate\Database\ConnectionInterface;
use Modules\Sirsoft\Page\Services\PageService;

/** 홈페이지 초안을 native Page로 생성하며 운영자가 편집한 기존 페이지는 보존합니다. */
class HomepageBootstrapper
{
    public const SLUGS = [
        'g7-home', 'g7-product', 'g7-solutions', 'g7-start',
        'g7-developers', 'g7-support', 'g7-business',
    ];

    public function __construct(
        private PageService $pageService,
        private ConnectionInterface $connection,
    ) {}

    /** @param array<string, array<string, mixed>> $pages 검증된 홈페이지 콘텐츠 */
    public function bootstrap(array $pages, bool $dryRun = false): array
    {
        return $this->connection->transaction(function () use ($pages, $dryRun): array {
            $result = [];
            foreach (self::SLUGS as $slug) {
                if ($this->pageService->slugExists($slug)) {
                    $result[$slug] = 'preserved_existing';
                } elseif ($dryRun) {
                    $result[$slug] = 'would_create';
                } else {
                    $this->pageService->createPage(['slug' => $slug, ...$pages[$slug]]);
                    $result[$slug] = 'created';
                }
            }

            return $result;
        });
    }
}
