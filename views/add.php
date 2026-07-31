<?php
if (!isset($user)) {
    $user = $_SESSION['user'] ?? null;
}
$title = 'Add New Entry';
ob_start();
$entryModel = new App\Entry();
$categories = $entryModel->getCategoriesByUser((int) ($user['id'] ?? 0));
?>
<section class="grid gap-8 xl:grid-cols-[1.1fr_0.9fr]">
    <div class="rounded-[2.5rem] border border-white/10 bg-slate-950/70 p-8 shadow-2xl shadow-black/50 backdrop-blur-2xl">
        <?php if (isset($error)): ?>
        <div class="mb-6 rounded-2xl border border-rose-400/30 bg-rose-500/10 p-4">
            <p class="text-sm font-medium text-rose-100"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <?php endif; ?>

        <div class="mb-8">
            <p class="text-xs uppercase tracking-[0.45em] text-slate-400">Compose Entry</p>
            <h2 class="mt-4 font-display text-4xl font-semibold text-white">Create a new secret</h2>
            <p class="mt-3 text-sm leading-6 text-slate-300">Add a title first, then enrich it with login details, passwords, notes, and optional category grouping.</p>
        </div>

        <form method="post" action="?action=add" class="space-y-5">
            <?php echo App\CsrfProtection::hiddenInput(); ?>
            <div>
                <label for="title" class="mb-2 block text-sm font-medium text-slate-200">Entry Title</label>

                <input type="text" id="title" name="title" required placeholder="e.g., Gmail Account" class="w-full rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-white placeholder:text-slate-500 focus:border-cyan-400 focus:outline-none">
            </div>

            <div>
                <label for="category_id" class="mb-2 block text-sm font-medium text-slate-200">Category</label>
                <select id="category_id" name="category_id" class="w-full rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-white focus:border-cyan-400 focus:outline-none">
                    <option value="">Select a category</option>
                    <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grid gap-5 md:grid-cols-2">
                <div>
                    <label for="username" class="mb-2 block text-sm font-medium text-slate-200">Username or Email</label>
                    <input type="text" id="username" name="username" placeholder="admin@example.com" class="w-full rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-white placeholder:text-slate-500 focus:border-cyan-400 focus:outline-none">
                </div>
                <div>
                    <label for="password" class="mb-2 block text-sm font-medium text-slate-200">Password</label>
                    <div class="flex gap-2">
                        <input type="text" id="password" name="password" placeholder="Enter or generate password" class="w-full rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-white placeholder:text-slate-500 focus:border-cyan-400 focus:outline-none">
                        <button type="button" onclick="generateVaultPassword('mixed')" class="rounded-full border border-white/10 px-3 py-2 text-xs font-semibold uppercase tracking-[0.2em] text-slate-200 transition hover:bg-white/5 whitespace-nowrap">
                            Generate
                        </button>
                    </div>
                    <div id="password-strength-add" class="mt-2 hidden">
                        <div class="flex items-center gap-3">
                            <div class="h-1 flex-1 rounded-full bg-white/10">
                                <div id="strength-bar-add" class="h-1 rounded-full transition-all duration-300 bg-white/50"></div>
                            </div>
                            <span id="strength-label-add" class="text-xs font-medium text-slate-400"></span>
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <label for="notes" class="mb-2 block text-sm font-medium text-slate-200">Notes</label>
                <textarea id="notes" name="notes" rows="5" placeholder="Add account context, renewal dates, backup contacts, or setup notes..." class="w-full rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-white placeholder:text-slate-500 focus:border-cyan-400 focus:outline-none"></textarea>
            </div>

            <div class="flex gap-3 pt-4">
                <button type="submit" class="flex-1 rounded-full bg-white px-5 py-4 text-sm font-semibold uppercase tracking-[0.25em] text-slate-950 transition hover:scale-[1.01]">
                    Save Entry
                </button>
                <a href="?action=dashboard" class="flex-1 rounded-full border border-white/15 px-5 py-4 text-center text-sm font-semibold uppercase tracking-[0.25em] text-slate-100 transition hover:bg-white/5">
                    Cancel
                </a>
            </div>
        </form>

        <div class="mt-6 rounded-[1.75rem] border border-white/10 bg-white/5 p-5">
            <p class="text-xs uppercase tracking-[0.3em] text-slate-400">Password Generator</p>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <button type="button" onclick="generateVaultPassword('mixed')" class="rounded-2xl border border-white/10 bg-slate-950/50 px-4 py-3 text-left transition hover:border-white/20 hover:bg-slate-950/70">
                    <p class="text-sm font-semibold text-white">Mixed Characters</p>
                    <p class="text-xs text-slate-400 mt-1">Letters, numbers, and symbols</p>
                </button>
                <button type="button" onclick="generateVaultPassword('alphanumeric')" class="rounded-2xl border border-white/10 bg-slate-950/50 px-4 py-3 text-left transition hover:border-white/20 hover:bg-slate-950/70">
                    <p class="text-sm font-semibold text-white">Alphanumeric</p>
                    <p class="text-xs text-slate-400 mt-1">Letters and numbers only</p>
                </button>
                <button type="button" onclick="generateVaultPassword('numeric')" class="rounded-2xl border border-white/10 bg-slate-950/50 px-4 py-3 text-left transition hover:border-white/20 hover:bg-slate-950/70">
                    <p class="text-sm font-semibold text-white">Numeric PIN</p>
                    <p class="text-xs text-slate-400 mt-1">Digits only</p>
                </button>
                <button type="button" onclick="generateVaultPassword('lowercase')" class="rounded-2xl border border-white/10 bg-slate-950/50 px-4 py-3 text-left transition hover:border-white/20 hover:bg-slate-950/70">
                    <p class="text-sm font-semibold text-white">Lowercase</p>
                    <p class="text-xs text-slate-400 mt-1">Lowercase letters only</p>
                </button>
            </div>
            <div class="mt-4 flex gap-2">
                <input type="text" id="generated-password-add" readonly class="flex-1 rounded-2xl border border-white/10 bg-slate-950/70 px-4 py-3 font-mono text-sm text-slate-200">
                <button type="button" onclick="copyGeneratedPassword('add')" class="rounded-full border border-white/10 px-4 py-2 text-xs font-semibold uppercase tracking-[0.2em] text-slate-200 transition hover:bg-white/5">Copy</button>
                <button type="button" onclick="regenerateVaultPassword('mixed')" class="rounded-full border border-white/10 px-4 py-2 text-xs font-semibold uppercase tracking-[0.2em] text-slate-200 transition hover:bg-white/5">Regenerate</button>
            </div>
            <p id="generator-feedback-add" class="mt-2 text-xs text-slate-400 hidden">Password copied to clipboard.</p>
        </div>
    </div>

    <div class="space-y-4">
        <div class="rounded-[2.25rem] border border-white/10 bg-white/5 p-6 backdrop-blur-2xl">
            <p class="text-xs uppercase tracking-[0.35em] text-cyan-200/70">Best Practice</p>
            <h3 class="mt-3 text-2xl font-semibold text-white">Use one card per account or environment.</h3>
            <p class="mt-3 text-sm leading-6 text-slate-300">Separate production, staging, school portals, email inboxes, and client hosting access so search stays precise and recovery is easier.</p>
        </div>
        <div class="rounded-[2.25rem] border border-white/10 bg-white/5 p-6 backdrop-blur-2xl">
            <p class="text-xs uppercase tracking-[0.35em] text-cyan-200/70">Suggested Structure</p>
            <ul class="mt-4 space-y-3 text-sm leading-6 text-slate-300">
                <li>Title: the service or portal name.</li>
                <li>Username: email, client ID, or control panel login.</li>
                <li>Password: current live secret only.</li>
                <li>Notes: renewal windows, URLs, or support contacts.</li>
            </ul>
        </div>
    </div>
</section>
<?php
$content = ob_get_clean();
include __DIR__ . '/layout.php';
?>

