<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attack;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class IngestController extends Controller
{
    private array $eventMap = [
        // ── Cowrie (SSH honeypot) ──────────────────────────────
        'cowrie.login.failed'          => ['ssh_bruteforce', 'medium'],
        'cowrie.login.success'         => ['ssh_bruteforce', 'critical'],
        'cowrie.command.input'         => ['ssh_bruteforce', 'high'],
        'cowrie.command.failed'        => ['ssh_bruteforce', 'medium'],
        'cowrie.session.connect'       => ['port_scan',      'low'],
        'cowrie.session.closed'        => ['port_scan',      'low'],
        'cowrie.session.file_download' => ['http_flood',     'high'],
        'cowrie.session.file_upload'   => ['http_flood',     'critical'],
        'cowrie.client.fingerprint'    => ['port_scan',      'low'],
        'cowrie.client.version'        => ['port_scan',      'medium'],
        'cowrie.direct-tcpip.request'  => ['port_scan',      'medium'],
        'cowrie.direct-tcpip.data'     => ['http_flood',     'medium'],

        // ── Mailoney (SMTP honeypot) ────────────────────────────
        'mailoney.smtp.session'        => ['smtp_attack',    'high'],

        // ── Conpot (ICS/SCADA honeypot) ───────────────────────
        'conpot.modbus.request'        => ['port_scan',      'high'],
        'conpot.s7comm.request'        => ['port_scan',      'high'],
        'conpot.snmp.request'          => ['port_scan',      'medium'],
        'conpot.http.request'          => ['http_flood',     'medium'],
        'conpot.ftp.request'           => ['ssh_bruteforce', 'medium'],
        'conpot.enip.request'          => ['port_scan',      'high'],
        'conpot.bacnet.request'        => ['port_scan',      'medium'],
        'conpot.ipmi.request'          => ['port_scan',      'medium'],
        'conpot.tftp.request'          => ['port_scan',      'low'],
        'conpot.session.connect'       => ['port_scan',      'low'],
    ];

    /**
     * POST /api/ingest
     * Accepts one or an array of Cowrie JSON events.
     * Header: X-Ingest-Key: <COWRIE_INGEST_KEY>
     */
    public function ingest(Request $request): JsonResponse
    {
        // ── 1. Auth ──────────────────────────────────────────
        $key = $request->header('X-Ingest-Key');
        if (empty($key) || $key !== config('services.cowrie.ingest_key')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        // ── 2. Parse body ─────────────────────────────────────
        $body = $request->json()->all();

        // Accept single event OR array of events
        $events = isset($body['eventid']) ? [$body] : array_values($body);

        $created = [];
        foreach ($events as $event) {
            $attack = $this->processEvent($event);
            if ($attack) {
                $created[] = $attack;
            }
        }

        return response()->json([
            'ingested' => count($created),
            'attacks'  => $created,
        ], 201);
    }

    private function processEvent(array $event): ?Attack
    {
        $eventId = $event['eventid'] ?? null;
        $srcIp   = $event['src_ip']  ?? null;

        if (!$eventId || !$srcIp) {
            return null;
        }

        // Skip non-attack events
        if (!isset($this->eventMap[$eventId])) {
            return null;
        }

        // Skip RFC-1918 / loopback / reserved IPs (attacker IPs only)
        if ($this->isPrivateIp($srcIp)) {
            return null;
        }

        [$type, $severity] = $this->eventMap[$eventId];

        // Upgrade severity if login succeeded
        if ($eventId === 'cowrie.login.success') {
            $severity = 'critical';
        }

        // ── 3. Geolocate (cached 24h per IP) ──────────────────
        $geo = $this->geolocate($srcIp);

        // ── 4. Port detection ──────────────────────────────────
        $port = $event['dest_port'] ?? $this->defaultPort($type);

        // ── 5. Timestamp ───────────────────────────────────────
        $ts = isset($event['timestamp'])
            ? Carbon::parse($event['timestamp'])->format('Y-m-d H:i:s')
            : Carbon::now()->format('Y-m-d H:i:s');

        // ── 6. Insert ──────────────────────────────────────────
        try {
            $attack = Attack::create([
                'ip'           => $srcIp,
                'country'      => $geo['country']      ?? 'Unknown',
                'country_code' => $geo['countryCode']  ?? 'XX',
                'city'         => $geo['city']         ?? 'Unknown',
                'latitude'     => $geo['lat']          ?? 0.0,
                'longitude'    => $geo['lon']          ?? 0.0,
                'type'         => $type,
                'severity'     => $severity,
                'port'         => (int) $port,
                'timestamp'    => $ts,
            ]);

            Log::info("ThreatBoard ingest: {$srcIp} [{$type}/{$severity}] from {$geo['country']} via cowrie:{$eventId}");

            return $attack;
        } catch (\Throwable $e) {
            Log::error("ThreatBoard ingest error: " . $e->getMessage());
            return null;
        }
    }

    // ── Geolocation via ip-api.com (free, no key needed) ──────
    private function geolocate(string $ip): array
    {
        $cacheKey = "geo:{$ip}";

        return Cache::remember($cacheKey, 86400, function () use ($ip) {
            try {
                $response = Http::timeout(4)->get("http://ip-api.com/json/{$ip}", [
                    'fields' => 'status,country,countryCode,city,lat,lon',
                ]);

                if ($response->ok()) {
                    $data = $response->json();
                    if (($data['status'] ?? '') === 'success') {
                        return $data;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning("Geolocate failed for {$ip}: " . $e->getMessage());
            }

            return [
                'country'     => 'Unknown',
                'countryCode' => 'XX',
                'city'        => 'Unknown',
                'lat'         => 0.0,
                'lon'         => 0.0,
            ];
        });
    }

    private function defaultPort(string $type): int
    {
        return match ($type) {
            'ssh_bruteforce' => 22,
            'port_scan'      => 22,
            'http_flood'     => 80,
            'sql_injection'  => 3306,
            'smtp_attack'    => 25,
            default          => 22,
        };
    }

    private function isPrivateIp(string $ip): bool
    {
        // ── En mode lab/local, on accepte toutes les IPs (Kali, Docker, VM) ──
        // Utile pour les démonstrations et tests depuis un réseau local
        if (config('app.env') === 'local') {
            return false;
        }

        // Allow Docker bridge IPs (172.x.x.x) for Conpot honeypot events
        if (str_starts_with($ip, '172.')) {
            return false;
        }

        return filter_var($ip, FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }
}
