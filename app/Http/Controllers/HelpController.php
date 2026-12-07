<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;
use Illuminate\View\View;

class HelpController extends Controller
{
    public function __invoke(): View
    {
        $file = base_path('docs/user-guide-'.(app()->getLocale() === 'ru' ? 'ru' : 'tg').'.md');

        return view('help', ['html' => Str::markdown(file_get_contents($file), ['html_input' => 'escape'])]);
    }
}
