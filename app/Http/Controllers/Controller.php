<?php

namespace App\Http\Controllers;

use App\Models\Wedding;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

abstract class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    protected function wedding(): Wedding
    {
        $wedding = auth()->user()?->currentFamily?->wedding;

        abort_unless($wedding, 404, __('wedding.missing'));

        return $wedding;
    }
}
