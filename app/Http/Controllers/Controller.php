<?php

namespace App\Http\Controllers;

use App\Models\Perangkat;
use Illuminate\Http\Request;

abstract class Controller
{
    /** Perangkat yang sudah dikenali middleware "perangkat". */
    protected function aku(Request $request): Perangkat
    {
        return $request->attributes->get('perangkat');
    }
}
