※製作中

全ての関数にPHPDocsを作成してください。型情報と用語以外は日本語で作成し、用語は英単語で記載してください。(例：マイグレーション → migration)
テストコード = 仕様となるように、regression test を踏まえたテストコードを作成してください。回帰を検知できるようにしてください。
実装に入る前に、まず test = 仕様となる形で失敗するテストコードを作成してください。テストには、期待する振る舞い、境界値、異常系、回帰防止の観点を含めてください。
仕様となるテストコードを作成した時点で、一度コミットしてください。その後に実装へ進み、実装完了後にテストが通る状態にしてください。TDD的なアプローチがこのプロジェクトには必要です。
また、 contract test は Spectator で stub を生成し、それを仕様に合わせて修正し、テストに用いるようにしてください。
基本的にmixed型の利用は禁止されています。ライブラリ利用による互換性の確保のために使用する場合に限り許可されます。
外部のAPIを利用する場合はQueueにJobをdispatchしてください。SSOなど、同期性が求められるものに限り、同期的な処理が許可されます。
DTOや、VOにはreadonly句を使用し、それ以外のクラスで合ってもそれ以上の継承が現時点で予想されない場合は、finalをつけてください。
DIの際に、各依存に関してはprivate readonlyをつけるようにしてください。
クラス内関数・変数・定数には必ず、private などを明示的につけ、スコープを意識してください。
変数には必ず型をつけてください。全ての関数の引数にも型を必ず明示的につけてください。
テスト関数には必ず、①何をテストしているのか②どの仕様をテストしようとしているのかをPHPDocsで記載してください。
DBカラムとしてEnumは用いず、Enumと同様に管理したい要素はDB内に親テーブルとして格納し、子テーブルは親のリレーションを持つようにしてください。Enumに変更を加えたい場合に毎度 migration を行わずに済むようにするためです。

