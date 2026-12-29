<?php

declare(strict_types=1);

namespace Medox\Sendit\Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Medox\Sendit\DTO\NewDelivery;
use Medox\Sendit\Exceptions\ValidationException;
use Medox\Sendit\Facades\Sendit;
use Medox\Sendit\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class ResourcesTest extends TestCase
{
    /** @param  array<string, mixed>  $routes */
    private function fake(array $routes): void
    {
        $fakes = [self::API.'login' => Http::response($this->loginBody())];
        foreach ($routes as $path => $answer) {
            $fakes[self::API.$path] = $answer;
        }
        Http::fake($fakes);
    }

    public function test_it_creates_a_parcel(): void
    {
        $this->fake(['deliveries' => Http::response(['success' => true, 'data' => ['code' => 'D1', 'status' => 'PENDING', 'labelUrl' => 'https://x.test/l.pdf']])]);

        $parcel = Sendit::deliveries()->create(new NewDelivery(
            pickupDistrictId: 46, districtId: 7, name: 'سارة', phone: '+212600000000', address: 'زيتونة', amount: 100, reference: 'JN-1', allowOpen: true,
        ));

        $this->assertSame('D1', $parcel['code']);
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r->url() === self::API.'deliveries' && $r->data() == [
            'pickup_district_id' => 46, 'district_id' => 7, 'name' => 'سارة', 'phone' => '0600000000', 'address' => 'زيتونة', 'amount' => 100.0,
            'reference' => 'JN-1', 'allow_open' => 1, 'allow_try' => 0, 'products_from_stock' => 0, 'option_exchange' => 0,
        ]);
    }

    public function test_a_parcel_already_paid_keeps_its_zero_amount_and_an_exchange_names_the_old_parcel(): void
    {
        $data = (new NewDelivery(1, 2, 'A', '0600000000', 'Rue 1', 0, exchangeFor: 'D9'))->toArray();

        $this->assertSame(0.0, $data['amount']);
        $this->assertSame([1, 'D9'], [$data['option_exchange'], $data['delivery_exchange_id']]);
    }

    public function test_it_says_which_field_was_refused(): void
    {
        $this->fake(['deliveries/D1' => Http::response(['success' => false, 'message' => 'Invalide', 'data' => ['amount' => 'Nombre attendu']], 422)]);

        try {
            Sendit::deliveries()->update('D1', ['amount' => 'x']);
            $this->fail('No exception.');
        } catch (ValidationException $e) {
            $this->assertSame(['amount' => 'Nombre attendu'], $e->errors());
        }
    }

    public function test_it_deletes_with_a_safe_address(): void
    {
        $this->fake(['*' => Http::response(['success' => true, 'data' => []])]);

        Sendit::deliveries()->delete('D1/../x');

        Http::assertSent(fn (Request $r) => $r->method() === 'DELETE' && $r->url() === self::API.'deliveries/D1%2F..%2Fx');
    }

    public function test_it_reads_every_page_and_the_odd_list_of_packaged_parcels(): void
    {
        $this->fake(['deliveries?*' => Http::sequence()
            ->push(['success' => true, 'data' => [['code' => 'D1'], ['code' => 'D2']], 'total' => 3, 'current_page' => 1, 'last_page' => 2])
            ->push(['success' => true, 'data' => ['0' => ['code' => 'D3'], 'packaging_fee' => '1.40'], 'total' => 3, 'current_page' => 2, 'last_page' => 2])]);

        $this->assertSame(['D1', 'D2', 'D3'], Sendit::deliveries()->all(['status' => 'DELIVERED'])->pluck('code')->all());
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'status=DELIVERED&page=2'));
    }

    public function test_labels(): void
    {
        $this->fake(['deliveries/getlabels' => Http::response(['filePrint' => true, 'fileUrl' => 'https://x.test/a.pdf'])]);

        $this->assertSame('https://x.test/a.pdf', Sendit::deliveries()->labels(['D1', 'D2'], thermal: false));
        Http::assertSent(fn (Request $r) => $r->data() === ['codesToPrint' => 'D1,D2', 'printFormat' => 0]);

        $this->expectException(InvalidArgumentException::class);
        Sendit::deliveries()->labels(array_fill(0, 51, 'D1'));
    }

    public function test_cities(): void
    {
        $this->fake([
            'districts/pickup-cities' => Http::response(['success' => true, 'data' => [['id' => 46, 'name' => 'Casablanca']]]),
            'districts?*' => Http::response(['success' => true, 'data' => [['id' => 7, 'name' => 'Khouribga', 'price' => '35']], 'total' => 1, 'current_page' => 1, 'last_page' => 1]),
        ]);

        $this->assertSame(46, Sendit::districts()->pickupCities()[0]['id']);
        $this->assertSame(7, Sendit::districts()->search('khouribga', 46)->items[0]['id']);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'querystring=khouribga&pickup-district=46&page=1'));
    }

    public function test_pickups_take_a_list_of_codes(): void
    {
        $this->fake(['pickups' => Http::response(['success' => true, 'data' => ['code' => 'R1']])]);

        $this->assertSame('R1', Sendit::pickups()->create(['district_id' => 46, 'deliveries' => ['D1', 'D2']])['code']);
        Http::assertSent(fn (Request $r) => ($r->data()['deliveries'] ?? null) === 'D1,D2');
    }

    /** @return list<array{string, string}> */
    public static function parts(): array
    {
        return [['pickups', 'pickups'], ['returns', 'returns'], ['products', 'products'], ['stockIn', 'movements/in'],
            ['stockOut', 'movements/out'], ['packagings', 'packagings'], ['invoices', 'invoices'], ['districts', 'districts']];
    }

    #[DataProvider('parts')]
    public function test_each_part_reads_its_own_address(string $method, string $path): void
    {
        $this->fake([$path.'/X1' => Http::response(['success' => true, 'data' => ['code' => 'X1']])]);

        $this->assertSame('X1', Sendit::$method()->find('X1')['code']);
    }

    public function test_product_history(): void
    {
        $this->fake(['products/P1/movements?*' => Http::response(['success' => true, 'data' => [['id' => 1]]])]);

        $this->assertCount(1, Sendit::products()->movements('P1', ['type' => 'in'])->items);
    }

    public function test_the_check_command(): void
    {
        $this->fake(['districts/pickup-cities' => Http::response(['success' => true, 'data' => [['id' => 46]]])]);
        $this->artisan('sendit:check')->expectsOutputToContain('1 pickup cities')->expectsOutputToContain('/sendit/webhook')->assertSuccessful();
    }

    public function test_the_check_command_fails_with_wrong_keys(): void
    {
        Http::fake([self::API.'login' => Http::response(['success' => false, 'message' => 'Accès non autorisé'], 401)]);
        $this->artisan('sendit:check')->expectsOutputToContain('Accès non autorisé')->assertFailed();
    }
}
