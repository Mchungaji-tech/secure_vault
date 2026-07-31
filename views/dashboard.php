<?php
if (!isset($user)) {
    $user = $_SESSION['user'] ?? null;
}
if (!isset($entries) || !is_array($entries)) {
    $entries = [];
}
$title = 'Dashboard';
$entryCount = count($entries);
$categoryNames = array_filter(array_map(static fn (array $entry): ?string => $entry['category_name'] ?: null, $entries));
$categoryCount = count(array_unique($categoryNames));
ob_start();
?>
<?php if (isset($success)): ?>
<div class="mb-6 rounded-[1.75rem] border border-emerald-400/30 bg-emerald-500/10 p-4">
    <p class="text-sm font-medium text-emerald-100"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></p>
</div>
<?php endif; ?>

<?php if (isset($error)): ?>
<div class="mb-6 rounded-[1.75rem] border border-rose-400/30 bg-rose-500/10 p-4">
    <p class="text-sm font-medium text-rose-100"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
</div>
<?php endif; ?>

<section class="space-y-8">
    <div class="grid gap-4 xl:grid-cols-[1.1fr_0.9fr]">
        <div class="rounded-[2.5rem] border border-white/10 bg-white/5 p-8 backdrop-blur-2xl">
            <p class="text-xs uppercase tracking-[0.45em] text-cyan-200/70">Vault Command</p>
            <h2 class="mt-4 font-display text-4xl font-semibold text-white">Your secrets, organized for fast access.</h2>
            <p class="mt-4 max-w-2xl text-base leading-7 text-slate-300">Search entries instantly, reveal passwords only when needed, and keep categories tidy as the vault grows.</p>

            <div class="mt-6 flex flex-wrap items-center gap-4">
                <a href="?action=add" class="rounded-full bg-white px-6 py-3 text-sm font-semibold uppercase tracking-[0.28em] text-slate-950 transition hover:scale-[1.01]">Add Entry</a>
                <a href="?action=import" class="rounded-full border border-white/15 px-6 py-3 text-sm font-semibold uppercase tracking-[0.28em] text-slate-100 transition hover:bg-white/5">Import CSV</a>
                <a href="?action=setup_2fa" class="rounded-full border border-white/15 px-6 py-3 text-sm font-semibold uppercase tracking-[0.28em] text-slate-100 transition hover:bg-white/5">Security Settings</a>
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-3 xl:grid-cols-1">
            <div class="rounded-[2rem] border border-white/10 bg-slate-950/60 p-6 backdrop-blur-xl">
                <p class="text-xs uppercase tracking-[0.35em] text-slate-400">Entries</p>
                <p class="mt-3 text-4xl font-semibold text-white"><?php echo $entryCount; ?></p>
            </div>
            <div class="rounded-[2rem] border border-white/10 bg-slate-950/60 p-6 backdrop-blur-xl">
                <p class="text-xs uppercase tracking-[0.35em] text-slate-400">Categories</p>
                <p class="mt-3 text-4xl font-semibold text-white"><?php echo $categoryCount; ?></p>
            </div>
            <div class="rounded-[2rem] border border-white/10 bg-slate-950/60 p-6 backdrop-blur-xl">
                <p class="text-xs uppercase tracking-[0.35em] text-slate-400">2FA</p>
                <p class="mt-3 text-2xl font-semibold text-white"><?php echo !empty($user['two_factor_enabled']) ? 'Enabled' : 'Recommended'; ?></p>
            </div>
        </div>
    </div>

    <div class="rounded-[2rem] border border-white/10 bg-slate-950/60 p-5 backdrop-blur-xl">
        <label for="vault-search" class="mb-2 block text-xs uppercase tracking-[0.35em] text-slate-400">Search Vault</label>
        <input type="text" id="vault-search" oninput="filterVaultEntries()" placeholder="Search by title, username, notes, or category" class="w-full rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-white placeholder:text-slate-500 focus:border-cyan-400 focus:outline-none">
    </div>

<?php if (empty($entries)): ?>
<div class="rounded-[2.5rem] border border-dashed border-white/15 bg-white/5 px-8 py-16 text-center backdrop-blur-xl">
    <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-full border border-white/10 bg-slate-950/60 text-3xl text-cyan-200">
        <i class="fa-solid fa-lock"></i>
    </div>
    <h3 class="mt-6 font-display text-3xl font-semibold text-white">Your vault is empty</h3>
    <p class="mx-auto mt-4 max-w-2xl text-base leading-7 text-slate-300">Start with your most important account, hosting login, school portal, or client credential set.</p>
    <a href="?action=add" class="mt-8 inline-flex rounded-full bg-white px-6 py-3 text-sm font-semibold uppercase tracking-[0.28em] text-slate-950 transition hover:scale-[1.01]">
        Add Your First Entry
    </a>
