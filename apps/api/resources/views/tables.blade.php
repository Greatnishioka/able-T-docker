<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>able-T テーブル一覧</title>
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

        button, input { font: inherit; }

        button {
            min-height: 38px;
            border: 0;
            border-radius: 7px;
            background: var(--blue);
            color: #fff;
            cursor: pointer;
            font-weight: 700;
            padding: 8px 14px;
        }

        button:hover { background: var(--blue-dark); }
        button.secondary { background: #e5ebf0; color: var(--text); }
        button.secondary:hover { background: #d6e0e8; }
        button.ghost { background: transparent; color: var(--muted); }
        button.danger { background: transparent; color: var(--red); }

        input {
            width: 100%;
            min-height: 38px;
            border: 1px solid var(--line);
            border-radius: 7px;
            background: #fff;
            color: var(--text);
            padding: 8px 10px;
        }

        label { display: grid; gap: 5px; color: var(--muted); font-size: 12px; font-weight: 700; }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            border-bottom: 1px solid var(--line);
            background: var(--surface);
            padding: 14px 24px;
        }

        .topbar h1 { margin: 0; font-size: 20px; }
        .topbar .muted { color: var(--muted); }

        .container { max-width: 1180px; margin: 0 auto; padding: 24px; }

        .page-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 18px;
        }

        .page-head h2 { margin: 0; font-size: 24px; }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 16px;
        }

        .card {
            display: flex;
            flex-direction: column;
            gap: 10px;
            border: 1px solid var(--line);
            border-radius: 10px;
            background: var(--surface);
            box-shadow: var(--shadow);
            padding: 16px;
            min-height: 168px;
        }

        .card.new {
            align-items: center;
            justify-content: center;
            border-style: dashed;
            box-shadow: none;
            color: var(--muted);
            cursor: pointer;
            font-weight: 700;
            text-align: center;
        }

        .card.new:hover { border-color: var(--blue); color: var(--blue); }

        .card h3 {
            margin: 0;
            font-size: 17px;
            overflow-wrap: anywhere;
        }

        .card .desc { color: var(--muted); font-size: 13px; overflow-wrap: anywhere; }
        .card .meta { display: grid; gap: 4px; color: var(--muted); font-size: 12px; margin-top: auto; }
        .card .card-actions { display: flex; gap: 8px; justify-content: space-between; align-items: center; }

        .badge {
            display: inline-flex;
            align-items: center;
            min-height: 22px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 800;
            padding: 2px 9px;
        }

        .badge.owner { background: #edf8f1; color: var(--green); }
        .badge.editor { background: #e8f3f6; color: var(--blue-dark); }
        .badge.viewer { background: #f3f0ea; color: var(--amber); }

        .row { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }

        .login { display: grid; place-items: center; min-height: 100vh; padding: 18px; }

        .login-panel {
            display: grid;
            gap: 12px;
            width: min(420px, 100%);
            border: 1px solid var(--line);
            border-radius: 10px;
            background: var(--surface);
            box-shadow: var(--shadow);
            padding: 24px;
        }

        .login-panel h1 { margin: 0; font-size: 24px; }
        .login-panel p { margin: 0 0 6px; color: var(--muted); }

        .notice {
            border: 1px solid #c7dfd2;
            border-radius: 8px;
            background: #edf8f1;
            color: var(--green);
            padding: 10px 12px;
        }

        .notice.error { border-color: #f1b9b2; background: #fdecea; color: var(--red); }

        .empty { color: var(--muted); padding: 40px; text-align: center; }

        .hidden { display: none !important; }
    </style>
</head>
<body>
<div id="loginView" class="login hidden">
    <section class="login-panel">
        <h1>able-T テーブル一覧</h1>
        <p>ログインして自分のテーブル一覧を表示します。</p>
        <label>メール
            <input id="loginEmail" type="email" value="test@example.com" autocomplete="email">
        </label>
        <label>パスワード
            <input id="loginPassword" type="password" value="password" autocomplete="current-password">
        </label>
        <button id="loginButton">ログイン</button>
        <button id="registerButton" class="secondary">この内容でユーザー登録</button>
        <p id="loginMessage" class="muted">初期ユーザーは test@example.com / password です。</p>
    </section>
</div>

<div id="appView" class="hidden">
    <header class="topbar">
        <h1>able-T テーブル一覧</h1>
        <div class="row">
            <span class="muted" id="currentUser">-</span>
            <a href="/demo"><button class="secondary">エディタ(/demo)</button></a>
            <button id="logoutButton" class="ghost">ログアウト</button>
        </div>
    </header>

    <div class="container">
        <div class="page-head">
            <h2>テーブル一覧</h2>
            <div class="row">
                <span class="muted" id="tableCount"></span>
                <button id="newTableButton">新規作成</button>
            </div>
        </div>
        <div id="grid" class="grid"></div>
        <div id="emptyState" class="empty hidden">テーブルがありません。「新規作成」から作成してください。</div>
    </div>
</div>

<div id="toast" class="notice hidden" style="position:fixed; right:18px; bottom:18px; z-index:30"></div>

<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const state = {user: null, tables: []};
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

    async function run(action) {
        try {
            await action();
        } catch (error) {
            notify(error.message, true);
        }
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, (char) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
        }[char]));
    }

    function showApp(isAuthed) {
        $('loginView').classList.toggle('hidden', isAuthed);
        $('appView').classList.toggle('hidden', !isAuthed);
    }

    function formatDate(value) {
        if (!value) return '-';
        const date = new Date(value);
        return Number.isNaN(date.getTime()) ? value : date.toLocaleString('ja-JP');
    }

    function ownerLabel(table) {
        const owner = table.owner;
        if (!owner) return 'オーナー不明';
        if (state.user && owner.user_uuid === state.user.user_uuid) return 'あなたが所有';
        return `所有: ${escapeHtml(owner.name || owner.email || owner.user_uuid)}`;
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

    async function loadTables() {
        const data = await api('/api/custom-tables', {method: 'GET'});
        state.tables = data.data?.custom_tables || [];
        renderCards();
    }

    function renderCards() {
        const grid = $('grid');
        grid.innerHTML = '';
        $('tableCount').textContent = `${state.tables.length} 件`;
        $('emptyState').classList.toggle('hidden', state.tables.length > 0);

        const newCard = document.createElement('div');
        newCard.className = 'card new';
        newCard.innerHTML = '<div><div style="font-size:28px">＋</div>新しいテーブル</div>';
        newCard.addEventListener('click', createTable);
        grid.appendChild(newCard);

        state.tables.forEach((table) => {
            const card = document.createElement('div');
            card.className = 'card';

            const role = table.role || 'viewer';
            const sharedWith = Math.max(0, (table.member_count || 1) - 1);
            card.innerHTML = `
                <div class="row" style="justify-content:space-between">
                    <h3>${escapeHtml(table.name || 'Untitled')}</h3>
                    <span class="badge ${role}">${escapeHtml(role)}</span>
                </div>
                <div class="desc">${escapeHtml(table.description || '説明なし')}</div>
                <div class="meta">
                    <span>${ownerLabel(table)}</span>
                    <span>${table.column_count ?? 0} 列 × ${table.row_count ?? 0} 行${sharedWith > 0 ? ` ・ ${sharedWith} 人と共有` : ''}</span>
                    <span>更新: ${escapeHtml(formatDate(table.updated_at))}</span>
                </div>`;

            const actions = document.createElement('div');
            actions.className = 'card-actions';
            const open = document.createElement('button');
            open.textContent = '開く';
            open.addEventListener('click', () => openTable(table.table_uuid));
            actions.appendChild(open);

            if (role === 'owner') {
                const del = document.createElement('button');
                del.className = 'danger';
                del.textContent = '削除';
                del.addEventListener('click', () => deleteTable(table));
                actions.appendChild(del);
            }
            card.appendChild(actions);
            grid.appendChild(card);
        });
    }

    function openTable(uuid) {
        window.location = `/demo?table=${encodeURIComponent(uuid)}`;
    }

    function createTable() {
        run(async () => {
            const name = window.prompt('テーブル名', '無題のテーブル');
            if (name === null) return;
            const data = await api('/api/custom-tables', {
                method: 'POST',
                body: JSON.stringify({name: name || '無題のテーブル', description: null}),
            });
            const uuid = data.data?.custom_table?.table_uuid;
            notify('テーブルを作成しました。');
            if (uuid) {
                openTable(uuid);
            } else {
                await loadTables();
            }
        });
    }

    function deleteTable(table) {
        run(async () => {
            if (!window.confirm(`「${table.name || 'Untitled'}」を削除しますか？`)) return;
            await api(`/api/custom-tables/${table.table_uuid}`, {method: 'DELETE', body: '{}'});
            await loadTables();
            notify('テーブルを削除しました。');
        });
    }

    $('loginButton').addEventListener('click', () => run(async () => {
        await api('/api/login', {
            method: 'POST',
            body: JSON.stringify({email: $('loginEmail').value, password: $('loginPassword').value, remember: true}),
        });
        await refreshUser();
        await loadTables();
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
        await loadTables();
        notify('ユーザーを登録しました。');
    }));

    $('logoutButton').addEventListener('click', () => run(async () => {
        await api('/api/logout', {method: 'POST', body: '{}'});
        state.user = null;
        state.tables = [];
        showApp(false);
        notify('ログアウトしました。');
    }));

    $('newTableButton').addEventListener('click', createTable);

    (async function boot() {
        await refreshUser();
        if (state.user) {
            await run(loadTables);
        }
    })();
</script>
</body>
</html>
