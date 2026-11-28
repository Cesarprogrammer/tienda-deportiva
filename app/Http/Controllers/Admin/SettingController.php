<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function show()
    {
        return Setting::values();
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'store_name' => 'required|string|max:80',
            'tagline' => 'nullable|string|max:120',
            'email' => 'nullable|email|max:150',
            'phone' => 'nullable|string|max:30',
            'whatsapp' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:200',
            'shipping_cost' => 'required|numeric|min:0',
            'free_shipping_from' => 'required|numeric|min:0',
            'hero_title' => 'required|string|max:80',
            'hero_subtitle' => 'nullable|string|max:250',
            'announcement' => 'nullable|string|max:150',
            'bank_info' => 'nullable|string|max:250',
        ], [], ['store_name' => 'nombre de la tienda', 'shipping_cost' => 'costo de envío', 'free_shipping_from' => 'envío gratis desde']);

        Setting::put($data);
        return Setting::values();
    }
}
