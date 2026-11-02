<?php

namespace App\Http\Controllers;

use App\Services\ImageText;
use Illuminate\Http\Request;
use RuntimeException;

/** POST /search/image  (image file) -> {ok, text, query}. Used by the camera button in the search bar. */
class ImageSearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $request->validate(['image' => 'required|file|mimes:jpg,jpeg,png,webp,bmp,gif|max:4096']);

        try {
            $text = ImageText::read($request->file('image')->getRealPath()); // the image is never stored
        } catch (RuntimeException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['ok' => false, 'message' => 'Image search is not available right now.'], 500);
        }

        $query = ImageText::toQuery($text);
        if ($query === '') {
            return response()->json(['ok' => false, 'message' => 'No text was found in the image. Try a clearer photo.'], 422);
        }

        return response()->json(['ok' => true, 'text' => $text, 'query' => $query]);
    }
}
