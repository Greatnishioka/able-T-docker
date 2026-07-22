# EC2 ステージ環境

この構成は、東京リージョンの `t4g.small`（ARM64、2 vCPU、2 GiB RAM）1台で、Web、API、MySQLを動かすステージ環境用です。EC2はコンテナの実行だけを担い、Docker imageのbuildはGitHub Actionsで行います。

64bit Raspberry Pi OSでも同じARM64 imageを使用できます。LAN内だけで起動する場合は、`/opt/ablet/.env`で`DOMAIN=:80`、`APP_URL=http://<ラズパイのLAN IP>`、`SESSION_DOMAIN=`、`SESSION_SECURE_COOKIE=false`を設定します。このHTTP構成をインターネットへ公開してはいけません。

## デプロイの実行条件

GitHub Actionsの`Deploy staging`は、`main`から`release/staging`へ作成したPull Requestが**マージされたときだけ**実行されます。`release/staging`への直接push、別branchからのマージ、通常のPR作成・更新では起動しません。

workflowは常にGHCRへのARM64 image配布まで実行します。EC2へSSHデプロイするのはRepository Variableの`STAGING_DEPLOYMENT_ENABLED`を`true`に設定した場合だけです。ラズパイをLAN内で使う間はこのVariableを未設定または`false`にし、ラズパイ上でデプロイスクリプトを手動実行します。

GHCRには各merge commitの`sha-*` tagと、最新ステージ用の`staging` tagをpushします。ラズパイの`.env`は通常`IMAGE_TAG=staging`のままにし、ロールバック時だけGitHub ActionsのSummaryに表示された`sha-*`へ差し替えます。

## 初回のEC2準備

1. 東京リージョンでARM64の`t4g.small`を作成し、gp3を30 GiBに設定する。
2. Elastic IPを割り当て、Security Groupのinboundは80/443と、管理元IPからの22だけに絞る。SSMを使える場合は22を開けない。
3. Docker EngineとDocker Compose pluginを導入し、Dockerを利用するユーザーを作る。
4. `/opt/ablet`を作成する。

   ```sh
   sudo mkdir -p /opt/ablet
   sudo chown "$USER":"$USER" /opt/ablet
   ```

5. `compose.production.yaml`、`deploy/`、`.env.production.example`をEC2に置く。`.env.production.example`を`.env`へコピーして実値に置き換える。
6. EC2からGHCR private packageを読むための、`read:packages`だけを持つfine-grained PATを作り、`.env`の`GHCR_READ_TOKEN`に設定する。
7. `php artisan key:generate --show`をローカルか一時コンテナで実行し、出力を`.env`の`APP_KEY`へ設定する。

`/opt/ablet/.env`はGitHubへアップロードしません。GitHub Actionsが上書きするのはCompose定義とデプロイスクリプトだけです。

## GitHub Secrets

Repository Secretsに次を登録します。

| Secret | 内容 |
| --- | --- |
| `STAGING_HOST` | EC2のElastic IPまたはステージ用ドメイン |
| `STAGING_SSH_USER` | EC2上のデプロイ用ユーザー |
| `STAGING_SSH_PRIVATE_KEY` | そのユーザーのSSH秘密鍵 |

初回は、workflowの`IMAGE_REPOSITORY`とEC2の`.env`の`IMAGE_REPOSITORY`を同じ値にします。GHCR package名は小文字で指定してください。

## 初回デプロイ

初回は`main`から`release/staging`へのPRをマージします。workflowがARM64 imageをGHCRへpushし、EC2で次を順に実行します。

1. imageをpullする。
2. MySQLを起動してhealth checkを待つ。
3. `php artisan migrate --force`を一度実行する。
4. API、Web、Caddyを起動する。

WebのAPI接続先は同一originの`/api`です。Caddyが`/api/*`をLaravelへ、それ以外をNext.jsへ振り分けるため、CORS設定は不要です。

## ロールバック

以前に正常だったimage tagを指定して、EC2でデプロイスクリプトを実行します。

```sh
cd /opt/ablet
IMAGE_TAG=sha-previous-merge-commit ./deploy/deploy-staging.sh
```

DB migrationが後方互換ではない場合、imageだけのロールバックでは復旧できません。破壊的migrationは避け、必要ならDB backupから復元します。

## 停止とバックアップ

EC2を停止するとインスタンス本体の課金は止まります。EBSとElastic IPは停止中も課金されます。停止前に`docker compose --env-file .env -f compose.production.yaml down`を実行する必要はありません。EC2の再起動時に`restart: unless-stopped`でコンテナが再開します。

本番データを入れる前に、日次の`mysqldump`をS3などEC2外の保存先へ送る仕組みと、EBSスナップショットを設定してください。
