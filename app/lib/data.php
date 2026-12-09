<?php
declare(strict_types=1);

require_once __DIR__ . '/_deny-direct.php';

/**
 * Conteúdo do app 28 Dias em Casa.
 *
 * Fonte única de verdade dos treinos: o Guia 28 Dias em Casa (PDF).
 * Semana 1 é idêntica à página 8 real; semanas 2–4 seguem o guia.
 * Nada aqui promete resultados nem inventa exercícios.
 *
 * Níveis (conforme o guia, "Como ajustar"):
 *   Iniciante     — voltas = escritas - 1 (mín. 1), pausas maiores.
 *   Intermediário — voltas = escritas.
 *   Avançado      — voltas = escritas + 1 (máx. 3), só com boa técnica.
 * Nas sessões contínuas (Sessão 3), o nível ajusta as repetições do bloco.
 * Descanso entre exercícios e entre voltas: valores de referência
 * compatíveis com a recomendação ACSM (1–2 min entre séries).
 */
final class App28Data
{
    public const LEVELS = [
        'iniciante' => 'Iniciante',
        'intermediario' => 'Intermediário',
        'avancado' => 'Avançado',
    ];

    /** @return array<string, array<string, mixed>> */
    public static function exercises(): array
    {
        return [
            'agachamento' => [
                'name' => 'Agachamento',
                'muscles' => 'Pernas e glúteos',
                'image' => 'img/agachamento.webp',
                'steps' => [
                    'Fique em pé, pés na largura dos ombros, pontas levemente para fora.',
                    'Peito aberto, olhe para a frente.',
                    'Empurre o quadril para trás e desça como se fosse sentar, até as coxas ficarem perto da horizontal.',
                    'Empurre o chão com os calcanhares e volte a subir.',
                ],
                'tips' => [
                    'Joelhos na direção das pontas dos pés, sem fechar para dentro.',
                    'Calcanhares no chão.',
                    'Costas retas, sem curvar.',
                ],
                'easier' => 'Sente e levante de uma cadeira firme.',
                'harder' => 'Desça em 3 segundos e pare 2 segundos embaixo.',
            ],
            'flexao-inclinada' => [
                'name' => 'Flexão inclinada',
                'muscles' => 'Peito, ombros e braços',
                'image' => 'img/flexao-inclinada.webp',
                'steps' => [
                    'Apoie as mãos numa superfície firme e elevada (mesa ou balcão), na largura dos ombros.',
                    'Afaste os pés até o corpo ficar numa linha reta da cabeça aos calcanhares.',
                    'Desça o peito em direção à superfície, com os cotovelos a cerca de 45° do corpo.',
                    'Empurre a superfície e volte à posição inicial.',
                ],
                'tips' => [
                    'Quadril firme, sem deixar cair nem levantar.',
                    'Cabeça alinhada com a coluna.',
                    'Não deixe os cotovelos abrirem demais.',
                ],
                'easier' => 'Use uma superfície mais alta.',
                'harder' => 'Use uma superfície mais baixa.',
            ],
            'ponte-gluteos' => [
                'name' => 'Ponte de glúteos',
                'muscles' => 'Glúteos e parte de trás da coxa',
                'image' => 'img/ponte-gluteos.webp',
                'steps' => [
                    'Deite de costas, joelhos dobrados, pés no chão na largura do quadril.',
                    'Contraia o abdômen e levante o quadril até ombros, quadril e joelhos formarem uma linha.',
                    'Aperte os glúteos no topo.',
                    'Desça devagar.',
                ],
                'tips' => [
                    'Não arqueie a lombar.',
                    'Não empurre com o pescoço.',
                    'Pés firmes no chão.',
                ],
                'easier' => 'Suba menos, com uma amplitude menor.',
                'harder' => 'Segure 3 segundos no topo de cada repetição.',
            ],
            'bird-dog' => [
                'name' => 'Bird-dog',
                'muscles' => 'Abdômen, costas e equilíbrio',
                'image' => 'img/bird-dog.webp',
                'steps' => [
                    'Fique de quatro, mãos abaixo dos ombros e joelhos abaixo do quadril.',
                    'Estenda o braço direito e a perna esquerda ao mesmo tempo, sem balançar o quadril.',
                    'Volte devagar e troque de lado.',
                ],
                'tips' => [
                    'Quadril parado, sem girar.',
                    'Costas neutras.',
                    'Movimento lento e controlado.',
                ],
                'easier' => 'Estenda só a perna (com as mãos no chão) ou só o braço.',
                'harder' => 'Segure 5 segundos de cada lado.',
            ],
            'marcha' => [
                'name' => 'Marcha no lugar',
                'muscles' => 'Aquecimento e condicionamento',
                'image' => null,
                'steps' => [
                    'Levante os joelhos alternadamente, num ritmo confortável.',
                    'Balance os braços junto com as pernas.',
                    'Mantenha o tronco ereto e respire normalmente.',
                ],
                'tips' => [
                    'Comece devagar e aumente o ritmo aos poucos.',
                ],
                'easier' => 'Marche mais devagar, com passos curtos.',
                'harder' => 'Levante os joelhos mais altos.',
            ],
            'passos-laterais' => [
                'name' => 'Passos laterais',
                'muscles' => 'Pernas e coordenação',
                'image' => null,
                'steps' => [
                    'Dê um passo para o lado com um pé.',
                    'Junte o outro pé, mantendo os joelhos levemente dobrados.',
                    'Continue alternando o lado.',
                ],
                'tips' => [
                    'Mantenha o peito aberto e o abdômen firme.',
                ],
                'easier' => 'Faça passos mais curtos e devagar.',
                'harder' => 'Aumente a amplitude do passo.',
            ],
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function warmupSteps(): array
    {
        return [
            ['label' => 'Marcha no lugar', 'detail' => 'Ritmo confortável', 'type' => 'time', 'seconds' => 60, 'ex' => 'marcha'],
            ['label' => 'Círculos com os ombros', 'detail' => 'Para frente e para trás', 'type' => 'time', 'seconds' => 30, 'ex' => null],
            ['label' => 'Rotação suave do quadril', 'detail' => 'Círculos lentos', 'type' => 'time', 'seconds' => 30, 'ex' => null],
            ['label' => 'Agachamento leve', 'detail' => '8 repetições', 'type' => 'reps', 'reps' => 8, 'ex' => 'agachamento'],
            ['label' => 'Marcha com os joelhos mais altos', 'detail' => '1 minuto', 'type' => 'time', 'seconds' => 60, 'ex' => 'marcha'],
            ['label' => 'Respire fundo 3 vezes', 'detail' => 'Inspire pelo nariz, solte devagar', 'type' => 'tap', 'ex' => null],
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function cooldownSteps(): array
    {
        return [
            ['label' => 'Caminhada lenta pela casa', 'detail' => '1 minuto', 'type' => 'time', 'seconds' => 60, 'ex' => null],
            ['label' => 'Alongamento: parte de trás da coxa', 'detail' => '20 a 30 segundos', 'type' => 'time', 'seconds' => 30, 'ex' => null],
            ['label' => 'Alongamento: glúteos', 'detail' => '20 a 30 segundos', 'type' => 'time', 'seconds' => 30, 'ex' => null],
            ['label' => 'Alongamento: peito', 'detail' => '20 a 30 segundos', 'type' => 'time', 'seconds' => 30, 'ex' => null],
            ['label' => 'Alongamento: ombros', 'detail' => '20 a 30 segundos', 'type' => 'time', 'seconds' => 30, 'ex' => null],
            ['label' => 'Respiração lenta e profunda', 'detail' => 'Termine devagar', 'type' => 'tap', 'ex' => null],
        ];
    }

    /**
     * Os 20 treinos, exatamente como no guia.
     * 'rounds' = voltas escritas no guia; 'repeats' = repetições do bloco
     * nas sessões contínuas (Sessão 3 de cada semana).
     * @return array<string, array<string, mixed>>
     */
    public static function workouts(): array
    {
        $adjust12 = 'Iniciante — 1 a 2 voltas e pausas maiores. Intermediário — 2 voltas. Avançado — até 3 voltas, apenas se mantiver a técnica e recuperar bem. Aumente apenas uma variável de cada vez.';
        $adjust3 = 'Iniciante — 2 voltas. Intermediário — 2 a 3 voltas. Avançado — 3 voltas. Aumente apenas uma variável de cada vez.';
        $adjust4 = 'Iniciante — 1 a 2 voltas. Intermediário — 2 voltas. Avançado — 3 voltas. Aumente apenas uma variável de cada vez.';
        $restNote = 'Nos outros dois dias da semana, descanse ou faça uma caminhada tranquila e mobilidade suave.';

        return [
            'w01' => ['week' => 1, 'session' => 1, 'title' => 'Sessão 1', 'focus' => 'Aprender os movimentos', 'kind' => 'circuit', 'rounds' => 2, 'adjust' => $adjust12, 'rest' => $restNote,
                'blocks' => [['ex' => 'agachamento', 'reps' => 8], ['ex' => 'flexao-inclinada', 'reps' => 8], ['ex' => 'ponte-gluteos', 'reps' => 10], ['ex' => 'marcha', 'seconds' => 45]]],
            'w02' => ['week' => 1, 'session' => 2, 'title' => 'Sessão 2', 'focus' => 'Aprender os movimentos', 'kind' => 'circuit', 'rounds' => 2, 'adjust' => $adjust12, 'rest' => $restNote,
                'blocks' => [['ex' => 'bird-dog', 'reps' => 6, 'per_side' => true], ['ex' => 'agachamento', 'reps' => 8], ['ex' => 'passos-laterais', 'seconds' => 45], ['ex' => 'ponte-gluteos', 'reps' => 10]]],
            'w03' => ['week' => 1, 'session' => 3, 'title' => 'Sessão 3', 'focus' => 'Movimento contínuo leve', 'kind' => 'continuous', 'repeats' => 4, 'adjust' => $adjust12, 'rest' => $restNote,
                'blocks' => [['ex' => 'marcha', 'seconds' => 120], ['ex' => 'passos-laterais', 'seconds' => 60]]],
            'w04' => ['week' => 1, 'session' => 4, 'title' => 'Sessão 4', 'focus' => 'Aprender os movimentos', 'kind' => 'circuit', 'rounds' => 2, 'adjust' => $adjust12, 'rest' => $restNote,
                'blocks' => [['ex' => 'flexao-inclinada', 'reps' => 8], ['ex' => 'bird-dog', 'reps' => 6, 'per_side' => true], ['ex' => 'agachamento', 'reps' => 8], ['ex' => 'marcha', 'seconds' => 45]]],
            'w05' => ['week' => 1, 'session' => 5, 'title' => 'Sessão 5', 'focus' => 'Circuito leve', 'kind' => 'circuit', 'rounds' => 2, 'adjust' => $adjust12, 'rest' => $restNote,
                'blocks' => [['ex' => 'ponte-gluteos', 'reps' => 10], ['ex' => 'agachamento', 'reps' => 8], ['ex' => 'flexao-inclinada', 'reps' => 8], ['ex' => 'bird-dog', 'reps' => 6, 'per_side' => true]]],
            'w06' => ['week' => 2, 'session' => 1, 'title' => 'Sessão 1', 'focus' => 'Ritmo e consistência', 'kind' => 'circuit', 'rounds' => 2, 'adjust' => $adjust12, 'rest' => $restNote,
                'blocks' => [['ex' => 'agachamento', 'reps' => 10], ['ex' => 'flexao-inclinada', 'reps' => 8], ['ex' => 'ponte-gluteos', 'reps' => 12], ['ex' => 'marcha', 'seconds' => 60]]],
            'w07' => ['week' => 2, 'session' => 2, 'title' => 'Sessão 2', 'focus' => 'Ritmo e consistência', 'kind' => 'circuit', 'rounds' => 2, 'adjust' => $adjust12, 'rest' => $restNote,
                'blocks' => [['ex' => 'bird-dog', 'reps' => 8, 'per_side' => true], ['ex' => 'agachamento', 'reps' => 10], ['ex' => 'passos-laterais', 'seconds' => 60], ['ex' => 'ponte-gluteos', 'reps' => 12]]],
            'w08' => ['week' => 2, 'session' => 3, 'title' => 'Sessão 3', 'focus' => 'Movimento contínuo', 'kind' => 'continuous', 'repeats' => 5, 'adjust' => $adjust12, 'rest' => $restNote,
                'blocks' => [['ex' => 'marcha', 'seconds' => 120], ['ex' => 'passos-laterais', 'seconds' => 60]]],
            'w09' => ['week' => 2, 'session' => 4, 'title' => 'Sessão 4', 'focus' => 'Ritmo e consistência', 'kind' => 'circuit', 'rounds' => 2, 'adjust' => $adjust12, 'rest' => $restNote,
                'blocks' => [['ex' => 'flexao-inclinada', 'reps' => 10], ['ex' => 'bird-dog', 'reps' => 8, 'per_side' => true], ['ex' => 'agachamento', 'reps' => 10], ['ex' => 'marcha', 'seconds' => 60]]],
            'w10' => ['week' => 2, 'session' => 5, 'title' => 'Sessão 5', 'focus' => 'Circuito', 'kind' => 'circuit', 'rounds' => 2, 'adjust' => $adjust12, 'rest' => $restNote,
                'blocks' => [['ex' => 'ponte-gluteos', 'reps' => 12], ['ex' => 'agachamento', 'reps' => 10], ['ex' => 'flexao-inclinada', 'reps' => 10], ['ex' => 'bird-dog', 'reps' => 8, 'per_side' => true]]],
            'w11' => ['week' => 3, 'session' => 1, 'title' => 'Sessão 1', 'focus' => 'Progressão de volume', 'kind' => 'circuit', 'rounds' => 3, 'adjust' => $adjust3, 'rest' => $restNote,
                'blocks' => [['ex' => 'agachamento', 'reps' => 10], ['ex' => 'flexao-inclinada', 'reps' => 10], ['ex' => 'ponte-gluteos', 'reps' => 12], ['ex' => 'marcha', 'seconds' => 60]]],
            'w12' => ['week' => 3, 'session' => 2, 'title' => 'Sessão 2', 'focus' => 'Progressão de volume', 'kind' => 'circuit', 'rounds' => 3, 'adjust' => $adjust3, 'rest' => $restNote,
                'blocks' => [['ex' => 'bird-dog', 'reps' => 8, 'per_side' => true], ['ex' => 'agachamento', 'reps' => 12], ['ex' => 'passos-laterais', 'seconds' => 60], ['ex' => 'ponte-gluteos', 'reps' => 12]]],
            'w13' => ['week' => 3, 'session' => 3, 'title' => 'Sessão 3', 'focus' => 'Movimento contínuo', 'kind' => 'continuous', 'repeats' => 4, 'adjust' => $adjust3, 'rest' => $restNote,
                'blocks' => [['ex' => 'marcha', 'seconds' => 180], ['ex' => 'passos-laterais', 'seconds' => 60]]],
            'w14' => ['week' => 3, 'session' => 4, 'title' => 'Sessão 4', 'focus' => 'Progressão de volume', 'kind' => 'circuit', 'rounds' => 3, 'adjust' => $adjust3, 'rest' => $restNote,
                'blocks' => [['ex' => 'flexao-inclinada', 'reps' => 10], ['ex' => 'bird-dog', 'reps' => 8, 'per_side' => true], ['ex' => 'agachamento', 'reps' => 10], ['ex' => 'marcha', 'seconds' => 60]]],
            'w15' => ['week' => 3, 'session' => 5, 'title' => 'Sessão 5', 'focus' => 'Circuito', 'kind' => 'circuit', 'rounds' => 3, 'adjust' => $adjust3, 'rest' => $restNote,
                'blocks' => [['ex' => 'ponte-gluteos', 'reps' => 15], ['ex' => 'agachamento', 'reps' => 12], ['ex' => 'flexao-inclinada', 'reps' => 10], ['ex' => 'bird-dog', 'reps' => 8, 'per_side' => true]]],
            'w16' => ['week' => 4, 'session' => 1, 'title' => 'Sessão 1', 'focus' => 'Consolidação e rotina', 'kind' => 'circuit', 'rounds' => 2, 'adjust' => $adjust4, 'rest' => $restNote,
                'blocks' => [['ex' => 'agachamento', 'reps' => 10], ['ex' => 'flexao-inclinada', 'reps' => 10], ['ex' => 'ponte-gluteos', 'reps' => 12], ['ex' => 'marcha', 'seconds' => 60]]],
            'w17' => ['week' => 4, 'session' => 2, 'title' => 'Sessão 2', 'focus' => 'Consolidação e rotina', 'kind' => 'circuit', 'rounds' => 2, 'adjust' => $adjust4, 'rest' => $restNote,
                'blocks' => [['ex' => 'bird-dog', 'reps' => 8, 'per_side' => true], ['ex' => 'agachamento', 'reps' => 10], ['ex' => 'passos-laterais', 'seconds' => 60], ['ex' => 'ponte-gluteos', 'reps' => 12]]],
            'w18' => ['week' => 4, 'session' => 3, 'title' => 'Sessão 3', 'focus' => 'Movimento contínuo leve', 'kind' => 'continuous', 'repeats' => 5, 'adjust' => $adjust4, 'rest' => $restNote,
                'blocks' => [['ex' => 'marcha', 'seconds' => 120], ['ex' => 'passos-laterais', 'seconds' => 60]]],
            'w19' => ['week' => 4, 'session' => 4, 'title' => 'Sessão 4', 'focus' => 'Consolidação e rotina', 'kind' => 'circuit', 'rounds' => 3, 'adjust' => $adjust4, 'rest' => $restNote,
                'blocks' => [['ex' => 'flexao-inclinada', 'reps' => 8], ['ex' => 'bird-dog', 'reps' => 6, 'per_side' => true], ['ex' => 'agachamento', 'reps' => 10], ['ex' => 'marcha', 'seconds' => 45]]],
            'w20' => ['week' => 4, 'session' => 5, 'title' => 'Sessão 5', 'focus' => 'Circuito, no seu ritmo', 'kind' => 'circuit', 'rounds' => 2, 'adjust' => $adjust4, 'rest' => $restNote,
                'blocks' => [['ex' => 'ponte-gluteos', 'reps' => 12], ['ex' => 'agachamento', 'reps' => 10], ['ex' => 'flexao-inclinada', 'reps' => 8], ['ex' => 'bird-dog', 'reps' => 8, 'per_side' => true]]],
        ];
    }

    /** @return array<string, string> */
    public static function weekTitles(): array
    {
        return [
            1 => 'Semana 1 — Aprender os movimentos',
            2 => 'Semana 2 — Ritmo e consistência',
            3 => 'Semana 3 — Progressão de volume',
            4 => 'Semana 4 — Consolidação e rotina',
        ];
    }

    public static function roundsFor(string $level, int $written): int
    {
        return match ($level) {
            'iniciante' => max(1, $written - 1),
            'avancado' => min(3, $written + 1),
            default => $written,
        };
    }

    public static function repeatsFor(string $level, int $written): int
    {
        return match ($level) {
            'iniciante' => max(3, $written - 1),
            'avancado' => $written + 1,
            default => $written,
        };
    }

    /** Descanso entre exercícios, em segundos. */
    public static function restBetween(string $level): int
    {
        return match ($level) {
            'iniciante' => 30,
            'avancado' => 15,
            default => 20,
        };
    }

    /** Descanso entre voltas, em segundos. */
    public static function restBetweenRounds(string $level): int
    {
        return match ($level) {
            'iniciante' => 90,
            'avancado' => 45,
            default => 60,
        };
    }

    /**
     * Constrói a sequência guiada do cronômetro para um treino e nível.
     * @return list<array<string, mixed>>
     */
    public static function timerSteps(array $workout, string $level): array
    {
        $steps = [];
        $exercises = self::exercises();

        foreach (self::warmupSteps() as $s) {
            $steps[] = array_merge($s, ['phase' => 'aquecimento']);
        }

        if (($workout['kind'] ?? 'circuit') === 'continuous') {
            $repeats = self::repeatsFor($level, (int) ($workout['repeats'] ?? 4));
            for ($r = 1; $r <= $repeats; $r++) {
                foreach ($workout['blocks'] as $b) {
                    $steps[] = self::blockStep($b, $exercises, 'principal', $r, $repeats);
                }
                if ($r < $repeats) {
                    $steps[] = ['label' => 'Descanso', 'detail' => 'Respire e beba água quando precisar', 'type' => 'time', 'seconds' => self::restBetweenRounds($level), 'ex' => null, 'phase' => 'principal', 'rest' => true, 'round' => $r, 'rounds' => $repeats];
                }
            }
        } else {
            $rounds = self::roundsFor($level, (int) ($workout['rounds'] ?? 2));
            $blocks = $workout['blocks'];
            $lastBlock = count($blocks) - 1;
            for ($r = 1; $r <= $rounds; $r++) {
                foreach ($blocks as $i => $b) {
                    $steps[] = self::blockStep($b, $exercises, 'principal', $r, $rounds);
                    $isLast = ($r === $rounds && $i === $lastBlock);
                    if (!$isLast) {
                        $isRoundEnd = ($i === $lastBlock);
                        $steps[] = [
                            'label' => 'Descanso',
                            'detail' => $isRoundEnd ? ('Fim da volta ' . $r . ' de ' . $rounds) : 'Prepare o próximo exercício',
                            'type' => 'time',
                            'seconds' => $isRoundEnd ? self::restBetweenRounds($level) : self::restBetween($level),
                            'ex' => null, 'phase' => 'principal', 'rest' => true,
                            'round' => $r, 'rounds' => $rounds,
                        ];
                    }
                }
            }
        }

        foreach (self::cooldownSteps() as $s) {
            $steps[] = array_merge($s, ['phase' => 'volta']);
        }

        return $steps;
    }

    /** @param array<string, mixed> $block @return array<string, mixed> */
    private static function blockStep(array $block, array $exercises, string $phase, int $round, int $total): array
    {
        $key = (string) ($block['ex'] ?? '');
        $ex = $exercises[$key] ?? null;
        $name = $ex['name'] ?? $key;
        if (isset($block['reps'])) {
            $reps = (int) $block['reps'];
            $perSide = !empty($block['per_side']);
            return [
                'label' => $name,
                'detail' => $perSide ? ($reps . ' repetições por lado') : ($reps . ' repetições'),
                'type' => 'reps', 'reps' => $reps, 'per_side' => $perSide,
                'ex' => $key, 'image' => $ex['image'] ?? null,
                'phase' => $phase, 'round' => $round, 'rounds' => $total,
            ];
        }
        $seconds = (int) ($block['seconds'] ?? 0);
        return [
            'label' => $name,
            'detail' => self::formatSeconds($seconds),
            'type' => 'time', 'seconds' => $seconds,
            'ex' => $key, 'image' => $ex['image'] ?? null,
            'phase' => $phase, 'round' => $round, 'rounds' => $total,
        ];
    }

    /** Estimativa de duração da sequência, em segundos (repetição ≈ 4 s). */
    public static function estimateSeconds(array $steps): int
    {
        $total = 0;
        foreach ($steps as $s) {
            if (($s['type'] ?? '') === 'time') {
                $total += (int) ($s['seconds'] ?? 0);
            } elseif (($s['type'] ?? '') === 'reps') {
                $n = (int) ($s['reps'] ?? 0);
                if (!empty($s['per_side'])) {
                    $n *= 2;
                }
                $total += $n * 4;
            } else {
                $total += 10; // passos de respiração / toque para avançar
            }
        }
        return $total;
    }

    public static function formatSeconds(int $seconds): string
    {
        if ($seconds < 60) {
            return $seconds . ' seg';
        }
        $m = intdiv($seconds, 60);
        $s = $seconds % 60;
        return $s === 0 ? ($m . ' min') : ($m . ' min ' . $s . ' seg');
    }

    public static function formatMinutes(int $seconds): string
    {
        $m = (int) round($seconds / 60);
        return '±' . $m . ' min';
    }
}