Domain 層と Application 層は Laravel Framework や Eloquent、DB facade に依存させないでください。DB 接続・Eloquent Model・外部 package への依存が必要な場合は、Infrastructure 層や DbAccess 層に閉じ込め、deptrac の ruleset に違反しない構成にしてください。
機能追加時は原則として `app/Domain/{Feature}`、`app/Application/{Feature}`、`app/Infrastructure/{Feature}`、`app/Http/{Actions,Requests,Responders,Resources}/{Feature}` の単位で配置してください。
Auth など Laravel 標準機能に寄る実装であっても、業務上の identity、入力値の不変条件、認証済み user として response に出せる属性などの domain knowledge は `app/Domain/{Feature}` に配置してください。Http 層や Infrastructure 層だけに domain knowledge を閉じ込めないでください。
`app/Domain/Common` には feature に依存しない共通 Entity interface や共通 VO のみを配置してください。`app/Domain/Common` から `app/Domain/{Feature}` へ依存させないでください。
Domain Entity は `App\Domain\Common\Entity\Entity` を実装し、identity や不変条件を Entity / VO の constructor または factory method で保証してください。VO は可能な限り `readonly` とし、primitive をそのまま層間で運ばず、該当する VO / Entity が存在する場合は引数・返り値に Domain object を使用してください。
feature 固有 VO が共通 VO と同じ不変条件を持つ場合は、共通 VO を継承または共通化して validation の重複を避けてください。例として email 形式の validation は共通 `Email` VO に寄せ、feature VO は意味付けと factory method を担います。
外部 API やフロントエンドに公開する resource identifier は原則として UUID を使用し、DB の auto increment integer id は返却しないでください。OpenAPI、Responder、Resource、contract test でも `*_uuid` を公開識別子として扱い、`id` が response に漏れない regression test を追加してください。
内部処理で DB から Eloquent Model を取得する場合や relation / foreign key を扱う場合は integer id を使用して構いません。ただし Application / Domain / Http の境界では、公開用 UUID と内部用 integer id を混同しないよう、それぞれ専用 VO（例: `AuthenticatedUserUuid` と `AuthenticatedUserId`）を使い分けてください。
Application 層には UseCase、Dto、Port を配置してください。UseCase は Http Request / Response、Eloquent Model、DB facade に依存せず、Port interface や Domain object を通して処理してください。
Application Port は Infrastructure の抽象として定義し、引数・返り値には可能な限り Domain Entity / VO を使用してください。DB の id や email などを primitive のまま渡せる場合でも、対応する VO がある場合は VO を優先してください。
Infrastructure 層には Application Port や Domain Repository の実装を配置してください。Laravel Framework、Eloquent、外部 API client、DB transaction などの具体処理は Infrastructure 層に閉じ込めてください。
Infrastructure 層では Eloquent Model や外部 API response を Domain Entity / VO に変換してから Application / Http 側へ返してください。Eloquent Model を Domain / Application / Http の契約として露出させないでください。
Application Port は Laravel Framework の exception や request / response 型に依存させないでください。認証状態の取得など Laravel に依存する処理は Infrastructure 実装に閉じ込め、Port は Domain object を返す契約にしてください。
transaction が必要な UseCase は `App\Application\Common\Transaction\TransactionManager` を利用し、`DB::transaction()` を UseCase に直接書かないでください。
Infrastructure 層で transaction が必要な場合も、既存の `TransactionManager` port を優先して利用してください。`DB::transaction()` を直接使う場合は、既存 port で表現できない明確な理由をコメントまたは設計メモに残してください。
Http 層の Action は Request を InputData に変換して UseCase を呼び、response 生成は Responder / Resource に寄せてください。Action に business logic を書かないでください。
Http 層は endpoint ごとに原則として Request / Resource / Responder を各 1 個ずつ用意し、Action は Request から DTO を受け取り、Application Port / UseCase を呼び、Responder に処理結果を渡してください。Action は Resource を直接呼ばず、JSON payload の組み立ては Resource、HTTP response の生成は Responder に寄せてください。
Action は 1 API につき 1 class とし、public entrypoint は `__invoke` のみにしてください。複数 endpoint を `index` / `store` / `show` などの複数 public method で 1 Action にまとめないでください。
`routes/api.php` に定義する Route は、原則として invokable Action class を指定してください。closure route や `[Action::class, 'method']` 形式は避け、各 Action の `__invoke` は必ず `FormRequest` 継承の Request class を受け取るようにしてください。
Action 内で `response()` helper を直接呼んだり、`JsonResponse` / `Response` を直接 new したりしないでください。この規約は PHPStan custom rule で検知し、違反した場合は `composer lint` が失敗します。
Http 層の Enum、Responder、Resource は transport / presentation の知識として `app/Http` 配下に置いてください。HTTP status code などの presentation concern を Domain 層に置かないでください。
Responder は受け取った `HttpResponseCode` を response body だけでなく実際の HTTP status code にも必ず反映してください。status code enum を導入した場合は、success / error の両方で HTTP status が反映される regression test を追加してください。
Responder / Resource の共通基底クラスは共通 helper に留め、feature 固有 method では可能な限り具体 Entity 型を引数に指定してください。共通抽象 method で `Entity` を強制すると子クラス側で具体 Entity 型を静的に保証しづらいため、差し替えや複数実装が必要になった feature に限り専用 interface を追加してください。
Responder は原則として最低限 `success` または `error` method を持たせ、通常は両方を実装してください。interface を作らない場合は unit test で method の存在と HTTP status code 反映を担保してください。interface の大量作成を避けるため、単一実装しかない Responder では規約と test を優先します。
新しい directory や責務を追加した場合は、必ず deptrac.yaml の layer と ruleset を確認し、Uncovered を増やしたままにしないでください。
Domain 内で feature 固有の知識を追加した場合は、必要に応じて deptrac.yaml に `{Feature}Domain` layer を明示し、Application / Infrastructure / Http がその layer に依存できる ruleset を追加してください。共通 Domain layer は feature Domain layer に依存させず、feature Domain layer から共通 Domain layer へ依存する方向にしてください。
OpenAPI の定義は docs/openapi に配置し、API 変更時は `composer swagger:generate`、`composer spectator:validate`、`composer spectator:routes` が通る状態にしてください。
migration は必ず Laravel の artisan command で作成してください。1 migration file では 1 つの `Schema::create` のみを扱い、複数 table を同一 migration file で作成しないでください。
migration では master data や初期 data の投入を行わないでください。`DB` Facade や model を使った data insert / update は Seeder に分離してください。migration から seederを呼ぶことは許可されます。
contract test は `tests/Feature/Contract` に配置し、Spectator の validation を使用して request / response が OpenAPI と一致することを検証してください。stub 生成後は `markTestIncomplete` のまま残さず、仕様に沿って実行可能な test にしてください。
OpenAPI schema は Laravel validation と一致させてください。特に `exists:*` を使う master data 参照項目、UUID path parameter、`additionalProperties: false`、`minLength` / `pattern`、`integer` の上限値などは contract test failure の原因になりやすいため、API 実装側の rule とズレたままにしないでください。
UUID の path parameter を受ける API は、FormRequest の validation だけに頼らず、`Route::pattern()` で UUID 形式を route level でも制約してください。path parameter の形式不正は 422 ではなく route 不一致による 404 として扱うことを基本としてください。
Claude の skill 利用で `.claude/skills` 以外の探索パスを追加できそうな場合は、その方法を最優先で検討してください。ただし `.claude` 配下の設定変更や `.claude/skills` への symlink / copy 作成は既存環境と干渉する可能性があるため、実施前に必ず user へ追加可否を確認してください。確認時は「Claude の追加探索パス設定を使えそうです。`.agents/skills` を参照対象に追加しますか？」という趣旨で明示的に意思確認を取ってください。
API の実装を追加・変更した場合は、正常系だけでなく validation error、認証・認可 error、境界値、存在しない resource などの regression test を追加してください。
N+1 query を避けるため、relation を利用する一覧取得では eager loading の必要性を確認してください。Query Detector や Laravel の lazy loading prevention で検知される実装は修正してください。
品質確認として、実装後は必ず `composer arch` を実行してください。加えて、原則 `composer lint` と `php artisan test` を実行してください。新規追加・変更したテストは必ず実行し、失敗したまま完了しないでください。OpenAPI や API route を変更した場合は `composer spectator:validate` と `composer spectator:routes` も実行してください。実行時間が長時間に渡ることが予想される場合にはユーザーに実行するかどうかを次の文言で確認してください。「品質確認コマンドの実行時間が長時間に渡る可能性があります。現在はテストが完了していない危険なコードです。この危険なコードを commit することは避け、テスト範囲などを制御した上で、手動でテスト・品質管理を行ったのち、commit を行なってください。」
mutation test で escaped mutant が出た場合は、false positive か test 不足かを判断し、test 不足であれば仕様を表す test を追加してください。
Enumクラスのそれぞれのcaseは大文字で設定し、単語の切れ目はアンダーバーで表現する。(例：EXAMPLE_CASE)
