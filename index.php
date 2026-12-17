<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WA Wrapped - Analisis Chat Receh</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-zinc-950 text-white min-h-screen flex items-center justify-center p-4 font-sans">
    <div class="max-w-md w-full bg-zinc-900 border border-zinc-800 rounded-3xl p-8 shadow-2xl text-center">
        <div class="inline-block bg-emerald-500/10 text-emerald-400 text-xs font-bold px-3 py-1 rounded-full mb-4">
            PHP + PYTHON + JS PROJECT
        </div>
        <h1 class="text-3xl font-extrabold tracking-tight mb-2">WhatsApp Wrapped</h1>
        <p class="text-zinc-400 text-sm mb-8">Upload file <code class="text-emerald-400">.zip</code> atau <code class="text-emerald-400">.txt</code> hasil ekspor chat WA untuk melihat statistik tersembunyi kalian.</p>

        <form action="proses.php" method="POST" enctype="multipart/form-data" class="space-y-4">
            <label class="block border-2 border-dashed border-zinc-700 hover:border-emerald-500 transition rounded-2xl p-6 cursor-pointer bg-zinc-950/50">
                <span class="block text-sm font-medium text-zinc-300" id="file-label">Klik untuk pilih file (.zip / .txt)</span>
                <span class="block text-xs text-zinc-500 mt-1">Ekspor Chat WA &gt; Tanpa Media</span>
                <input type="file" name="chat_file" accept=".txt,.zip" required class="hidden" onchange="document.getElementById('file-label').innerText = this.files[0].name">
            </label>

            <button type="submit" class="w-full bg-emerald-500 hover:bg-emerald-400 text-zinc-950 font-bold py-3.5 rounded-xl transition cursor-pointer">
                Bongkar Statistik Chat
            </button>
        </form>
    </div>
</body>
</html>