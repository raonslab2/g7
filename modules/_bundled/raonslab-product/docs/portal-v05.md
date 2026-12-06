# RAON AI Solutions 포털 V0.5

원 업무: https://gcs.ai.kr/trac/ticket/73
work_id: `work-20261206-g7-portal-v05-001`
구현: Codex / member_04 / GH-786. 기준 G7 main: `5cfcff7789bb9f44a3b51af1e3d4961859d35635`.

## 페이지와 이미지

- `/`: native `g7-home`을 V0.5로 갱신.
- `/page/g7-ai-hw`: 설계 예시와 로그인 안내, `https://hw.gcs.ai.kr/` 진입.
- `/page/g7-mobile-stock`, `/page/g7-ai-gcs`: 직접 접근 가능한 소개. 공개 체험 안내 예정.
- 기존 `/page/g7-product`, `/page/g7-start` 등 G7 플랫폼 동선은 유지.

콘텐츠는 `resources/content/portal-v05.json`의 ko/en native Page이며 제목·링크·버튼·카드는 HTML이다. 공식 Layout Extension의 공통 메뉴와 기존 모바일 동작을 재사용한다. `G7Core.asset.module`로 이미지 주소를 결정하여 서버의 URL 모드를 따른다.
이미지는 `resources/assets/portal-v05/PROVENANCE.json`의 고정 Git 커밋 및 Figma 노드 출처를 따른다. 컨셉 3장은 Git 원본을 그대로 제공하고, 설계 예시 3장은 기존 Figma 설계 요소를 렌더한 것이다. 실제 사용자 설계나 제품 실행 결과가 아니다. 전체 reference PNG는 제품에 넣지 않았다.

## 공식 적용

모듈 버전은 0.5.3이다. 공식 `module:update raonslab-product --force`는 모듈/에셋만 갱신한다. 기존 Page 콘텐츠는 자동으로 덮어쓰지 않는다.
명시적 콘텐츠 적용은 다음 경로다. 실제 환경의 승인된 활성 최고 관리자와 비공개 스냅샷 경로를 사용한다.

```sh
php artisan raonslab-product:apply-portal /absolute/module/resources/content/portal-v05.json --actor=<actor-id> --snapshot=/private/new-snapshot.json
```

`--dry-run`은 저장 없이 4개 slug의 생성/갱신 계획을 반환한다. 본 적용은 DB 트랜잭션 내 대상 행을 잠그고, 변경 전 Page 원문을 새 0600 파일에 완전히 저장한 뒤 PageService를 통해 저장한다. 스냅샷 파일이 이미 있거나 쓰기에 실패하면 페이지를 변경하지 않는다. 스키마·마이그레이션 변경은 없다. 이미 적용한 콘텐츠에 명령을 다시 실행하면 버전이 증가하므로, 통합 담당은 이 업무의 적용 영수증과 현재 콘텐츠를 인수하고 불필요하게 재실행하지 않는다.

코드 롤백과 콘텐츠 롤백은 별개다. 이전 번들 백업 및 Page 스냅샷은 GH-786 artifact에 보존하며, 콘텐츠 복구는 공식 PageService/관리자 버전 복원 경로를 사용한다. 신규 페이지의 무단 삭제는 하지 않는다.

## 기본 확인과 납품 경계

Vite build, 기존 Vitest 108건, taxonomy 일치, 수정 PHP 구문 확인. PHP 개발 도구가 이 checkout의 vendor/bin에 없어 PHPUnit/Pint는 실행하지 못했다.
기존 공개 review에 후보 모듈을 공식 업데이트하고 PageService로 실제 홈을 갱신했다. 요청된 1440/390의 무인증 Chrome 화면·핵심 동선·에셋 확인 근거는 GH-786 `browser-basic.json`과 `v05-*.png`이다. 배포 호스트 Chrome이므로 독립 외부 cloud 브라우저 확인으로 확대하지 않는다.
현재 후보는 미커밋 구현이다. member_20이 기존 G7 main/dev에 직렬 통합하고, 이미 반영된 review 후보와 동일한 산출물을 정식 적용 SHA/ref/시각으로 연결해야 한다. 전체 완료·사용자 인수는 해당 반환과 구분한다. 기존 기본 확인을 재사용하고 별도 추가 QA 게이트를 만들지 않는다.
