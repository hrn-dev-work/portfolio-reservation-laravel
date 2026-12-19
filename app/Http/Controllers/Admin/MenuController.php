<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function index()
    {
        return view('admin.menus.index', ['menus' => Menu::orderBy('id')->get()]);
    }

    public function create()
    {
        return view('admin.menus.form', ['menu' => new Menu(['is_active' => true, 'duration_minutes' => 60])]);
    }

    public function store(Request $request)
    {
        Menu::create($this->validated($request));

        return redirect()->route('admin.menus.index')->with('status', 'メニューを登録しました。');
    }

    public function edit(Menu $menu)
    {
        return view('admin.menus.form', ['menu' => $menu]);
    }

    public function update(Request $request, Menu $menu)
    {
        $menu->update($this->validated($request));

        return redirect()->route('admin.menus.index')->with('status', 'メニューを更新しました。');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'duration_minutes' => ['required', 'integer', 'min:30', 'max:300', 'multiple_of:'.config('shop.slot_minutes')],
            'price' => ['required', 'integer', 'min:0', 'max:1000000'],
        ], [], ['name' => 'メニュー名', 'duration_minutes' => '所要時間', 'price' => '料金']);

        return $data + ['is_active' => $request->boolean('is_active')];
    }
}