</div>
<?php else: ?>
<div class="grid grid-cols-1 gap-6 lg:grid-cols-2 2xl:grid-cols-3">
    <?php foreach ($entries as $entry): ?>
    <article
        data-entry-card
        data-search="<?php echo htmlspecialchars(implode(' ', array_filter([$entry['title'], $entry['username'], $entry['notes'], $entry['category_name']])), ENT_QUOTES, 'UTF-8'); ?>"
        class="overflow-hidden rounded-[2rem] border border-white/10 bg-slate-950/60 shadow-2xl shadow-black/30 backdrop-blur-xl transition hover:-translate-y-1 hover:border-white/20">
        <div class="border-b border-white/10 bg-white/5 px-6 py-5">
            <div class="flex items-start justify-between gap-4">
                <div class="min-w-0">
                    <div class="flex items-center gap-3">
                        <?php if (!empty($entry['category_icon'])): ?>
                        <span class="flex h-11 w-11 items-center justify-center rounded-2xl border border-white/10 bg-slate-950/70 text-lg" style="color: <?php echo htmlspecialchars($entry['category_color'], ENT_QUOTES, 'UTF-8'); ?>;">
                            <i class="fa <?php echo htmlspecialchars($entry['category_icon'], ENT_QUOTES, 'UTF-8'); ?>"></i>
                        </span>
                        <?php endif; ?>
                        <div class="min-w-0">
                            <h3 class="truncate text-xl font-semibold text-white"><?php echo htmlspecialchars($entry['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                            <p class="mt-1 text-sm text-slate-400"><?php echo htmlspecialchars($entry['category_name'] ?: 'Uncategorized', ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                    </div>
                </div>
                <div class="rounded-full border border-white/10 bg-slate-950/70 px-3 py-2 text-[11px] uppercase tracking-[0.3em] text-slate-400">
                    <?php echo htmlspecialchars(date('M j', strtotime($entry['updated_at'])), ENT_QUOTES, 'UTF-8'); ?>
                </div>
            </div>
        </div>

        <div class="space-y-4 px-6 py-6">
            <?php if ($entry['username']): ?>
            <div class="rounded-[1.5rem] border border-white/10 bg-white/5 p-4">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] uppercase tracking-[0.3em] text-slate-400">Username</p>
                        <p class="mt-2 truncate font-mono text-sm text-slate-100"><?php echo htmlspecialchars($entry['username'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                    <button type="button" onclick='copyToClipboard(<?php echo json_encode($entry["username"]); ?>, "Username")' class="rounded-full border border-white/10 px-3 py-2 text-xs font-semibold uppercase tracking-[0.2em] text-slate-200 transition hover:bg-white/5">
                        Copy
                    </button>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($entry['password']): ?>
            <div class="rounded-[1.5rem] border border-white/10 bg-white/5 p-4">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] uppercase tracking-[0.3em] text-slate-400">Password</p>
                        <p id="secret-<?php echo $entry['id']; ?>" data-masked="true" data-value="<?php echo htmlspecialchars($entry['password'], ENT_QUOTES, 'UTF-8'); ?>" class="mt-2 truncate font-mono text-sm text-slate-100">••••••••</p>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" onclick="toggleVaultSecret('secret-<?php echo $entry['id']; ?>')" class="rounded-full border border-white/10 px-3 py-2 text-xs font-semibold uppercase tracking-[0.2em] text-slate-200 transition hover:bg-white/5">
                            Reveal
                        </button>
                        <button type="button" onclick='copyToClipboard(<?php echo json_encode($entry["password"]); ?>, "Password")' class="rounded-full border border-white/10 px-3 py-2 text-xs font-semibold uppercase tracking-[0.2em] text-slate-200 transition hover:bg-white/5">
                            Copy
                        </button>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($entry['notes']): ?>
            <div class="rounded-[1.5rem] border border-white/10 bg-white/5 p-4">
                <p class="text-[11px] uppercase tracking-[0.3em] text-slate-400">Notes</p>
                <p class="mt-2 text-sm leading-6 text-slate-300"><?php echo nl2br(htmlspecialchars($entry['notes'], ENT_QUOTES, 'UTF-8')); ?></p>
            </div>
            <?php endif; ?>
        </div>

        <div class="flex gap-3 border-t border-white/10 px-6 py-5">
            <a href="?action=edit&id=<?php echo $entry['id']; ?>" class="flex-1 rounded-full bg-white px-4 py-3 text-center text-sm font-semibold uppercase tracking-[0.2em] text-slate-950 transition hover:scale-[1.01]">
                Edit
            </a>
            <a href="?action=delete&id=<?php echo $entry['id']; ?>" onclick="return confirm('Are you sure you want to delete this entry? This action cannot be undone.')" class="flex-1 rounded-full border border-rose-300/30 bg-rose-500/10 px-4 py-3 text-center text-sm font-semibold uppercase tracking-[0.2em] text-rose-100 transition hover:bg-rose-500/20">
                Delete
            </a>
        </div>
    </article>
    <?php endforeach; ?>
</div>
<?php endif; ?>
</section>
<?php
$content = ob_get_clean();
include __DIR__ . '/layout.php';
?>
