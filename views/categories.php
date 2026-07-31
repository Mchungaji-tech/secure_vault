<?php
if (!isset($user)) {
    $user = $_SESSION['user'] ?? null;
}
$title = 'Manage Categories';
ob_start();
$entryModel = new App\Entry();
$categories = $entryModel->getCategoriesByUser((int) ($user['id'] ?? 0));
?>
<section class="grid gap-8 xl:grid-cols-[0.95fr_1.05fr]">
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

        <p class="text-xs uppercase tracking-[0.45em] text-slate-400">Taxonomy</p>
        <h2 class="mt-4 font-display text-4xl font-semibold text-white">Create sharper groupings</h2>
        <p class="mt-3 text-sm leading-6 text-slate-300">Use categories for email, hosting, school portals, client systems, social accounts, AI tools, or finance access.</p>

        <form method="post" action="?action=add_category" class="mt-8 space-y-5">
            <?php echo App\CsrfProtection::hiddenInput(); ?>
            <div>
                <label for="category_name" class="mb-2 block text-sm font-medium text-slate-200">Category Name</label>

                <input type="text" id="category_name" name="name" required placeholder="e.g., Hosting, Client Portals" class="w-full rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-white placeholder:text-slate-500 focus:border-cyan-400 focus:outline-none">
            </div>

            <div class="grid gap-5 md:grid-cols-2">
                <div>
                    <label for="category_icon" class="mb-2 block text-sm font-medium text-slate-200">Icon Class</label>
                    <input type="text" id="category_icon" name="icon" value="fa-folder" class="w-full rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-white placeholder:text-slate-500 focus:border-cyan-400 focus:outline-none" placeholder="fa-envelope, fa-globe, fa-school">
                </div>
                <div>
                    <label for="category_color" class="mb-2 block text-sm font-medium text-slate-200">Accent Color</label>
                    <input type="color" id="category_color" name="color" value="#6B7280" class="h-14 w-full rounded-2xl border border-white/10 bg-white/5 p-2">
                </div>
            </div>

            <button type="submit" class="w-full rounded-full bg-white px-6 py-4 text-sm font-semibold uppercase tracking-[0.25em] text-slate-950 transition hover:scale-[1.01]">
                Add Category
            </button>
        </form>
    </div>

    <div class="rounded-[2.5rem] border border-white/10 bg-white/5 p-8 backdrop-blur-2xl">
        <div class="mb-6 flex items-center justify-between gap-4">
            <div>
                <p class="text-xs uppercase tracking-[0.45em] text-cyan-200/70">Collection</p>
                <h3 class="mt-3 text-3xl font-semibold text-white">Your categories</h3>
            </div>
            <a href="?action=dashboard" class="rounded-full border border-white/15 px-4 py-2 text-sm font-semibold text-slate-100 transition hover:bg-white/5">Back to Vault</a>
        </div>

        <?php if (empty($categories)): ?>
        <div class="rounded-[2rem] border border-dashed border-white/15 bg-slate-950/50 px-6 py-14 text-center">
            <p class="text-lg font-semibold text-white">No categories yet</p>
            <p class="mt-3 text-sm leading-6 text-slate-300">Create your first category to keep entries easier to scan and search.</p>
        </div>
        <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($categories as $category): ?>
            <div class="flex items-center gap-4 rounded-[1.75rem] border border-white/10 bg-slate-950/50 px-5 py-4">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl border border-white/10 bg-white/5 text-xl" style="color: <?php echo htmlspecialchars($category['color'], ENT_QUOTES, 'UTF-8'); ?>;">
                    <i class="fa <?php echo htmlspecialchars($category['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-lg font-semibold text-white"><?php echo htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="text-xs uppercase tracking-[0.25em] text-slate-500">Category ID <?php echo $category['id']; ?></p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="?action=edit_category&id=<?php echo $category['id']; ?>" class="rounded-full border border-white/15 px-4 py-2 text-xs font-semibold uppercase tracking-[0.2em] text-slate-100 transition hover:bg-white/5">
                        Edit
                    </a>
                    <a href="?action=delete_category&id=<?php echo $category['id']; ?>" onclick="return confirm('Are you sure you want to delete this category? Entries in this category will have their category removed.')" class="rounded-full border border-rose-300/30 bg-rose-500/10 px-4 py-2 text-xs font-semibold uppercase tracking-[0.2em] text-rose-100 transition hover:bg-rose-500/20">
                        Delete
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>
<?php
$content = ob_get_clean();
include __DIR__ . '/layout.php';
?>

