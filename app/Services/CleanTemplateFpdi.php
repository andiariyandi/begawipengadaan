<?php

namespace App\Services;

use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\PdfParser;
use setasign\Fpdi\PdfParser\StreamReader;
use setasign\Fpdi\PdfParser\Type\PdfArray;
use setasign\Fpdi\PdfParser\Type\PdfDictionary;
use setasign\Fpdi\PdfParser\Type\PdfIndirectObject;
use setasign\Fpdi\PdfParser\Type\PdfName;
use setasign\Fpdi\PdfParser\Type\PdfNumeric;
use setasign\Fpdi\PdfParser\Type\PdfStream;
use setasign\Fpdi\PdfParser\Type\PdfString;
use setasign\Fpdi\PdfParser\Type\PdfType;
use setasign\Fpdi\PdfReader\PageBoundaries;

/**
 * CleanTemplateFpdi — ekstensi FPDI dengan dukungan:
 * 1. Pembersihan otomatis token {{placeholder}} dari stream halaman & Form XObject PDF.
 * 2. Ekstraksi metadata halaman pertama (dimensi, CMap ToUnicode font, lebar glyph /W, content stream).
 * 3. Dukungan PDF 1.5+ (Cross-Reference Stream & Object Stream) via ExtendedPdfParser.
 */
class CleanTemplateFpdi extends Fpdi
{
    private bool $stripPlaceholders = false;

    public function setStripPlaceholders(bool $strip): void
    {
        $this->stripPlaceholders = $strip;
    }

    protected function getPdfParserInstance(
        StreamReader $streamReader,
        #[\SensitiveParameter]
        array $parserParams = []
    ) {
        return new ExtendedPdfParser($streamReader);
    }

    /**
     * Override importPage agar bila $stripPlaceholders aktif, seluruh {{...}} pada stream
     * halaman utama maupun Form XObject dibersihkan sebelum di-render ke PDF akhir.
     */
    public function importPage(
        $pageNumber,
        $box = PageBoundaries::CROP_BOX,
        $groupXObject = true,
        $importExternalLinks = false
    ) {
        if ($this->stripPlaceholders) {
            try {
                $reader     = $this->getPdfReader($this->currentReaderId);
                $page       = $reader->getPage($pageNumber);
                $parser     = $reader->getParser();
                $resources  = $page->getAttribute('Resources');
                $fontMaps   = $this->extractFontToUnicodeMaps($resources, $parser);
                $fontWidths = $this->extractFontGlyphWidths($resources, $parser);

                $service = new CertificatePdfPlaceholderService();
                $this->cleanFormXObjectsInResources($resources, $parser, $service, $fontMaps, $fontWidths);
            } catch (\Throwable $e) {
                log_message('warning', 'CleanTemplateFpdi::importPage pre-clean warning: ' . $e->getMessage());
            }
        }

        $pageId = parent::importPage($pageNumber, $box, $groupXObject, $importExternalLinks);

        if ($this->stripPlaceholders && isset($this->importedPages[$pageId])) {
            try {
                $reader      = $this->getPdfReader($this->currentReaderId);
                $page        = $reader->getPage($pageNumber);
                $parser      = $reader->getParser();
                $rawStream   = $page->getContentStream();
                $resources   = $page->getAttribute('Resources');
                $fontMaps    = $this->extractFontToUnicodeMaps($resources, $parser);
                $fontWidths  = $this->extractFontGlyphWidths($resources, $parser);

                $service       = new CertificatePdfPlaceholderService();
                $cleanedStream = $service->stripPlaceholdersFromStream($rawStream, $fontMaps, $fontWidths);

                // Bersihkan juga Form XObject di dalam Resources bila ada (misal dari Canva/Illustrator)
                $this->cleanFormXObjectsInResources($resources, $parser, $service, $fontMaps, $fontWidths);

                $compressed = $this->compress ? \gzcompress($cleanedStream) : $cleanedStream;
                $oldStream  = $this->importedPages[$pageId]['stream'];
                $dict       = clone $oldStream->value;

                $dict->value['Length'] = PdfNumeric::create(\strlen($compressed));
                if ($this->compress) {
                    $dict->value['Filter'] = PdfName::create('FlateDecode');
                } else {
                    unset($dict->value['Filter']);
                }
                unset($dict->value['DecodeParms']);

                $this->importedPages[$pageId]['stream'] = PdfStream::create($dict, $compressed);
            } catch (\Throwable $e) {
                log_message('warning', 'CleanTemplateFpdi::importPage stream clean warning: ' . $e->getMessage());
            }
        }

        return $pageId;
    }

