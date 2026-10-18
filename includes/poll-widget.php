<?php
$activePoll = null;
$pollOptions = [];
$totalPollVotes = 0;

try {
    $db = Database::getConnection();
    $pollStmt = $db->prepare("SELECT * FROM polls WHERE status = 'active' AND (starts_at IS NULL OR starts_at <= NOW()) AND (ends_at IS NULL OR ends_at >= NOW()) ORDER BY created_at DESC LIMIT 1");
    $pollStmt->execute();
    $activePoll = $pollStmt->fetch();

    if ($activePoll) {
        $optStmt = $db->prepare("SELECT * FROM poll_options WHERE poll_id = :pid ORDER BY sort_order ASC");
        $optStmt->execute([':pid' => $activePoll['id']]);
        $pollOptions = $optStmt->fetchAll();

        $voteStmt = $db->prepare("SELECT COALESCE(SUM(votes), 0) FROM poll_options WHERE poll_id = :pid");
        $voteStmt->execute([':pid' => $activePoll['id']]);
        $totalPollVotes = (int)$voteStmt->fetchColumn();
    }
} catch (\Exception $e) {
    error_log('Poll widget error: ' . $e->getMessage());
}

if ($activePoll): ?>
<div class="border border-slate-200 bg-slate-50 p-6 dark:border-slate-800 dark:bg-slate-900/60">
    <div class="mb-4 flex items-center justify-between">
        <h3 class="font-serif text-lg font-bold text-slate-900 dark:text-white">Poll</h3>
        <span class="text-[10px] font-bold uppercase tracking-widest text-slate-400"><?php echo $totalPollVotes; ?> votes</span>
    </div>
    <p class="mb-4 text-sm font-semibold text-slate-700 dark:text-slate-300"><?php echo htmlspecialchars($activePoll['question'], ENT_QUOTES, 'UTF-8'); ?></p>
    <form id="pollForm_<?php echo $activePoll['id']; ?>" class="space-y-2">
        <?php foreach ($pollOptions as $opt):
            $pct = $totalPollVotes > 0 ? round(($opt['votes'] / $totalPollVotes) * 100) : 0;
        ?>
        <label class="group flex cursor-pointer items-center gap-3 rounded border border-slate-200 px-4 py-3 transition hover:bg-white dark:border-slate-700 dark:hover:bg-slate-800">
            <input type="radio" name="poll_option" value="<?php echo $opt['id']; ?>" class="h-4 w-4 border-slate-300 text-slate-900 focus:ring-slate-900 dark:border-slate-600">
            <span class="flex-1 text-sm text-slate-600 dark:text-slate-400"><?php echo htmlspecialchars($opt['label'], ENT_QUOTES, 'UTF-8'); ?></span>
        </label>
        <?php endforeach; ?>
        <button type="submit" class="mt-2 w-full bg-slate-900 px-4 py-3 text-xs font-bold uppercase tracking-widest text-white transition hover:bg-slate-800 dark:bg-white dark:text-slate-900">Vote</button>
    </form>
    <div id="pollResults_<?php echo $activePoll['id']; ?>" class="hidden mt-4 space-y-3">
        <?php foreach ($pollOptions as $opt):
            $pct = $totalPollVotes > 0 ? round(($opt['votes'] / $totalPollVotes) * 100) : 0;
        ?>
        <div>
            <div class="mb-1 flex justify-between text-xs font-semibold">
                <span class="text-slate-600 dark:text-slate-400"><?php echo htmlspecialchars($opt['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                <span class="text-slate-500"><?php echo $pct; ?>%</span>
            </div>
            <div class="h-2 w-full overflow-hidden bg-slate-200 dark:bg-slate-700">
                <div class="h-full bg-slate-900 dark:bg-white progress-bar" style="width: <?php echo $pct; ?>%"></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>
