<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $challenge->title }} - ERD Practice</title>
    
    <!-- Mermaid.js CDN untuk render gambar ERD secara automatik -->
    <script type="module">
        import mermaid from 'https://cdn.jsdelivr.net/npm/mermaid@10/dist/mermaid.esm.min.mjs';
        mermaid.initialize({ startOnLoad: true, theme: 'dark' });
    </script>

    <style>
        /* Vanilla CSS: Dark Mode Split-Screen Layout */
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: system-ui, -apple-system, sans-serif;
            background-color: #0f172a;
            color: #e2e8f0;
            height: 100vh;
            display: flex;
            flex-direction: column;
        }
        header {
            background-color: #1e293b;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #334155;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .badge {
            background: #3b82f6;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        .workspace {
            display: grid;
            grid-template-columns: 1fr 1fr;
            flex: 1;
            overflow: hidden;
        }
        .panel-left {
            padding: 1.5rem;
            border-right: 1px solid #334155;
            overflow-y: auto;
        }
        .panel-right {
            display: flex;
            flex-direction: column;
            padding: 1.5rem;
            gap: 1rem;
        }
        .erd-box {
            background-color: #1e293b;
            padding: 1.5rem;
            border-radius: 8px;
            margin-top: 1rem;
            border: 1px solid #334155;
            display: flex;
            justify-content: center;
        }
        textarea {
            flex: 1;
            background-color: #020617;
            color: #38bdf8;
            font-family: 'Courier New', Courier, monospace;
            font-size: 1rem;
            padding: 1rem;
            border: 1px solid #334155;
            border-radius: 8px;
            resize: none;
            line-height: 1.5;
        }
        textarea:focus { outline: 2px solid #3b82f6; }
        .actions {
            display: flex;
            justify-content: flex-end;
        }
        button {
            background-color: #10b981;
            color: #022c22;
            font-weight: bold;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 6px;
            cursor: pointer;
            font-size: 1rem;
            transition: background 0.2s;
        }
        button:hover { background-color: #34d399; }
        button:disabled { opacity: 0.5; cursor: not-allowed; }
        .console {
            height: 200px;
            background-color: #1e293b;
            border: 1px solid #334155;
            border-radius: 8px;
            padding: 1rem;
            overflow-y: auto;
            font-family: monospace;
            font-size: 0.9rem;
        }
        .console p { margin-bottom: 0.5rem; }
    </style>
</head>
<body>

    <header>
        <div>
            <h2>{{ $challenge->title }}</h2>
        </div>
        <span class="badge">{{ $challenge->difficulty }}</span>
    </header>

    <div class="workspace">
        <!-- Kiri: Arahan & Diagram ERD -->
        <div class="panel-left">
            <h3>Arahan Tugasan</h3>
            <p style="margin-top: 0.5rem; color: #94a3b8; line-height: 1.6;">
                {{ $challenge->description }}
            </p>

            <h3 style="margin-top: 1.5rem;">Entity-Relationship Diagram (ERD)</h3>
            <div class="erd-box">
                <pre class="mermaid">
                    {{ $challenge->erd_mermaid }}
                </pre>
            </div>
        </div>

        <!-- Kanan: SQL Editor & Console Output -->
        <div class="panel-right">
            <label for="sql_editor"><strong>Tulis Kod SQL DDL Anda (MySQL):</strong></label>
            <textarea id="sql_editor" placeholder="-- Tulis CREATE TABLE di sini...&#10;CREATE TABLE users (&#10;    id INT PRIMARY KEY AUTO_INCREMENT,&#10;    email VARCHAR(255) NOT NULL UNIQUE&#10;);"></textarea>

            <div class="actions">
                <button id="run_btn" onclick="runSQL()">▶ Run & Semak Skema</button>
            </div>

            <div class="console" id="output_console">
                <p style="color: #64748b;">Hasil semakan akan dipaparkan di sini...</p>
            </div>
        </div>
    </div>

    <script>
        const editor = document.getElementById('sql_editor');

        // Support kekunci Tab & Auto-Indent bila tekan Enter
        editor.addEventListener('keydown', function(e) {
            // 1. Bila tekan TAB -> letak 4 spaces
            if (e.key === 'Tab') {
                e.preventDefault(); // Halang browser dari lompat ke elemen lain
                
                const start = this.selectionStart;
                const end = this.selectionEnd;

                // Masukkan 4 spaces di posisi cursor
                this.value = this.value.substring(0, start) + '    ' + this.value.substring(end);

                // Gerakkan cursor ke depan selepas 4 spaces
                this.selectionStart = this.selectionEnd = start + 4;
            }

            // 2. Auto-indent bila tekan ENTER
            if (e.key === 'Enter') {
                const start = this.selectionStart;
                const end = this.selectionEnd;
                
                // Dapatkan teks pada baris semasa sebelum cursor
                const currentLine = this.value.substring(0, start).split('\n').pop();
                // Kira berapa banyak spaces yang dah ada di awal baris tu
                const currentIndent = currentLine.match(/^\s*/)[0];
                // Tambah 4 spaces ekstra kalau baris tu berakhir dengan '('
                const extraIndent = currentLine.trim().endsWith('(') ? '    ' : '';
                
                const totalIndent = currentIndent + extraIndent;

                if (totalIndent.length > 0) {
                    e.preventDefault();
                    this.value = this.value.substring(0, start) + '\n' + totalIndent + this.value.substring(end);
                    this.selectionStart = this.selectionEnd = start + 1 + totalIndent.length;
                }
            }
        });

        async function runSQL() {
            const btn = document.getElementById('run_btn');
            const consoleBox = document.getElementById('output_console');
            const sqlCode = document.getElementById('sql_editor').value;

            btn.disabled = true;
            btn.innerText = 'Sedang menyemak...';
            consoleBox.innerHTML = '<p style="color: #fbbf24;">⏳ Membina sandbox & menguji skema...</p>';

            try {
                const response = await fetch("{{ route('challenge.evaluate', $challenge->id) }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ sql_code: sqlCode })
                });

                const data = await response.json();
                consoleBox.innerHTML = '';

                if (data.feedback) {
                    data.feedback.forEach(line => {
                        const p = document.createElement('p');
                        p.textContent = line;
                        consoleBox.appendChild(p);
                    });
                } else if (data.message) {
                    consoleBox.innerHTML = `<p style="color: #f87171;">⚠️ ${data.message}</p>`;
                }
            } catch (err) {
                consoleBox.innerHTML = `<p style="color: #f87171;">❌ Ralat sambungan ke server.</p>`;
            } finally {
                btn.disabled = false;
                btn.innerText = '▶ Run & Semak Skema';
            }
        }
    </script>
</body>
</html>