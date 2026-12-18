<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    // $this->authorize('update', $note) checks the policy in app/Policies (SDD 8.2).
    use AuthorizesRequests;
}
