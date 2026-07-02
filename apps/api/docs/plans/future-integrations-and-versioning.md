# 今後の外部連携・変更管理計画

## 目的

自由テーブルを外部サービスと連携できるようにし、テーブルの構造・行データを安全に変更、復元、運用できるようにする。

対象は次の四つである。

1. 外部サイトを自動操作してデータを取得する連携
2. 公開 API を呼び出してデータを取得する連携
3. テーブル変更用の下書きとマージ
4. 変更があった日を単位とするバージョン管理

## 結論

テーブルの変更管理には、アプリケーション内に専用の「リビジョン・下書き・マージ」機構を実装する。Git の内部形式や Git サーバーは使わない。

Git はソースコードやテキストファイルの行単位マージに最適化されている。一方、本サービスが扱うのは、スキーマ、型付きセル、行、並び順、権限などの構造化データである。これを Git のファイルに変換して管理すると、次の問題が生じる。

- データベースと Git リポジトリの二重管理となり、整合性・ロールバック・権限の境界が複雑になる。
- 大量の行データでは差分・競合判定・履歴容量が実用的でなくなる。
- Git のマージ結果を型・制約・参照整合性の観点で再検証する必要があり、結局アプリケーション側のマージ機構が必要になる。
- Git サーバーの運用、ユーザー管理、バックアップ、監査を追加で負担することになる。

Git の考え方（不変のコミット、親リビジョン、差分、三者マージ、監査ログ）は採用する。ただし保存単位とマージ規則はテーブルドメインに合わせて定義する。

## 共通基盤

外部連携は「定義」「認証情報」「実行」「結果」を分ける。実行は HTTP リクエスト中に完結させず、Laravel のキューへ投入する。

```text
定期スケジューラ
  -> IntegrationRun を作成
  -> Queue Job を投入
  -> 外部 API または Automation Worker を実行
  -> 取得結果を検証・変換
  -> 対象テーブルへ反映
  -> 実行結果・監査ログを保存
```

最低限、以下を全連携で共通化する。

- `integration_definitions`: 種別、名前、有効状態、対象テーブル、実行スケジュール、所有者
- `integration_credentials`: Secrets Manager の参照または暗号化済みの認証情報。画面・API・ログへ復号値を返さない
- `integration_runs`: 開始・終了時刻、状態、件数、エラー概要、実行者（手動実行時）
- `integration_run_logs`: マスキング済みの詳細ログ。保存期間と閲覧権限を定める
- `integration_mappings`: 外部データからテーブルのどのカラムへ書くか、型変換、配置・反映方針
- `integration_write_regions`: 連携ごとの書き込み起点、前回書き込んだ矩形範囲、重複検査に使う情報

認証情報の取得は `SecretStore` インターフェースへ抽象化する。環境変数で AWS Secrets Manager 実装と Laravel 暗号化 DB 実装を切り替えられるようにする。API キーや Cookie、Authorization ヘッダー、画面入力値をログへ残してはならない。

定期実行には Laravel Scheduler とキュー worker を使う。重複実行防止、タイムアウト、リトライ上限、手動再実行を要件に含める。実行中に同一対象テーブルへ書き込む競合については、連携単位またはテーブル単位の排他制御を持たせる。

確定済みテーブルへ変更を書き込む処理は、手動編集、復元、下書きマージ、API 連携、ブラウザ自動化のすべてで `TableMutationService` を経由する。`TableMutationService` は対象 `custom_tables` レコードをトランザクション内でロックし、現在のメインリビジョンを再読込してから、変更本体、メインリビジョン、変更イベント、日次チェックポイントを同一トランザクションで確定する。外部 API 呼び出しやブラウザ実行はロック外で行い、取得結果の事前検証後、ロック取得後にテーブル状態を再検証してから反映する。

## 外部連携 1: ブラウザ自動化・スクレイピング

### 方針

「Windows Power Automate のような機構」は、ブラウザ自動化ワークフローとして実装する。ただし初期段階で汎用的なノーコード RPA ビルダーを作るのは範囲が大きいため、まずは管理者が作成するバージョン付きの自動化定義として提供する。

実行環境は、サーバー側の隔離された Automation Worker で Playwright を動かす構成とする。未知または信頼度の低い Web サイトを扱う可能性があるため、Worker は通常のアプリケーションコンテナと同一境界に置かず、microVM 等の強い分離境界でジョブごとに使い捨てる方針を優先する。本機能は Web サイトからのデータ取得を目的とし、Windows のデスクトップアプリ、社内端末、専用 Windows ソフトの操作は対象外とする。

通常実行はヘッドレスブラウザで行う。画面を描画しないため、サーバー上での定期実行に適し、実行環境の管理もしやすい。サイト側がヘッドレス実行と同じ DOM・通信で動作することを前提とし、アクセス制限の回避を目的とした偽装は行わない。

障害解析やセレクタ調整時には、管理者が実行ログ、失敗時スクリーンショット、必要に応じて短期間保持する画面録画を確認できるようにする。通常の定期実行でブラウザ画面を公開・操作できるようにはしない。

### Chrome 拡張機能による設定

自動化フローの設定には Chrome 拡張機能を使用する。ユーザーが対象サイトを通常の Chrome で開き、拡張機能から URL、クリック対象、入力対象、選択肢、取得対象を指定する。指定した要素は画面上でハイライトし、取得値をその場でプレビューできるようにする。

拡張機能はフロー定義の作成・下書き保存・テスト実行の支援を担い、定期実行そのものはサーバーのヘッドレス Automation Worker が行う。拡張機能のログイン済み Cookie やブラウザセッションを ableTo サーバーへ送信・保存しない。これにより、ユーザーの PC や Chrome の起動状態に定期実行が依存しない。

### 認証情報の管理

ログインが不要な公開サイトは、認証情報なしでサーバーのヘッドレス Automation Worker が実行する。ログインが必要なサイトでは、定期実行を成立させるために、ID/PW、OAuth トークン、API キーなどの認証手段をサーバー側で安全に保持する必要がある。公開 API が利用できる場合は、ブラウザ自動化より API 連携を優先し、OAuth または API キーを用いる。

ブラウザ自動化で ID/PW が必要な場合は、AWS を利用する本番環境では AWS Secrets Manager を優先する。ableTo の DB にはシークレット実値ではなく Secrets Manager の ARN 等の参照だけを保存し、Automation Worker の IAM ロールだけが実行時に対象シークレットを取得する。

Secrets Manager のコストを許容できない環境では、Laravel の暗号化機能を用いて認証情報を DB に暗号化して保存する。この場合も、通常の API レスポンス、管理画面、実行ログには復号値を一切出さず、管理者は登録・置換のみ可能とする。Worker は実行時だけ復号し、ブラウザへの入力後にメモリ上の参照を破棄する。

Laravel 暗号化を採用する場合は、`APP_KEY` を DB・ソースコード・バックアップファイルと分離して安全に保管する。キーを失うとシークレットを復号できず、キーが漏えいすると暗号化済みデータが危険にさらされる。キーのローテーション手順、バックアップのアクセス制御、テナント・連携単位の認可、秘密情報をマスキングした監査ログを運用要件に含める。

長期 Cookie の保存・使い回しは原則として行わず、通常は実行ごとに ID/PW でログインする。MFA、CAPTCHA、端末認証等により通常のブラウザ操作で取得できないサイトは対象外とする。これらを個別に検知・回避・代行する機能は提供しない。

### microVM 隔離と URL 制御

microVM は、悪性サイトを開いた場合でもアプリケーション本体、DB、他ユーザーのデータ、ホスト OS、内部ネットワークへ被害が広がる可能性を下げるための実行境界である。一方で、microVM は「RPA がどの URL へアクセスしてよいか」や「ユーザーが悪性サイトへ認証情報を入力してしまうこと」を防ぐ仕組みではない。そのため、microVM と URL 制御は代替関係ではなく、併用する。

RPA 実行環境は以下を前提とする。

- ジョブごとに microVM を作成し、実行後に破棄する。
- rootfs、ブラウザプロファイル、Cookie、キャッシュ、ダウンロードファイルはジョブ間で共有しない。
- アプリケーション本体、DB、内部サービス、Docker ネットワークへ到達できないネットワークに分離する。
- 共有ボリュームは原則持たせず、必要な成果物だけを検査済みの経路で取り出す。
- 認証情報はジョブ開始時に短命の実行コンテキストとして渡し、ログ・スクリーンショット・録画・成果物へ出力しない。
- CPU、メモリ、ディスク、実行時間、通信量、ダウンロードサイズ、リダイレクト回数を制限する。
- 実行終了時は microVM 全体を破棄し、状態を再利用しない。

URL 制御は、運営側が全ユーザー共通の固定ホワイトリストを管理する方式ではなく、ユーザーまたはテナントごとの登録済みドメイン方式を採用する。初期版では、実行時に完全な任意 URL を自由入力させない。連携定義には対象ドメインを事前登録し、そのドメインに紐づく URL だけを実行対象にする。

