<h1>Accounts</h1>

<?php if ($accounts === []): ?>
    <p>No accounts yet.</p>
<?php else: ?>
    <table>
        <thead>
            <tr><th>Owner</th><th>Currency</th><th class="num">Balance</th><th></th></tr>
        </thead>
        <tbody>
            <?php foreach ($accounts as $account): ?>
                <tr>
                    <td><?= e($account->owner()) ?></td>
                    <td><?= e($account->currency()) ?></td>
                    <td class="num"><?= e($account->balance()->format()) ?></td>
                    <td><a href="/account?id=<?= e(urlencode($account->id())) ?>">View</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
