<?php

namespace App\Http\Controllers;

use App\Domain\ProductPreview;
use Illuminate\Http\Request;

class PreviewController extends Controller
{
    public function __invoke(Request $request, ProductPreview $preview)
    {
        $url = clean_url($request->query('url'));

        return response()->json($url ? (object) $preview->fetch($url) : (object) [], options: JSON_UNESCAPED_UNICODE);
    }
}