登録ドメイン方式では以下を行う。

- 登録された URL を正規化し、scheme、host、port、path を分離して保存する。
- 実行時の遷移先、リダイレクト先、popup、iframe、download、fetch/XHR の送信先を検査する。
- サブドメインを許可する場合も `*.example.com` のように明示し、無制限の外部ドメイン遷移を許可しない。
- CDNs、画像配信、認証プロバイダなど実行中に必要になった関連ドメインは、検証実行で観測し、ユーザーまたは管理者の承認後に追加する。
- URL 変数を許可する場合は、host 全体を変数化せず、path、query、検索語など必要最小限の部分だけに限定する。

以下の宛先は、ユーザーが登録していても常に拒否する。

- `localhost`、`127.0.0.0/8`、`::1`
- RFC1918 の private IP: `10.0.0.0/8`、`172.16.0.0/12`、`192.168.0.0/16`
- link-local、metadata IP: `169.254.0.0/16`、`169.254.169.254`
- Docker bridge、ホスト専用ネットワーク、社内ネットワーク、管理画面向けアドレス
- `.local` や内部 DNS 名など、外部サイト連携として扱うべきでない名前

新しいドメインは、いきなり認証情報付き・定期実行ありで動かさない。初回は認証情報なしの検証実行を行い、実際にアクセスしたドメイン、リダイレクト、外部リソース、ダウンロード、通信量、実行時間を記録する。検証結果を確認し、必要な関連ドメインだけを許可した後に、認証情報付き実行や定期実行を許可する。

リスク区分は以下を基本とする。

| 区分 | 実行条件 | 認証情報 | 定期実行 |
| --- | --- | --- | --- |
| 未検証ドメイン | 手動の検証実行のみ | 使用しない | 不可 |
| 登録済みドメイン | URL・redirect・送信先制限を通過 | 原則なし。必要時のみ個別承認 | 条件付きで可 |
| 承認済み連携先 | 運用実績があり、連携定義がレビュー済み | 連携専用の低権限認証情報のみ | 可 |

ユーザーが悪性サイトへ認証情報を渡した場合、その認証情報自体は microVM では保護できない。サービス側は入力前の警告、対象ドメイン表示、認証情報の連携先単位分離、低権限アカウントの推奨、監査ログ、実行停止機能を提供する。ただし、悪性サイトへ送信済みの ID/PW、Cookie、トークンを後から取り戻すことはできない。

### 初期機能

- URL を開く、ログインする、クリックする、入力する、選択肢を選ぶ、待機する、一覧を抽出する
- CSS/XPath セレクタによるテキスト・属性値・要素一覧の取得
- ページ送り、失敗時スクリーンショット、実行ログ
- 取得データのプレビュー、型検証、対象テーブルへの append / replace
- 定期実行、手動実行、停止、再実行
- 自動化定義の変更履歴とロールバック

### 初期アクションセット

初期リリースでは、データ取得に必要な操作だけを提供する。複雑なデータ変換、フィルタリング、集計はフローに持ち込まず、取得後のテーブル側で行う。

| アクション | 用途 |
| --- | --- |
| URL に移動 | 指定 URL を開く。URL は固定値または変数から指定できる。 |
| 待機 | ページ遷移、要素の表示、ネットワーク読み込みの完了を待つ。 |
| クリック | ボタン、リンク、タブ、ページネーションを操作する。 |
| 入力 | ログイン、検索フォームなどへ値を入力する。シークレット参照を使用できる。 |
| select | HTML の select 要素または同等の選択 UI で選択肢を指定する。 |
| Web 要素を取得 | テキスト、属性値、または要素一覧を変数へ取得する。 |
| if | 要素の有無、取得値の空・一致など、単純な条件で処理を分岐する。 |
| Loop | 取得した要素一覧または指定回数を繰り返す。ページネーションにも使用する。 |
| 停止 / スキップ | 要素がない、値が不正などの場合に、フロー全体を失敗にするか対象レコードだけを飛ばす。 |

任意 JavaScript 実行、任意 HTTP リクエスト、複雑な式・変換、任意の無限ループは初期アクションに含めない。サイトごとの特殊処理が必要になった場合は、まず Worker 側のバージョン管理された専用アダプターで対応し、汎用アクション化は複数の利用実績を確認してから判断する。

### フロー編集 UI

初期リリースの編集 UI は、Windows Power Automate のような縦一列のアクションリストを採用する。`if` と `Loop` は子アクションを内側へ字下げして表示する。各アクションには順番、種類、対象要素、主要な設定値、失敗時の扱いを表示し、ドラッグ操作または上下移動で順序を変更できるようにする。

```text
1. URL に移動: https://example.com/products
2. 待機: 商品一覧が表示されるまで
3. Loop: 商品カード一覧
   3.1 Web 要素を取得: 商品名 -> product.name
   3.2 Web 要素を取得: 価格 -> product.price
   3.3 if: product.price が空でない
       3.3.1 レコードとして追加
4. 次ページをクリック
```

フローチャート編集は、分岐や接続関係を直感的に表せる反面、ノード配置、線の接続、画面サイズ、順序の把握、アクセシビリティ、保存時の整合性確認が複雑になる。今回のアクションセットは順次実行が中心で、分岐と繰り返しも構造化できるため、縦一列の方が作成・レビュー・実行ログとの対応づけを行いやすい。

将来、並列実行、複数の例外経路、別フロー呼び出しなどのグラフ構造が必要になった時点で、フローチャートを閲覧用または編集用として追加検討する。また、縦一列のツリー構造から自動生成でき、ノード配置・接続・実行順の整合性を低コストで保てる実装方法が見つかった場合も再評価する。初期段階では、フローチャートは必須にしない。

### 安全性・運用要件

- 対象ドメインの登録制、送信先制限、プライベート IP・メタデータ IP の遮断を行い、SSRF と想定外ドメインへの遷移を防ぐ。
- サイトごとの利用規約、robots.txt、契約、アクセス頻度を事前に確認する。ログイン後画面の取得は特にサービス提供者の許諾を確認する。
- CAPTCHA 回避、アクセス制限の回避、禁止されたログイン共有を機能要件に含めない。
- Cookie・ログイン情報は連携単位に隔離し、アクセスできる管理者を限定する。
- Automation Worker は microVM 等の強い境界でアプリケーション本体と分離し、ネットワーク・CPU・メモリ・実行時間を制限する。
- DOM 変更で壊れやすいため、定義ごとの監視、テスト実行、承認済みバージョンの概念を持たせる。
- 認証情報は画面で再表示せず、ログ・スクリーンショット・画面録画からもマスキングする。

初期段階では、ブラウザ自動化の対象サイト登録、利用許諾確認、想定件数設定は管理者のみが行う。一般ユーザーが任意サイトを直接登録して定期実行できる形にはしない。管理者は対象サイトごとに、利用規約、robots.txt、契約上の許可、ログイン後ページ取得の可否、想定アクセス頻度、想定取得件数を確認し、承認済み連携先として扱えるものだけを有効化する。

### callback security / artifact 運用

Automation Worker から API へ実行結果を返す callback は、短命・単回利用 token で認証する。token は `run_id`、`worker_job_id`、`expires_at`、nonce に紐づけ、callback 完了後は使用済みにする。Worker から Laravel DB へ直接接続させず、結果反映は callback API と `TableMutationService` を通す。

artifact は private storage に保存する。初期段階で保存する artifact は失敗時 screenshot のみとし、trace と video は保存しない。screenshot の保持期間は 7 日とし、cleanup job で物理削除する。期限切れまたは削除済み artifact の取得は `404 Not Found` を返す。

artifact 閲覧は初期 `integration.view`、artifact 削除は `integration.manage` を必須とする。screenshot 保存に失敗しても run 自体は failed にしない。ただし保存失敗は run log に warning として残す。実行自体の成否は、ブラウザ操作・抽出・型検証・テーブル反映の結果で決める。

### 段階導入

1. 管理者専用、Playwright Worker、単一サイト、手動実行と JSON プレビュー
2. スケジュール、対象テーブルへの append / replace、成功通知、実行履歴
3. 再利用可能なステップ、定義のバージョン管理
4. 非エンジニア向け UI は、利用パターンが固まってから限定的に提供する

## 外部連携 2: API 連携

### 方針

API 連携はブラウザ自動化と別種別にする。HTTP リクエスト、認証、ページネーション、レスポンス変換、配置・反映方針を定義として保存し、手動・定期の両方で同じ実行経路を使う。

ブラウザ自動化より信頼性・保守性・実行コストに優れるため、同じデータを取得できる公開 API がある場合は API 連携を優先する。

### 保存する定義

- 接続先のベース URL と許可済みエンドポイント
- HTTP メソッド、クエリ、ヘッダー、リクエストボディのテンプレート
- 認証方式（API キー、Bearer Token、OAuth 2.0 等）と暗号化済みシークレット
- ページネーション、レート制限、タイムアウト、リトライ方針
- JSONPath 等によるレコード配列・フィールドの抽出規則
- 対象テーブル、起点セルまたは起点列、append / replace の反映方針
- レスポンスのサンプル、スキーマ検証規則、定義バージョン

