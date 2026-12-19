<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.customers.index', [
            'customers' => Customer::search($request->query('q'))
                ->withCount(['reservations' => fn ($q) => $q->booked()])
                ->orderBy('kana')->orderBy('id')
                ->paginate(20)->withQueryString(),
            'q' => $request->query('q'),
        ]);
    }

    public function create()
    {
        return view('admin.customers.form', ['customer' => new Customer]);
    }

    public function store(Request $request)
    {
        $customer = Customer::create($this->validated($request));

        return redirect()->route('admin.customers.show', $customer)->with('status', '顧客を登録しました。');
    }

    public function show(Customer $customer)
    {
        return view('admin.customers.show', [
            'customer' => $customer,
            'reservations' => $customer->reservations()->with('menu')->latest('starts_at')->get(),
        ]);
    }

    public function edit(Customer $customer)
    {
        return view('admin.customers.form', ['customer' => $customer]);
    }

    public function update(Request $request, Customer $customer)
    {
        $customer->update($this->validated($request));

        return redirect()->route('admin.customers.show', $customer)->with('status', '顧客情報を更新しました。');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'kana' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'note' => ['nullable', 'string', 'max:2000'],
        ], [], ['name' => 'お名前', 'kana' => 'ふりがな', 'email' => 'メールアドレス', 'phone' => '電話番号', 'note' => '来店メモ']);
    }
}
