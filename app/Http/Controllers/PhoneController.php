<?php

namespace App\Http\Controllers;

use App\Models\Phone;
use Illuminate\Http\RedirectResponse;

class PhoneController extends Controller
{
    public function toggle(Phone $phone): RedirectResponse
    {
        $phone->status = $phone->status->opposite();
        $phone->save();

        return redirect()
            ->back()
            ->with('status', 'Estado del teléfono actualizado.');
    }
}
