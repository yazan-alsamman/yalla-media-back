<?php

namespace App\Services;

use App\Exceptions\InsufficientBalanceException;
use App\Models\User;

class WalletBalanceGuard
{
    /**
     * @throws InsufficientBalanceException
     */
    public static function assertAllowedBalanceAfterDebit(User $user, float $newBalance): void
    {
        if ($newBalance >= 0) {
            return;
        }

        if ($user->customer_tier === 'vvip' && $user->hasRole('customer')) {
            return;
        }

        throw new InsufficientBalanceException(
            'الرصيد غير كافٍ. العملاء من شريحة VVIP فقط يمكنهم الحصول على رصيد سالب.'
        );
    }
}