API キーそのもの、Authorization ヘッダー、リクエストボディ内の機密値は画面や実行ログに表示しない。レスポンスは必要な抽出結果だけを通常保存し、デバッグ用の生レスポンス保存はマスキング・短期保持・権限制御を前提に明示的に有効化する。

### JSONPath / mapping / 型変換

初期の API 連携では、任意の複雑な JSONPath を全面的に許可せず、レスポンスの配列とフィールドを取り出すための限定構文から始める。

- row source: `$.items[*]` のように、行として展開する配列を指定する。
- field path: row source 内の各要素に対して、`$.name`、`$.price`、`$.created_at` のようにフィールドを指定する。
- `name` や `price` の部分は固定文字列ではなく、実際の API レスポンス JSON の key に合わせてユーザーが選ぶ。
- 初期段階では、filter、script expression、再帰探索、複雑な条件式は許可しない。

マッピング設定では、外部フィールド、対象 column、任意の `value_type` を持たせる。`value_type` が明示されている場合はその型として検証し、未指定の場合は table 側と同じ `ValueNormalizer` を通す。型変換、required、constraint の検証は全件を一時領域で行い、1件でも失敗した場合は run 全体を失敗扱いにして、append / replace は一切書き込まない。部分成功は初期段階では提供しない。

### timeout / retry / schedule

初期の API 連携では、実行安定性を優先して timeout と retry を固定値から始める。

- HTTP timeout: 30秒
- retry: 最大2回
- retry 対象: connection error、timeout、`429`、`500`、`502`、`503`、`504`
- retry しない: `400`、`401`、`403`、`404`、`422`
- scheduler timezone: `Asia/Tokyo`
- 前回 run が実行中の場合、次の scheduled run は開始せず skip として記録する。

skip は成功でも失敗でもなく、実行ログ上の状態として残す。

同じ integration の run は常に単一実行に制限し、並列実行しない。scheduled run 中に手動実行された場合は `409 Conflict` を返し、UI では「この連携は現在実行中です」と表示できるようにする。手動 run 中または scheduled run 中に次の scheduled run が来た場合は、queue に積まず skip として記録する。実行中判定は DB lock または active run に対する unique constraint で保証する。

### credential 管理

credential の実値は保存後に再表示しない。画面では登録済みかどうか、種類、更新日時、更新者だけを表示する。credential の更新は既存値の編集ではなく置換として扱う。credential を更新した場合、次回以降に開始する run は新しい credential を使用する。すでに実行中の run は、開始時点で取得した credential lease を使い続ける。

credential を削除しても integration 定義は削除しない。credential が必須の integration で credential が未設定の場合でも、手動実行と定期実行のリクエスト自体は受け付け、実行結果として認証情報不足の失敗を記録する。ただし定期実行で同じ理由の失敗が 5 回連続した場合、その integration の schedule を自動停止し、管理画面に対応が必要なエラーを表示できる状態にする。

credential の登録、置換、削除には `integration.manage` を必須とする。audit log には `credential_created`、`credential_replaced`、`credential_deleted` を残すが、実値、復号可能な値、Authorization header、token fragment は一切残さない。

### pagination / rate limit

初期の API 連携では、pagination は「なし」または単純な page number 方式だけをサポートする。page number 方式では、`?page=1`、`?page=2` のようにページ番号を増やしながら取得する。

- pagination なし
- page number pagination
- max pages: 20
- max records: 2,000 rows
- cursor、`next_url`、Link header、body 内 cursor、複合 pagination は後続フェーズ

`429 Too Many Requests` は retry 対象とする。retry 後も成功しない場合は run failed として記録する。rate limit を回避するための長時間 sleep や、外部 API の制限を無視した高頻度再試行は行わない。

cursor、`next_url`、Link header、body 内 cursor、GraphQL connection、独自 token などの高度な pagination と、外部 API ごとの詳細 rate limit 設定は MVP に含めない。必要になった API から、汎用 UI で無理に表現するのではなく、API アダプター方式で追加する。

### 初期画面案

1. 接続作成: URL、認証方式、シークレットを設定
2. テスト実行: マスキング済みのリクエスト概要とレスポンスプレビューを表示
3. マッピング設定: 外部フィールドとテーブルカラム、型変換、起点セルまたは起点列を設定
4. 反映確認: 追加または置換される範囲、エラー件数を表示
5. スケジュール設定: 間隔、実行可能時間、成功メール通知の有無を設定

OAuth はトークンの更新、失効、同意画面、テナント分離が必要になる。最初の対象サービスが API キー方式だけであれば、OAuth を後続フェーズへ分ける。

### データ反映・配置

ブラウザ自動化と API 連携は、外部レコードごとの一意キーを用いた upsert を提供しない。反映モードは次の二つだけに限定する。

- **append**: 指定した起点列から、最終データ行の次へ取得結果を矩形として追加する。
- **replace**: 指定した起点セルを左上として、連携専用の矩形範囲を取得結果で完全に置換する。

起点セルは表示上の行・列番号ではなく、行 UUID と列 UUID で指定する。行または列の並び順が変わっても、同じ論理セルを起点にできる。`replace` では、連携ごとに前回書き込んだ矩形範囲を保持し、次回実行時にその範囲をクリアしてから新しい範囲を配置する。これにより、取得結果が前回より小さくなっても余った古い値を残さない。

同一セル範囲を複数の `replace` 連携が管理することは禁止する。設定保存時と実行前に範囲の重複を検査する。連携が管理する範囲内への手動編集は許可するが、次回 `replace` 実行時に上書きされる。

値は全件を一時領域で型変換・必須・制約検証してから反映する。型エラー等が一件でもあれば、append / replace ともに一切書き込まず、実行を失敗として記録する。検証に成功した場合だけ、書き込み範囲のクリアと新しい値の配置を単一トランザクションで行う。途中失敗でデータが部分更新されたり、置換対象が空になったりする状態を許容しない。

連携設定ごとに `notify_on_success` を持たせ、反映のコミット後に成功メールを送信するか選択できるようにする。メール送信に失敗しても連携実行自体は失敗扱いにせず、通知送信失敗として実行ログへ残す。実行失敗時のメール通知は後続フェーズとする。

## 権限モデル

ロールを実装中に直接分岐させず、最終的には permission ベースで判定する。ロールは permission の束として扱い、テーブル、下書き、外部連携、artifact の判定は permission 名に寄せる。

| Role | table.read | table.write | table.merge | integration.view | integration.run | integration.manage |
| --- | --- | --- | --- | --- | --- | --- |
| owner | 可 | 可 | 可 | 可 | 可 | 可 |
| maintainer | 可 | 可 | 可 | 可 | 可 | 可 |
| editor | 可 | 可 | 不可 | 可 | 可 | 不可 |
| viewer | 可 | 不可 | 不可 | 可 | 不可 | 不可 |

`owner` は全操作を実行でき、メンバー管理、削除、権限変更も可能とする。`maintainer` は実務管理者として merge と integration manage を実行できるが、owner 移譲や owner 削除などの所有権操作は owner に限定する。`editor` は通常の表編集と draft 作成、自分の draft 編集、integration 手動実行を実行できるが、merge と integration 設定変更はできない。`viewer` は読み取り専用とし、integration 定義と実行履歴の閲覧はできるが、実行や設定変更はできない。

下書き操作の権限は次の通りとする。

- draft 作成: `table.write`
- draft 編集: draft 作成者または `table.merge`
- draft 破棄: draft 作成者または `table.merge`
- draft merge: `table.merge`

外部連携操作の権限は次の通りとする。

- integration 定義閲覧: `integration.view`
- integration run 閲覧: `integration.view`
- integration 手動実行: `integration.run`
- integration 作成・更新・削除: `integration.manage`
- credential 登録・置換・削除: `integration.manage`
- artifact 閲覧: 初期は `integration.view`
- artifact 削除: `integration.manage`

artifact 閲覧は、失敗時 screenshot やログイン後画面に個人情報・業務情報が映る可能性があるため、将来 `integration.artifact.view` として分離できる余地を残す。初期は権限の複雑化を避け、`integration.view` で閲覧可能とする。

## 下書き・マージ機構

### 用語と権限

- **メインリビジョン**: 現在ユーザーに公開され、通常の読み書きの基準となる版。
- **下書き（ブランチ）**: 特定のメインリビジョンを起点とする編集可能な作業領域。
- **変更セット**: 下書き内で許可されたセル値、並び順、許可型の追加に関する変更の集合。
- **マージ**: 下書きの変更セットを、現在のメインリビジョンへ整合性を検証して反映する操作。

PR オブジェクトは必須にしない。下書きの作成者は編集でき、`table.merge` 権限を持つユーザーだけがマージできる。マージ者と編集者が同じであってもよいかは、テーブルごとではなく組織のポリシーとして設定可能にする。