    /**
     * Ekstrak data inspeksi halaman pertama untuk deteksi koordinat placeholder.
     *
     * @return array<string, mixed>
     */
    public function extractFirstPageInspectionData(): array
    {
        $reader = $this->getPdfReader($this->currentReaderId);
        $page   = $reader->getPage(1);
        $parser = $reader->getParser();

        $bbox = $page->getBoundary(PageBoundaries::CROP_BOX);
        [$widthPt, $heightPt] = $page->getWidthAndHeight(PageBoundaries::CROP_BOX);

        $llx = $bbox ? $bbox->getLlx() : 0.0;
        $lly = $bbox ? $bbox->getLly() : 0.0;

        $resources  = $page->getAttribute('Resources');
        $fontMaps   = $this->extractFontToUnicodeMaps($resources, $parser);
        $fontNames  = $this->extractFontBaseNames($resources, $parser);
        $fontWidths = $this->extractFontGlyphWidths($resources, $parser);

        $pageStream = $page->getContentStream();
        $streams    = [
            [
                'content'     => $pageStream,
                'ctm'         => [1.0, 0.0, 0.0, 1.0, 0.0, 0.0],
                'font_maps'   => $fontMaps,
                'font_names'  => $fontNames,
                'font_widths' => $fontWidths,
            ],
        ];

        // Periksa juga bila ada teks di dalam Form XObject secara rekursif dengan pelacakan CTM & font terisolasi
        $this->collectFormXObjectStreams(
            $pageStream,
            [1.0, 0.0, 0.0, 1.0, 0.0, 0.0],
            $resources,
            $parser,
            $streams,
            $fontMaps,
            $fontNames,
            $fontWidths
        );

        return [
            'width_pt'        => $widthPt,
            'height_pt'       => $heightPt,
            'llx'             => $llx,
            'lly'             => $lly,
            'streams'         => $streams,
            'font_maps'       => $fontMaps,
            'font_names'      => $fontNames,
            'font_widths'     => $fontWidths,
            'acroform_fields' => $this->extractAcroFormWidgets($page->getPageDictionary(), $parser, $llx, $lly),
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function extractFontToUnicodeMaps(?PdfType $resources, PdfParser $parser): array
    {
        $maps = [];
        if ($resources === null) {
            return $maps;
        }

        try {
            $resDict = PdfType::resolve($resources, $parser);
            if (! ($resDict instanceof PdfDictionary) || ! isset($resDict->value['Font'])) {
                return $maps;
            }

            $fontsDict = PdfType::resolve($resDict->value['Font'], $parser);
            if (! ($fontsDict instanceof PdfDictionary)) {
                return $maps;
            }

            foreach ($fontsDict->value as $fontKey => $fontRef) {
                $fontObj = PdfType::resolve($fontRef, $parser);
                if (! ($fontObj instanceof PdfDictionary) || ! isset($fontObj->value['ToUnicode'])) {
                    continue;
                }

                $toUnicode = PdfType::resolve($fontObj->value['ToUnicode'], $parser);
                if ($toUnicode instanceof PdfStream) {
                    $cmapText = $toUnicode->getUnfilteredStream();
                    $parsed   = CertificatePdfPlaceholderService::parseToUnicodeCMap($cmapText);
                    if (! empty($parsed)) {
                        $maps[(string) $fontKey] = $parsed;
                    }
                }
            }
        } catch (\Throwable) {
        }

        return $maps;
    }

    /**
     * Ekstrak lebar setiap glyph (dalam 1/1000 em) dari /DescendantFonts -> /W maupun /Widths.
     *
     * @return array<string, array<int, float>>
     */
    private function extractFontGlyphWidths(?PdfType $resources, PdfParser $parser): array
    {
        $allWidths = [];
        if ($resources === null) {
            return $allWidths;
        }

        try {
            $resDict = PdfType::resolve($resources, $parser);
            if (! ($resDict instanceof PdfDictionary) || ! isset($resDict->value['Font'])) {
                return $allWidths;
            }

            $fontsDict = PdfType::resolve($resDict->value['Font'], $parser);
            if (! ($fontsDict instanceof PdfDictionary)) {
                return $allWidths;
            }

            foreach ($fontsDict->value as $fontKey => $fontRef) {
                $fontObj = PdfType::resolve($fontRef, $parser);
                if (! ($fontObj instanceof PdfDictionary)) {
                    continue;
                }

                // 1. CIDFont (/Subtype /Type0 -> /DescendantFonts)
                if (isset($fontObj->value['DescendantFonts'])) {
                    $dfArr = PdfType::resolve($fontObj->value['DescendantFonts'], $parser);
                    if ($dfArr instanceof PdfArray && ! empty($dfArr->value)) {
                        $df = PdfType::resolve($dfArr->value[0], $parser);
                        if ($df instanceof PdfDictionary && isset($df->value['W'])) {
                            $wArr = PdfType::resolve($df->value['W'], $parser);
                            if ($wArr instanceof PdfArray) {
                                $parsedW = $this->parseCidWArray($wArr, $parser);
                                if (! empty($parsedW)) {
                                    $allWidths[(string) $fontKey] = $parsedW;
                                }
                            }
                        }
                    }
                }

                // 2. Simple Font (/FirstChar + /Widths)
                if (empty($allWidths[(string) $fontKey]) && isset($fontObj->value['Widths'])) {
                    $firstCharObj = isset($fontObj->value['FirstChar'])
                        ? PdfType::resolve($fontObj->value['FirstChar'], $parser)
                        : null;
                    $firstChar = ($firstCharObj instanceof PdfNumeric) ? (int) $firstCharObj->value : 0;
                    $wArr      = PdfType::resolve($fontObj->value['Widths'], $parser);
                    if ($wArr instanceof PdfArray) {
                        $parsedW = [];
                        foreach ($wArr->value as $idx => $valRef) {
                            $v = PdfType::resolve($valRef, $parser);
                            if ($v instanceof PdfNumeric) {
                                $parsedW[$firstChar + $idx] = (float) $v->value;
                            }
                        }
                        if (! empty($parsedW)) {
                            $allWidths[(string) $fontKey] = $parsedW;
                        }
                    }
                }
            }
        } catch (\Throwable) {
        }

        return $allWidths;
    }

    /**
     * @return array<int, float>
     */
    private function parseCidWArray(PdfArray $wArr, PdfParser $parser): array
    {
        $widths = [];
        $items  = $wArr->value;
        $n      = count($items);
        $i      = 0;

        while ($i < $n) {
            $first = PdfType::resolve($items[$i], $parser);
            if (! ($first instanceof PdfNumeric)) {
                $i++;
                continue;
            }
            $startCid = (int) $first->value;
            if ($i + 1 >= $n) {
                break;
            }
            $second = PdfType::resolve($items[$i + 1], $parser);
            if ($second instanceof PdfArray) {
                foreach ($second->value as $offset => $valObj) {
                    $v = PdfType::resolve($valObj, $parser);
                    if ($v instanceof PdfNumeric) {
                        $widths[$startCid + $offset] = (float) $v->value;
                    }
                }
                $i += 2;
            } elseif ($second instanceof PdfNumeric && $i + 2 < $n) {
                $endCid = (int) $second->value;
                $third  = PdfType::resolve($items[$i + 2], $parser);
                $wVal   = ($third instanceof PdfNumeric) ? (float) $third->value : 500.0;
                $limit  = min($endCid, $startCid + 2048);
                for ($cid = $startCid; $cid <= $limit; $cid++) {
                    $widths[$cid] = $wVal;
                }
                $i += 3;
            } else {
                $i++;
            }
        }

        return $widths;
    }

    /**
     * @return array<string, string>
     */
    private function extractFontBaseNames(?PdfType $resources, PdfParser $parser): array
    {
        $names = [];
        if ($resources === null) {
            return $names;
        }

        try {
            $resDict = PdfType::resolve($resources, $parser);
            if (! ($resDict instanceof PdfDictionary) || ! isset($resDict->value['Font'])) {
                return $names;
            }

            $fontsDict = PdfType::resolve($resDict->value['Font'], $parser);
            if (! ($fontsDict instanceof PdfDictionary)) {
                return $names;
            }

            foreach ($fontsDict->value as $fontKey => $fontRef) {
                $fontObj = PdfType::resolve($fontRef, $parser);
                if ($fontObj instanceof PdfDictionary && isset($fontObj->value['BaseFont'])) {
                    $baseFont = PdfType::resolve($fontObj->value['BaseFont'], $parser);
                    if ($baseFont instanceof PdfName) {
                        $names[(string) $fontKey] = (string) $baseFont->value;
                    }
                }
            }
        } catch (\Throwable) {
        }

        return $names;
    }

    private function collectFormXObjectStreams(
        string $parentStream,
        array $parentCtm,
        ?PdfType $resources,
        PdfParser $parser,
        array &$streams,
        array &$fontMaps,
        array &$fontNames,
        array &$fontWidths,
        int $depth = 0
    ): void {
        if ($resources === null || $depth > 4) {
            return;
        }

        try {
            $resDict = PdfType::resolve($resources, $parser);
            if (! ($resDict instanceof PdfDictionary) || ! isset($resDict->value['XObject'])) {
                return;
            }

            $xobjDict = PdfType::resolve($resDict->value['XObject'], $parser);
            if (! ($xobjDict instanceof PdfDictionary)) {
                return;
            }

            $doCtmMap = $this->parseDoInvocations($parentStream, $parentCtm);

            foreach ($xobjDict->value as $name => $xRef) {
                $xObj = PdfType::resolve($xRef, $parser);
                if (! ($xObj instanceof PdfStream)) {
                    continue;
                }

                $subtype = PdfDictionary::get($xObj->value, 'Subtype');
                $subtype = PdfType::resolve($subtype, $parser);
                if (! ($subtype instanceof PdfName) || $subtype->value !== 'Form') {
                    continue;
                }

                $invokedCtm = $doCtmMap[$name] ?? $parentCtm;
                if (isset($xObj->value->value['Matrix'])) {
                    $mRes = PdfType::resolve($xObj->value->value['Matrix'], $parser);
                    if ($mRes instanceof PdfArray) {
                        $mArr = array_map(static fn ($v) => (float) $v->value, $mRes->value);
                        if (count($mArr) === 6) {
                            $invokedCtm = $this->multiplyMatrix($mArr, $invokedCtm);
                        }
                    }
                }

                $subRes          = $xObj->value->value['Resources'] ?? null;
                $scopedMaps      = $fontMaps;
                $scopedNames     = $fontNames;
                $scopedWidths    = $fontWidths;
                if ($subRes !== null) {
                    $subMaps      = $this->extractFontToUnicodeMaps($subRes, $parser);
                    $subNames     = $this->extractFontBaseNames($subRes, $parser);
                    $subWidths    = $this->extractFontGlyphWidths($subRes, $parser);
                    $scopedMaps   = array_replace($fontMaps, $subMaps);
                    $scopedNames  = array_replace($fontNames, $subNames);
                    $scopedWidths = array_replace($fontWidths, $subWidths);

                    // Tambahkan key font baru tanpa menimpa font halaman induk agar tetap terisolasi
                    $fontMaps   = $fontMaps + $subMaps;
                    $fontNames  = $fontNames + $subNames;
                    $fontWidths = $fontWidths + $subWidths;
                }

                $unfiltered = $xObj->getUnfilteredStream();
                $streams[]  = [
                    'content'     => $unfiltered,
                    'ctm'         => $invokedCtm,
                    'font_maps'   => $scopedMaps,
                    'font_names'  => $scopedNames,
                    'font_widths' => $scopedWidths,
                ];

                $this->collectFormXObjectStreams(
                    $unfiltered,
                    $invokedCtm,
                    $subRes,
                    $parser,
                    $streams,
                    $scopedMaps,
                    $scopedNames,
                    $scopedWidths,
                    $depth + 1
                );
            }
        } catch (\Throwable) {
        }
    }

    /**
     * Perkalian matriks transformasi affine 2D [a, b, c, d, e, f].
     *
     * @param array<int, float> $m1
     * @param array<int, float> $m2
     * @return array<int, float>
     */
    private function multiplyMatrix(array $m1, array $m2): array
    {
        return [
            $m1[0] * $m2[0] + $m1[1] * $m2[2],
            $m1[0] * $m2[1] + $m1[1] * $m2[3],
            $m1[2] * $m2[0] + $m1[3] * $m2[2],
            $m1[2] * $m2[1] + $m1[3] * $m2[3],
            $m1[4] * $m2[0] + $m1[5] * $m2[2] + $m2[4],
            $m1[4] * $m2[1] + $m1[5] * $m2[3] + $m2[5],
        ];
    }

    /**
     * Melacak status grafik (q, Q, cm) dan memetakan CTM aktif saat operator /XName Do dipanggil.
     *
     * @param array<int, float> $initialCtm
     * @return array<string, array<int, float>>
     */
    private function parseDoInvocations(string $stream, array $initialCtm): array
    {
        $ctm      = $initialCtm;
        $ctmStack = [];
        $tokens   = preg_split('/(\s+|(?=[<>()\/\[\]])|(?<=[<>()\/\[\]]))/', $stream, -1, PREG_SPLIT_NO_EMPTY);
        $operands = [];
        $doCtmMap = [];

        foreach ($tokens as $token) {
            $token = trim($token);
            if ($token === '') {
                continue;
            }

            if ($token === 'q') {
                $ctmStack[] = $ctm;
                $operands   = [];
            } elseif ($token === 'Q') {
                if (! empty($ctmStack)) {
                    $ctm = array_pop($ctmStack);
                }
                $operands = [];
            } elseif ($token === 'cm') {
                if (count($operands) >= 6) {
                    $vals     = array_slice($operands, -6);
                    $m        = array_map('floatval', $vals);
                    $ctm      = $this->multiplyMatrix($m, $ctm);
                }
                $operands = [];
            } elseif ($token === 'Do') {
                if (! empty($operands)) {
                    $xName           = ltrim((string) end($operands), '/');
                    $doCtmMap[$xName] = $ctm;
                }
                $operands = [];
            } elseif (in_array($token, ['BT', 'ET', 'm', 'l', 'c', 're', 'f', 'S', 's', 'B', 'b', 'W', 'W*', 'n', 'RG', 'rg', 'gs', 'BMC', 'BDC', 'EMC'], true)) {
                $operands = [];
            } else {
                $operands[] = $token;
            }
        }

        return $doCtmMap;
    }

    private function cleanFormXObjectsInResources(
        ?PdfType $resources,
        PdfParser $parser,
        CertificatePdfPlaceholderService $service,
        array $parentFontMaps,
        array $parentFontWidths,
        int $depth = 0
    ): void {
        if ($resources === null || $depth > 3) {
            return;
        }

        try {
            $resDict = PdfType::resolve($resources, $parser);
            if (! ($resDict instanceof PdfDictionary) || ! isset($resDict->value['XObject'])) {
                return;
            }

            $xobjDict = PdfType::resolve($resDict->value['XObject'], $parser);
            if (! ($xobjDict instanceof PdfDictionary)) {
                return;
            }

            foreach ($xobjDict->value as $key => $xRef) {
                $indObj = PdfType::resolve($xRef, $parser, true);
                $xObj   = PdfType::resolve($indObj, $parser);
                if (! ($xObj instanceof PdfStream)) {
                    continue;
                }

                $subtype = PdfType::resolve(PdfDictionary::get($xObj->value, 'Subtype'), $parser);
                if (! ($subtype instanceof PdfName) || $subtype->value !== 'Form') {
                    continue;
                }

                $subRes     = $xObj->value->value['Resources'] ?? null;
                $fontMaps   = array_merge($parentFontMaps, $this->extractFontToUnicodeMaps($subRes, $parser));
                $fontWidths = array_merge($parentFontWidths, $this->extractFontGlyphWidths($subRes, $parser));

                $unfiltered = $xObj->getUnfilteredStream();
                $cleaned    = $service->stripPlaceholdersFromStream($unfiltered, $fontMaps, $fontWidths);

                if ($cleaned !== $unfiltered) {
                    $compressed            = \gzcompress($cleaned);
                    $dict                  = clone $xObj->value;
                    $dict->value['Length'] = PdfNumeric::create(\strlen($compressed));
                    $dict->value['Filter'] = PdfName::create('FlateDecode');
                    unset($dict->value['DecodeParms']);

                    $newStream = PdfStream::create($dict, $compressed);
                    $objNum    = ($xRef instanceof \setasign\Fpdi\PdfParser\Type\PdfIndirectObjectReference) ? (int) $xRef->value : 0;

                    if ($indObj instanceof PdfIndirectObject) {
                        $indObj->value = $newStream;
                        if ($objNum === 0) {
                            $objNum = (int) $indObj->objectNumber;
                        }
                    } else {
                        $indObj                = PdfIndirectObject::create($objNum, 0, $newStream);
                        $xobjDict->value[$key] = $newStream;
                    }

                    if ($objNum > 0 && $parser instanceof ExtendedPdfParser) {
                        $parser->setIndirectObject($objNum, $indObj);
                    }
                }

                $this->cleanFormXObjectsInResources($subRes, $parser, $service, $fontMaps, $fontWidths, $depth + 1);
            }
        } catch (\Throwable) {
        }
    }

    /**
     * Ekstrak AcroForm Widget fields di halaman 1 jika pengguna membuat placeholder via Form Field PDF.
     *
     * @return array<int, array<string, mixed>>
     */
    private function extractAcroFormWidgets(PdfDictionary $pageDict, PdfParser $parser, float $llx, float $lly): array
    {
        $widgets = [];
        try {
            $annots = PdfType::resolve(PdfDictionary::get($pageDict, 'Annots'), $parser);
            if (! ($annots instanceof PdfArray)) {
                return [];
            }

            foreach ($annots->value as $annotRef) {
                $annot = PdfType::resolve($annotRef, $parser);
                if (! ($annot instanceof PdfDictionary)) {
                    continue;
                }

                $subtype = PdfType::resolve(PdfDictionary::get($annot, 'Subtype'), $parser);
                if (! ($subtype instanceof PdfName) || $subtype->value !== 'Widget') {
                    continue;
                }

                $rect = PdfType::resolve(PdfDictionary::get($annot, 'Rect'), $parser);
                if (! ($rect instanceof PdfArray) || count($rect->value) < 4) {
                    continue;
                }

                $x1 = (float) PdfNumeric::ensure(PdfType::resolve($rect->value[0], $parser))->value - $llx;
                $y1 = (float) PdfNumeric::ensure(PdfType::resolve($rect->value[1], $parser))->value - $lly;
                $x2 = (float) PdfNumeric::ensure(PdfType::resolve($rect->value[2], $parser))->value - $llx;
                $y2 = (float) PdfNumeric::ensure(PdfType::resolve($rect->value[3], $parser))->value - $lly;

                $fieldName = '';
                $tVal      = PdfType::resolve(PdfDictionary::get($annot, 'T'), $parser);
                if ($tVal instanceof PdfString) {
                    $fieldName = PdfString::unescape($tVal->value);
                }

                $vVal = PdfType::resolve(PdfDictionary::get($annot, 'V'), $parser);
                if ($fieldName === '' && $vVal instanceof PdfString) {
                    $fieldName = PdfString::unescape($vVal->value);
                }

                if ($fieldName === '') {
                    continue;
                }

                if (! str_contains($fieldName, '{{')) {
                    $fieldName = '{{' . trim($fieldName, '{} ') . '}}';
                }

                $h         = max(10.0, abs($y2 - $y1));
                $widgets[] = [
                    'text'        => $fieldName,
                    'x_pt'        => min($x1, $x2),
                    'y_pt'        => min($y1, $y2),
                    'width_pt'    => max(20.0, abs($x2 - $x1)),
                    'font_size'   => round($h * 0.65, 1),
                    'font_weight' => 'normal',
                    'font_name'   => 'Helvetica',
                    'color'       => '#0f172a',
                ];
            }
        } catch (\Throwable) {
        }

        return $widgets;
    }
}
