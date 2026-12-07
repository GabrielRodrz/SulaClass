<?php
/**
 * SulaClass - Planilha Básica de Notas
 * Exporta apenas:
 * - Disciplina
 * - Nome do Aluno
 * - Pontos de cada atividade
 * - Total de pontos obtidos
 * - Média final das atividades
 * - Linha de média da turma
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Turma.php';
require_once dirname(__DIR__) . '/models/AtividadeEntrega.php';

$usuario = $_SESSION['usuario'] ?? null;
if (!$usuario) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$turmaId = (int)($_GET['turma_id'] ?? 0);
if (!$turmaId) {
    die('Turma não informada.');
}

$turma = Turma::buscarPorId($turmaId);
if (!$turma) {
    die('Turma não encontrada.');
}

if (!Turma::isDocenteDaTurma($turmaId, (int)$usuario['id'], $usuario['tipo'])) {
    die('Acesso restrito aos docentes desta turma.');
}

$quadro = AtividadeEntrega::obterQuadroNotasTurma($turmaId);
$alunos = $quadro['alunos'];
$atividades = $quadro['atividades'];
$matriz = $quadro['matriz'];
$totalPontosPossiveis = (float)$quadro['total_pontos_possiveis'];

// Nome do arquivo: Notas_NomeDaTurma.csv
$nomeArquivoSanitizado = preg_replace('/[^a-zA-Z0-9_-]/', '_', $turma['nome']);
$filename = "Notas_{$nomeArquivoSanitizado}.csv";

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

// BOM UTF-8 para abrir com acentuação correta no Excel
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

$delimitador = ';';

// 1. Identificação da Disciplina
fputcsv($output, ['Disciplina:', $turma['nome']], $delimitador, '"', "\\");
fputcsv($output, [], $delimitador, '"', "\\");

// 2. Cabeçalho das Colunas
$cabecalho = ['Aluno'];

foreach ($atividades as $ativ) {
    $cabecalho[] = $ativ['titulo'] . ' (' . number_format((float)$ativ['pontos'], 1, ',', '.') . ' pts)';
}

$cabecalho[] = 'Total de Pontos Obtidos (' . number_format($totalPontosPossiveis, 1, ',', '.') . ' pts)';
$cabecalho[] = 'Média Final';

fputcsv($output, $cabecalho, $delimitador, '"', "\\");

// 3. Linhas dos Alunos
foreach ($alunos as $aluno) {
    $alunoId = (int)$aluno['id'];
    $linha = [$aluno['nome']];

    $somaNotasAluno = 0.0;
    foreach ($atividades as $ativ) {
        $ativId = (int)$ativ['id'];
        $entrega = $matriz[$alunoId][$ativId] ?? null;
        if ($entrega && isset($entrega['nota']) && $entrega['nota'] !== null) {
            $notaNum = (float)$entrega['nota'];
            $somaNotasAluno += $notaNum;
            $linha[] = number_format($notaNum, 2, ',', '.');
        } else {
            $linha[] = '-';
        }
    }

    // Total de pontos obtidos
    $linha[] = number_format($somaNotasAluno, 2, ',', '.');

    // Média final (0 a 10)
    $mediaFinal = ($totalPontosPossiveis > 0) ? (($somaNotasAluno / $totalPontosPossiveis) * 10.0) : 0.0;
    $linha[] = number_format($mediaFinal, 2, ',', '.');

    fputcsv($output, $linha, $delimitador, '"', "\\");
}

// 4. Linha de Média da Turma no Rodapé
if (!empty($alunos)) {
    fputcsv($output, [], $delimitador, '"', "\\");
    $linhaMedia = ['MÉDIA DA TURMA'];

    foreach ($atividades as $ativ) {
        $ativId = (int)$ativ['id'];
        $somaAtiv = 0.0;
        $countComNota = 0;
        foreach ($alunos as $al) {
            $ent = $matriz[(int)$al['id']][$ativId] ?? null;
            if ($ent && isset($ent['nota']) && $ent['nota'] !== null) {
                $somaAtiv += (float)$ent['nota'];
                $countComNota++;
            }
        }
        $mediaAtiv = ($countComNota > 0) ? ($somaAtiv / $countComNota) : 0.0;
        $linhaMedia[] = number_format($mediaAtiv, 2, ',', '.');
    }

    // Média geral do total de pontos obtidos
    $somaTotalTodos = 0.0;
    foreach ($alunos as $al) {
        $subTotal = 0.0;
        foreach ($atividades as $ativ) {
            $ent = $matriz[(int)$al['id']][(int)$ativ['id']] ?? null;
            if ($ent && isset($ent['nota']) && $ent['nota'] !== null) {
                $subTotal += (float)$ent['nota'];
            }
        }
        $somaTotalTodos += $subTotal;
    }
    $mediaTotalGeral = count($alunos) > 0 ? ($somaTotalTodos / count($alunos)) : 0.0;
    $linhaMedia[] = number_format($mediaTotalGeral, 2, ',', '.');

    // Média final geral da turma
    $mediaFinalGeral = ($totalPontosPossiveis > 0) ? (($mediaTotalGeral / $totalPontosPossiveis) * 10.0) : 0.0;
    $linhaMedia[] = number_format($mediaFinalGeral, 2, ',', '.');

    fputcsv($output, $linhaMedia, $delimitador, '"', "\\");
}

fclose($output);
exit;
