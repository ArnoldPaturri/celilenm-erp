<?php

namespace Webkul\Peru\Policies;

use Webkul\Peru\Models\CompanyProfile;
use Webkul\Security\Models\User;

class CompanyProfilePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('update_support_company');
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user) && $user->default_company_id
            && ! CompanyProfile::where('company_id', $user->default_company_id)->exists();
    }

    public function view(User $user, CompanyProfile $profile): bool
    {
        return $this->viewAny($user) && (int) $profile->company_id === $user->default_company_id;
    }

    public function update(User $user, CompanyProfile $profile): bool
    {
        return $this->view($user, $profile);
    }
}
