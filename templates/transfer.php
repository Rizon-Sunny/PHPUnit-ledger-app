<h1>Transfer</h1>

<?php if (count($accounts) < 2): ?>
    <p>You need at least two accounts to transfer money.</p>
    <p><a href="/accounts/new">Create an account</a></p>
<?php else: ?>
    <form method="post" action="/transfer">
        <?= csrf_field() ?>
        <p>
            <label>From<br>
                <select name="from">
                    <?php foreach ($accounts as $account): ?>
                        <option value="<?= e($account->id()) ?>">
                            <?= e($account->owner() . ', ' . $account->balance()->format() . ' (' . $account->id() . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </p>
        <p>
            <label>To<br>
                <select name="to">
                    <?php foreach ($accounts as $account): ?>
                        <option value="<?= e($account->id()) ?>">
                            <?= e($account->owner() . ', ' . $account->balance()->format() . ' (' . $account->id() . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </p>
        <p>
            <label>Amount<br>
                <input type="text" name="amount" inputmode="decimal" placeholder="0.00">
            </label>
        </p>
        <button type="submit">Transfer</button>
    </form>
<?php endif; ?>
