## セットアップ方針

`composer setup` は `composer setup:dev` の alias で、ローカル初回セットアップ用の一括コマンドです。
`composer install` で dev dependencies も入るため、本番環境専用ではありません。
ただし migration と `npm run build` まで実行するため、ローカル開発では下記の手順で個別に進める方が状態を確認しやすいです。

本番環境を初回作成する場合は `composer setup:prod` を使用できます。
`setup:prod` は `.env` 作成、`APP_KEY` 生成、migration まで行う初回用コマンドです。
既存の本番環境で再実行すると `APP_KEY` が再生成され、暗号化済みデータやセッションに影響するため、再deploy用途では使わないでください。

## ローカル開発環境の作り方

前提:
- PHP 8.3 以上
- Composer
- Node.js / npm
- MySQL

手順:

```bash
composer install
cp .env.example .env
php artisan key:generate
npm install
```

`.env` のDB接続情報をローカルのMySQLに合わせて設定します。

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=able_to
DB_USERNAME=root
DB_PASSWORD=
```

DBを作成してから migration を実行します。

```bash
php artisan migrate
```

開発サーバー、queue worker、ログ監視、Vite をまとめて起動します。

```bash
composer dev
```

品質チェック:

```bash
composer test
composer lint
```

push 前には lefthook の `pre-push` で Swagger 生成とテストが走ります。
hook を使う場合は次を実行してください。

```bash
npm run lefthook:install
```

## 注意点
- ER図の作成・Contract testを行う Python ライブラリは全てオプショナルです。CI上で実行されるため、ローカル開発で不要な場合は、インストールせずとも構いません。

## Deptrac の Uncovered 運用
- `composer arch` の `Uncovered` は、どの layer にも分類されていないクラスがあることを示します。
- 新しいディレクトリや責務を追加した場合は、`deptrac.yaml` の `layers` / `ruleset` に分類を追加し、`Uncovered` を増やしたままにしないでください。
- 詳細確認は `vendor/bin/deptrac analyse --report-uncovered` を使用してください。

## このプロジェクトについて
自由に定義できる Table サービスです。
DB のようにテーブルを自由に作成し、データを入れられる、というのが phase1です。
phase2 以降は Excel/スプレッドシートのように別のテーブルを参照しての計算などを行えるようにしたい。

## 商品名
able-T もしくはayaTable

## Python ライブラリの扱いについて
基本入れなくても問題ないです。contract test と ER 図の作成にしか使用しません。

venv から抜ける方法
- ``` deactivate ```
