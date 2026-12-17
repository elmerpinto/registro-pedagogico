<?php

namespace App\Services\Agentes;

use RuntimeException;
use ZipArchive;

/**
 * Genera un archivo Word (.docx) de Plan de Desarrollo Curricular (PDC)
 * en hoja Tamaño Carta (8.5" x 11") orientación Vertical con tablas de ancho fijo,
 * replicando la estructura oficial del skill de planificación.
 */
class PdcDocxGeneratorService
{
    private const PAGE_WIDTH_DXA = 12240;  // 8.5 in (Carta)
    private const PAGE_HEIGHT_DXA = 15840; // 11.0 in (Carta)
    private const MARGIN_DXA = 1008;       // 0.7 in (~1.78 cm)
    private const CONTENT_WIDTH_DXA = 10224; // 12240 - 2016
    private const HEADER_FILL = 'D9E2F3';
    private const FONT_NAME = 'Century Gothic';

    /** @var array<int, int> */
    private const REF_COL_WIDTHS = [2500, 7724];

    /** @var array<int, int> */
    private const MAIN_COL_WIDTHS = [1750, 1450, 3524, 1450, 2050];

    public function generarBinario(array $data): string
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'pdc_');
        if ($tmpFile === false) {
            throw new RuntimeException('No se pudo crear archivo temporal para el documento Word.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpFile);
            throw new RuntimeException('No se pudo inicializar el paquete DOCX.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('word/_rels/document.xml.rels', $this->docRelsXml());
        $zip->addFromString('word/styles.xml', $this->stylesXml());
        $zip->addFromString('word/document.xml', $this->buildDocumentXml($data));
        $zip->close();

        $binary = file_get_contents($tmpFile);
        @unlink($tmpFile);

        if ($binary === false) {
            throw new RuntimeException('Error al leer el archivo DOCX generado.');
        }

        return $binary;
    }

    private function buildDocumentXml(array $data): string
    {
        $numPdc = trim((string) ($data['numero_pdc'] ?? '')) ?: '___';
        $ref = $data['datos_referenciales'] ?? [];

        $titleP = $this->makeParagraph(
            $this->makeRun("PLAN DE DESARROLLO CURRICULAR Nº {$numPdc}", bold: true, sizeHalfPts: 24),
            align: 'center',
            spaceAfter: 160
        );

        $refHeadingP = $this->makeParagraph(
            $this->makeRun('Datos referenciales', bold: true, sizeHalfPts: 22),
            spaceBefore: 40,
            spaceAfter: 80
        );

        $refRowsData = [
            ['Distrito educativo', $ref['distrito_educativo'] ?? ''],
            ['Unidad educativa', $ref['unidad_educativa'] ?? ''],
            ['Año de escolaridad', $ref['anio_escolaridad'] ?? ''],
            ['Nivel', $ref['nivel'] ?: 'Educación Secundaria Comunitaria Productiva'],
            ['Maestra/o', $ref['maestra_o'] ?? ''],
            ['Área', $ref['area'] ?? ''],
            ['Trimestre', $ref['trimestre'] ?? ''],
            ['Fecha', $ref['fecha'] ?? ''],
        ];

        $refRowsXml = '';
        foreach ($refRowsData as [$label, $value]) {
            $c1 = $this->makeCell(
                $this->makeParagraph($this->makeRun($label, bold: true, sizeHalfPts: 20), spaceAfter: 0),
                self::REF_COL_WIDTHS[0],
                vAlign: 'center'
            );
            $c2 = $this->makeCell(
                $this->makeParagraph($this->makeRun((string) $value, sizeHalfPts: 20), spaceAfter: 0),
                self::REF_COL_WIDTHS[1],
                vAlign: 'center'
            );
            $refRowsXml .= "<w:tr><w:trPr><w:cantSplit/></w:trPr>{$c1}{$c2}</w:tr>";
        }

        $refTableXml = $this->makeTable(self::REF_COL_WIDTHS, $refRowsXml, cellMarginTop: 55, cellMarginSide: 100);

        $devHeadingP = $this->makeParagraph(
            $this->makeRun('Desarrollo', bold: true, sizeHalfPts: 22),
            spaceBefore: 160,
            spaceAfter: 60
        );

        $objHolHeadingP = $this->makeParagraph(
            $this->makeRun('Objetivo holístico de nivel', bold: true, sizeHalfPts: 22),
            spaceBefore: 40,
            spaceAfter: 60
        );

        $objHolParagraphs = '';
        foreach ($this->splitLines($data['objetivo_holistico'] ?? '') as $line) {
            $objHolParagraphs .= $this->makeParagraph(
                $this->makeRun($line, sizeHalfPts: 20),
                align: 'both',
                spaceAfter: 120
            );
        }

        $headers = [
            'Objetivo de aprendizaje',
            'Contenidos',
            'Momentos del proceso formativo',
            'Recursos',
            'Criterios de evaluación',
        ];

        $headerCellsXml = '';
        foreach ($headers as $idx => $h) {
            $headerCellsXml .= $this->makeCell(
                $this->makeParagraph($this->makeRun($h, bold: true, sizeHalfPts: 20), align: 'center', spaceAfter: 0),
                self::MAIN_COL_WIDTHS[$idx],
                fill: self::HEADER_FILL,
                vAlign: 'center'
            );
        }
        $headerRowXml = "<w:tr><w:trPr><w:cantSplit/><w:tblHeader/></w:trPr>{$headerCellsXml}</w:tr>";

        $dataRowsXml = '';
        foreach (($data['filas'] ?? []) as $fila) {
            $objCell = '';
            foreach ($this->splitLines($fila['objetivo_aprendizaje'] ?? '') as $line) {
                $objCell .= $this->makeParagraph($this->makeRun($line, sizeHalfPts: 19), spaceAfter: 60);
            }

            $contCell = '';
            foreach ($this->splitLines($fila['contenidos'] ?? []) as $line) {
                $contCell .= $this->makeParagraph($this->makeRun("• {$line}", sizeHalfPts: 19), indentLeft: 180, hanging: 130, spaceAfter: 50);
            }

            $momCell = $this->buildMomentParagraphs($fila['momentos'] ?? []);

            $recCell = '';
            foreach ($this->splitLines($fila['recursos'] ?? []) as $r) {
                $cleanR = preg_replace('/^[•\-*]\s*/', '', $r) ?? $r;
                $recCell .= $this->makeParagraph($this->makeRun("• {$cleanR}", sizeHalfPts: 19), indentLeft: 180, hanging: 130, spaceAfter: 50);
            }

            $critCell = $this->buildCriteriosParagraphs($fila['criterios'] ?? []);

            $cells = $this->makeCell($objCell, self::MAIN_COL_WIDTHS[0])
                . $this->makeCell($contCell, self::MAIN_COL_WIDTHS[1])
                . $this->makeCell($momCell, self::MAIN_COL_WIDTHS[2])
                . $this->makeCell($recCell, self::MAIN_COL_WIDTHS[3])
                . $this->makeCell($critCell, self::MAIN_COL_WIDTHS[4]);

            $dataRowsXml .= "<w:tr>{$cells}</w:tr>";
        }

        $mainTableXml = $this->makeTable(self::MAIN_COL_WIDTHS, $headerRowXml . $dataRowsXml, cellMarginTop: 80, cellMarginSide: 90);

        $sectPr = '<w:sectPr>'
            . '<w:pgSz w:w="' . self::PAGE_WIDTH_DXA . '" w:h="' . self::PAGE_HEIGHT_DXA . '"/>'
            . '<w:pgMar w:top="' . self::MARGIN_DXA . '" w:right="' . self::MARGIN_DXA . '" w:bottom="' . self::MARGIN_DXA . '" w:left="' . self::MARGIN_DXA . '" w:header="720" w:footer="720" w:gutter="0"/>'
            . '</w:sectPr>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:body>'
            . $titleP
            . $refHeadingP
            . $refTableXml
            . $devHeadingP
            . $objHolHeadingP
            . $objHolParagraphs
            . $mainTableXml
            . $this->makeParagraph('', spaceAfter: 0)
            . $sectPr
            . '</w:body>'
            . '</w:document>';
    }

    private function buildMomentParagraphs(array $momentos): string
    {
        $defs = [
            'practica' => 'Práctica',
            'teoria' => 'Teoría',
            'valoracion' => 'Valoración',
            'produccion' => 'Producción',
        ];

        $parts = '';
        foreach ($defs as $key => $title) {
            $val = $momentos[$key] ?? null;
            if (! $val) {
                continue;
            }
            $periodos = is_array($val) && ! empty($val['periodos']) ? " ({$val['periodos']})" : '';
            $label = "{$title}{$periodos}:";
            $texto = is_array($val) ? (string) ($val['texto'] ?? '') : (string) $val;
            $lines = $this->splitLines($texto);

            if (empty($lines)) {
                $parts .= $this->makeLabeledParagraph($label, '');
            } else {
                $parts .= $this->makeLabeledParagraph($label, $lines[0], spaceAfter: count($lines) > 1 ? 40 : 80);
                for ($i = 1; $i < count($lines); $i++) {
                    $parts .= $this->makeParagraph($this->makeRun($lines[$i], sizeHalfPts: 19), spaceAfter: $i === count($lines) - 1 ? 80 : 40);
                }
            }
        }

        return $parts ?: $this->makeParagraph('');
    }

    private function buildCriteriosParagraphs(array $criterios): string
    {
        $defs = [
            'ser' => 'SER:',
            'saber' => 'SABER:',
            'hacer' => 'HACER:',
        ];

        $parts = '';
        foreach ($defs as $key => $label) {
            $val = $criterios[$key] ?? '';
            $lines = $this->splitLines($val);
            if (empty($lines)) {
                continue;
            }
            $parts .= $this->makeLabeledParagraph($label, $lines[0], spaceAfter: count($lines) > 1 ? 40 : 80);
            for ($i = 1; $i < count($lines); $i++) {
                $parts .= $this->makeParagraph($this->makeRun($lines[$i], sizeHalfPts: 19), spaceAfter: $i === count($lines) - 1 ? 80 : 40);
            }
        }

        return $parts ?: $this->makeParagraph('');
    }

    private function makeRun(string $text, bool $bold = false, bool $italic = false, int $sizeHalfPts = 20, string $color = '000000'): string
    {
        $b = $bold ? '<w:b/><w:bCs/>' : '';
        $i = $italic ? '<w:i/><w:iCs/>' : '';
        $escaped = htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<w:r><w:rPr><w:rFonts w:ascii="' . self::FONT_NAME . '" w:hAnsi="' . self::FONT_NAME . '" w:cs="' . self::FONT_NAME . '"/>'
            . $b . $i
            . '<w:color w:val="' . $color . '"/><w:sz w:val="' . $sizeHalfPts . '"/><w:szCs w:val="' . $sizeHalfPts . '"/></w:rPr>'
            . '<w:t xml:space="preserve">' . $escaped . '</w:t></w:r>';
    }

    private function makeParagraph(string $runsXml, string $align = 'left', int $spaceBefore = 0, int $spaceAfter = 60, int $line = 264, int $indentLeft = 0, int $hanging = 0): string
    {
        $jc = $align !== 'left' ? "<w:jc w:val=\"{$align}\"/>" : '';
        $ind = ($indentLeft || $hanging)
            ? '<w:ind w:left="' . $indentLeft . '"' . ($hanging ? " w:hanging=\"{$hanging}\"" : '') . '/>'
            : '';

        return "<w:p><w:pPr><w:spacing w:before=\"{$spaceBefore}\" w:after=\"{$spaceAfter}\" w:line=\"{$line}\" w:lineRule=\"auto\"/>{$ind}{$jc}</w:pPr>{$runsXml}</w:p>";
    }

    private function makeLabeledParagraph(string $label, string $text, int $sizeHalfPts = 19, int $spaceAfter = 80): string
    {
        $runs = $this->makeRun($label, bold: true, sizeHalfPts: $sizeHalfPts)
            . ($text !== '' ? $this->makeRun(' ' . $text, sizeHalfPts: $sizeHalfPts) : '');

        return $this->makeParagraph($runs, spaceAfter: $spaceAfter);
    }

    private function makeCell(string $paragraphsXml, int $widthDxa, ?string $fill = null, string $vAlign = 'top'): string
    {
        $shd = $fill ? "<w:shd w:val=\"clear\" w:color=\"auto\" w:fill=\"{$fill}\"/>" : '';
        $body = $paragraphsXml !== '' ? $paragraphsXml : $this->makeParagraph('');

        return "<w:tc><w:tcPr><w:tcW w:w=\"{$widthDxa}\" w:type=\"dxa\"/>{$shd}<w:vAlign w:val=\"{$vAlign}\"/></w:tcPr>{$body}</w:tc>";
    }

    /**
     * @param array<int, int> $colWidths
     */
    private function makeTable(array $colWidths, string $rowsXml, int $cellMarginTop = 80, int $cellMarginSide = 100): string
    {
        $grid = implode('', array_map(fn (int $w) => "<w:gridCol w:w=\"{$w}\"/>", $colWidths));

        return '<w:tbl>'
            . '<w:tblPr>'
            . '<w:tblW w:w="' . self::CONTENT_WIDTH_DXA . '" w:type="dxa"/>'
            . '<w:tblBorders>'
            . '<w:top w:val="single" w:sz="4" w:space="0" w:color="000000"/>'
            . '<w:left w:val="single" w:sz="4" w:space="0" w:color="000000"/>'
            . '<w:bottom w:val="single" w:sz="4" w:space="0" w:color="000000"/>'
            . '<w:right w:val="single" w:sz="4" w:space="0" w:color="000000"/>'
            . '<w:insideH w:val="single" w:sz="4" w:space="0" w:color="000000"/>'
            . '<w:insideV w:val="single" w:sz="4" w:space="0" w:color="000000"/>'
            . '</w:tblBorders>'
            . '<w:tblLayout w:type="fixed"/>'
            . '<w:tblCellMar>'
            . "<w:top w:w=\"{$cellMarginTop}\" w:type=\"dxa\"/>"
            . "<w:left w:w=\"{$cellMarginSide}\" w:type=\"dxa\"/>"
            . "<w:bottom w:w=\"{$cellMarginTop}\" w:type=\"dxa\"/>"
            . "<w:right w:w=\"{$cellMarginSide}\" w:type=\"dxa\"/>"
            . '</w:tblCellMar>'
            . '</w:tblPr>'
            . "<w:tblGrid>{$grid}</w:tblGrid>"
            . $rowsXml
            . '</w:tbl>';
    }

    /**
     * @return array<int, string>
     */
    private function splitLines(string|array $value): array
    {
        $items = is_array($value) ? $value : [$value];
        $result = [];
        foreach ($items as $item) {
            foreach (preg_split('/\r?\n/', (string) $item) ?: [] as $line) {
                $trimmed = trim($line);
                if ($trimmed !== '') {
                    $result[] = $trimmed;
                }
            }
        }

        return $result;
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
            . '</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>';
    }

    private function docRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:docDefaults><w:rPrDefault><w:rPr>'
            . '<w:rFonts w:ascii="' . self::FONT_NAME . '" w:hAnsi="' . self::FONT_NAME . '" w:cs="' . self::FONT_NAME . '"/>'
            . '<w:sz w:val="20"/><w:szCs w:val="20"/><w:lang w:val="es-BO"/>'
            . '</w:rPr></w:rPrDefault><w:pPrDefault><w:pPr/></w:pPrDefault></w:docDefaults>'
            . '<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/></w:style>'
            . '<w:style w:type="table" w:default="1" w:styleId="TableNormal"><w:name w:val="Normal Table"/></w:style>'
            . '</w:styles>';
    }
}
