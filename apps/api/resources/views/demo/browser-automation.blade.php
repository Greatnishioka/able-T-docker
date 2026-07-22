<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ブラウザ自動化 Demo</title>
    <style>
        :root {
            --bg: #f7f9fa;
            --surface: #ffffff;
            --panel: #f1f5f7;
            --line: #d8e0e5;
            --line-dark: #b8c4cc;
            --text: #17212b;
            --muted: #6a7a86;
            --blue: #5eb6e9;
            --cyan: #65cbd6;
            --yellow: #f4d95c;
            --red: #ef6b68;
            --green: #1f7a4d;
            --shadow: 0 12px 30px rgba(23, 33, 43, .08);
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            background: var(--bg);
            color: var(--text);
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            font-size: 14px;
            line-height: 1.5;
        }

        button, input, select { font: inherit; }

        button {
            border: 0;
            cursor: pointer;
            font-weight: 700;
        }

        .builder {
            display: grid;
            grid-template-columns: 308px minmax(560px, 1fr) minmax(420px, 36vw);
            min-height: 100vh;
        }

        .action-pane {
            display: grid;
            grid-template-rows: 74px minmax(0, 1fr);
            border-right: 2px solid #222;
            background: var(--surface);
            min-height: 100vh;
        }

        .action-title {
            display: grid;
            place-items: center;
            border-bottom: 1px solid var(--line);
            font-size: 17px;
            font-weight: 800;
        }

        .action-scroll {
            overflow: auto;
            padding: 18px;
            background: linear-gradient(90deg, #f3f6f7, #fff);
        }

        .action-card {
            display: grid;
            gap: 0;
            width: 100%;
            overflow: hidden;
            border: 1px solid var(--line);
            border-radius: 9px;
            background: var(--surface);
            box-shadow: var(--shadow);
            color: var(--text);
            text-align: left;
            margin-bottom: 18px;
            padding: 0;
        }

        .action-card strong {
            display: block;
            border-bottom: 1px solid var(--line);
            padding: 13px 16px;
            text-align: center;
        }

        .action-card span {
            display: block;
            min-height: 92px;
            padding: 16px 18px;
            color: var(--text);
            font-size: 13px;
        }

        .action-card:hover {
            border-color: var(--blue);
            box-shadow: 0 12px 30px rgba(94, 182, 233, .18);
        }

        .main-pane {
            display: grid;
            grid-template-rows: 92px minmax(0, 1fr);
            min-width: 0;
            background: #fbfcfd;
        }

        .flow-header {
            display: grid;
            align-items: center;
            padding: 18px 48px 12px;
        }

        .flow-toolbar {
            display: grid;
            grid-template-columns: 230px minmax(0, 1fr) auto;
            align-items: center;
            gap: 18px;
            max-width: 900px;
            min-height: 54px;
            border: 2px solid var(--line-dark);
            border-radius: 999px;
            background: var(--surface);
            padding: 10px 18px;
        }

        .run-controls {
            display: flex;
            justify-content: center;
            gap: 12px;
            border-radius: 999px;
            background: #f9fbfc;
            padding: 7px 10px;
        }

        .control-button {
            display: grid;
            place-items: center;
            width: 20px;
            height: 20px;
            border-radius: 999px;
            color: #fff;
            font-size: 11px;
            line-height: 1;
        }

        .control-button.pause { background: var(--yellow); }
        .control-button.play { background: var(--cyan); }
        .control-button.stop { background: var(--red); }

        .flow-name {
            width: 100%;
            border: 0;
            color: var(--text);
            font-size: 18px;
            font-weight: 800;
            outline: none;
            padding: 4px 0;
        }

        .back-button {
            border-radius: 999px;
            background: #e7edf1;
            color: var(--muted);
            padding: 8px 12px;
            white-space: nowrap;
        }

        .flow-canvas {
            overflow: auto;
            padding: 8px 54px 48px;
        }

        .flow-stack {
            display: grid;
            gap: 20px;
            max-width: 900px;
        }

        .flow-card {
            display: grid;
            grid-template-columns: 28px minmax(0, 1fr);
            gap: 12px;
            align-items: center;
            border: 1px solid #dceff2;
            border-radius: 18px;
            background: #f7feff;
            box-shadow: 0 10px 24px rgba(83, 174, 184, .12);
            padding: 12px 12px 12px 16px;
        }

        .drag-handle {
            color: #b7d8df;
            font-size: 24px;
            font-weight: 900;
            text-align: center;
            user-select: none;
        }

        .flow-inner {
            overflow: hidden;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: var(--surface);
        }

        .flow-card-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            border-bottom: 1px solid var(--line);
            color: var(--muted);
            font-size: 18px;
            font-weight: 700;
            padding: 12px 22px;
        }

        .flow-card-body {
            padding: 14px 22px;
        }

        .flow-card-body input, .flow-card-body select {
            min-height: 34px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: #fff;
            padding: 7px 9px;
        }

        .inline-field {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .inline-field a {
            color: var(--blue);
            font-weight: 700;
        }

        .remove-button {
            border-radius: 999px;
            background: #edf2f5;
            color: var(--muted);
            padding: 5px 9px;
        }

        .right-pane {
            display: grid;
            grid-template-rows: 42vh minmax(0, 1fr);
            border-left: 2px solid #bfc6cb;
            background: var(--surface);
            min-height: 100vh;
        }

        .screenshot-area, .result-area {
            display: grid;
            place-items: center;
            padding: 28px;
            text-align: center;
        }

        .screenshot-area {
            border-bottom: 2px solid #bfc6cb;
        }

        .screen-placeholder {
            display: grid;
            gap: 16px;
            place-items: center;
            width: min(560px, 100%);
        }

        .browser-shot {
            width: min(560px, 100%);
            overflow: hidden;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: #fff;
            box-shadow: var(--shadow);
            text-align: left;
        }

        .browser-bar {
            display: grid;
            grid-template-columns: auto minmax(0, 1fr);
            gap: 10px;
            align-items: center;
            border-bottom: 1px solid var(--line);
            background: var(--panel);
            padding: 10px;
        }

        .dots {
            display: flex;
            gap: 5px;
        }

        .dot {
            width: 10px;
            height: 10px;
            border-radius: 999px;
            background: #b8c4ce;
        }

        .address {
            overflow: hidden;
            border: 1px solid var(--line);
            border-radius: 999px;
            background: #fff;
            color: var(--muted);
            padding: 6px 10px;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .product-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
            padding: 12px;
        }

        .product {
            display: grid;
            gap: 7px;
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 10px;
        }

        .product.highlight {
            border-color: var(--blue);
            box-shadow: 0 0 0 3px rgba(94, 182, 233, .16);
        }

        .thumb {
            height: 52px;
            border-radius: 7px;
            background: linear-gradient(135deg, #e8f3f6, #c8dbe3);
        }

        .result-table {
            width: min(560px, 100%);
            border-collapse: collapse;
            text-align: left;
        }

        .result-table th, .result-table td {
            border-bottom: 1px solid var(--line);
            padding: 10px;
        }

        .result-table th {
            color: var(--muted);
            font-size: 12px;
        }

        .status-pill {
            display: inline-flex;
            border-radius: 999px;
            background: #e8f3f6;
            color: #0f536b;
            font-size: 12px;
            font-weight: 800;
            padding: 4px 10px;
        }

        @media (max-width: 1180px) {
            .builder {
                grid-template-columns: 280px minmax(0, 1fr);
            }

            .right-pane {
                grid-column: 1 / -1;
                grid-template-rows: auto auto;
                border-left: 0;
                border-top: 2px solid #bfc6cb;
                min-height: auto;
            }
        }

        @media (max-width: 760px) {
            .builder {
                grid-template-columns: 1fr;
            }

            .action-pane {
                min-height: auto;
                border-right: 0;
                border-bottom: 2px solid #222;
            }

            .flow-header, .flow-canvas {
                padding-left: 16px;
                padding-right: 16px;
            }

            .flow-toolbar {
                grid-template-columns: 1fr;
                border-radius: 18px;
            }

            .product-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
<div class="builder">
    <aside class="action-pane">
        <div class="action-title">アクション一覧</div>
        <div class="action-scroll" id="actionList"></div>
    </aside>

    <main class="main-pane">
        <header class="flow-header">
            <div class="flow-toolbar">
                <div class="run-controls">
                    <button class="control-button pause" id="pauseButton" type="button" title="pause">Ⅱ</button>
                    <button class="control-button play" id="runButton" type="button" title="run">▶</button>
                    <button class="control-button stop" id="stopButton" type="button" title="stop">■</button>
                </div>
                <input class="flow-name" id="flowName" value="名称未設定フロー">
                <button class="back-button" id="backButton" type="button">/demo に戻る</button>
            </div>
        </header>

        <section class="flow-canvas">
            <div class="flow-stack" id="flowStack"></div>
        </section>
    </main>

    <aside class="right-pane">
        <section class="screenshot-area">
            <div class="screen-placeholder" id="screenPanel">
                <strong>ここにUIのスクリーンショットを載せる</strong>
                <span class="status-pill">未実行</span>
            </div>
        </section>
        <section class="result-area">
            <div class="screen-placeholder" id="resultPanel">
                <strong>取得した情報を表示する。</strong>
                <span class="status-pill">テスト実行待ち</span>
            </div>
        </section>
    </aside>
</div>

<script>
    const actionTemplates = [
        {
            type: 'click',
            title: 'Web要素をクリック',
            description: 'セレクタを使用して Webサイトの要素をクリックします。',
            body: '<span><a href="#">button.search</a> をクリック。</span>',
        },
        {
            type: 'goto',
            title: 'Webページに移動',
            description: 'URLを使用して特定の Webページに移動します。',
            body: '<span><a href="#">https://example.com/products</a> に移動。</span>',
        },
        {
            type: 'input',
            title: 'Webフォームに入力',
            description: '検索欄やログインフォームへ値を入力します。',
            body: '<span><a href="#">input[name="q"]</a> に <input value="desk" style="width:120px"> を入力。</span>',
        },
        {
            type: 'wait',
            title: '表示されるまで待機',
            description: '指定した要素の表示または通信完了を待機します。',
            body: '<span><a href="#">.product-card</a> が表示されるまで待機。</span>',
        },
        {
            type: 'extract',
            title: 'Web要素を取得',
            description: 'テキスト、属性値、要素一覧を変数へ取得します。',
            body: '<span><a href="#">.product-card</a> から 商品名 / 価格 / 在庫 を取得。</span>',
        },
        {
            type: 'loop',
            title: 'Loop',
            description: '取得した要素一覧またはページネーションを繰り返します。',
            body: '<span><a href="#">products[]</a> を 1 件ずつ処理。</span>',
        },
    ];

    const flowSteps = [
        {...actionTemplates[1]},
        {...actionTemplates[3]},
        {...actionTemplates[4]},
    ];

    const rows = [
        {name: 'Alpha Chair', price: '12,800', stock: '在庫あり'},
        {name: 'Beta Desk', price: '34,200', stock: '残りわずか'},
        {name: 'Gamma Lamp', price: '6,800', stock: '在庫あり'},
    ];

    const $ = (id) => document.getElementById(id);
    const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

    function renderActionList() {
        $('actionList').innerHTML = actionTemplates.map((action, index) => `
            <button class="action-card" type="button" data-action="${index}">
                <strong>${action.title}</strong>
                <span>${action.description}</span>
            </button>
        `).join('');
        document.querySelectorAll('[data-action]').forEach((button) => {
            button.addEventListener('click', () => {
                flowSteps.push({...actionTemplates[Number(button.dataset.action)]});
                renderFlow();
            });
        });
    }

    function renderFlow(activeIndex = -1) {
        $('flowStack').innerHTML = flowSteps.map((step, index) => `
            <article class="flow-card" style="${index === activeIndex ? 'outline:3px solid rgba(94,182,233,.25)' : ''}">
                <div class="drag-handle">⠿</div>
                <div class="flow-inner">
                    <div class="flow-card-title">
                        <span>${step.title}</span>
                        <button class="remove-button" type="button" data-remove="${index}">削除</button>
                    </div>
                    <div class="flow-card-body">
                        <div class="inline-field">${step.body}</div>
                    </div>
                </div>
            </article>
        `).join('');
        document.querySelectorAll('[data-remove]').forEach((button) => {
            button.addEventListener('click', () => {
                flowSteps.splice(Number(button.dataset.remove), 1);
                renderFlow();
            });
        });
    }

    function renderScreenshot(running = false) {
        $('screenPanel').innerHTML = `
            <div class="browser-shot">
                <div class="browser-bar">
                    <div class="dots"><span class="dot"></span><span class="dot"></span><span class="dot"></span></div>
                    <div class="address">https://example.com/products</div>
                </div>
                <div class="product-grid">
                    ${rows.map((row) => `
                        <div class="product ${running ? 'highlight' : ''}">
                            <div class="thumb"></div>
                            <strong>${row.name}</strong>
                            <span>${row.price}</span>
                            <span class="status-pill">${row.stock}</span>
                        </div>
                    `).join('')}
                </div>
            </div>
            <span class="status-pill">${running ? 'セレクタ検出中' : 'スクリーンショット'}</span>
        `;
    }

    function renderResults() {
        $('resultPanel').innerHTML = `
            <table class="result-table">
                <thead><tr><th>商品名</th><th>価格</th><th>在庫</th></tr></thead>
                <tbody>
                    ${rows.map((row) => `<tr><td>${row.name}</td><td>${row.price}</td><td>${row.stock}</td></tr>`).join('')}
                </tbody>
            </table>
            <span class="status-pill">3 件取得 / DB保存なし</span>
        `;
    }

    async function runFlow() {
        $('runButton').disabled = true;
        $('resultPanel').innerHTML = '<strong>取得した情報を表示する。</strong><span class="status-pill">実行中</span>';
        for (let i = 0; i < flowSteps.length; i += 1) {
            renderFlow(i);
            renderScreenshot(i >= 1);
            await wait(520);
        }
        renderFlow();
        renderScreenshot(false);
        renderResults();
        $('runButton').disabled = false;
    }

    $('backButton').addEventListener('click', () => {
        window.location.href = '/demo';
    });
    $('runButton').addEventListener('click', runFlow);
    $('pauseButton').addEventListener('click', () => {
        $('resultPanel').innerHTML = '<strong>一時停止中</strong><span class="status-pill">pause</span>';
    });
    $('stopButton').addEventListener('click', () => {
        renderFlow();
        $('screenPanel').innerHTML = '<strong>ここにUIのスクリーンショットを載せる</strong><span class="status-pill">停止</span>';
        $('resultPanel').innerHTML = '<strong>取得した情報を表示する。</strong><span class="status-pill">停止</span>';
        $('runButton').disabled = false;
    });

    renderActionList();
    renderFlow();
</script>
</body>
</html>
