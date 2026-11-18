<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class ProductPhotoController extends Controller
{
    public function __invoke(string $filename): Response
    {
        $photo = DB::table('product_image_files')
            ->join('product_images', 'product_images.id', '=', 'product_image_files.product_image_id')
            ->where('product_images.url', 'product-photos/'.$filename)
            ->first(['product_image_files.contents', 'product_image_files.mime_type']);

        abort_if($photo === null, 404);
        $contents = base64_decode($photo->contents, true);
        abort_if($contents === false, 404);

        return response($contents, 200, [
            'Content-Type' => $photo->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
