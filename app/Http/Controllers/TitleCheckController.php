<?php

namespace App\Http\Controllers;

use App\Services\TitleCheck;
use Illuminate\Http\Request;

/** GET /check-title?title=...: published papers whose titles are most like a planned title (App\Services\TitleCheck). */
class TitleCheckController extends Controller
{
    public function __invoke(Request $request)
    {
        $title = $request->query('title');
        $title = is_string($title) ? mb_substr(trim($title), 0, 255) : '';
        $matches = $title === '' ? [] : TitleCheck::matches($title);

        return view('title-check', [
            'title' => $title,
            'vague' => $title !== '' && TitleCheck::words($title) === [], // only words like "a study of the"
            'groups' => array_filter([
                'Very similar: read these first' => array_filter($matches, fn ($m) => $m['score'] >= TitleCheck::VERY_SIMILAR),
                'Related' => array_filter($matches, fn ($m) => $m['score'] < TitleCheck::VERY_SIMILAR),
            ]),
        ]);
    }
}