既存の `owner` / `editor` / `viewer` に加え、マージ可能なロールまたは権限を導入する。例えば `owner` と `maintainer` に `table.merge` を付与し、`editor` には付与しない。権限はブランチではなく対象テーブルのメンバーシップに基づいて判定する。

同一テーブルには最大 14 件までのアクティブな下書きを同時に作成できる。下書きに有効期限は設けない。下書きを物理削除できるのは、作成者または `table.merge` 権限を持つユーザーだけとする。物理削除時は下書き差分と未解決競合情報も削除する。

アクティブ下書きの上限は、作成リクエスト時に対象テーブルをロックして件数を確認する。すでに 14 件以上であれば、競合タイミングの理由を問わず作成を拒否し、画面では「作成できる下書きの上限に達しました」と表示できるエラーを返す。マージ済みまたは破棄済みの下書きは、その操作が確定した時点で下書き本体、base snapshot、差分、競合情報を物理削除してよい。監査ログには、下書き UUID、作成者、マージ者または破棄者、対象メインリビジョンを残す。

下書きを編集できるのは、下書き作成者と管理者に限定する。マージできるのは `table.merge` 権限を持つユーザーとする。競合解決後に下書きが再編集された場合、保存済みの競合解決は無効化し、UI は VS Code の競合表示に近い形で、対象セル・行・列・構造要素をハイライトして再確認を促す。

### データモデルの方向性

初期の下書きで許可する操作は、次の四つだけに限定する。テーブル・カラム・行の追加、削除、名称変更、制約の任意変更は下書きの対象外とする。

1. 表内のセル値の変更
2. 列の入れ替え
3. 行の入れ替え
4. 既存カラムの許可型を、単一のプリミティブ型からユニオン型へ拡張する操作

実テーブルを下書きごとに複製する方式は、行数が増えるほど容量・同期・マージが重くなるため採用しない。下書きは起点メインリビジョンと、操作ごとのオーバーレイ差分だけを保存する。下書きを開く時は「起点のメイン状態 + 下書きの差分」を解決して表示する。

```text
table_drafts
  - draft_uuid, table_id
  - base_main_revision_id
  - base_snapshot_schema_version, base_snapshot_hash, base_snapshot
  - status_id(active)
  - created_by, created_at, updated_at

draft_cell_changes
  - draft_id, row_id, column_id
  - base_value, draft_value, value_type_id
  - unique(draft_id, row_id, column_id)

draft_column_order_changes
  - draft_id, column_id, base_sort_key, draft_sort_key
  - unique(draft_id, column_id)

draft_row_order_changes
  - draft_id, row_id, base_sort_key, draft_sort_key
  - unique(draft_id, row_id)

draft_column_type_extensions
  - draft_id, column_id, added_column_type_id
  - unique(draft_id, column_id, added_column_type_id)

table_merge_conflicts
  - draft_id, entity_type, entity_uuid, field
  - base_value, main_value, draft_value, resolution
```

セルを下書き内で複数回編集しても、`base_value` は最初の編集時の値を維持し、`draft_value` だけを更新する。これにより、マージ時に起点・現在のメイン・下書きの三者比較ができる。下書きの起点状態は `base_main_revision_id` だけに依存せず、下書き作成時の immutable な `base_snapshot` として保持する。メイン側の日次チェックポイントが保持期限で消えても、アクティブな下書きのマージ判定に必要な base は失われない。

行と列の並び順には、安定した UUID と途中へ挿入可能な `sort_key` を使用する。ここでいう `sort_key` は、整数の `sort_order` ではなく、隣り合う二つのキーの間に新しいキーを生成できる文字列ベースの順序キーを指す。

DB カラム名と API 内部表現は `sort_key` に統一する。`sort_key` の生成アルゴリズムには LexoRank 系の方式を採用する。つまり、`sort_key` と LexoRank は二者択一ではなく、保存する値の名前が `sort_key`、その値を生成する技術が LexoRank である。初期実装では外部ライブラリへ依存せず、`SortKeyGenerator` の背後で自前実装する。

初期方針として、並び順は `sort_key asc, id asc` で決定する。中間挿入や移動時に前後の `sort_key` から新しい key を生成し、key が長くなりすぎる、または中間 key を生成できない場合は同一 table の row または column の `sort_key` を再採番する。再採番はユーザーの移動操作に付随する内部正規化として扱い、単独のメインリビジョンにはしない。再採番が発生した場合は、その移動操作の変更イベント payload に `sort_key_rebalanced: true` を残す。

`sort_key` は `varchar(64)` を基本とし、alphabet は `0-9A-Z` を採用する。初期作成時は連続したキーではなく十分な間隔を空けたキーを発行し、後から間へ挿入できる余地を残す。64 文字を超える key が必要になる、または中間 key を生成できない場合は rebalance を行う。

LexoRank 系の `sort_key` 生成は自前実装を標準方針とする。今回必要なのは、汎用的な Jira 互換 LexoRank 全機能ではなく、同一 table 内の row / column を安定して並べ替えるための限定的な midpoint 生成である。外部ライブラリは PHP 8.4 対応、保守状況、依存、Eloquent 依存の有無を継続的に評価する必要があり、今回の用途では依存を増やすよりも小さく閉じた実装の方が安定しやすい。

自前実装は `SortKeyGenerator` の背後に閉じ込める。Domain / Application からは `SortKeyGenerator` の interface だけを参照し、Infrastructure または shared utility に実装を置く。contract test として、初期 key 生成、前後間の key 生成、同じ入力に対する決定性、辞書順での正しい並び、64 文字上限、rebalance へのフォールバックを確認する。将来、十分に条件を満たすライブラリへ差し替える場合も、この interface の内側だけを変更する。

### マージ規則

マージ開始時に、下書きの起点（base）、現在のメイン（main）、下書き（draft）を比較する三者マージを行う。

- セルの `main_value` が `base_value` と同じなら、`draft_value` を適用する。
- セルの `draft_value` が `base_value` と同じなら、メイン値を維持する。
- 同じセルが main と draft の双方で異なる値へ変更されていた場合だけ、そのセルを競合とする。
- 異なる行・異なる列・異なるセルの変更は自動マージする。
- 同じ行または同じ列を main と draft の双方が移動した場合は並び順競合とする。異なる要素の移動は自動マージする。
- 許可型の追加は単調な拡張であるため、main と draft が別々の型を追加した場合は和集合として自動マージする。
- 下書きで追加した型の値を含むセル変更は、型の追加とセル変更を同一トランザクションで適用する。

マージは単一トランザクションで行い、マージ後に必ず新しいメインリビジョンを作成する。途中失敗でメインの一部だけが変わる状態を許容しない。マージ・破棄・競合解決・権限拒否はすべて監査ログへ残す。

競合解決画面ではメインテーブルと下書きテーブルを並べて表示し、競合したセルまたは並び順ごとに採用する値を選択できるようにする。一括で「すべてメインを採用」または「すべて下書きを採用」も選択可能とする。未解決競合が 0 件になるまでマージ操作は許可しない。

### ユニオン型への拡張

複数許可型は、現行の型別 value table を活かして追加できる。`custom_text_values`、`custom_number_values`、`custom_boolean_values`、`custom_date_values`、`custom_select_values` は型ごとに保存先が分かれており、検索・集計でも型別 index を使えるため、セル値保存の土台としては作り直さない。

一方で、現行の `custom_column_details.column_type_id` は単一型前提であり、この部分は変更が必要である。単一の column type を置換するのではなく、`custom_column_allowed_types` に許可型を複数保持する形へ移行する。つまり、crash & build で全 value table を作り直すのではなく、column type metadata と入力・検索・集計の型解決層を再設計する。

カラムの型は、既存の型を置換・削除せず、許可型を追加することだけを許可する。例えば `text` を `text | number` へ拡張できる。既存の文字列値を変換・削除する必要がないため、型拡張そのものは安全にマージできる。逆に `text | number` から `number` を削除して `text` だけにする、または `text` を削除して `number` だけにする操作は初期段階では禁止する。

単一の `custom_column_details.column_type_id` は、複数の許可型を保持する `custom_column_allowed_types` へ移行する。

```text
custom_column_allowed_types
  - column_id
  - column_type_id
  - unique(column_id, column_type_id)
```

ユニオン型のカラムでも、各セルが持つ実際の値は一つだけであり、許可型のいずれか一つとして保存する。例えば `text | number` で入力された `"123"` が数値として解決された場合、数値値テーブルへ保存し、その型情報を保持する。`"123"` を文字列として保存したのか数値として保存したのかを値だけから再判定してはならない。

例えば `text | number` の列に number として保存された `123` がある場合、そのセルは number 値として扱い続ける。後から `number` 許可型を削除して text として再解釈することはしない。これは見た目の値から型を再判定すると、Dashboard 集計、検索、下書きマージ、外部連携の結果が過去と変わるためである。許可型を減らしたい場合は、既存値の変換・検証・失敗時の扱いを含む「型縮小 migration / validation」機能として別設計にする。

