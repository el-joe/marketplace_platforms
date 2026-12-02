<?php

/*
|--------------------------------------------------------------------------
| Generic API messages
|--------------------------------------------------------------------------
|
| Shared JSON messages (default success, auth middlewares). They are resolved
| through App\Support\ApiLocale::trans(), so clients that do not send an
| explicit `X-Locale` header keep receiving these exact English lines.
|
*/

return [
    'success' => 'Success',
    'unauthenticated' => 'Unauthenticated.',
    'forbidden_action' => "You don't have permission to perform this action.",
    'account_inactive' => 'Account is inactive.',
    'account_suspended' => 'Account is suspended.',
    'onboarding_required' => 'Onboarding required.',
    'external_api_disabled' => 'External API access is not enabled for this account. Contact support.',
    'password_reset_success' => 'Password reset successfully.',
];
