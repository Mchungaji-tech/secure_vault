<?php
if (!isset($user)) {
    $user = $_SESSION['user'] ?? null;
}
$title = 'Import from CSV';
ob_start();
?>
<section class="grid gap-8 xl:grid-cols-[1.1fr_0.9fr]">
    <div class="rounded-[2.5rem] border border-white/10 bg-slate-950/70 p-8 shadow-2xl shadow-black/50 backdrop-blur-2xl">
        <?php if (isset($error)): ?>
        <div class="mb-6 rounded-2xl border border-rose-400/30 bg-rose-500/10 p-4">
            <p class="text-sm font-medium text-rose-100"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <?php endif; ?>

        <?php if (isset($success)): ?>
        <div class="mb-6 rounded-2xl border border-emerald-400/30 bg-emerald-500/10 p-4">
            <p class="text-sm font-medium text-emerald-100"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <?php endif; ?>

        <div class="mb-8">
            <p class="text-xs uppercase tracking-[0.45em] text-slate-400">Bulk Import</p>
            <h2 class="mt-4 font-display text-4xl font-semibold text-white">Import vault entries from CSV</h2>
            <p class="mt-3 text-sm leading-6 text-slate-300">Upload a CSV file with your accounts and passwords. Supported columns: title, username, password, notes, category, url. All sensitive data is encrypted before storage.</p>
        </div>

        <?php if (isset($preview)): ?>
        <div class="mb-6 rounded-2xl border border-white/10 bg-white/5 p-5">
            <p class="text-xs uppercase tracking-[0.3em] text-slate-400">Preview</p>
            <p class="mt-2 text-sm text-slate-300">
                Found <span class="font-semibold text-white"><?php echo count($preview['rows']); ?></span> entries
                in <span class="font-semibold text-white"><?php echo count($preview['columns']); ?></span> columns.
            </p>
            <?php if (!empty($preview['errors'])): ?>
            <div class="mt-3 space-y-1">
                <?php foreach ($preview['errors'] as $err): ?>
                <p class="text-xs text-rose-300"><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></p>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <form method="post" action="?action=import" enctype="multipart/form-data" class="space-y-5">
            <?php echo App\CsrfProtection::hiddenInput(); ?>
            <div>
                <label for="csv_file" class="mb-2 block text-sm font-medium text-slate-200">CSV File</label>
                <input type="file" id="csv_file" name="csv_file" accept=".csv,text/csv" required class="w-full rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-white file:mr-4 file:rounded-full file:border-0 file:bg-white file:px-4 file:py-2 file:text-sm file:font-semibold file:text-slate-950 hover:file:scale-[1.02]">
            </div>

            <?php if (isset($preview)): ?>
            <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                <p class="text-xs uppercase tracking-[0.3em] text-slate-400">Detected Columns</p>
                <div class="mt-2 flex flex-wrap gap-2">
                    <?php foreach ($preview['columns'] as $col): ?>
                    <span class="rounded-full bg-slate-800 px-3 py-1 text-xs text-slate-200"><?php echo htmlspecialchars($col, ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit" name="import_confirm" value="1" class="flex-1 rounded-full bg-white px-5 py-4 text-sm font-semibold uppercase tracking-[0.25em] text-slate-950 transition hover:scale-[1.01]">
                    Confirm Import
                </button>
                <a href="?action=import" class="flex-1 rounded-full border border-white/15 px-5 py-4 text-center text-sm font-semibold uppercase tracking-[0.25em] text-slate-100 transition hover:bg-white/5">
                    Cancel
                </a>
            </div>
        <?php else: ?>
            <button type="submit" class="w-full rounded-full bg-white px-6 py-4 text-sm font-semibold uppercase tracking-[0.3em] text-slate-950 transition hover:scale-[1.01]">
                Upload & Preview
            </button>
        <?php endif; ?>
        </form>

        <div class="mt-6 rounded-[1.75rem] border border-white/10 bg-white/5 p-5">
            <p class="text-xs uppercase tracking-[0.3em] text-slate-400">CSV Format</p>
            <p class="mt-3 text-sm leading-6 text-slate-300">Your CSV should have a header row. Supported column names (case-insensitive):</p>
            <div class="mt-3 grid gap-2 text-sm text-slate-300">
                <div><span class="font-semibold text-white">title</span> — Entry name (required). Aliases: name, service, site, application</div>
                <div><span class="font-semibold text-white">username</span> — Login email or username. Aliases: user, login, email</div>
                <div><span class="font-semibold text-white">password</span> — The secret. Aliases: pass, secret, passwd</div>
                <div><span class="font-semibold text-white">notes</span> — Additional context. Aliases: note, description, comments</div>
                <div><span class="font-semibold text-white">category</span> — Group name (auto-created). Aliases: group, folder, type</div>
                <div><span class="font-semibold text-white">url</span> — Website URL (appended to notes). Aliases: website, link</div>
            </div>
            <a href="?action=download_csv_template" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-cyan-200 transition hover:text-white">
                <i class="fa-solid fa-download"></i> Download sample template
            </a>
        </div>
    </div>

    <div class="space-y-4">
        <div class="rounded-[2.25rem] border border-white/10 bg-white/5 p-6 backdrop-blur-2xl">
            <p class="text-xs uppercase tracking-[0.35em] text-cyan-200/70">Best Practice</p>
            <h3 class="mt-3 text-2xl font-semibold text-white">One card per account or environment.</h3>
            <p class="mt-3 text-sm leading-6 text-slate-300">Separate production, staging, school portals, and client hosting access so search stays precise and recovery is easier.</p>
        </div>
        <div class="rounded-[2.25rem] border border-white/10 bg-white/5 p-6 backdrop-blur-2xl">
            <p class="text-xs uppercase tracking-[0.35em] text-cyan-200/70">Security Note</p>
            <h3 class="mt-3 text-2xl font-semibold text-white">All data is encrypted.</h3>
            <p class="mt-3 text-sm leading-6 text-slate-300">Imported passwords are encrypted with AES-256-CBC before storage, just like manually entered entries. Delete the CSV file after import.</p>
        </div>
    </div>
</section>
<?php
$content = ob_get_clean();
include __DIR__ . '/layout.php';
?>
