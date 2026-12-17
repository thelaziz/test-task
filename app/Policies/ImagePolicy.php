<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Image;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ImagePolicy
{
    public function view(User $user, Image $image): Response
    {
        return $this->owns($user, $image);
    }

    public function delete(User $user, Image $image): Response
    {
        return $this->owns($user, $image);
    }

    private function owns(User $user, Image $image): Response
    {
        return $user->id === $image->user_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
