## 概要

<!-- 何を、なぜ変更したかを簡潔に記載してください。 -->

## 変更内容

- 

## 変更種別

- [ ] feature
- [ ] bug fix
- [ ] refactor
- [ ] test
- [ ] docs
- [ ] chore

## 確認したこと

- [ ] 仕様を表す test を追加・更新した
- [ ] regression test を追加・更新した
- [ ] `composer arch`
- [ ] `composer lint`
- [ ] `php artisan test`
- [ ] `composer ci`
- [ ] 該当なし、または未実行の理由を下に記載

未実行・一部未実行の理由:

## API / OpenAPI 変更

- [ ] API route / request / response を変更していない
- [ ] `docs/openapi` を更新した
- [ ] `composer swagger:generate` ※ 任意
- [ ] `composer spectator:validate`
- [ ] `composer spectator:routes`
- [ ] contract test を追加・更新した

## アーキテクチャ確認

- [ ] Domain / Application 層が Laravel Framework、Eloquent、DB facade に依存していない
- [ ] UseCase は Http Request / Response、Eloquent Model、DB facade に依存していない
- [ ] Action は Request から DTO を作成し、UseCase と Responder に処理を委譲している
- [ ] 新しい directory や責務を追加した場合、`deptrac.yaml` の layer / ruleset を確認した
- [ ] 公開 API の identifier に DB の auto increment integer id を露出していない

## レビュー観点

<!-- 特に見てほしい点、不安な点、設計判断の背景があれば記載してください。 -->

- 

## 関連 Issue / Link

<!-- 例: Closes #123 -->

