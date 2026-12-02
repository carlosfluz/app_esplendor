<?php

namespace App\Services\Operacao;

use DateTimeImmutable;

/**
 * Comandos e texto da aderência pelo WhatsApp (sem dependência do Laravel, para testar isolado).
 *
 * Comandos aceitos (sem diferenciar maiúsculas/acentos):
 *   hoje · aderencia · ader · prod · producao  → dia de hoje
 *   ontem                                       → dia anterior
 *   19/11 · 19/11/2026 · aderencia 19/11        → dia informado
 */
class AderenciaMensagem
{
    private const PALAVRAS_HOJE = ['hoje', 'aderencia', 'ader', 'prod', 'producao', 'operacao', 'relatorio'];

    /** Retorna a data pedida, ou null se o texto não for um comando de aderência. */
    public static function interpretarComando(string $texto, DateTimeImmutable $hoje): ?DateTimeImmutable
    {
        $t = self::normalizar($texto);

        if (in_array($t, self::PALAVRAS_HOJE, true)) {
            return $hoje;
        }
        if ($t === 'ontem' || in_array($t, array_map(fn ($p) => "$p ontem", self::PALAVRAS_HOJE), true)) {
            return $hoje->modify('-1 day');
        }

        // "19/11", "19/11/2026", "19-11", "aderencia 19/11"
        $t = preg_replace('/^(' . implode('|', self::PALAVRAS_HOJE) . ')\s+/', '', $t);
        if (! preg_match('#^(\d{1,2})[/\-.](\d{1,2})(?:[/\-.](\d{2}|\d{4}))?$#', $t, $m)) {
            return null;
        }

        $ano = isset($m[3]) ? (int) $m[3] : (int) $hoje->format('Y');
        if ($ano < 100) {
            $ano += 2000;
        }
        if (! checkdate((int) $m[2], (int) $m[1], $ano)) {
            return null;
        }

        $data = $hoje->setDate($ano, (int) $m[2], (int) $m[1]);
        // "19/12" digitado em janeiro: é do ano passado
        if (! isset($m[3]) && $data > $hoje) {
            $data = $data->modify('-1 year');
        }

        return $data;
    }

    /** Monta a mensagem a partir do array de AderenciaService::relatorioDoDia(). */
    public static function formatar(array $r, DateTimeImmutable $data, bool $ehHoje): string
    {
        $l = [];
        $l[] = '📊 *Aderência · ' . $data->format('d/m/Y') . '*' . ($ehHoje ? ' (parcial)' : '');
        $l[] = '*Dia: ' . Aderencia::formatar($r['dia']['percentual']) . '* · '
            . $r['dia']['realizadas'] . ' de ' . $r['dia']['programadas'] . ' partidas';

        $icones = ['manha' => '🌅', 'tarde' => '🌇'];
        foreach ($r['turnos'] as $chave => $t) {
            $l[] = '';
            $status = ($t['status'] ?? '') === 'confirmado' ? '✅ confirmado' : '⏳ em aberto';
            $l[] = ($icones[$chave] ?? '•') . ' *' . ($t['rotulo'] ?? ucfirst($chave)) . '* · '
                . Aderencia::formatar($t['total']['percentual']) . ' · '
                . $t['total']['realizadas'] . '/' . $t['total']['programadas'] . ' · ' . $status;

            if (empty($t['linhas'])) {
                $l[] = 'Sem programação cadastrada.';

                continue;
            }

            foreach ($t['linhas'] as $linha) {
                $falta = $linha['programadas'] - $linha['realizadas'];
                $icone = match (true) {
                    $linha['percentual'] === null => '➖',
                    $falta <= 0 => '✅',
                    default => '⚠️',
                };
                $l[] = $icone . ' ' . $linha['contrato'] . ' ' . $linha['realizadas'] . '/' . $linha['programadas']
                    . ($falta > 0 ? " (faltam {$falta})" : '');
            }
        }

        $f = $r['frota'];
        $l[] = '';
        $l[] = '🚌 Frota: ' . $f['ativa'] . ' ativos · ' . $f['alocada'] . ' alocados ('
            . Aderencia::formatar($f['percentual_alocada']) . ') · ' . $f['em_operacao'] . ' rodaram ('
            . Aderencia::formatar($f['percentual_em_operacao']) . ')';
        $l[] = '';
        $l[] = '_Envie *ontem* ou uma data (ex.: 19/11) para ver outro dia._';

        return implode("\n", $l);
    }

    private static function normalizar(string $texto): string
    {
        $t = mb_strtolower(trim($texto));
        $t = strtr($t, ['á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o', 'õ' => 'o', 'ô' => 'o', 'ú' => 'u', 'ç' => 'c']);
        $t = ltrim($t, '/#!');

        return preg_replace('/\s+/', ' ', $t);
    }
}