空値は型なし `null` として扱う。required column では `null` を禁止する。初期 UI / API では空文字 `""` も空値として `null` に正規化し、型別 value table には該当セルを保存しない。空文字を意味のある text として保持する要件は後続で検討する。

セル更新 API は、複数許可型に対応するため `value` と `value_type` を受けられる形に拡張する。`value_type` が指定された場合はその型として検証・保存し、未指定の場合だけ `ValueNormalizer` が型解決する。既存の `values: { column_uuid: scalar }` 形式は後方互換として受けられるが、複数許可型では型指定できないため normalizer に委ねる。

```json
{
  "value": "123",
  "value_type": "number"
}
```

Dashboard 集計は保存済みの `value_type` を基準にする。Dashboard 表示用に、型別 value table を参照して集計結果を作る集計サービスまたは集計関数を用意する。数値集計は number 値だけを対象にし、text `"123"` は含めない。`count` は `null` 以外を対象にする。group by では number `123` と text `"123"` を別グループとして扱う。

MVP ではリアルタイム共同編集を提供しない。ただし、将来 Y.js などの CRDT ベース共同編集を導入する余地はある。導入する場合も、確定済みメインテーブルへ直接 CRDT state を保存するのではなく、編集中セッションまたは draft の操作ログとして扱い、最終的な確定は `TableMutationService` を通してメインリビジョン、変更イベント、日次チェックポイントへ反映する。これにより、既存の revision / merge / restore / integration の整合性境界を崩さない。

### 型解決ルールの検討メモ

値の保存前に、許可型と入力値から実際の型を決める `ValueNormalizer` を通す。フロントエンドでも同じ規則で preview できるようにするが、最終的な保存型はバックエンドの `ValueNormalizer` が決める。これにより、API、外部連携、ブラウザ自動化、画面入力で型解決結果がずれないようにする。

`value_type` が未指定の場合は、許可型に含まれる型だけを対象に、次の順序で段階的に判定する。

1. `number`
2. `boolean`
3. `date`
4. `select`
5. `text`

判定ルールは、曖昧な言語・Unicode 正規化・任意の正規表現には依存しない。

- 空文字は先に `null` へ正規化するため、型推論の対象にしない。
- `number` は、前後の空白を除去した後、入力が ASCII の数値形式に完全一致する場合だけ採用する。`"123"` と `"00123"` は数値として変換し、それぞれ `123` として保存する。負数の `"-1"` と小数の `"1.25"` は数値として変換する。指数表記の `"1e3"`、桁区切りの `"1,000"`、空白を含む `"- 1"` は number として扱わない。
- `boolean` は、初期は `true` / `false` の小文字完全一致だけを対象にする。`1` / `0`、`yes` / `no`、`TRUE` / `FALSE` は boolean として扱わない。
- `date` は、初期は `YYYY-MM-DD` の完全一致だけを対象にする。datetime、ロケール依存の日付、`2026/06/29`、`06/29/2026` のような表記は date として扱わない。
- `select` は、対象 column の未削除 option の value または label に完全一致する場合だけ採用する。option UUID を API で受ける場合は UUID 一致を最優先する。
- `text` が許可されている場合、上記いずれにも該当しない値は text として保存する。`text` が許可されていない場合は入力エラーとする。
- 全角の `"１２３"` は半角へ正規化しない。`text` が許可される場合は文字列のまま保存し、許可されない場合は入力エラーとする。

段階判定は deterministic で効率も十分である。判定対象は許可型の最大数に比例するだけで、セルごとに数個の validator を順に通すだけで済む。効率よりも重要なのは、同じ入力が常に同じ型へ解決されることと、保存後に見た目の値から再判定しないことである。

ただし、`select` option に `"true"` があり、同じ column で `boolean` も許可されている場合は、順序上 boolean が優先される。このような意図しない推論を避けたい場合、UI は推論結果を表示し、ユーザーが `value_type` を明示指定して上書きできるようにする。

セル編集後は、保存結果として「number として保存されました」「text として保存されました」のように確定した `value_type` を表示できるようにする。型の表示は常時セル内へ出すのではなく、保存直後の補助表示やセル詳細で確認できる形を基本とする。ユーザーが型を変更したい場合は、セルの右クリックメニューから「型を変更」を選び、許可型の中から保存型を明示指定して再保存する。右クリックからの型変更も通常のセル更新と同じ write API として扱い、`expected_revision_uuid`、validation、revision / event 記録の対象にする。

外部連携 mapping では `value_type` を任意入力にする。未指定の場合は `ValueNormalizer` による推論を使い、明示指定された場合はその型として検証する。mapping UI では推論を使う列と明示型を使う列を区別して表示し、select と boolean のように推論結果がユーザーの期待とずれやすい列では `value_type` 明示指定を推奨する。

### 将来の型解決フィルター

型解決フィルターは優先順位を低くし、MVP には含めない。将来、型解決の例外をユーザーが抽象化した条件で設定できるようにする。

この機能は任意の正規表現を直接入力させるものではない。select や入力欄を組み合わせたルールビルダーとして設計する。ルールは複数設定でき、Drag & Drop で並び替えられる。複数ルールが競合した場合は、上にあるルールを優先する。どのルールにも一致しない場合は通常の `ValueNormalizer` を使う。

ルールは、対象の現在型、対象範囲、判定条件、変換先型を持つ。

```text
「string」の「全て」が「number として解釈できる」ものは「number に変換」
「number」の「50〜60行目」が「string として解釈できる」ものは「string に変換」
「number」の「60行目〜最後まで」が「boolean として解釈できる」ものは「boolean に変換」
```

対象範囲は初期案として「全て」「指定行範囲」「指定列範囲」「指定セル範囲」を想定する。行範囲は表示上の行番号ではなく、適用時点の並び順に対する範囲として preview し、確定時には対象 row UUID の集合へ解決してから適用する。型解決フィルターの作成・変更・削除は table 設定変更として revision / event 対象にする。

型解決フィルターを将来導入する場合は、UI、API、外部連携のすべてに同じルールを適用する。ただし `value_type` が明示指定されている場合は、明示指定を最優先する。型解決フィルターは `value_type` 未指定時だけ適用し、保存済みセルの型を後から再判定しない。

### 将来の型縮小 migration / validation

`text | number` から `text` へ変更するような、許可型を減らす操作は将来的には提供する。ただし MVP には含めない。MVP では allowed type の削除を禁止し、許可型を増やす方向だけを扱う。

将来の型縮小では、既存値への影響をフロント側で必ずプレビューする。削除対象型で保存されている既存セルがある場合、変換可能なものは変換後の値を表示し、変換不可能なものは `null` になることを表示する。単純で可逆性を説明しやすい変換だけを許可し、複雑な推測はしない。例えば number `123` から text `"123"` への変換は許可するが、date の文字列表現を別形式の日付へパースし直すような変換は行わない。

型縮小を確定する場合は、通常の table write と同じく `expected_revision_uuid` を必須にし、`TableMutationService` を通して 1 revision + 1 event として記録する。変換結果として `null` になるセルが required column に該当する場合は、確定前に validation error とし、ユーザーが値を修正するまで適用できない。draft が存在する場合は、allowed types の変更を merge conflict の対象にする。

型縮小は専用モーダルまたは専用画面で行う。preview には、影響セル数、自動変換セル数、`null` になるセル数、required 違反セル数、変換例を表示する。変換例は全件ではなく最大20件程度に制限する。required 違反セルがある場合は、該当セルへ遷移して手動編集できる導線を出し、すべての required 違反が解消されるまで型縮小を適用できない。適用時の event payload は summary に限定し、`removed_type`、`converted_count`、`nulled_count`、`required_violation_count` を残す。

## 日単位のバージョン管理

### 要件の解釈

「アクティブな変更があった日のみをカウント」は、暦日ごとに一つの復元可能なチェックポイントを残し、変更のない日は消費しないものとする。同日に複数回変更されても、日次履歴としては一日分にまとめる。ただし監査目的の個別変更イベントは別に保持する。

初期段階ではユーザー・テーブルごとの設定を提供しない。設定ファイルで全体共通の値を読み込み、次の既定値を使用する。

```text
HISTORY_RETENTION_ACTIVE_DAYS=10
AUDIT_LOG_RETENTION_DAYS=10
TABLE_TIMEZONE=Asia/Tokyo
```

日次履歴は変更があった日だけを数えるアクティブ日数として 10 日分、監査ログは 10 日間保持する。将来、上限 100 日までのユーザーまたはテーブルごとの設定を追加する。

### 実装方針

- すべての確定変更・マージ・外部連携の反映は、変更イベントとして即時記録する。
- そのテーブルで当日に初めて確定変更が起きた時、または日次バッチで、その日のチェックポイントを作成する。
- 同日に続く変更は同一日のチェックポイントを最新状態へ更新するか、当日のイベント列から復元する。
- アクティブ日数が上限を超えたら、最も古い日次チェックポイントと復元不要な詳細イベントを削除またはアーカイブする。
- 下書き・未マージ変更は保持期限の削除対象に含めず、別の有効期限と破棄ルールを持たせる。

