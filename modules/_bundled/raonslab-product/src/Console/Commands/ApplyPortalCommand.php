<?php

namespace Modules\Raonslab\Product\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Modules\Raonslab\Product\Console\Concerns\ActsAsPageActor;
use Modules\Sirsoft\Page\Models\Page;
use Modules\Sirsoft\Page\Services\PageService;
use RuntimeException;
use Throwable;

/** 승인된 포털만 명시적으로 갱신한다. 모듈 설치/업데이트에서는 실행하지 않는다. */
class ApplyPortalCommand extends Command
{
    use ActsAsPageActor;

    private const SLUGS = ['g7-home', 'g7-ai-hw', 'g7-mobile-stock', 'g7-ai-gcs'];

    protected $signature = 'raonslab-product:apply-portal
        {payload : 승인된 포털 콘텐츠 JSON 절대 경로}
        {--actor= : 페이지 기록에 남길 활성 최고 관리자 ID 또는 이메일}
        {--snapshot= : 변경 전 콘텐츠를 보존할 새 파일의 절대 경로}
        {--dry-run : 입력과 대상만 확인하고 저장하지 않음}';

    protected $description = '기존 콘텐츠 스냅샷 보존 후 G7 V0.5 포털을 PageService로 적용합니다';

    public function handle(PageService $pages): int
    {
        try {
            $payload = (string) $this->argument('payload');
            if (! str_starts_with($payload, '/') || ! is_readable($payload)) {
                throw new InvalidArgumentException('읽을 수 있는 payload 절대 경로가 필요합니다.');
            }
            $targets = json_decode(file_get_contents($payload), true, 512, JSON_THROW_ON_ERROR);
            $slugs = is_array($targets) ? array_keys($targets) : [];
            $expected = self::SLUGS;
            sort($slugs);
            sort($expected);
            if ($slugs !== $expected) {
                throw new InvalidArgumentException('승인된 포털 4개 slug가 필요합니다.');
            }
            Validator::make($targets, [
                '*' => 'required|array:title,content,content_mode,published,seo_meta',
                '*.title' => 'required|array:ko,en',
                '*.title.ko' => 'required|string|max:255',
                '*.title.en' => 'required|string|max:255',
                '*.content' => 'required|array:ko,en',
                '*.content.ko' => 'required|string|max:16777215',
                '*.content.en' => 'required|string|max:16777215',
                '*.content_mode' => 'required|in:html',
                '*.published' => 'required|accepted',
                '*.seo_meta' => 'required|array:title,description',
                '*.seo_meta.title' => 'required|string|max:255',
                '*.seo_meta.description' => 'required|string|max:500',
            ])->validate();
            $actor = $this->resolveActor((string) $this->option('actor'));
            if (! $actor) {
                throw new InvalidArgumentException('활성 최고 관리자 actor가 필요합니다.');
            }
            $result = $this->asPageActor($actor, 'g7-portal-apply', fn () => DB::transaction(function () use ($targets, $pages) {
                $rows = Page::query()->whereIn('slug', self::SLUGS)->orderBy('id')->lockForUpdate()->get()->keyBy('slug');
                $before = [];
                foreach (self::SLUGS as $slug) {
                    $before[$slug] = $rows->get($slug)?->toArray();
                }
                if ($this->option('dry-run')) {
                    return array_map(fn ($row) => $row ? 'would_update' : 'would_create', $before);
                }
                $snapshot = (string) $this->option('snapshot');
                if (! str_starts_with($snapshot, '/') || ! is_dir(dirname($snapshot))) {
                    throw new InvalidArgumentException('존재하는 디렉터리 아래 새 snapshot 절대 경로가 필요합니다.');
                }
                // 기존 스냅샷은 덮어쓰지 않는다. DB 저장보다 먼저 소유자 전용 파일을 완성한다.
                $mask = umask(0077);
                try {
                    $handle = fopen($snapshot, 'x');
                } finally {
                    umask($mask);
                }
                if ($handle === false) {
                    throw new RuntimeException('새 스냅샷 파일을 만들 수 없습니다.');
                }
                try {
                    $bytes = json_encode(['captured_at' => now()->toIso8601String(), 'pages' => $before], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)."\n";
                    if (fwrite($handle, $bytes) !== strlen($bytes) || ! fflush($handle)) {
                        throw new RuntimeException('스냅샷 저장 실패. 페이지를 변경하지 않았습니다.');
                    }
                } finally {
                    fclose($handle);
                }
                $result = [];
                foreach ($targets as $slug => $target) {
                    $row = $rows->get($slug);
                    if ($row) {
                        $pages->updatePage($row, $target);
                        $result[$slug] = 'updated';
                    } else {
                        $pages->createPage(['slug' => $slug, ...$target]);
                        $result[$slug] = 'created';
                    }
                }

                return $result;
            }));
            $this->line(json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

            return self::SUCCESS;
        } catch (Throwable $exception) {
            report($exception);
            $this->error('포털 적용 실패: '.$exception->getMessage());

            return self::FAILURE;
        }
    }
}
