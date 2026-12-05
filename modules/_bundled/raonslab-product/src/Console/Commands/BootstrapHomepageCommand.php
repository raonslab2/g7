<?php

namespace Modules\Raonslab\Product\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Modules\Raonslab\Product\Console\Concerns\ActsAsPageActor;
use Modules\Raonslab\Product\Services\HomepageBootstrapper;
use Throwable;

/** 승인된 홈페이지 초안을 관리자 편집과 동일한 PageService 경로로 생성합니다. */
class BootstrapHomepageCommand extends Command
{
    use ActsAsPageActor;

    protected $signature = 'raonslab-product:bootstrap-homepage
        {payload : 홈페이지 콘텐츠 JSON의 절대 경로}
        {--actor= : 페이지 생성 기록에 남길 활성 최고 관리자 ID 또는 이메일}
        {--dry-run : 콘텐츠를 검증하고 생성 계획만 표시}';

    protected $description = '기존 페이지를 보존하며 G7 홈페이지 native Page 초안을 생성합니다';

    public function handle(HomepageBootstrapper $bootstrapper): int
    {
        try {
            $path = (string) $this->argument('payload');
            if (! str_starts_with($path, '/') || ! is_file($path) || ! is_readable($path)) {
                throw new InvalidArgumentException('읽을 수 있는 콘텐츠 파일의 절대 경로가 필요합니다.');
            }
            $pages = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($pages)) {
                throw new InvalidArgumentException('콘텐츠는 slug를 키로 갖는 객체여야 합니다.');
            }
            $slugs = array_keys($pages);
            $expected = HomepageBootstrapper::SLUGS;
            sort($slugs);
            sort($expected);
            if ($slugs !== $expected) {
                throw new InvalidArgumentException('홈페이지 7개 slug가 모두 필요합니다.');
            }
            Validator::make($pages, [
                '*' => 'required|array:title,content,content_mode,published,seo_meta',
                '*.title' => 'required|array:ko,en',
                '*.title.ko' => 'required|string|max:255',
                '*.title.en' => 'required|string|max:255',
                '*.content' => 'required|array:ko,en',
                '*.content.ko' => 'required|string|max:16777215',
                '*.content.en' => 'required|string|max:16777215',
                '*.content_mode' => 'required|in:html,text',
                '*.published' => 'required|boolean',
                '*.seo_meta' => 'sometimes|nullable|array:title,description,keywords',
                '*.seo_meta.title' => 'sometimes|string|max:255',
                '*.seo_meta.description' => 'sometimes|string|max:500',
                '*.seo_meta.keywords' => 'sometimes|string|max:500',
            ])->validate();
            $actor = $this->resolveActor((string) $this->option('actor'));
            if (! $actor) {
                throw new InvalidArgumentException('활성 최고 관리자 ID 또는 이메일을 지정해야 합니다.');
            }
            $result = $this->asPageActor($actor, 'g7-homepage-bootstrap',
                fn (): array => $bootstrapper->bootstrap($pages, (bool) $this->option('dry-run')));
            foreach ($result as $slug => $status) {
                $this->line("{$slug}: {$status}");
            }

            return self::SUCCESS;
        } catch (Throwable $exception) {
            report($exception);
            $this->error('홈페이지 초안 생성 실패: '.$exception->getMessage());

            return self::FAILURE;
        }
    }
}
