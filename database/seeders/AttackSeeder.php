<?php

namespace Database\Seeders;

use App\Models\Attack;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class AttackSeeder extends Seeder
{
    private array $countries = [
        ['name' => 'China',   'code' => 'CN', 'cities' => ['Beijing','Shanghai','Shenzhen','Guangzhou','Chengdu'],   'lat' => [18,53],  'lon' => [73,135]],
        ['name' => 'Russia',  'code' => 'RU', 'cities' => ['Moscow','Saint Petersburg','Novosibirsk','Kazan','Omsk'], 'lat' => [50,70],  'lon' => [30,135]],
        ['name' => 'Romania', 'code' => 'RO', 'cities' => ['Bucharest','Cluj-Napoca','Timișoara','Iași','Brașov'],   'lat' => [43,48],  'lon' => [20,30]],
        ['name' => 'Brazil',  'code' => 'BR', 'cities' => ['São Paulo','Rio de Janeiro','Brasília','Salvador','Fortaleza'], 'lat' => [-33,-5], 'lon' => [-72,-35]],
        ['name' => 'USA',     'code' => 'US', 'cities' => ['Los Angeles','Chicago','Houston','Phoenix','Dallas'],     'lat' => [25,49],  'lon' => [-125,-65]],
        ['name' => 'Nigeria', 'code' => 'NG', 'cities' => ['Lagos','Abuja','Kano','Ibadan','Port Harcourt'],         'lat' => [4,14],   'lon' => [3,15]],
        ['name' => 'Iran',    'code' => 'IR', 'cities' => ['Tehran','Mashhad','Isfahan','Karaj','Tabriz'],           'lat' => [25,40],  'lon' => [44,63]],
        ['name' => 'Ukraine', 'code' => 'UA', 'cities' => ['Kyiv','Kharkiv','Odessa','Dnipro','Lviv'],              'lat' => [44,52],  'lon' => [22,40]],
        ['name' => 'India',   'code' => 'IN', 'cities' => ['Mumbai','Delhi','Bangalore','Chennai','Kolkata'],        'lat' => [8,37],   'lon' => [68,97]],
        ['name' => 'Germany', 'code' => 'DE', 'cities' => ['Berlin','Hamburg','Munich','Cologne','Frankfurt'],       'lat' => [47,55],  'lon' => [6,15]],
    ];

    private array $typeWeights = [
        'ssh_bruteforce' => 40,
        'port_scan'      => 20,
        'sql_injection'  => 15,
        'http_flood'     => 15,
        'xss'            => 10,
    ];

    private array $severityWeights = [
        'medium'   => 40,
        'high'     => 30,
        'low'      => 20,
        'critical' => 10,
    ];

    private array $portsByType = [
        'ssh_bruteforce' => [22],
        'sql_injection'  => [3306, 5432, 1433, 8080],
        'port_scan'      => [21, 22, 23, 25, 53, 80, 443, 3389, 8080],
        'http_flood'     => [80, 443, 8080, 8443],
        'xss'            => [80, 443, 8000, 8080],
    ];

    public function run(): void
    {
        $attacks = [];
        $now = Carbon::now();

        for ($i = 0; $i < 300; $i++) {
            $country = $this->weightedRandom($this->countries, null, true);
            $type    = $this->weightedRandom($this->typeWeights);
            $severity = $this->weightedRandom($this->severityWeights);
            $ports   = $this->portsByType[$type];
            $port    = $ports[array_rand($ports)];

            // Bias timestamps toward night hours (22:00–04:00)
            $daysAgo = random_int(0, 6);
            $nightBias = random_int(0, 100) < 65; // 65% chance night
            if ($nightBias) {
                $hour = random_int(0, 100) < 50 ? random_int(22, 23) : random_int(0, 4);
            } else {
                $hour = random_int(5, 21);
            }
            $ts = $now->copy()->subDays($daysAgo)->setHour($hour)->setMinute(random_int(0, 59))->setSecond(random_int(0, 59));

            $lat = $country['lat'][0] + mt_rand() / mt_getrandmax() * ($country['lat'][1] - $country['lat'][0]);
            $lon = $country['lon'][0] + mt_rand() / mt_getrandmax() * ($country['lon'][1] - $country['lon'][0]);

            $attacks[] = [
                'ip'           => $this->randomIp(),
                'country'      => $country['name'],
                'country_code' => $country['code'],
                'city'         => $country['cities'][array_rand($country['cities'])],
                'latitude'     => round($lat, 4),
                'longitude'    => round($lon, 4),
                'type'         => $type,
                'severity'     => $severity,
                'port'         => $port,
                'timestamp'    => $ts->format('Y-m-d H:i:s'),
                'created_at'   => $ts->format('Y-m-d H:i:s'),
                'updated_at'   => $ts->format('Y-m-d H:i:s'),
            ];
        }

        // Chunk insert for performance
        foreach (array_chunk($attacks, 50) as $chunk) {
            Attack::insert($chunk);
        }
    }

    private function weightedRandom(array $items, ?array $weights = null, bool $isArray = false): mixed
    {
        if ($isArray) {
            // uniform random for array of countries
            return $items[array_rand($items)];
        }
        $total = array_sum($items);
        $rand  = random_int(1, $total);
        $cumulative = 0;
        foreach ($items as $item => $weight) {
            $cumulative += $weight;
            if ($rand <= $cumulative) {
                return $item;
            }
        }
        return array_key_first($items);
    }

    private function randomIp(): string
    {
        // Avoid reserved ranges
        $first = random_int(1, 223);
        while (in_array($first, [10, 127, 169, 172, 192])) {
            $first = random_int(1, 223);
        }
        return $first . '.' . random_int(0, 255) . '.' . random_int(0, 255) . '.' . random_int(1, 254);
    }
}
