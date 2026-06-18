<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attack;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AttackController extends Controller
{
    // GET /api/attacks
    public function index(Request $request): JsonResponse
    {
        $query = Attack::query()->orderBy('timestamp', 'desc');

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('severity')) {
            $query->where('severity', $request->severity);
        }
        if ($request->filled('country')) {
            $query->where('country', $request->country);
        }

        return response()->json($query->get());
    }

    // GET /api/stats
    public function stats(): JsonResponse
    {
        $cutoff = Carbon::now()->subHours(24);

        $total   = Attack::count();
        $last24h = Attack::where('timestamp', '>=', $cutoff)->count();

        $topCountries = Attack::selectRaw('country, country_code, COUNT(*) as count')
            ->groupBy('country', 'country_code')
            ->orderByDesc('count')
            ->limit(5)
            ->get();

        // Dynamic country list for filter dropdowns (all distinct countries in DB)
        $countriesList = Attack::selectRaw('DISTINCT country, country_code')
            ->orderBy('country')
            ->get()
            ->map(fn($r) => ['country' => $r->country, 'code' => $r->country_code]);

        $byType = Attack::selectRaw('type, COUNT(*) as count')
            ->groupBy('type')
            ->orderByDesc('count')
            ->get();

        $cowrieTypes   = ['ssh_bruteforce', 'port_scan', 'http_flood'];
        $mailoneyTypes = ['smtp_attack'];

        $bySource = [
            'Cowrie'   => Attack::whereIn('type', $cowrieTypes)->count(),
            'Mailoney' => Attack::whereIn('type', $mailoneyTypes)->count(),
        ];

        // Attacks per hour for last 24 hours (buckets 0-23)
        $byHourRaw = Attack::selectRaw("strftime('%H', timestamp) as hour, COUNT(*) as count")
            ->where('timestamp', '>=', $cutoff)
            ->groupByRaw("strftime('%H', timestamp)")
            ->get()
            ->keyBy('hour');

        $byHour = [];
        for ($h = 0; $h < 24; $h++) {
            $key = str_pad($h, 2, '0', STR_PAD_LEFT);
            $byHour[] = [
                'hour'  => $h,
                'count' => $byHourRaw->has($key) ? (int) $byHourRaw[$key]['count'] : 0,
            ];
        }

        return response()->json([
            'total'          => $total,
            'last_24h'       => $last24h,
            'top_countries'  => $topCountries,
            'countries_list' => $countriesList,
            'by_source'      => $bySource,
            'by_type'        => $byType,
            'by_hour'        => $byHour,
        ]);
    }

    // GET /api/rules — dynamic rules engine with real hit counts from DB
    public function rules(): JsonResponse
    {
        // Count real hits per attack type from the database
        $hitsByType = Attack::selectRaw('type, COUNT(*) as count')
            ->groupBy('type')
            ->get()
            ->keyBy('type');

        $get = fn(string $type) => (int) ($hitsByType[$type]['count'] ?? 0);

        $rules = [
            ['id'=>'TB-001','name'=>'SSH Brute Force Detection',  'cat'=>'Authentication', 'proto'=>'TCP',     'port'=>'22',        'action'=>'BLOCK',      'hits'=>$get('ssh_bruteforce'), 'enabled'=>true],
            ['id'=>'TB-002','name'=>'SQL Injection Attempt',       'cat'=>'Web Attack',     'proto'=>'TCP',     'port'=>'3306/5432', 'action'=>'BLOCK',      'hits'=>$get('sql_injection'),  'enabled'=>true],
            ['id'=>'TB-003','name'=>'Port Scan Detection',         'cat'=>'Reconnaissance', 'proto'=>'TCP/UDP', 'port'=>'ANY',       'action'=>'ALERT',      'hits'=>$get('port_scan'),      'enabled'=>true],
            ['id'=>'TB-004','name'=>'HTTP Flood (DDoS)',           'cat'=>'DoS/DDoS',       'proto'=>'TCP',     'port'=>'80/443',    'action'=>'RATE-LIMIT', 'hits'=>$get('http_flood'),     'enabled'=>true],
            ['id'=>'TB-005','name'=>'XSS Payload Detection',      'cat'=>'Web Attack',     'proto'=>'TCP',     'port'=>'80/443',    'action'=>'BLOCK',      'hits'=>$get('xss'),            'enabled'=>true],
            ['id'=>'TB-006','name'=>'Tor Exit Node Blocking',     'cat'=>'Anonymization',  'proto'=>'TCP',     'port'=>'ANY',       'action'=>'BLOCK',      'hits'=>Attack::where('severity','critical')->count(), 'enabled'=>true],
            ['id'=>'TB-007','name'=>'Known Malware C2 IPs',       'cat'=>'Malware',        'proto'=>'TCP/UDP', 'port'=>'ANY',       'action'=>'DROP',       'hits'=>Attack::where('severity','high')->count(),     'enabled'=>true],
            ['id'=>'TB-008','name'=>'Geo-block High Risk Regions','cat'=>'GeoFilter',      'proto'=>'ANY',     'port'=>'ANY',       'action'=>'LOG',        'hits'=>Attack::count(),        'enabled'=>true],
            ['id'=>'TB-009','name'=>'ICMP Flood Detection',       'cat'=>'DoS/DDoS',       'proto'=>'ICMP',    'port'=>'—',         'action'=>'DROP',       'hits'=>0,                      'enabled'=>false],
            ['id'=>'TB-010','name'=>'DNS Amplification Attack',   'cat'=>'DoS/DDoS',       'proto'=>'UDP',     'port'=>'53',        'action'=>'BLOCK',      'hits'=>0,                      'enabled'=>false],
        ];

        $enabled  = count(array_filter($rules, fn($r) => $r['enabled']));
        $disabled = count($rules) - $enabled;

        return response()->json([
            'rules'    => $rules,
            'enabled'  => $enabled,
            'disabled' => $disabled,
        ]);
    }


    // GET /api/live
    public function live(): JsonResponse
    {
        $attacks = Attack::orderBy('timestamp', 'desc')->limit(10)->get();
        return response()->json($attacks);
    }

    // GET /api/logs  — rich system log stream for the log terminal
    public function logs(Request $request): JsonResponse
    {
        $limit  = min((int) $request->query('limit', 100), 500);
        $attacks = Attack::orderBy('timestamp', 'desc')->limit($limit)->get();

        $typeLabel = [
            'ssh_bruteforce' => 'SSH Brute-Force',
            'sql_injection'  => 'SQL Injection',
            'port_scan'      => 'Port Scan',
            'http_flood'     => 'HTTP Flood / DDoS',
            'xss'            => 'XSS Injection',
            'smtp_attack'    => 'SMTP Relay Attempt',
        ];
        $sevAction = [
            'critical' => 'DROP + BLOCK',
            'high'     => 'BLOCK',
            'medium'   => 'RATE-LIMIT',
            'low'      => 'LOG',
        ];
        $sevCode = [
            'critical' => 'CRIT',
            'high'     => 'HIGH',
            'medium'   => 'WARN',
            'low'      => 'INFO',
        ];

        $logs = $attacks->map(function ($a) use ($typeLabel, $sevAction, $sevCode) {
            $label  = $typeLabel[$a->type]  ?? strtoupper($a->type);
            $action = $sevAction[$a->severity] ?? 'LOG';
            $code   = $sevCode[$a->severity]   ?? 'INFO';

            // Build multi-line log message
            $messages = [
                "[DETECT] {$label} detected from {$a->ip} ({$a->country}, {$a->city})",
                "[GEO]    Source: {$a->country} [{$a->country_code}] · Coords: {$a->latitude},{$a->longitude}",
                "[PROTO]  Target port {$a->port} · Severity: " . strtoupper($a->severity) . " · Action: {$action}",
                "[IPS]    Rule triggered → {$action} applied to {$a->ip}:{$a->port}",
            ];

            return [
                'id'        => $a->id,
                'timestamp' => $a->timestamp,
                'ip'        => $a->ip,
                'country'   => $a->country,
                'country_code' => $a->country_code,
                'city'      => $a->city,
                'type'      => $a->type,
                'type_label'=> $label,
                'severity'  => $a->severity,
                'sev_code'  => $code,
                'port'      => $a->port,
                'action'    => $action,
                'messages'  => $messages,
                'latitude'  => $a->latitude,
                'longitude' => $a->longitude,
            ];
        });

        return response()->json($logs);
    }

    // POST /api/generate  — insert 1 random fake attack
    public function generate(): JsonResponse
    {
        $countries = [
            ['name' => 'China',   'code' => 'CN', 'cities' => ['Beijing','Shanghai','Shenzhen'],       'lat'=>[18,53],  'lon'=>[73,135]],
            ['name' => 'Russia',  'code' => 'RU', 'cities' => ['Moscow','Saint Petersburg','Kazan'],   'lat'=>[50,70],  'lon'=>[30,135]],
            ['name' => 'Romania', 'code' => 'RO', 'cities' => ['Bucharest','Cluj-Napoca','Timișoara'], 'lat'=>[43,48],  'lon'=>[20,30]],
            ['name' => 'Brazil',  'code' => 'BR', 'cities' => ['São Paulo','Rio de Janeiro'],          'lat'=>[-33,-5], 'lon'=>[-72,-35]],
            ['name' => 'USA',     'code' => 'US', 'cities' => ['Los Angeles','Chicago','Houston'],     'lat'=>[25,49],  'lon'=>[-125,-65]],
            ['name' => 'Nigeria', 'code' => 'NG', 'cities' => ['Lagos','Abuja','Kano'],                'lat'=>[4,14],   'lon'=>[3,15]],
            ['name' => 'Iran',    'code' => 'IR', 'cities' => ['Tehran','Mashhad','Isfahan'],          'lat'=>[25,40],  'lon'=>[44,63]],
            ['name' => 'Ukraine', 'code' => 'UA', 'cities' => ['Kyiv','Kharkiv','Odessa'],             'lat'=>[44,52],  'lon'=>[22,40]],
        ];
        $types      = ['ssh_bruteforce','sql_injection','port_scan','http_flood','xss'];
        $severities = ['low','medium','high','critical'];
        $portMap    = ['ssh_bruteforce'=>[22],'sql_injection'=>[3306,5432,1433],'port_scan'=>[21,22,80,443,3389],'http_flood'=>[80,443,8080],'xss'=>[80,443,8000]];

        $country  = $countries[array_rand($countries)];
        $type     = $types[array_rand($types)];
        $severity = $severities[array_rand($severities)];
        $ports    = $portMap[$type];
        $lat      = $country['lat'][0] + mt_rand() / mt_getrandmax() * ($country['lat'][1] - $country['lat'][0]);
        $lon      = $country['lon'][0] + mt_rand() / mt_getrandmax() * ($country['lon'][1] - $country['lon'][0]);

        $first = random_int(1, 223);
        while (in_array($first, [10, 127, 169, 172, 192])) {
            $first = random_int(1, 223);
        }
        $ip = $first . '.' . random_int(0, 255) . '.' . random_int(0, 255) . '.' . random_int(1, 254);

        $attack = Attack::create([
            'ip'           => $ip,
            'country'      => $country['name'],
            'country_code' => $country['code'],
            'city'         => $country['cities'][array_rand($country['cities'])],
            'latitude'     => round($lat, 4),
            'longitude'    => round($lon, 4),
            'type'         => $type,
            'severity'     => $severity,
            'port'         => $ports[array_rand($ports)],
            'timestamp'    => Carbon::now()->format('Y-m-d H:i:s'),
        ]);

        return response()->json($attack, 201);
    }
}
