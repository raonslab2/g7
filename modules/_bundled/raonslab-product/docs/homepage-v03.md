# G7 홈페이지 V0.3 구현 후보

원 업무: https://gcs.ai.kr/trac/ticket/72 (`work-20261205-g7-homepage-v03-001`).
기준: Figma Hd12HS43PdEinfD7fUYZNl / G7_HOMEPAGE_DESIGN_V0.2_20261205.

기존 home 및 `_user_base` Layout Extension, native PageService, HtmlContent와 공식 모듈 JS/CSS 수명주기를 사용한다. 코어·기본 템플릿 파일은 변경하지 않는다.

## 콘텐츠와 편집

`resources/content/homepage-v03.json`에는 ko/en 홈·제품·솔루션·시작하기·개발자·지원·사업 페이지가 있다. 아래 명령은 없는 slug만 만들며 기존 관리자 편집을 덮어쓰지 않는다.

```sh
php artisan raonslab-product:bootstrap-homepage /absolute/path/homepage-v03.json --actor=<approved-admin>
```

홈은 게시된 `g7-home`을 읽는다. 이 페이지가 없으면 기존 RAON 홈이 유지된다. 나머지는 `/page/g7-product`, `/page/g7-solutions`, `/page/g7-start`, `/page/g7-developers`, `/page/g7-support`, `/page/g7-business`이다. 관리자 `/admin/pages`에서 본문을 편집한다. 기존 본문의 `g7-site` 및 구성 클래스를 유지하면 디자인을 유지할 수 있다.

상담은 기존 consultation island와 fail-closed 정책을 재사용한다. 개인정보 정책 승인 없이 intake를 켜지 않는다. 문서·GitHub·공식 데모·기존 게시판/로그인/AI 작업공간으로 연결하며 새 기능을 가장하지 않는다.

## 기본 확인과 인수 범위

Vite build, 기존 Vitest 108건, PHP 구문 및 taxonomy 일치 확인. 기존 홈 테스트는 배열 위치 대신 `raon_home` ID를 찾도록 바꾸어 보존 계약을 유지했다.
격리 review 환경에서 7개 페이지 × 390/768/1024/1440px, 메뉴 열기/Escape 닫기, 관리자 폼 저장→공개 홈 반영→복원을 확인했다. 실행 증거와 화면은 GH-780 artifact workspace에 있다.

이 후보는 Git 통합 완료가 아니다. member_20이 기존 main/dev에 후보를 통합하고 적용 SHA·시각을 원 티켓으로 반환한다. 기존 provider 기본 확인을 재사용한다. 운영 서비스·운영 DB는 변경하지 않는다.