厳密な時点復元、操作監査、データ保全は目的が異なる。初期段階では上記の設定値に従って削除するが、法令・契約等の要件が生じた場合は監査ログの保持期間を別途見直す。

### リビジョンとイベントの粒度

外部連携や一括編集で多数のセル・行が変わる場合でも、初期方針は **1 回の確定操作 = 1 メインリビジョン + 1 変更イベント** とする。例えば API 連携が 100 行を append した場合、100 個のリビジョンや 100 個の top-level event は作らず、1 つのリビジョンに対して「API 連携で 100 行追加した」という 1 イベントを記録する。

行ごと event にするメリットは、行単位の監査、差分表示、失敗原因の追跡、将来の部分 replay がしやすい点である。一方で、イベント件数が急増し、履歴画面・保持容量・削除 job・検索が重くなる。初期要件は「復元可能なチェックポイント」と「誰がどの操作で大きく変更したかの監査」で足りるため、top-level event は操作単位に寄せる。

ただし、1 event の payload が巨大になりすぎると別の問題になる。イベント payload には全セルの before/after を無制限に保存せず、操作種別、件数、対象範囲、起点 row/column UUID、連携 run UUID、エラー要約などの summary を保存する。詳細差分が必要な場合は、チェックポイント間の比較または専用の差分生成で算出する。シークレット、Authorization ヘッダー、Cookie、外部 API の生レスポンス、ブラウザ trace などの機密値は event payload に保存しない。

### 楽観ロックと `expected_revision_uuid`

DB ロックはサーバー内部で同時更新による破損を防ぐ仕組みであり、古い画面を開いたユーザーの上書きを自動では防がない。例えば、ユーザー A が revision 10 の画面を開いたまま離席し、その間にユーザー B が revision 11 へ更新した後、A が古い画面から保存すると、DB ロックだけでは A の保存は revision 12 として正常に通る。

古い画面からの意図しない上書きを拒否するため、write API には `expected_revision_uuid` を必須にする。API はロック取得後に現在のメインリビジョンを読み、`expected_revision_uuid` と一致しなければ `409 Conflict` を返す。画面は「他のユーザーまたは連携により更新されています。再読み込みしてください」と表示し、必要に応じて差分確認へ誘導する。

対象は、通常画面から実行される table / row / cell / column の作成・更新・削除・並び替え API とする。下書きマージ、復元、API 連携、ブラウザ自動化は専用の整合性チェックを持つため、一律の `expected_revision_uuid` 必須対象にはしない。ただし、確認画面を経由する復元やマージでは、確認時点の revision と実行時点の revision が変わっていないかを同等に検査する。

API response envelope は、フロントエンドが top-level の `error` 有無で成功・失敗を判定しなくてよい形に統一する。HTTP status は通常の Web API と同じく実際の HTTP status code を正とし、body を返す場合は top-level に `status`、`message`、`data` を必ず含める。

```json
{
  "status": 409,
  "message": "The table has been updated by another operation.",
  "data": {
    "code": "TABLE_REVISION_CONFLICT",
    "expected_revision_uuid": "expected-uuid",
    "current_revision_uuid": "current-uuid",
    "current_revision_number": 12,
    "resolution": "reload_required"
  }
}
```

`409 Conflict` の response body は上記形式に統一する。Laravel 側ではエラーレスポンスの親となる抽象クラスまたは共通 factory を用意し、各 API が独自形式の `409` を返さないようにする。`code` は UI 判定用の安定した文字列とし、`message` は表示文言の初期値として扱う。UI は `resolution: reload_required` を受けた場合、自動マージせず、再読み込みまたは差分確認へ誘導する。

既存 API は成功時に `message` と `data` を返し、Laravel validation error は `message` と `errors` を返している。新規に追加する versioning / draft / integration API では `status`、`message`、`data` へ寄せる。既存 API の互換を壊す一括変更は避け、OpenAPI 契約更新のタイミングで段階的に統一する。`204 No Content` は HTTP 仕様上 body を持てないため例外とし、body が必要な削除・破棄操作では `200 OK` と envelope を返す。

新規 API / OpenAPI 契約の endpoint 共通ルールは次の通りとする。

- UUID route parameter は `^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$` に統一する。外部公開 API では内部 numeric id を返さない。
- 一覧 API は `page` / `per_page` を基本とする。`page` は default 1、min 1。`per_page` は default 20、min 1、max 100。
- 日付のみの parameter は `YYYY-MM-DD`、日時は timezone 付き RFC3339 / ISO 8601 とする。日次履歴の timezone は初期 `Asia/Tokyo` 固定とし、任意 timezone parameter は受けない。
- 通常 JSON request の payload 上限は 1MB、bulk table write は 5MB、integration preview 保存は 1MB、run log 1件は 64KB、screenshot artifact は 5MB、backup upload は 50MB とする。payload サイズ超過は `413 Payload Too Large` を返す。
- validation error は、新規 API では `status: 422`、`message`、`data.code: VALIDATION_FAILED`、`data.errors` の形に寄せる。既存 API の Laravel 標準 `message` + `errors` は互換のため段階移行とする。
- resource の存在を秘匿すべき場合は `404 Not Found` を返す。resource は閲覧できるが操作権限だけが足りない場合は `403 Forbidden` を返す。
- OpenAPI には `ApiEnvelope`、`Pagination`、`ValidationError`、`ConflictError`、`PayloadTooLargeError`、`NotFoundError`、`ForbiddenError` の共通 schema を定義する。

endpoint ごとの詳細な request / response / HTTP status / error code は、この計画書にすべて含めず、別ファイルで定義する。対象は revision list / detail / diff / restore、draft create / update / conflict / merge / discard、integration CRUD / test / run / schedule / artifact、backup create / download / restore / delete とする。

```text
apps/api/docs/spec/API/TableRevisions/openapi-contract.md
apps/api/docs/spec/API/TableDrafts/openapi-contract.md
apps/api/docs/spec/API/Integrations/openapi-contract.md
apps/api/docs/spec/API/Backups/openapi-contract.md
```

OpenAPI contract ファイルは、実装前に次の順で作成する。

1. `TableRevisions/openapi-contract.md`
2. `TableDrafts/openapi-contract.md`
3. `Integrations/openapi-contract.md`
4. `Backups/openapi-contract.md`

### 論理削除の範囲

row / column を物理削除せず `deleted_at` で論理削除する理由は、復元や下書きマージで同じ UUID の resource を再び参照するためである。物理削除してしまうと、過去 snapshot や下書き差分が指している row / column UUID が失われ、競合判定や「元に戻す」ができなくなる。

同じ理由で、row / column の子データを安易に cascade delete してはいけない。例えば column を削除した瞬間に、select option、constraint、allowed type、型別 value を物理削除すると、後から「列を元に戻す」を選んでも、選択肢、制約、型、セル値を復元できない。

初期方針として、row / column 削除時には child data を物理削除しない。select option、constraint、allowed type、型別 value は保持し、削除された row / column の表示・検索・集計からは除外するが、復元処理が参照できる状態に残す。

select option と constraint はユーザー操作による削除を許可するが、物理削除ではなく論理削除とする。削除済み option は新規入力では選択できないが、既存セルが参照している場合は値を残し、「削除済み option」として表示できるようにする。Dashboard 集計では既存値を集計対象に含めるが、ラベルには削除済みであることを表示できるようにする。削除済み constraint は新規保存時の検証対象から外す。過去に constraint を満たしていた、または満たしていなかった事実は変更しない。

allowed type の削除は、既存セル値の不整合、Dashboard 集計、外部連携の型変換、下書きマージへ影響が大きいため、初期段階ではユーザー操作による削除を禁止する。allowed type を減らす必要が出た場合は、後続で「型縮小 migration / validation」機能として別設計にする。型別 value は row / column の生存状態に従って保持し、単独削除 API は作らない。

### テーブル規模の初期上限

本サービスは巨大な Excel 代替ではなく、UI 上で安全に編集・履歴管理・連携反映できる小〜中規模の自由テーブルを対象にする。初期段階では上限を小さめに設定し、実運用で必要になった範囲だけ緩和する。

| 対象 | 初期上限 |
| --- | ---: |
| 1 table あたり columns | 50 |
| 1 table あたり rows | 10,000 |
| 1 cell value text | 5,000 chars |
| select options / column | 100 |
| constraints / column | 10 |
| active drafts / table | 14 |
| 1回の手動 bulk update | 500 cells |
| 1回の integration append / replace | 2,000 rows or 20,000 cells |
| event payload | 128KB |
| audit log details | 32KB |
| run log 1件 | 64KB |
| failure screenshot | 5MB |

payload サイズ超過は `413 Payload Too Large`、ドメイン上限超過は `422 Unprocessable Entity` を返す。例えば行数上限に達した場合は、`status: 422`、`data.code: TABLE_ROW_LIMIT_REACHED`、`data.limit: 10000` を返す。

