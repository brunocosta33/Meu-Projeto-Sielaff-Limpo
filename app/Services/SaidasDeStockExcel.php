<?php

namespace App\Services;

use App\Models\Guia;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelData;
use PhpOffice\PhpSpreadsheet\Style\Border;

/**
 * O Excel "Saída de stock" (Imp 002) de uma guia, feito a partir do impresso original
 * (resources/modelos/imp002-saidas-stock.xlsx): o mesmo aspeto, com o cabeçalho e o logótipo da Sielaff,
 * a viatura e o código da guia no topo e uma linha por peça gasta.
 */
class SaidasDeStockExcel
{
    public const MODELO = 'resources/modelos/imp002-saidas-stock.xlsx';

    // O cabeçalho e o rodapé do impresso (iguais aos do Excel), para a folha que se mostra no site
    public const EMPRESA = [
        'Sielaff Portugal, Unipessoal Lda.',
        'Avenida Monte Penedo Nr 64, 4475-364 Maia',
        'NIF 518679896 - Telf. 220 179 337',
        'info@sielaff.pt - www.sielaff.de',
    ];
    public const IMPRESSO = 'Imp - 002 de 01.06.2026';
    public const LINHAS_DA_FOLHA = 39;

    // A grelha do impresso: da linha 4 à 42 (se não chegar, acrescentam-se linhas iguais antes do "Técnico")
    private const PRIMEIRA = 4;
    private const ULTIMA = 42;

    /**
     * As linhas da guia, pela ordem do Excel (data da saída). Peças de pedidos apagados não contam
     * (a não ser que a guia já tenha fechado: aí a linha guardou a data e a loja).
     */
    public static function linhas(Guia $guia): Collection
    {
        return $guia->consumos()->with(['pedido.store', 'loja'])->get()
            ->filter(fn ($c) => !$c->technical_request_id || $c->pedido || $c->data)
            ->sortBy(fn ($c) => sprintf('%012d-%09d', $c->dataSaida()?->timestamp ?? 0, $c->id))
            ->values();
    }

    public static function gerar(Guia $guia): string
    {
        $livro = IOFactory::createReader('Xlsx')->load(base_path(self::MODELO));
        $folha = $livro->getSheet(0);
        $folha->setTitle($guia->nomeFolha());

        // Linha 2 do impresso: "Viatura: …   Doc. AT a que se refere: …"
        $viatura = 'Viatura: ' . trim((string) $guia->viatura);
        $folha->setCellValue('A2', str_pad($viatura, max(70, strlen($viatura) + 4)) . 'Doc. AT a que se refere: ' . $guia->codigo);

        $linhas = self::linhas($guia);
        $capacidade = self::ULTIMA - self::PRIMEIRA + 1;
        if ($linhas->count() > $capacidade) {
            $folha->insertNewRowBefore(self::ULTIMA + 1, $linhas->count() - $capacidade);
        }

        // A grelha toda igual (no impresso há pequenas diferenças de linha para linha), sem tocar no cabeçalho
        $fim = self::PRIMEIRA + max($capacidade, $linhas->count()) - 1;
        foreach (range('A', 'G') as $coluna) {
            $folha->duplicateStyle($folha->getStyle($coluna . '20'), $coluna . self::PRIMEIRA . ':' . $coluna . $fim);
        }
        $folha->getStyle('A' . self::PRIMEIRA . ':G' . self::PRIMEIRA)->getBorders()->getTop()->setBorderStyle(Border::BORDER_NONE);
        $folha->getStyle('B' . self::PRIMEIRA . ':B' . $fim)->getNumberFormat()->setFormatCode('h:mm');
        // Localidade e descrição compridas: a letra encolhe para caber na coluna (em vez de ficar cortada)
        $folha->getStyle('D' . self::PRIMEIRA . ':D' . $fim)->getAlignment()->setShrinkToFit(true);
        $folha->getStyle('F' . self::PRIMEIRA . ':F' . $fim)->getAlignment()->setShrinkToFit(true);

        foreach ($linhas as $i => $consumo) {
            $r = self::PRIMEIRA + $i;
            $quando = $consumo->dataSaida();
            $loja = $consumo->lojaSaida();

            if ($quando) {
                $folha->setCellValue('A' . $r, ExcelData::PHPToExcel($quando->copy()->startOfDay()));
                $folha->setCellValue('B' . $r, ($quando->hour * 3600 + $quando->minute * 60) / 86400);
            }
            $folha->setCellValueExplicit('C' . $r, (string) ($loja?->codigo_loja ?? ''), DataType::TYPE_STRING);
            // Localidade: a cidade da loja; quase nenhuma a tem, e aí o nome da loja já é a terra
            $folha->setCellValue('D' . $r, $loja ? ($loja->cidade ?: $loja->nome_loja) : null);
            // A referência como texto: não perde zeros à esquerda
            $folha->setCellValueExplicit('E' . $r, (string) $consumo->referencia, DataType::TYPE_STRING);
            $folha->setCellValue('F' . $r, $consumo->descricao);
            $folha->setCellValue('G' . $r, (float) $consumo->quantidade);
        }

        $temporario = tempnam(sys_get_temp_dir(), 'imp002');
        IOFactory::createWriter($livro, 'Xlsx')->save($temporario);
        $conteudo = file_get_contents($temporario);
        @unlink($temporario);

        return $conteudo;
    }
}
