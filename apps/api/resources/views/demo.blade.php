<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>able-T Demo</title>
    <style>
        :root {
            --bg: #f4f6f8;
            --surface: #ffffff;
            --subtle: #eef2f5;
            --line: #d8e0e7;
            --text: #15202b;
            --muted: #667583;
            --blue: #176b87;
            --blue-dark: #0f536b;
            --green: #1f7a4d;
            --red: #b42318;
            --amber: #8a5b05;
            --shadow: 0 14px 34px rgba(21, 32, 43, .08);
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: var(--bg);
            color: var(--text);
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            font-size: 14px;
            line-height: 1.5;
        }

        button, input, textarea, select {
            font: inherit;
        }

        button {
            min-height: 38px;
            border: 0;
            border-radius: 7px;
            background: var(--blue);
            color: #fff;
            cursor: pointer;
            font-weight: 700;
            padding: 8px 12px;
        }

        button:hover {
            background: var(--blue-dark);
        }

        button:disabled {
            cursor: not-allowed;
            opacity: .55;
        }

        button.secondary {
            background: #e5ebf0;
            color: var(--text);
        }

        button.secondary:hover {
            background: #d6e0e8;
        }

        button.danger {
            background: var(--red);
        }

        button.ghost {
            background: transparent;
            color: var(--muted);
            min-height: 32px;
            padding: 5px 8px;
        }

        input, textarea, select {
            width: 100%;
            min-height: 38px;
            border: 1px solid var(--line);
            border-radius: 7px;
            background: #fff;
            color: var(--text);
            padding: 8px 10px;
        }

        textarea {
            min-height: 88px;
            resize: vertical;
        }

        label {
            display: grid;
            gap: 5px;
            color: var(--muted);
            font-size: 12px;
            font-weight: 700;
        }

        .shell {
            display: grid;
            grid-template-columns: 280px minmax(0, 1fr);
            min-height: 100vh;
        }

        .sidebar {
            display: flex;
            flex-direction: column;
            gap: 18px;
            border-right: 1px solid var(--line);
            background: var(--surface);
            padding: 18px;
        }

        .main {
            display: grid;
            grid-template-rows: auto auto minmax(0, 1fr);
            min-width: 0;
            padding: 22px;
        }

        .brand {
            display: grid;
            gap: 3px;
        }

        .brand h1 {
            margin: 0;
            font-size: 22px;
            line-height: 1.15;
        }

        .brand p, .empty p, .muted {
            margin: 0;
            color: var(--muted);
        }

        .toolbar, .page-head, .row {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .page-head {
            justify-content: space-between;
            margin-bottom: 18px;
        }

        .page-title {
            min-width: 0;
        }

        .page-title h2 {
            margin: 0;
            font-size: 24px;
            line-height: 1.2;
        }

        .page-title p {
            margin: 4px 0 0;
            color: var(--muted);
            overflow-wrap: anywhere;
        }

        .userbar {
            display: grid;
            gap: 8px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: var(--subtle);
            padding: 12px;
        }

        .userbar strong {
            overflow-wrap: anywhere;
        }

        .table-list {
            display: grid;
            gap: 8px;
            overflow: auto;
        }

        .table-button {
            display: grid;
            gap: 4px;
            width: 100%;
            min-height: auto;
            border: 1px solid var(--line);
            background: #fff;
            color: var(--text);
            padding: 10px;
            text-align: left;
        }

        .table-button:hover, .table-button.active {
            border-color: var(--blue);
            background: #eef8fb;
        }

        .table-button span {
            color: var(--muted);
            font-size: 12px;
            font-weight: 500;
            overflow-wrap: anywhere;
        }

        .notice {
            border: 1px solid #c7dfd2;
            border-radius: 8px;
            background: #edf8f1;
            color: var(--green);
            padding: 10px 12px;
        }

        .notice.error {
            border-color: #f1b9b2;
            background: #fdecea;
            color: var(--red);
        }

        .metric-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 18px;
        }

        .metric {
            border: 1px solid var(--line);
            border-radius: 8px;
            background: var(--surface);
            padding: 14px;
        }

        .metric span {
            color: var(--muted);
            font-size: 12px;
            font-weight: 700;
        }

        .metric strong {
            display: block;
            margin-top: 4px;
            font-size: 24px;
        }

        .data-panel {
            min-height: 0;
            overflow: hidden;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: var(--surface);
        }

        .data-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            border-bottom: 1px solid var(--line);
            background: #fbfcfd;
            padding: 12px;
        }

        .search {
            max-width: 340px;
        }

        .table-wrap {
            overflow: auto;
            max-height: calc(100vh - 280px);
        }

        table {
            width: 100%;
            min-width: 720px;
            border-collapse: collapse;
        }

        th, td {
            border-bottom: 1px solid var(--line);
            padding: 11px 12px;
            text-align: left;
            vertical-align: top;
        }

        th {
            position: sticky;
            top: 0;
            z-index: 1;
            background: var(--subtle);
            color: var(--muted);
            font-size: 12px;
        }

        td {
            overflow-wrap: anywhere;
        }

        .actions-cell {
            width: 1%;
            white-space: nowrap;
        }

        .actions-cell .row {
            flex-wrap: nowrap;
        }

        .pill {
            display: inline-flex;
            align-items: center;
            min-height: 26px;
            border-radius: 999px;
            background: #e8f3f6;
            color: var(--blue-dark);
            font-size: 12px;
            font-weight: 800;
            padding: 3px 9px;
        }

        .pill.boolean {
            background: #edf8f1;
            color: var(--green);
        }

        .pill.empty {
            background: #f3f0ea;
            color: var(--amber);
        }

        .empty {
            display: grid;
            place-items: center;
            min-height: 240px;
            padding: 28px;
            text-align: center;
        }

        .empty h3 {
            margin: 0 0 6px;
            font-size: 18px;
        }

        .modal-backdrop {
            position: fixed;
            inset: 0;
            display: none;
            place-items: center;
            background: rgba(15, 23, 31, .42);
            padding: 18px;
            z-index: 20;
        }

        .modal-backdrop.open {
            display: grid;
        }

        .modal {
            width: min(620px, 100%);
            max-height: 90vh;
            overflow: auto;
            border-radius: 8px;
            background: var(--surface);
            box-shadow: var(--shadow);
        }

        .modal header, .modal footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 16px;
        }

        .modal header {
            border-bottom: 1px solid var(--line);
        }

        .modal footer {
            border-top: 1px solid var(--line);
        }

        .modal h3 {
            margin: 0;
            font-size: 18px;
        }

        .modal-body {
            display: grid;
            gap: 14px;
            padding: 16px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .login {
            display: grid;
            place-items: center;
            min-height: 100vh;
            padding: 18px;
        }

        .login-panel {
            width: min(420px, 100%);
            border: 1px solid var(--line);
            border-radius: 8px;
            background: var(--surface);
            box-shadow: var(--shadow);
            padding: 22px;
        }

        .login-panel h1 {
            margin: 0;
            font-size: 25px;
        }

        .login-panel p {
            margin: 6px 0 18px;
            color: var(--muted);
        }

        .hidden {
            display: none !important;
        }

        @media (max-width: 980px) {
            .shell {
                grid-template-columns: 1fr;
            }

            .sidebar {
                border-right: 0;
                border-bottom: 1px solid var(--line);
            }

            .metric-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 640px) {
            .main, .sidebar {
                padding: 14px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .data-toolbar {
                align-items: stretch;
                flex-direction: column;
            }

            .search {
                max-width: none;
            }
        }
    </style>
</head>
<body>
<div id="loginView" class="login hidden">
    <section class="login-panel">
        <h1>able-T Demo</h1>
        <p>カスタムテーブル API を使った簡易データ管理画面です。</p>
        <div class="modal-body" style="padding:0">
            <label>メール
                <input id="loginEmail" type="email" value="test@example.com" autocomplete="email">
            </label>
            <label>パスワード
                <input id="loginPassword" type="password" value="password" autocomplete="current-password">
            </label>
            <button id="loginButton">ログイン</button>
            <button id="registerButton" class="secondary">この内容でユーザー登録</button>
            <p id="loginMessage" class="muted">初期ユーザーは test@example.com / password です。</p>
        </div>
    </section>
</div>

<div id="appView" class="shell hidden">
    <aside class="sidebar">
        <div class="brand">
            <h1>able-T</h1>
            <p>Flexible customer records</p>
        </div>

        <div class="userbar">
            <span class="muted">ログイン中</span>
            <strong id="currentUser">-</strong>
            <div class="row">
                <button id="refreshButton" class="secondary">更新</button>
                <button id="logoutButton" class="ghost">ログアウト</button>
            </div>
            <div class="row">
                <button id="resendVerifyButton" class="ghost">確認メール再送</button>
                <span id="healthStatus" class="muted" style="margin-left:auto">API: -</span>
            </div>
        </div>

        <div class="toolbar">
            <strong style="margin-right:auto">テーブル</strong>
            <button id="openTableModalButton" class="secondary">追加</button>
        </div>
        <div id="tableList" class="table-list"></div>
    </aside>

    <main class="main">
        <div class="page-head">
            <div class="page-title">
                <h2 id="tableTitle">テーブルを選択</h2>
                <p id="tableDescription">左の一覧からテーブルを選ぶか、新しく作成してください。</p>
            </div>
            <div class="toolbar">
                <button id="openTableEditButton" class="secondary">テーブル編集</button>
                <button id="openColumnModalButton" class="secondary">項目追加</button>
                <button id="openColumnsManageButton" class="secondary">項目管理</button>
                <button id="openRecordModalButton">レコード追加</button>
                <button id="openMembersButton" class="secondary">共有</button>
                <button id="openBrowserAutomationDemoButton" class="secondary">ブラウザ自動化デモ</button>
                <button id="deleteTableButton" class="danger">削除</button>
            </div>
        </div>

        <div class="metric-grid">
            <div class="metric"><span>テーブル数</span><strong id="tableCount">0</strong></div>
            <div class="metric"><span>項目数</span><strong id="columnCount">0</strong></div>
            <div class="metric"><span>レコード数</span><strong id="recordCount">0</strong></div>
        </div>

        <section class="data-panel">
            <div class="data-toolbar">
                <div>
                    <strong>レコード</strong>
                    <p class="muted" style="margin:2px 0 0">選択中のテーブルに保存されているデータ</p>
                </div>
                <div class="row">
                    <input id="searchInput" class="search" placeholder="表示中のレコードを絞り込み">
                    <button id="apiSearchButton" class="secondary">API検索</button>
                    <button id="apiSearchResetButton" class="ghost hidden">解除</button>
                </div>
            </div>
            <div id="emptyState" class="empty">
                <div>
                    <h3>データがありません</h3>
                    <p>テーブルと項目を作成してから、レコードを追加してください。</p>
                </div>
            </div>
            <div id="recordsWrap" class="table-wrap hidden">
                <table>
                    <thead id="recordsHead"></thead>
                    <tbody id="recordsBody"></tbody>
                </table>
            </div>
        </section>

    </main>
</div>

<div id="tableModal" class="modal-backdrop">
    <section class="modal">
        <header>
            <h3>テーブル作成</h3>
            <button class="ghost" data-close-modal>閉じる</button>
        </header>
        <div class="modal-body">
            <label>テーブル名
                <input id="tableName" value="顧客リスト">
            </label>
            <label>説明
                <textarea id="tableDesc">営業チームが利用する顧客情報</textarea>
            </label>
        </div>
        <footer>
            <span class="muted">作成後、自動で選択します。</span>
            <button id="createTableButton">作成</button>
        </footer>
    </section>
</div>

<div id="columnModal" class="modal-backdrop">
    <section class="modal">
        <header>
            <h3>項目追加</h3>
            <button class="ghost" data-close-modal>閉じる</button>
        </header>
        <div class="modal-body">
            <div class="form-grid">
                <label>項目名
                    <input id="columnName" value="会社名">
                </label>
                <label>型
                    <select id="columnType">
                        <option value="text">テキスト</option>
                        <option value="number">数値</option>
                        <option value="boolean">真偽値</option>
                        <option value="date">日付</option>
                        <option value="select">選択肢</option>
                    </select>
                </label>
                <label>初期値
                    <input id="columnDefault" placeholder="任意">
                </label>
                <label>並び順
                    <input id="columnSort" type="number" min="0" value="0">
                </label>
            </div>
            <label>
                <span><input id="columnRequired" type="checkbox" style="width:auto; min-height:auto"> 必須項目にする</span>
            </label>
            <label id="optionsLabel">選択肢
                <textarea id="columnOptions">見込み
契約中
失注</textarea>
            </label>
        </div>
        <footer>
            <span class="muted">選択肢は 1 行 1 件で入力します。</span>
            <button id="createColumnButton">追加</button>
        </footer>
    </section>
</div>

<div id="recordModal" class="modal-backdrop">
    <section class="modal">
        <header>
            <h3 id="recordModalTitle">レコード追加</h3>
            <button class="ghost" data-close-modal>閉じる</button>
        </header>
        <div id="recordFields" class="modal-body"></div>
        <footer>
            <span id="recordModalHelp" class="muted">入力した値を選択中のテーブルに保存します。</span>
            <button id="saveRecordButton">保存</button>
        </footer>
    </section>
</div>

<div id="tableEditModal" class="modal-backdrop">
    <section class="modal">
        <header>
            <h3>テーブル編集</h3>
            <button class="ghost" data-close-modal>閉じる</button>
        </header>
        <div class="modal-body">
            <label>テーブル名
                <input id="tableEditName">
            </label>
            <label>説明
                <textarea id="tableEditDesc"></textarea>
            </label>
        </div>
        <footer>
            <span class="muted">GET で取得した内容を PATCH で更新します。</span>
            <button id="saveTableEditButton">更新</button>
        </footer>
    </section>
</div>

<div id="columnsModal" class="modal-backdrop">
    <section class="modal">
        <header>
            <h3>項目管理</h3>
            <button class="ghost" data-close-modal>閉じる</button>
        </header>
        <div id="columnsManageList" class="modal-body"></div>
        <footer>
            <span class="muted">各項目を GET / PATCH / DELETE で操作します。</span>
            <button class="secondary" data-close-modal>閉じる</button>
        </footer>
    </section>
</div>

<div id="columnEditModal" class="modal-backdrop">
    <section class="modal">
        <header>
            <h3>項目編集</h3>
            <button class="ghost" data-close-modal>閉じる</button>
        </header>
        <div class="modal-body">
            <div class="form-grid">
                <label>項目名
                    <input id="columnEditName">
                </label>
                <label>型
                    <input id="columnEditType" disabled>
                </label>
                <label>初期値
                    <input id="columnEditDefault" placeholder="任意">
                </label>
                <label>並び順
                    <input id="columnEditSort" type="number" min="0" value="0">
                </label>
            </div>
            <label>
                <span><input id="columnEditRequired" type="checkbox" style="width:auto; min-height:auto"> 必須項目にする</span>
            </label>
        </div>
        <footer>
            <span class="muted">型は変更しません。</span>
            <button id="saveColumnEditButton">更新</button>
        </footer>
    </section>
</div>

<div id="membersModal" class="modal-backdrop">
    <section class="modal">
        <header>
            <h3>テーブル共有</h3>
            <button class="ghost" data-close-modal>閉じる</button>
        </header>
        <div class="modal-body">
            <div id="membersList"></div>
            <div class="form-grid">
                <label>共有先 user_uuid
                    <input id="memberUuidInput" placeholder="019a0367-43e2-73dd-bd68-9cb1d2efea70">
                </label>
                <label>権限
                    <select id="memberRoleSelect">
                        <option value="viewer">viewer</option>
                        <option value="editor">editor</option>
                        <option value="owner">owner</option>
                    </select>
                </label>
            </div>
        </div>
        <footer>
            <span class="muted">user_uuid と権限を指定して共有します。</span>
            <button id="addMemberButton">共有 / 更新</button>
        </footer>
    </section>
</div>

<div id="cellEditModal" class="modal-backdrop">
    <section class="modal">
        <header>
            <h3>セル更新</h3>
            <button class="ghost" data-close-modal>閉じる</button>
        </header>
        <div class="modal-body">
            <label id="cellEditLabel">値
                <div id="cellEditField"></div>
            </label>
        </div>
        <footer>
            <span class="muted">対象セルのみを PATCH で更新します。</span>
            <button id="saveCellButton">更新</button>
        </footer>
    </section>
</div>

<div id="toast" class="notice hidden" style="position:fixed; right:18px; bottom:18px; z-index:30"></div>

<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const state = {
        user: null,
        tables: [],
        selectedTableUuid: null,
        columns: [],
        rows: [],
        query: '',
        editingRowUuid: null,
        columnTypes: [],
        members: [],
        editingColumnUuid: null,
        editingCell: null,
        serverSearched: false,
    };

    const $ = (id) => document.getElementById(id);

    async function api(path, options = {}) {
        const response = await fetch(path, {
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                ...(options.headers || {}),
            },
            ...options,
        });
        const text = await response.text();
        const data = text ? JSON.parse(text) : {};
        if (!response.ok) {
            throw new Error(data.message || '処理に失敗しました。');
        }
        return data;
    }

    function notify(message, error = false) {
        const toast = $('toast');
        toast.textContent = message;
        toast.classList.toggle('error', error);
        toast.classList.remove('hidden');
        clearTimeout(notify.timer);
        notify.timer = setTimeout(() => toast.classList.add('hidden'), 3200);
    }

    function selectedTable() {
        return state.tables.find((table) => table.table_uuid === state.selectedTableUuid) || null;
    }

    function showApp(isAuthed) {
        $('loginView').classList.toggle('hidden', isAuthed);
        $('appView').classList.toggle('hidden', !isAuthed);
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, (char) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;',
        }[char]));
    }

    function formatCell(value, column) {
        if (value === null || value === undefined || value === '') {
            return '<span class="pill empty">未入力</span>';
        }
        if (column?.type === 'boolean') {
            return `<span class="pill boolean">${value ? 'はい' : 'いいえ'}</span>`;
        }
        if (column?.type === 'select') {
            const option = column.options?.find((item) => item.option_uuid === value);
            return `<span class="pill">${escapeHtml(option?.label || value)}</span>`;
        }
        return escapeHtml(value);
    }

    function openModal(id) {
        $(id).classList.add('open');
    }

    function closeModals() {
        document.querySelectorAll('.modal-backdrop').forEach((modal) => modal.classList.remove('open'));
    }

    async function run(action) {
        try {
            await action();
        } catch (error) {
            notify(error.message, true);
        }
    }

    async function refreshUser() {
        try {
            const data = await api('/api/user', {method: 'GET'});
            state.user = data.data?.user || null;
            $('currentUser').textContent = state.user?.email || '-';
            showApp(true);
        } catch {
            state.user = null;
            showApp(false);
        }
    }

    async function refreshAll() {
        state.serverSearched = false;
        $('apiSearchResetButton').classList.add('hidden');
        const data = await api('/api/custom-tables', {method: 'GET'});
        state.tables = data.data?.custom_tables || [];
        if (!state.tables.some((table) => table.table_uuid === state.selectedTableUuid)) {
            state.selectedTableUuid = state.tables[0]?.table_uuid || null;
        }
        await refreshTableDetail();
        render();
    }

    async function refreshTableDetail() {
        state.columns = [];
        state.rows = [];
        if (!state.selectedTableUuid) {
            return;
        }

        const [columns, rows] = await Promise.all([
            api(`/api/custom-tables/${state.selectedTableUuid}/columns`, {method: 'GET'}),
            api(`/api/custom-tables/${state.selectedTableUuid}/rows`, {method: 'GET'}),
        ]);
        state.columns = columns.data?.custom_columns || [];
        state.rows = rows.data?.custom_rows || [];
    }

    function render() {
        renderTables();
        renderHeader();
        renderMetrics();
        renderRecords();
        renderRecordForm();
    }

    function renderTables() {
        const list = $('tableList');
        list.innerHTML = '';
        if (state.tables.length === 0) {
            list.innerHTML = '<p class="muted">テーブルはまだありません。</p>';
            return;
        }

        state.tables.forEach((table) => {
            const button = document.createElement('button');
            button.className = `table-button${table.table_uuid === state.selectedTableUuid ? ' active' : ''}`;
            button.innerHTML = `<strong>${escapeHtml(table.name || 'Untitled')}</strong><span>${escapeHtml(table.description || table.table_uuid)}</span>`;
            button.addEventListener('click', () => run(async () => {
                state.selectedTableUuid = table.table_uuid;
                await refreshTableDetail();
                render();
            }));
            list.appendChild(button);
        });
    }

    function renderHeader() {
        const table = selectedTable();
        $('tableTitle').textContent = table?.name || 'テーブルを選択';
        $('tableDescription').textContent = table?.description || '左の一覧からテーブルを選ぶか、新しく作成してください。';
        const disabled = !table;
        $('openTableEditButton').disabled = disabled;
        $('openColumnModalButton').disabled = disabled;
        $('openColumnsManageButton').disabled = disabled || state.columns.length === 0;
        $('openRecordModalButton').disabled = disabled || state.columns.length === 0;
        $('openMembersButton').disabled = disabled;
        $('deleteTableButton').disabled = disabled;
    }

    function renderMetrics() {
        $('tableCount').textContent = state.tables.length;
        $('columnCount').textContent = state.columns.length;
        $('recordCount').textContent = state.rows.length;
    }

    function renderRecords() {
        const wrap = $('recordsWrap');
        const empty = $('emptyState');
        const head = $('recordsHead');
        const body = $('recordsBody');
        const query = state.query.trim().toLowerCase();
        const rows = state.rows.filter((row) => {
            if (!query) return true;
            return Object.values(row.values || {}).some((value) => String(value ?? '').toLowerCase().includes(query));
        });

        if (!state.selectedTableUuid || state.columns.length === 0 || rows.length === 0) {
            wrap.classList.add('hidden');
            empty.classList.remove('hidden');
            empty.querySelector('h3').textContent = !state.selectedTableUuid
                ? 'テーブルを選択してください'
                : state.columns.length === 0
                    ? '項目を追加してください'
                    : '該当するレコードがありません';
            empty.querySelector('p').textContent = !state.selectedTableUuid
                ? '左の一覧からテーブルを選択します。'
                : state.columns.length === 0
                    ? '項目を追加すると、レコードを入力できるようになります。'
                    : '検索条件を変えるか、新しいレコードを追加してください。';
            return;
        }

        empty.classList.add('hidden');
        wrap.classList.remove('hidden');
        head.innerHTML = `<tr>${state.columns.map((column) => `<th>${escapeHtml(column.name)}</th>`).join('')}<th>作成日時</th><th>操作</th></tr>`;
        body.innerHTML = '';
        rows.forEach((row) => {
            const tr = document.createElement('tr');
            state.columns.forEach((column) => {
                const td = document.createElement('td');
                td.innerHTML = formatCell(row.values?.[column.column_uuid], column);
                td.style.cursor = 'pointer';
                td.title = 'クリックでこのセルだけ更新';
                td.addEventListener('click', () => openCellEditor(row, column));
                tr.appendChild(td);
            });
            const createdTd = document.createElement('td');
            createdTd.textContent = row.created_at || '';
            tr.appendChild(createdTd);

            const actions = document.createElement('td');
            actions.className = 'actions-cell';
            const actionRow = document.createElement('div');
            actionRow.className = 'row';
            const editButton = document.createElement('button');
            editButton.className = 'secondary';
            editButton.type = 'button';
            editButton.textContent = '編集';
            editButton.addEventListener('click', () => openRecordEditor(row));
            const deleteButton = document.createElement('button');
            deleteButton.className = 'danger';
            deleteButton.type = 'button';
            deleteButton.textContent = '削除';
            deleteButton.addEventListener('click', () => deleteRecord(row));
            actionRow.appendChild(editButton);
            actionRow.appendChild(deleteButton);
            actions.appendChild(actionRow);
            tr.appendChild(actions);
            body.appendChild(tr);
        });
    }

    function renderRecordForm(row = null) {
        const fields = $('recordFields');
        fields.innerHTML = '';
        if (state.columns.length === 0) {
            fields.innerHTML = '<p class="muted">先に項目を追加してください。</p>';
            return;
        }

        state.columns.forEach((column) => {
            const label = document.createElement('label');
            label.textContent = column.name;
            const input = createInputForColumn(column);
            input.dataset.columnUuid = column.column_uuid;
            input.dataset.columnType = column.type;
            setInputValue(input, column, row?.values?.[column.column_uuid] ?? null);
            label.appendChild(input);
            fields.appendChild(label);
        });
    }

    function createInputForColumn(column) {
        if (column.type === 'boolean') {
            const select = document.createElement('select');
            select.innerHTML = '<option value="">未入力</option><option value="true">はい</option><option value="false">いいえ</option>';
            return select;
        }
        if (column.type === 'select' && column.options?.length) {
            const select = document.createElement('select');
            select.innerHTML = '<option value="">未入力</option>' + column.options
                .map((option) => `<option value="${escapeHtml(option.option_uuid)}">${escapeHtml(option.label)}</option>`)
                .join('');
            return select;
        }
        const input = document.createElement('input');
        input.type = column.type === 'number' ? 'number' : column.type === 'date' ? 'date' : 'text';
        return input;
    }

    function setInputValue(input, column, value) {
        if (value === null || value === undefined) {
            input.value = '';
            return;
        }
        if (column.type === 'boolean') {
            input.value = value ? 'true' : 'false';
            return;
        }
        input.value = String(value);
    }

    function collectRecordValues() {
        const values = {};
        document.querySelectorAll('#recordFields [data-column-uuid]').forEach((input) => {
            let value = input.value;
            if (value === '') {
                values[input.dataset.columnUuid] = null;
                return;
            }
            if (input.dataset.columnType === 'number') {
                value = Number(value);
            }
            if (input.dataset.columnType === 'boolean') {
                value = value === 'true';
            }
            values[input.dataset.columnUuid] = value;
        });
        return values;
    }

    function openRecordCreator() {
        state.editingRowUuid = null;
        $('recordModalTitle').textContent = 'レコード追加';
        $('recordModalHelp').textContent = '入力した値を選択中のテーブルに保存します。';
        $('saveRecordButton').textContent = '保存';
        renderRecordForm();
        openModal('recordModal');
    }

    function openRecordEditor(row) {
        run(async () => {
            const data = await api(`/api/custom-tables/${state.selectedTableUuid}/rows/${row.row_uuid}`, {method: 'GET'});
            const fresh = data.data?.custom_row || row;
            state.editingRowUuid = fresh.row_uuid;
            $('recordModalTitle').textContent = 'レコード編集';
            $('recordModalHelp').textContent = '変更したセルの値を保存します。';
            $('saveRecordButton').textContent = '更新';
            renderRecordForm(fresh);
            openModal('recordModal');
        });
    }

    function columnOptionsFromTextarea() {
        return $('columnOptions').value
            .split('\n')
            .map((line) => line.trim())
            .filter(Boolean)
            .map((label, index) => ({label, value: label, sort_order: index}));
    }

    $('loginButton').addEventListener('click', () => run(async () => {
        await api('/api/login', {
            method: 'POST',
            body: JSON.stringify({
                email: $('loginEmail').value,
                password: $('loginPassword').value,
                remember: true,
            }),
        });
        await refreshUser();
        await loadColumnTypes();
        await refreshAll();
        notify('ログインしました。');
    }));

    $('registerButton').addEventListener('click', () => run(async () => {
        await api('/api/register', {
            method: 'POST',
            body: JSON.stringify({
                name: 'Demo User',
                email: $('loginEmail').value,
                password: $('loginPassword').value,
                password_confirmation: $('loginPassword').value,
            }),
        });
        await refreshUser();
        await loadColumnTypes();
        await refreshAll();
        notify('ユーザーを登録しました。');
    }));

    $('logoutButton').addEventListener('click', () => run(async () => {
        await api('/api/logout', {method: 'POST', body: '{}'});
        state.user = null;
        state.tables = [];
        state.selectedTableUuid = null;
        state.columns = [];
        state.rows = [];
        showApp(false);
        notify('ログアウトしました。');
    }));

    $('refreshButton').addEventListener('click', () => run(async () => {
        await refreshAll();
        notify('更新しました。');
    }));

    $('openTableModalButton').addEventListener('click', () => openModal('tableModal'));
    $('openColumnModalButton').addEventListener('click', () => openModal('columnModal'));
    $('openRecordModalButton').addEventListener('click', openRecordCreator);
    document.querySelectorAll('[data-close-modal]').forEach((button) => button.addEventListener('click', closeModals));
    document.querySelectorAll('.modal-backdrop').forEach((modal) => modal.addEventListener('click', (event) => {
        if (event.target === modal) closeModals();
    }));

    $('searchInput').addEventListener('input', (event) => {
        state.query = event.target.value;
        renderRecords();
    });

    $('columnType').addEventListener('change', () => {
        $('optionsLabel').classList.toggle('hidden', $('columnType').value !== 'select');
    });

    $('createTableButton').addEventListener('click', () => run(async () => {
        const data = await api('/api/custom-tables', {
            method: 'POST',
            body: JSON.stringify({
                name: $('tableName').value,
                description: $('tableDesc').value || null,
            }),
        });
        state.selectedTableUuid = data.data?.custom_table?.table_uuid || null;
        await refreshAll();
        closeModals();
        notify('テーブルを作成しました。');
    }));

    $('deleteTableButton').addEventListener('click', () => run(async () => {
        if (!state.selectedTableUuid) return;
        await api(`/api/custom-tables/${state.selectedTableUuid}`, {method: 'DELETE', body: '{}'});
        state.selectedTableUuid = null;
        await refreshAll();
        notify('テーブルを削除しました。');
    }));

    $('createColumnButton').addEventListener('click', () => run(async () => {
        if (!state.selectedTableUuid) {
            throw new Error('テーブルを選択してください。');
        }
        const type = $('columnType').value;
        const payload = {
            name: $('columnName').value,
            type,
            default_value: $('columnDefault').value || null,
            sort_order: Number($('columnSort').value || 0),
            is_required: $('columnRequired').checked,
        };
        if (type === 'select') {
            payload.options = columnOptionsFromTextarea();
        }
        await api(`/api/custom-tables/${state.selectedTableUuid}/columns`, {
            method: 'POST',
            body: JSON.stringify(payload),
        });
        await refreshAll();
        closeModals();
        notify('項目を追加しました。');
    }));

    $('saveRecordButton').addEventListener('click', () => run(async () => {
        if (!state.selectedTableUuid) {
            throw new Error('テーブルを選択してください。');
        }
        const rowUuid = state.editingRowUuid;
        await api(`/api/custom-tables/${state.selectedTableUuid}/rows${rowUuid ? `/${rowUuid}` : ''}`, {
            method: rowUuid ? 'PATCH' : 'POST',
            body: JSON.stringify({values: collectRecordValues()}),
        });
        state.editingRowUuid = null;
        await refreshAll();
        closeModals();
        notify(rowUuid ? 'レコードを更新しました。' : 'レコードを追加しました。');
    }));

    // --- マスタ / ヘルス / メール認証 ---
    async function loadColumnTypes() {
        try {
            const data = await api('/api/custom-column-types', {method: 'GET'});
            state.columnTypes = data.data?.custom_column_types || [];
        } catch {
            state.columnTypes = [];
        }
        const select = $('columnType');
        if (state.columnTypes.length) {
            const current = select.value;
            select.innerHTML = state.columnTypes
                .map((type) => `<option value="${escapeHtml(type.code)}">${escapeHtml(type.name || type.code)}</option>`)
                .join('');
            if (state.columnTypes.some((type) => type.code === current)) {
                select.value = current;
            }
        }
    }

    async function checkHealth() {
        try {
            await api('/api/health', {method: 'GET'});
            $('healthStatus').textContent = 'API: 正常';
        } catch {
            $('healthStatus').textContent = 'API: 異常';
        }
    }

    $('resendVerifyButton').addEventListener('click', () => run(async () => {
        await api('/api/email/verification-notification', {method: 'POST', body: '{}'});
        notify('確認メールを再送しました（認証済みの場合は送信されません）。');
    }));

    // --- テーブル編集 (GET show / PATCH) ---
    $('openTableEditButton').addEventListener('click', () => run(async () => {
        if (!state.selectedTableUuid) return;
        const data = await api(`/api/custom-tables/${state.selectedTableUuid}`, {method: 'GET'});
        const table = data.data?.custom_table || {};
        $('tableEditName').value = table.name || '';
        $('tableEditDesc').value = table.description || '';
        openModal('tableEditModal');
    }));

    $('saveTableEditButton').addEventListener('click', () => run(async () => {
        if (!state.selectedTableUuid) return;
        await api(`/api/custom-tables/${state.selectedTableUuid}`, {
            method: 'PATCH',
            body: JSON.stringify({
                name: $('tableEditName').value,
                description: $('tableEditDesc').value || null,
            }),
        });
        await refreshAll();
        closeModals();
        notify('テーブルを更新しました。');
    }));

    // --- 項目管理 (GET show / PATCH / DELETE) ---
    function renderColumnsManage() {
        const list = $('columnsManageList');
        list.innerHTML = '';
        if (state.columns.length === 0) {
            list.innerHTML = '<p class="muted">項目がありません。</p>';
            return;
        }
        state.columns.forEach((column) => {
            const row = document.createElement('div');
            row.className = 'row';
            row.style.justifyContent = 'space-between';
            row.innerHTML = `<div><strong>${escapeHtml(column.name)}</strong> <span class="pill">${escapeHtml(column.type)}</span></div>`;
            const actions = document.createElement('div');
            actions.className = 'row';
            const edit = document.createElement('button');
            edit.className = 'secondary';
            edit.textContent = '編集';
            edit.addEventListener('click', () => openColumnEditor(column.column_uuid));
            const del = document.createElement('button');
            del.className = 'danger';
            del.textContent = '削除';
            del.addEventListener('click', () => deleteColumn(column));
            actions.appendChild(edit);
            actions.appendChild(del);
            row.appendChild(actions);
            list.appendChild(row);
        });
    }

    $('openColumnsManageButton').addEventListener('click', () => {
        renderColumnsManage();
        openModal('columnsModal');
    });

    function openColumnEditor(columnUuid) {
        run(async () => {
            const data = await api(`/api/custom-tables/${state.selectedTableUuid}/columns/${columnUuid}`, {method: 'GET'});
            const column = data.data?.custom_column;
            if (!column) return;
            state.editingColumnUuid = column.column_uuid;
            $('columnEditName').value = column.name || '';
            $('columnEditType').value = column.type || '';
            $('columnEditDefault').value = column.default_value || '';
            $('columnEditSort').value = column.sort_order ?? 0;
            $('columnEditRequired').checked = !!column.is_required;
            openModal('columnEditModal');
        });
    }

    $('saveColumnEditButton').addEventListener('click', () => run(async () => {
        if (!state.editingColumnUuid) return;
        await api(`/api/custom-tables/${state.selectedTableUuid}/columns/${state.editingColumnUuid}`, {
            method: 'PATCH',
            body: JSON.stringify({
                name: $('columnEditName').value,
                default_value: $('columnEditDefault').value || null,
                sort_order: Number($('columnEditSort').value || 0),
                is_required: $('columnEditRequired').checked,
            }),
        });
        state.editingColumnUuid = null;
        await refreshAll();
        closeModals();
        notify('項目を更新しました。');
    }));

    function deleteColumn(column) {
        run(async () => {
            await api(`/api/custom-tables/${state.selectedTableUuid}/columns/${column.column_uuid}`, {method: 'DELETE', body: '{}'});
            await refreshAll();
            closeModals();
            notify('項目を削除しました。');
        });
    }

    // --- レコード削除 (DELETE) ---
    function deleteRecord(row) {
        run(async () => {
            await api(`/api/custom-tables/${state.selectedTableUuid}/rows/${row.row_uuid}`, {method: 'DELETE', body: '{}'});
            await refreshAll();
            notify('レコードを削除しました。');
        });
    }

    // --- セル単体更新 (PATCH cells) ---
    function openCellEditor(row, column) {
        state.editingCell = {rowUuid: row.row_uuid, column};
        $('cellEditLabel').childNodes[0].textContent = column.name + ' ';
        const field = $('cellEditField');
        field.innerHTML = '';
        const input = createInputForColumn(column);
        input.id = 'cellEditInput';
        setInputValue(input, column, row.values?.[column.column_uuid] ?? null);
        field.appendChild(input);
        openModal('cellEditModal');
    }

    $('saveCellButton').addEventListener('click', () => run(async () => {
        if (!state.editingCell) return;
        const {rowUuid, column} = state.editingCell;
        const input = $('cellEditInput');
        let value = input.value;
        if (value === '') {
            value = null;
        } else if (column.type === 'number') {
            value = Number(value);
        } else if (column.type === 'boolean') {
            value = value === 'true';
        }
        await api(`/api/custom-tables/${state.selectedTableUuid}/rows/${rowUuid}/cells/${column.column_uuid}`, {
            method: 'PATCH',
            body: JSON.stringify({value}),
        });
        state.editingCell = null;
        await refreshAll();
        closeModals();
        notify('セルを更新しました。');
    }));

    // --- サーバー検索 (POST rows/search) ---
    $('apiSearchButton').addEventListener('click', () => run(async () => {
        if (!state.selectedTableUuid) {
            throw new Error('テーブルを選択してください。');
        }
        const keyword = $('searchInput').value.trim();
        const textColumn = state.columns.find((column) => column.type === 'text');
        const filters = (keyword && textColumn)
            ? [{column_uuid: textColumn.column_uuid, operator: 'contains', value: keyword}]
            : [];
        const data = await api(`/api/custom-tables/${state.selectedTableUuid}/rows/search`, {
            method: 'POST',
            body: JSON.stringify({filters, per_page: 100}),
        });
        state.rows = data.data?.custom_rows || [];
        state.serverSearched = true;
        $('apiSearchResetButton').classList.remove('hidden');
        renderRecords();
        renderMetrics();
        notify(`API検索: ${data.data?.pagination?.total ?? state.rows.length} 件`);
    }));

    $('apiSearchResetButton').addEventListener('click', () => run(async () => {
        state.serverSearched = false;
        $('apiSearchResetButton').classList.add('hidden');
        await refreshTableDetail();
        render();
        notify('検索を解除しました。');
    }));

    // --- 共有 / members (GET / POST / PATCH / DELETE) ---
    function renderMembers() {
        const list = $('membersList');
        list.innerHTML = '';
        if (state.members.length === 0) {
            list.innerHTML = '<p class="muted">共有メンバーがいません。</p>';
            return;
        }
        state.members.forEach((member) => {
            const row = document.createElement('div');
            row.className = 'row';
            row.style.justifyContent = 'space-between';
            const info = document.createElement('div');
            info.innerHTML = `<strong>${escapeHtml(member.role)}</strong><br><span class="muted">${escapeHtml(member.user_uuid)}</span>`;
            const actions = document.createElement('div');
            actions.className = 'row';
            const roleSelect = document.createElement('select');
            roleSelect.style.minWidth = '120px';
            roleSelect.innerHTML = ['viewer', 'editor', 'owner']
                .map((role) => `<option value="${role}"${role === member.role ? ' selected' : ''}>${role}</option>`)
                .join('');
            roleSelect.addEventListener('change', () => setMemberRole(member.user_uuid, roleSelect.value));
            const del = document.createElement('button');
            del.className = 'danger';
            del.textContent = '解除';
            del.addEventListener('click', () => removeMember(member.user_uuid));
            actions.appendChild(roleSelect);
            actions.appendChild(del);
            row.appendChild(info);
            row.appendChild(actions);
            list.appendChild(row);
        });
    }

    async function loadMembers() {
        const data = await api(`/api/custom-tables/${state.selectedTableUuid}/members`, {method: 'GET'});
        state.members = data.data?.custom_table_members || [];
        renderMembers();
    }

    $('openMembersButton').addEventListener('click', () => run(async () => {
        if (!state.selectedTableUuid) return;
        await loadMembers();
        openModal('membersModal');
    }));

    $('addMemberButton').addEventListener('click', () => run(async () => {
        const userUuid = $('memberUuidInput').value.trim();
        if (!userUuid) {
            throw new Error('user_uuid を入力してください。');
        }
        await api(`/api/custom-tables/${state.selectedTableUuid}/members`, {
            method: 'POST',
            body: JSON.stringify({user_uuid: userUuid, role: $('memberRoleSelect').value}),
        });
        $('memberUuidInput').value = '';
        await loadMembers();
        notify('共有を保存しました。');
    }));

    function setMemberRole(userUuid, role) {
        run(async () => {
            await api(`/api/custom-tables/${state.selectedTableUuid}/members`, {
                method: 'PATCH',
                body: JSON.stringify({user_uuid: userUuid, role}),
            });
            await loadMembers();
            notify('権限を更新しました。');
        });
    }

    function removeMember(userUuid) {
        run(async () => {
            await api(`/api/custom-tables/${state.selectedTableUuid}/members/${userUuid}`, {method: 'DELETE', body: '{}'});
            await loadMembers();
            notify('共有を解除しました。');
        });
    }

    $('openBrowserAutomationDemoButton').addEventListener('click', () => {
        window.location.href = '/demo/browser-automation';
    });

    (async function boot() {
        $('optionsLabel').classList.add('hidden');
        const preselect = new URLSearchParams(window.location.search).get('table');
        if (preselect) {
            state.selectedTableUuid = preselect;
        }
        await checkHealth();
        await refreshUser();
        if (state.user) {
            await loadColumnTypes();
            await run(refreshAll);
        }
    })();
</script>
</body>
</html>
