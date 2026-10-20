<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100']]);

        $customers = Customer::query()
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(function ($q) use ($term) {
                $q->where('first_name', 'like', "%{$term}%")
                    ->orWhere('last_name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%");
            }))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('customers/index', [
            'customers' => $customers,
            'filters' => $filters + ['q' => null],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('customers/form', ['customer' => null, 'states' => config('storefolks.states')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $customer = Customer::create($data['fields']);
        $this->syncAddress($customer, $data['address']);

        return to_route('customers.show', $customer)->toast('Customer added.');
    }

    public function show(Customer $customer): Response
    {
        $customer->load('addresses');

        return Inertia::render('customers/show', [
            'customer' => $customer,
            'orders' => $customer->orders()->latest('id')->paginate(10, [
                'id', 'number', 'status', 'payment_status', 'fulfillment_status', 'total', 'placed_at',
            ], 'orders_page')->withQueryString(),
        ]);
    }

    public function edit(Customer $customer): Response
    {
        return Inertia::render('customers/form', [
            'customer' => [...$customer->toArray(), 'address' => $customer->addresses()->where('is_default', true)->first() ?? $customer->addresses()->first()],
            'states' => config('storefolks.states'),
        ]);
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $data = $this->validated($request, $customer);

        $customer->update($data['fields']);
        $this->syncAddress($customer, $data['address']);

        return to_route('customers.show', $customer)->toast('Customer saved.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $customer->delete();

        return to_route('customers.index')->toast('Customer deleted.');
    }

    /**
     * @return array{fields: array<string, mixed>, address: array<string, mixed>|null}
     */
    private function validated(Request $request, ?Customer $customer = null): array
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('customers', 'email')->where('store_id', $request->attributes->get('store')->id)->ignore($customer)],
            'phone' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'accepts_marketing' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'tags' => ['nullable', 'array', 'max:30'],
            'tags.*' => ['string', 'max:50'],
            'address' => ['nullable', 'array', 'max:10'],
            'address.name' => ['nullable', 'string', 'max:150'],
            'address.phone' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'address.line1' => ['nullable', 'string', 'max:255'],
            'address.line2' => ['nullable', 'string', 'max:255'],
            'address.city' => ['nullable', 'string', 'max:100'],
            'address.state' => ['nullable', Rule::in(config('storefolks.states'))],
            'address.pincode' => ['nullable', 'regex:/^[1-9]\d{5}$/'],
        ], [
            'phone.regex' => 'Enter a valid 10-digit Indian mobile number.',
            'address.pincode.regex' => 'Enter a valid 6-digit PIN code.',
        ]);

        return [
            'fields' => collect($data)->only(['first_name', 'last_name', 'email', 'phone', 'accepts_marketing', 'notes', 'tags'])->all(),
            'address' => $data['address'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $address
     */
    private function syncAddress(Customer $customer, ?array $address): void
    {
        if (! $address || blank($address['line1'] ?? null)) {
            return;
        }

        $customer->addresses()->updateOrCreate(
            ['is_default' => true],
            [
                'name' => ($address['name'] ?? null) ?: $customer->full_name,
                'phone' => $address['phone'] ?? null,
                'line1' => $address['line1'],
                'line2' => $address['line2'] ?? null,
                'city' => $address['city'] ?? '',
                'state' => $address['state'] ?? '',
                'pincode' => $address['pincode'] ?? '',
            ],
        );
    }
}
