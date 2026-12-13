<h1>New account</h1>

<form method="post" action="/accounts">
    <?= csrf_field() ?>
    <p>
        <label>Owner name<br>
            <input type="text" name="owner">
        </label>
    </p>
    <p>
        <label>Currency<br>
            <select name="currency">
                <?php foreach ($currencies as $currency): ?>
                    <option><?= e($currency) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    </p>
    <button type="submit">Create account</button>
</form>
