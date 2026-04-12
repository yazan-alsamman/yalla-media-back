<?php

namespace App\Services\Meta;

use App\Models\AdAccount;
use App\Models\User;

class MetaTokenResolver
{
    public function forUser(User $user): ?string
    {
        $conn = $user->metaConnection;
        if ($conn && $conn->access_token) {
            return $conn->access_token;
        }

        return null;
    }

    public function forAdAccount(AdAccount $account, User $user): ?string
    {
        if ($account->access_token) {
            return $account->access_token;
        }

        return $this->forUser($user);
    }
}
