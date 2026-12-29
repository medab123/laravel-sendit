# Laravel Sendit

A Laravel client for the [Sendit.ma](https://app.sendit.ma/api/documentation) delivery API (Morocco): parcels, cities, labels, pickups, returns, warehouse stock, invoices, and status webhooks.

This is an unofficial package, not made or endorsed by Sendit.

Requires PHP 8.3+ and Laravel 12 or 13.

## Install

```bash
composer config repositories.laravel-sendit vcs https://github.com/medab123/laravel-sendit
composer require medox/laravel-sendit
```

The first line is needed because the package is installed from GitHub, not Packagist.

Create your keys in Sendit under **Modifier mon profil → Intégration API**, then add them to `.env`:

```dotenv
SENDIT_PUBLIC_KEY=
SENDIT_SECRET_KEY=
```

Check them (this only reads, it creates nothing):

```bash
php artisan sendit:check
```

To change the other settings: `php artisan vendor:publish --tag=sendit-config`.

## Send a parcel

```php
use Medox\Sendit\DTO\NewDelivery;
use Medox\Sendit\Facades\Sendit;

$pickup = Sendit::districts()->pickupCities();               // [['id' => 46, 'name' => 'Casablanca', …], …]
$cities = Sendit::districts()->search('Khouribga', 46)->items; // id, name, arabic_name, price, delais

$parcel = Sendit::deliveries()->create(new NewDelivery(
    pickupDistrictId: 46,
    districtId: $cities[0]['id'],
    name: 'Ahmed Bennani',
    phone: '+212 600 000 000',   // sent as 0600000000
    address: '12 rue des Orangers',
    amount: 199,                 // what the courier collects; 0 when already paid
    reference: 'ORDER-1',
    products: 'Robe taille M',
    allowOpen: true,
));

$parcel['code'];     // tracking code: keep it with your order
$parcel['labelUrl']; // label, valid 24 hours
```

```php
Sendit::deliveries()->find('DXXXXXXX');
Sendit::deliveries()->update('DXXXXXXX', ['amount' => 150]);
Sendit::deliveries()->delete('DXXXXXXX');
Sendit::deliveries()->labels(['D1', 'D2']);                  // link to one PDF, 50 labels at most
Sendit::deliveries()->list(['status' => 'DELIVERED'])->items; // one page
Sendit::deliveries()->all(['status' => 'DELIVERED']);         // every page, lazily

Sendit::pickups()->create([
    'district_id' => 46, 'name' => 'My shop', 'phone' => '0600000000', 'address' => '…',
    'deliveries' => ['D1', 'D2'],
]);
```

`returns()`, `products()`, `stockIn()`, `stockOut()`, `packagings()` and `invoices()` work the same way, with Sendit's own field names. Packagings and invoices are read-only.

## Follow parcels with webhooks

The package adds `POST /sendit/webhook`. Give its full address to Sendit under **Intégration API → Intégration Webhooks**, for the same API key as in your `.env`: Sendit signs each notice with that key's secret.

```php
use Medox\Sendit\Enums\DeliveryStatus;
use Medox\Sendit\Events\DeliveryStatusUpdated;

Event::listen(function (DeliveryStatusUpdated $event) {
    $order = Order::where('tracking_code', $event->code)->first();

    match (true) {
        $order === null => null,
        $event->status === DeliveryStatus::Delivered => $order->markDelivered(),
        $event->status?->isFailed() => $order->markRefused(),
        default => null,
    };
});
```

- Signatures are checked, and a notice sent twice raises the event once.
- If your listener throws, Sendit gets a 500 and sends the notice again (up to 5 tries). Answer within 10 seconds: queue slow work.
- Notices can arrive out of order. When it matters, read the parcel again with `deliveries()->find()`.
- `$event->status` is `null` for a status this package does not know yet; `$event->payload` always has everything Sendit sent.

## Errors

Every refusal throws a `Medox\Sendit\Exceptions\SenditException`, with Sendit's message, `$status` and `$body`:

| Exception | When |
|---|---|
| `AuthenticationException` | keys, account or action refused |
| `ValidationException` | data refused; `errors()` names the fields when Sendit does |
| `NotFoundException` | no such item on your account |
| `ConflictException` | not possible in the item's present state |
| `RateLimitException` | more than 300 calls a minute: wait one minute |
| `SenditException` | anything else: no answer, maintenance, server error |

**Calls are not retried.** After a timeout the parcel may already exist, so look for your `reference` before creating it again. Only an expired token is handled for you: the package signs in again and repeats the refused call once.

## Test your app

```php
Http::fake([
    'app.sendit.ma/api/v1/login' => Http::response(['success' => true, 'data' => ['token' => 'test']]),
    'app.sendit.ma/api/v1/deliveries' => Http::response(['success' => true, 'data' => ['code' => 'D1']]),
]);
```

## License

MIT
