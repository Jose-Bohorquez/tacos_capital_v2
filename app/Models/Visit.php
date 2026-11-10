<?php

/**
 * Contador de visitas propio (sin cookies ni IP guardada).
 * visitante = hash corto de IP+navegador+día con secreto del servidor: cuenta únicos por día sin identificar a nadie.
 */
final class Visit
{
    private const BOTS = '/bot|crawl|spider|slurp|facebookexternalhit|preview|monitor|uptime|curl|wget|python|java|headless|lighthouse|pingdom|go-http/i';
    private const RUTAS = '#^/(productos|contacto|producto/[^/]+|tacos-de-billar-bogota|virolas-y-suelas-de-billar|personalizacion-de-tacos-de-billar)?$#';

    public static function hoy(): string
    {
        return (new DateTime('now', new DateTimeZone('America/Bogota')))->format('Y-m-d');
    }

    /** Nunca debe romper la página: cualquier fallo se ignora. */
    public static function registrar(string $metodo, string $ruta): void
    {
        try {
            $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
            if ($metodo !== 'GET' || $ua === '' || preg_match(self::BOTS, $ua) || !preg_match(self::RUTAS, $ruta)) {
                return;
            }
            $fecha = self::hoy();
            $visitante = substr(hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . $ua . '|' . $fecha . '|' . Env::get('DB_PASSWORD')), 0, 16);
            Database::connection()
                ->prepare('INSERT INTO visits (fecha, ruta, visitante) VALUES (:f, :r, :v)')
                ->execute(['f' => $fecha, 'r' => substr($ruta === '' ? '/' : $ruta, 0, 200), 'v' => $visitante]);
        } catch (Throwable $e) {
            // tabla ausente o BD caída: no afecta al visitante
        }
    }

    /** @return array{hoy:int,unicosHoy:int,sem:int,mes:int,total:int,dias:array,top:array}|null null si la tabla no existe */
    public static function resumen(): ?array
    {
        try {
            $db = Database::connection();
            $hoy = self::hoy();
            $d = fn(int $n) => (new DateTime($hoy))->modify("-{$n} day")->format('Y-m-d');
            $uno = function (string $sql, array $p = []) use ($db) {
                $s = $db->prepare($sql);
                $s->execute($p);
                return (int) $s->fetchColumn();
            };
            $porDia = $db->prepare('SELECT fecha, COUNT(*) c FROM visits WHERE fecha >= :d GROUP BY fecha');
            $porDia->execute(['d' => $d(6)]);
            $mapa = array_column($porDia->fetchAll(), 'c', 'fecha');
            $dias = [];
            for ($i = 6; $i >= 0; $i--) {
                $f = $d($i);
                $dias[] = ['fecha' => $f, 'n' => (int) ($mapa[$f] ?? 0)];
            }
            $top = $db->prepare(
                "SELECT v.ruta, COUNT(*) c, p.nombre FROM visits v
                 LEFT JOIN products p ON v.ruta = CONCAT('/producto/', p.slug)
                 WHERE v.fecha >= :d AND v.ruta <> '/' GROUP BY v.ruta, p.nombre ORDER BY c DESC LIMIT 5"
            );
            $top->execute(['d' => $d(29)]);

            return [
                'hoy' => $uno('SELECT COUNT(*) FROM visits WHERE fecha = :d', ['d' => $hoy]),
                'unicosHoy' => $uno('SELECT COUNT(DISTINCT visitante) FROM visits WHERE fecha = :d', ['d' => $hoy]),
                'sem' => $uno('SELECT COUNT(*) FROM visits WHERE fecha >= :d', ['d' => $d(6)]),
                'mes' => $uno('SELECT COUNT(*) FROM visits WHERE fecha >= :d', ['d' => $d(29)]),
                'total' => $uno('SELECT COUNT(*) FROM visits'),
                'dias' => $dias,
                'top' => $top->fetchAll(),
            ];
        } catch (Throwable $e) {
            return null;
        }
    }
}
