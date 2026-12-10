<?php

namespace App\Http\Controllers\Pos;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PosPreviewController extends Controller
{
    public function __invoke(Request $request): View
    {
        /** @var User $staffUser */
        $staffUser = $request->user();
        $staffUser->loadMissing('store:id,name,code');

        return view('pos.index', [
            'staffUser' => $staffUser,
            'storeLabel' => $staffUser->store?->name ?? 'All stores',
        ]);
    }
}
