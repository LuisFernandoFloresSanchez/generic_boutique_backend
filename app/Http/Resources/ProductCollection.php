<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class ProductCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'current_page' => $this->currentPage(),
            'total_pages' => $this->lastPage(),
            'total_items' => $this->total(),
            'products' => ProductResource::collection($this->items()),
        ];
    }

    /**
     * Customize the outer response.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function withResponse($request, $response)
    {
        $response->setData($this->toArray($request));
    }
}