snapshot は canonical JSON として生成し、ハッシュは SHA-256 を使用する。初期保存形式は DB 上の JSON とし、gzip 等の圧縮は初期段階では行わない。容量が問題になった場合に、圧縮または object storage 退避を後続で検討する。

canonical JSON は stable sort で生成する。基本順序は次の通りとする。

- table metadata
- columns: `sort_key asc, id asc`
- rows: `sort_key asc, id asc`
- cell values: `row_uuid asc, column_uuid asc`
- allowed types: `column_uuid asc, type_uuid asc`
- options: `column_uuid asc, option_uuid asc`
- constraints: `column_uuid asc, constraint_uuid asc`

snapshot には、復元や下書きマージに必要な論理削除済み child data も含める。通常表示では deleted resource を表示しないが、restore や merge conflict 解決では同じ UUID の resource を参照できるようにする。row / column 自体の削除状態も snapshot に含め、復元時には削除済みかどうかを含めて当時の状態を再現できるようにする。

初期の容量予算は小さく見積もる。1 snapshot は 2MB、1 table の active checkpoint snapshot 合計は 20MB を上限候補とする。snapshot が上限を超えても table 更新は失敗させない。変更本体、main revision、event は通常通り確定し、checkpoint snapshot だけを `oversized` として記録する。`oversized` checkpoint は restore できない。UI では「この日の復元ポイントはサイズ超過のため利用できません」と表示し、直近の復元可能 checkpoint は維持する。`oversized` が連続する場合は管理画面に警告を出す。

### Git を使わない理由

日次バージョンにも Git サーバーは不要である。必要なのは「構造化データを指定日の状態に戻す」「差分を表示する」「復元操作を監査する」ことであり、リビジョン・イベント・スナップショットにより直接実現できる。復元は過去版を現在の新しいメインリビジョンとして適用し、履歴を巻き戻して消さない。つまり、現在の状態を過去へ戻して以後の履歴を消すのではなく、選択した過去状態を内容とする新しいリビジョンを作成する。

## エクスポートバックアップ

日次バージョンとは別に、テーブルを別環境へ移行または障害時に復元するためのエクスポートバックアップを提供する。人が表計算ソフトで確認する用途は対象外とし、完全復元可能な JSON 形式を採用する。

### ファイル形式

複数の JSON ファイルを ZIP コンテナへまとめ、`.abletbackup` の独自拡張子で配布する。

```text
{table_uuid}-{backup_id}.abletbackup
  └── ZIP コンテナ
      ├── manifest.json
      ├── schema.json
      ├── rows.ndjson
      └── integrations.json (連携定義を含める場合のみ)
```

- `manifest.json`: バックアップ形式・形式バージョン、作成日時、アプリケーションバージョン、テーブル UUID、行数、各収録ファイルの SHA-256 ハッシュを保存する。
- `schema.json`: テーブル、カラム、型、制約、選択肢、UUID、並び順などの定義を保存する。
- `rows.ndjson`: 一行を一つの JSON オブジェクトとして保存する。大きなテーブルでもストリーミングでエクスポート・復元でき、型、`null`、空文字、日時のタイムゾーンを曖昧にしない。
- `integrations.json`: API 連携・自動化の定義、マッピング、スケジュールを保存する。認証情報は含めない。

単一の巨大な JSON 配列ではなく NDJSON を使うことで、大量データでのメモリ消費を抑え、途中失敗時の診断もしやすくする。復元時は `manifest.json` の形式バージョンとハッシュを検証してから、スキーマ、行データ、連携定義の順に適用する。

バックアップの復元先は常に新しいテーブルとする。既存テーブルへの上書き復元は提供しない。この仕様は、復元操作による既存データの破壊と、既存のリビジョン・下書き・連携設定との整合性問題を避けるための固定方針とする。

### 保存先・保持期間・権限

ローカル開発では `storage/app/backups`、本番では S3 互換 object storage を保存先とする。DB にはバックアップ実体ではなく、`backup_uuid`、`table_id`、`created_by`、`status`、`storage_disk`、`storage_path`、`byte_size`、`checksum`、`expires_at`、`created_at` を保存する。

保持期間は次の通りとする。

- 手動作成バックアップ: 30日
- 自動作成バックアップ: 初期は作らない
- export download URL: 10分
- failed backup metadata: 7日

バックアップ操作の権限は次の通りとする。

- backup 作成: `table.read`
- backup ダウンロード: `table.read`
- backup 削除: `table.merge` または owner
- backup 復元: `table.merge`

復元先は常に新しい table とするため、既存 table を直接破壊する操作ではない。ただしデータ複製が発生するため、復元は `table.merge` 以上に限定する。

### セキュリティ方針

API キー、OAuth トークン、Cookie、パスワード、暗号化済みシークレットを含め、認証情報はバックアップに一切含めない。復元後に管理者が再設定する。シークレットの移行が必要になった場合も、通常バックアップとは分離した専用の暗号化・鍵管理フローとして設計する。

`.abletbackup` はファイル種別を識別しやすくするための拡張子であり、内容の秘匿機能ではない。ZIP 圧縮や独自拡張子だけでは内容を保護できないため、機密性が必要な場合は保存先のアクセス制御と保管時暗号化を使う。初期段階では、持ち出しファイル自体に対するアプリ独自の暗号化は行わない。将来、持ち出し用バックアップ自体の暗号化が必要になった場合は、独自暗号ではなく AES-256-GCM 等の標準的な認証付き暗号方式を採用する。

本番保存先では S3 SSE、bucket policy、IAM による保護を前提とする。ローカル保存では storage ディレクトリの権限制御を行う。download URL は短命 signed URL とし、ファイルの checksum は SHA-256 で検証する。認証情報を含めないため、初期段階ではアプリ独自のバックアップファイル暗号化は行わない。

バックアップに含める対象は、table metadata、columns、column details、allowed types、options、constraints、rows、cell values、`sort_key` とする。通常バックアップは「現在見えているテーブルを移行する」用途に寄せるため、削除済み resource の履歴、revision history、drafts、audit logs、integration run logs、browser artifacts、members / permissions、credentials は含めない。

integration definition は選択式で含められるようにする。ただし credentials、runs、artifacts は常に除外する。デフォルトは table data only とし、必要な場合だけ integration definitions を含める。

復元時、別環境への restore では UUID を維持できる。同一環境への restore では table_uuid は必ず新規発行し、row / column / option UUID は衝突がなければ維持、衝突があれば remap する。remap 結果は restore summary に残す。将来 integration definition を同時に復元する場合も、この remap table を使って参照先 UUID を更新する。

## 実装順序

1. 既存 CustomTables の書き込み基盤を `TableMutationService` 経由へ寄せ、テーブルロック、メインリビジョン、変更イベント、日次チェックポイントを実装する。
2. `sort_order` から `sort_key` への移行、row / column の論理削除、復元に必要な child data の保持方針を実装する。
3. 確定済みテーブルの閲覧、差分表示、復元を提供する。
4. 下書き本体、下書き base snapshot、差分 overlay、三者マージ、競合表示・解決を実装する。
5. API 連携の定義、手動テスト、マッピング、キュー実行を実装する。
6. API 連携の定期実行、成功通知、監視、排他制御を実装する。
7. コールバックセキュリティ設計完了後、Playwright Worker による管理者向けブラウザ自動化を実装する。
8. JSON/NDJSON 形式のエクスポートバックアップと復元を実装する。認証情報は常に対象外とする。
9. 利用実績に基づき、OAuth、限定的なノーコード UI、大量データ向けスナップショットを追加する。

## 現時点の実装影響範囲

今回の計画は CustomTables の保存形式と書き込み経路を変えるため、日次バージョン管理だけを独立して差し込む変更では済まない。少なくとも以下を同じ変更単位で追従する。

- DB migration: `custom_columns.sort_order` を `sort_key` へ移行する。`custom_rows` にも `sort_key` と `deleted_at` を追加する。`custom_columns` に `deleted_at` を追加する。`custom_column_details.column_type_id` は `custom_column_allowed_types` へ移行する。
- Eloquent models: `CustomColumn`、`CustomRow`、`CustomColumnDetail`、`CustomColumnOption`、型別 value model の fillable、relation、order 条件、削除条件を見直す。
- Infrastructure: `DbEloquentCustomTableInfrastructure` の create/update/delete/search、`nextSortOrder()`、型解決、値保存、物理削除処理を修正する。既存 write use case は `TableMutationService` を通す。
- Search / sort: `EloquentCustomRowSearchQueryApplier` と検索 DTO の既定 sort を、`custom_rows.id` または `sort_order` 前提から `sort_key` / UUID 前提へ整理する。
- API Request / DTO / Resource: `sort_order` 入出力を `sort_key` または移動 API へ置き換える。後方互換を残すかは OpenAPI 契約で決める。
- OpenAPI / contract tests: `CustomTablesApi.php`、`Schemas.php`、CustomTable contract tests の `sort_order` 前提を更新する。
- Dashboard: `DbEloquentDashboardInfrastructure`、widget 集計、filter、sort、list widget が論理削除済み row / column を除外する。現行 Dashboard は単一型・型別 value join に依存しているため、複数許可型を実装する場合は同時に再設計が必要になる。
- Demo / UI: `resources/views/demo.blade.php` の `sort_order` 入出力と column edit 表示を更新する。
- Tests / seed data: CustomTables、Dashboard、Contract、Search compiler のテストデータから `sort_order` / 単一型前提を更新する。

