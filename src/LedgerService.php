<?php
declare(strict_types=1);

namespace App;

class LedgerService
{
    public function __construct(private AccountRepository $repo)
    {
    }

    /** @return array{Money, Account} the amount deposited and the updated account */
    public function deposit(string $id, string $amountText): array
    {
        $account = $this->repo->find($id);
        $amount = Money::parse($amountText, $account->currency());
        $account->deposit($amount);
        $this->repo->save($account);

        return [$amount, $account];
    }
}
