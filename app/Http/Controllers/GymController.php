<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\GymResource;
use App\Support\CurrentGym;

class GymController extends Controller
{
    public function show(CurrentGym $currentGym): GymResource
    {
        return GymResource::make($currentGym->get());
    }
}