ローカル専用で過去データ互換を考えない場合は、既存 migration を書き換える選択肢もある。ただし共有環境や既存 DB を残す可能性があるなら、新 migration で移行する。どちらを選ぶ場合でも、Dashboard と OpenAPI の追従を同じ PR / 同じ実装単位に含める。

## 今回決まった事項

- 複数許可型は現行の型別 value table を活かして追加する。`custom_column_details.column_type_id` の単一型 metadata は `custom_column_allowed_types` へ移行する。
- 一括反映や外部連携は、初期方針として「1 確定操作 = 1 メインリビジョン + 1 変更イベント」とする。行ごとの top-level event は採用しない。
- snapshot は canonical JSON として生成し、SHA-256 hash を持つ。初期保存形式は DB JSON とし、圧縮は初期段階では行わない。
- 下書きは `table_revisions` に混ぜず、`table_drafts` と overlay 差分で表現する。下書き作成時に immutable な base snapshot を 1 つ保持する。
- マージ済み・破棄済み draft は、その操作が確定した時点で下書き本体、base snapshot、差分、競合情報を物理削除してよい。監査ログは残す。
- アクティブ draft は対象テーブルごとに最大 14 件とし、上限到達時は無条件で作成エラーにする。
- draft を編集できるのは draft 作成者と管理者に限定する。
- conflict 解決後に draft が再編集された場合は、既存の解決を無効化し、UI では VS Code 風に対象箇所をハイライトして再確認させる。
- 通常画面の write API は `expected_revision_uuid` を必須にし、不一致時は `409 Conflict` を返す。
- `expected_revision_uuid` 不一致時の `409 Conflict` response body は共通エラー形式にし、親となる抽象クラスまたは共通 factory で定義する。
- row / column は論理削除を前提とする。row / column 削除時、復元・マージで必要な child data は物理削除しない。
- select option と constraint は論理削除を許可する。allowed type のユーザー操作による削除は禁止する。型別 value の単独削除 API は作らない。
- 複数許可型でも 1 セル 1 型とし、保存済みの `value_type` を正とする。見た目の値から後で型を再判定しない。許可型削除は初期禁止とし、型縮小は別機能として設計する。
- 型縮小 migration / validation は将来的には提供するが MVP には含めない。削除対象型の既存値はフロントで preview し、単純変換できるものだけ変換し、変換できないものは `null` とする。
- 空値は型なし `null` として扱い、初期 UI / API では空文字も `null` に正規化する。セル更新 API は `value` と `value_type` を受けられる形に拡張する。
- `value_type` 未指定時は、許可型に含まれる型だけを対象に `number`、`boolean`、`date`、`select`、`text` の順で段階的に型解決する。フロントは preview、バックエンドは最終判定を担う。
- セル保存後は「number として保存されました」のように確定した `value_type` を表示できるようにする。型変更は右クリックメニューから行い、許可型の中から `value_type` を明示指定して再保存する。
- 型解決フィルターは MVP には含めない。将来提供する場合も任意 regex ではなく、先頭・末尾・文字数・文字種などの条件を選ぶルールビルダーとして扱う。
- 型解決フィルターは将来機能とし、対象型、対象範囲、判定条件、変換先型を持つルールを複数設定できるようにする。競合時は Drag & Drop で並び替えた上位ルールを優先する。
- 型解決フィルターを導入する場合は UI / API / 外部連携のすべてに同じルールを適用する。ただし `value_type` 明示指定を最優先し、フィルターは `value_type` 未指定時だけ適用する。
- 型縮小 preview では影響セル数、自動変換セル数、`null` になるセル数、required 違反セル数、変換例を表示する。required 違反セルは手動編集で解消するまで適用不可とする。
- Dashboard 表示用に型別集計サービスまたは集計関数を用意する。Dashboard 数値集計は number 値だけを対象にし、group by では型違いの同じ見た目の値を別グループにする。
- Y.js などのリアルタイム共同編集は MVP に含めない。将来導入する場合は draft / 編集セッションの操作ログとして扱い、確定時は `TableMutationService` を通す。
- DB カラム名と内部表現は `sort_key` に統一し、生成アルゴリズムには LexoRank 系方式を採用する。`sort_key` は `varchar(64)`、alphabet は `0-9A-Z`、並び順は `sort_key asc, id asc` とする。初期実装では外部ライブラリへ依存せず、`SortKeyGenerator` 境界内で自前実装する。
- LexoRank 系 `sort_key` 生成は自前実装を標準方針とする。`SortKeyGenerator` interface の背後に閉じ込め、contract test で決定性、辞書順、64 文字上限、rebalance fallback を保証する。
- API integration の JSONPath は初期は限定構文とし、row source と field path をユーザーがレスポンス JSON に合わせて指定する。型変換は `ValueNormalizer` を通し、変換失敗時は run 全体を失敗扱いにする。
- API integration の初期 timeout は30秒、retry は最大2回、retry 対象は connection error / timeout / 429 / 500 / 502 / 503 / 504 とする。scheduler timezone は `Asia/Tokyo`、前回 run が実行中なら scheduled run は skip として記録する。
- API integration の credential 実値は再表示不可とし、更新は置換として扱う。削除しても integration 定義は残す。credential 不足で定期実行が5回連続失敗した場合は schedule を自動停止する。
- API integration の pagination は初期は「なし」または page number 方式だけを扱う。max pages は20、max records は2,000 rows とし、cursor / next_url / Link header は後続フェーズにする。
- API integration の高度な pagination と外部 API ごとの詳細 rate limit は MVP 外とし、必要になった API から API アダプター方式で追加する。
- 同じ API integration の run は並列実行しない。scheduled run 中の手動実行は `409 Conflict`、手動 run または scheduled run 中に来た scheduled run は skip として記録する。
- owner / maintainer / editor / viewer は permission の束として扱う。owner / maintainer は `table.merge` と `integration.manage` を持ち、editor は `table.write` と `integration.run` まで、viewer は読み取りのみとする。
- 新規 versioning / draft / integration API の response body は、top-level に `status`、`message`、`data` を必ず含める。top-level `error` は使わない。既存 API は段階的に統一する。
- 新規 API / OpenAPI の共通ルールとして、UUID route pattern、page/per_page pagination、`Asia/Tokyo` 固定の日次 timezone、payload 上限、共通 error schema を定義する。
- テーブル規模は初期段階では小さめに制限する。1 table あたり 50 columns / 10,000 rows、手動 bulk update は 500 cells、integration append / replace は 2,000 rows or 20,000 cells までとする。
- snapshot の stable sort は table metadata、columns、rows、cell values、allowed types、options、constraints の順とし、復元に必要な論理削除済み child data も含める。1 snapshot は 2MB、1 table の active checkpoint snapshot 合計は 20MB を上限候補とする。
- snapshot が容量上限を超えても table 更新は失敗させない。revision / event は作成し、checkpoint snapshot だけを `oversized` として記録する。`oversized` checkpoint は restore 不可とする。
- バックアップはローカルでは `storage/app/backups`、本番では S3 互換 object storage に保存する。手動バックアップは30日保持、download URL は10分、復元は `table.merge` 権限に限定し、復元先は常に新しい table とする。credentials は常に除外する。
- `.abletbackup` は秘匿形式ではない。初期段階ではアプリ独自の持ち出しファイル暗号化は行わず、保存先の S3 SSE / IAM / signed URL と SHA-256 checksum で保護する。
- Browser Automation の callback は短命・単回利用 token で認証する。artifact は private storage に保存し、初期は failure screenshot のみ 7 日保持、trace / video は保存しない。artifact 閲覧は `integration.view`、削除は `integration.manage` とする。
- Browser Automation の対象サイト登録、利用許諾確認、想定件数設定は初期段階では管理者のみが行う。一般ユーザーによる任意サイト登録と定期実行は許可しない。
- endpoint 詳細は計画書から分離し、TableRevisions / TableDrafts / Integrations / Backups の OpenAPI contract 用 spec ファイルで定義する。作成順は TableRevisions、TableDrafts、Integrations、Backups とする。

## 後続フェーズ / 別ファイルで扱う事項

- API integration の cursor / next_url / Link header pagination、外部 API ごとの詳細 rate limit 設定は MVP 外とし、必要になった API から API アダプター方式で追加する。
- 型解決フィルターは MVP 外とする。導入時は UI / API / 外部連携すべてに同じルールを適用し、`value_type` 明示指定を最優先する。
- 各 OpenAPI contract ファイルの具体的な endpoint request / response / HTTP status / error code は別ファイルで定義する。
