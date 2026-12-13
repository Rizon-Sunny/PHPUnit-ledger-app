<h1><?= e($account->owner()) ?></h1>
<p>Account <?= e($account->id()) ?></p>

<p class="balance"><?= e($account->balance()->format()) ?></p>

<h2>Deposit</h2>
<form method="post" action="/deposit">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e($account->id()) ?>">
    <input type="text" name="amount" inputmode="decimal" placeholder="0.00">
    <button type="submit">Deposit</button>
</form>

<h2>Withdraw</h2>
<form method="post" action="/withdraw">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e($account->id()) ?>">
    <input type="text" name="amount" inputmode="decimal" placeholder="0.00">
    <button type="submit">Withdraw</button>
</form>


<h2>History</h2>
<?php if ($history === []): ?>
    <p>No transactions yet.</p>
<?php else: ?>
    <table>
        <thead>
            <tr><th>When (UTC)</th><th>Type</th><th>Note</th><th class="num">Amount</th><th class="num">Balance</th></tr>
        </thead>
        <tbody>
            <?php foreach ($history as $entry): ?>
                <tr>
                    <td><?= e($entry->createdAt) ?></td>
                    <td><?= e($entry->kind) ?></td>
                    <td><?= e($entry->note) ?></td>
                    <td class="num"><?= e(($entry->kind === 'deposit' ? '+ ' : '- ') . $entry->amount->format()) ?></td>
                    <td class="num"><?= e($entry->balanceAfter->format()) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<p><a href="/accounts">Back to accounts</a></p>
