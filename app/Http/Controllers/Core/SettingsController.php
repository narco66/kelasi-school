<?php

namespace App\Http\Controllers\Core;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function index(): Response
    {
        $this->authorize('etablissement.edit');

        return Inertia::render('Core/Settings/Index');
    }
}
