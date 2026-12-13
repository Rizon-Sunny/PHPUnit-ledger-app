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

<p><a href="/accounts">Back to accounts</a></p>
